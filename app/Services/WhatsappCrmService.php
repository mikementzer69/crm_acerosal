<?php

namespace App\Services;

use App\Models\Crm\CrmProspecto;
use App\Models\Crm\CrmWhatsappMensaje;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WhatsappCrmService
{
    /**
     * Garantiza que la tabla crm_whatsapp_mensajes exista en la BD
     * incluso si aún no se ha ejecutado `php artisan migrate`.
     */
    public static function ensureTablesExist(): void
    {
        try {
            if (!Schema::hasTable('crm_whatsapp_mensajes')) {
                Schema::create('crm_whatsapp_mensajes', function (Blueprint $table) {
                    $table->id();
                    $table->string('wamid', 150)->unique();
                    $table->string('telefono_origen', 30)->index();
                    $table->string('telefono_normalizado', 20)->index();
                    $table->string('nombre_perfil_wa', 150)->nullable();
                    $table->string('phone_number_id', 60)->nullable();
                    $table->string('tipo_entidad', 20)->default('DESCONOCIDO')->index();
                    $table->unsignedBigInteger('id_entidad')->nullable()->index();
                    $table->string('direccion', 15)->default('ENTRANTE');
                    $table->string('tipo_contenido', 30)->default('text');
                    $table->text('cuerpo')->nullable();
                    $table->string('media_id', 150)->nullable();
                    $table->string('media_mime', 100)->nullable();
                    $table->string('media_filename', 255)->nullable();
                    $table->boolean('leido')->default(false)->index();
                    $table->integer('id_usuario_leido')->nullable();
                    $table->dateTime('leido_at')->nullable();
                    $table->dateTime('fecha_mensaje')->index();
                    $table->json('payload_json')->nullable();
                    $table->timestamps();
                });
            }
        } catch (\Throwable $e) {
            // Si MySQL no está disponible, se manejará en la operación que lo solicite
        }
    }

    /**
     * Deja únicamente dígitos y, para números >= 8 dígitos (ej. +503 7122-3344),
     * toma los últimos 8 para cruzar de forma consistente en El Salvador.
     */
    public static function normalizarTelefono(?string $telefono): string
    {
        $digitos = preg_replace('/\D+/', '', (string) $telefono);
        if (strlen($digitos) > 8) {
            return substr($digitos, -8);
        }
        return $digitos;
    }

    /**
     * Busca a qué Prospecto o Cliente ERP pertenece un teléfono normalizado.
     * Prioridad: 1) Prospecto CRM, 2) Cliente ERP, 3) DESCONOCIDO.
     *
     * @return array{tipo_entidad: string, id_entidad: int|null}
     */
    public static function buscarEntidadPorTelefono(string $telefonoNormalizado): array
    {
        if (strlen($telefonoNormalizado) < 6) {
            return ['tipo_entidad' => 'DESCONOCIDO', 'id_entidad' => null];
        }

        // 1. Buscar en crm_prospectos (whatsapp o telefono)
        $prospecto = DB::table('crm_prospectos')
            ->where(function ($q) use ($telefonoNormalizado) {
                $q->whereRaw(
                    "RIGHT(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(whatsapp, ''), '-', ''), ' ', ''), '+', ''), '(', ''), 8) = ?",
                    [$telefonoNormalizado]
                )->orWhereRaw(
                    "RIGHT(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(telefono, ''), '-', ''), ' ', ''), '+', ''), '(', ''), 8) = ?",
                    [$telefonoNormalizado]
                );
            })
            ->orderByDesc('id')
            ->first(['id', 'estado', 'id_cliente_convertido']);

        if ($prospecto) {
            if ($prospecto->estado === 'CONVERTIDO' && !empty($prospecto->id_cliente_convertido)) {
                return [
                    'tipo_entidad' => 'CLIENTE',
                    'id_entidad' => (int) $prospecto->id_cliente_convertido,
                ];
            }

            return [
                'tipo_entidad' => 'PROSPECTO',
                'id_entidad' => (int) $prospecto->id,
            ];
        }

        // 2. Buscar en clientes (ERP)
        $cliente = DB::table('clientes')
            ->whereRaw(
                "RIGHT(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(telefono, ''), '-', ''), ' ', ''), '+', ''), '(', ''), 8) = ?",
                [$telefonoNormalizado]
            )
            ->orderByDesc('id_cliente')
            ->first(['id_cliente']);

        if ($cliente) {
            return [
                'tipo_entidad' => 'CLIENTE',
                'id_entidad' => (int) $cliente->id_cliente,
            ];
        }

        return ['tipo_entidad' => 'DESCONOCIDO', 'id_entidad' => null];
    }

    /**
     * Vincula retroactivamente mensajes guardados como DESCONOCIDO al prospecto
     * recién creado o actualizado (si coinciden su WhatsApp o teléfono).
     */
    public static function vincularMensajesAProspecto(CrmProspecto $prospecto): int
    {
        self::ensureTablesExist();

        $numeros = collect([
            self::normalizarTelefono($prospecto->whatsapp),
            self::normalizarTelefono($prospecto->telefono),
        ])->filter(fn ($n) => strlen($n) >= 6)->unique()->values()->all();

        if (empty($numeros)) {
            return 0;
        }

        return CrmWhatsappMensaje::where('tipo_entidad', 'DESCONOCIDO')
            ->whereIn('telefono_normalizado', $numeros)
            ->update([
                'tipo_entidad' => 'PROSPECTO',
                'id_entidad' => $prospecto->id,
            ]);
    }

    /**
     * Promueve mensajes de un prospecto (o de su teléfono) al nuevo Cliente ERP al convertir.
     */
    public static function vincularMensajesAClientePorConversion(CrmProspecto $prospecto, int $idCliente): int
    {
        self::ensureTablesExist();

        $numeros = collect([
            self::normalizarTelefono($prospecto->whatsapp),
            self::normalizarTelefono($prospecto->telefono),
        ])->filter(fn ($n) => strlen($n) >= 6)->unique()->values()->all();

        return CrmWhatsappMensaje::where(function ($q) use ($prospecto, $numeros) {
            $q->where(function ($q2) use ($prospecto) {
                $q2->where('tipo_entidad', 'PROSPECTO')
                   ->where('id_entidad', $prospecto->id);
            });
            if (!empty($numeros)) {
                $q->orWhere(function ($q3) use ($numeros) {
                    $q3->where('tipo_entidad', 'DESCONOCIDO')
                       ->whereIn('telefono_normalizado', $numeros);
                });
            }
        })->update([
            'tipo_entidad' => 'CLIENTE',
            'id_entidad' => $idCliente,
        ]);
    }

    /**
     * Obtiene el historial de mensajes de WhatsApp asociados a un Prospecto
     * (por id_entidad o por coincidencia de número normalizado, incluso si ya fue convertido).
     */
    public static function obtenerMensajesDeProspecto(CrmProspecto $prospecto, int $limite = 100)
    {
        self::ensureTablesExist();

        $numeros = collect([
            self::normalizarTelefono($prospecto->whatsapp),
            self::normalizarTelefono($prospecto->telefono),
        ])->filter(fn ($n) => strlen($n) >= 6)->unique()->values()->all();

        return CrmWhatsappMensaje::where(function ($q) use ($prospecto, $numeros) {
            $q->where(function ($q1) use ($prospecto) {
                $q1->where('tipo_entidad', 'PROSPECTO')
                   ->where('id_entidad', $prospecto->id);
            });
            if ($prospecto->id_cliente_convertido) {
                $q->orWhere(function ($q2) use ($prospecto) {
                    $q2->where('tipo_entidad', 'CLIENTE')
                       ->where('id_entidad', $prospecto->id_cliente_convertido);
                });
            }
            if (!empty($numeros)) {
                $q->orWhereIn('telefono_normalizado', $numeros);
            }
        })
        ->orderBy('fecha_mensaje', 'asc')
        ->orderBy('id', 'asc')
        ->limit($limite)
        ->get();
    }

    /**
     * Obtiene el historial de mensajes de WhatsApp asociados a un Cliente ERP.
     */
    public static function obtenerMensajesDeCliente(int $idCliente, ?string $telefono = null, int $limite = 100)
    {
        self::ensureTablesExist();

        $telNorm = self::normalizarTelefono($telefono);

        return CrmWhatsappMensaje::where(function ($q) use ($idCliente, $telNorm) {
            $q->where(function ($q1) use ($idCliente) {
                $q1->where('tipo_entidad', 'CLIENTE')
                   ->where('id_entidad', $idCliente);
            });
            if (strlen($telNorm) >= 6) {
                $q->orWhere('telefono_normalizado', $telNorm);
            }
        })
        ->orderBy('fecha_mensaje', 'asc')
        ->orderBy('id', 'asc')
        ->limit($limite)
        ->get();
    }

    /**
     * Procesa el payload oficial de webhook de Meta WhatsApp Cloud API y guarda los mensajes entrantes.
     *
     * @return array{guardados: int, duplicados: int}
     */
    public static function procesarPayloadWebhook(array $payload): array
    {
        self::ensureTablesExist();

        $guardados = 0;
        $duplicados = 0;

        $entries = $payload['entry'] ?? [];
        if (!is_array($entries)) {
            return ['guardados' => 0, 'duplicados' => 0];
        }

        foreach ($entries as $entry) {
            $changes = $entry['changes'] ?? [];
            foreach ($changes as $change) {
                $value = $change['value'] ?? [];
                $messages = $value['messages'] ?? [];
                if (empty($messages) || !is_array($messages)) {
                    continue;
                }

                $phoneNumberId = $value['metadata']['phone_number_id'] ?? null;

                // Mapear wa_id => nombre de perfil de WhatsApp
                $perfiles = [];
                foreach (($value['contacts'] ?? []) as $contact) {
                    $waId = $contact['wa_id'] ?? null;
                    if ($waId) {
                        $perfiles[$waId] = $contact['profile']['name'] ?? null;
                    }
                }

                foreach ($messages as $msg) {
                    $wamid = $msg['id'] ?? null;
                    $from = $msg['from'] ?? null;
                    if (!$wamid || !$from) {
                        continue;
                    }

                    // Idempotencia: si Meta reintenta este mensaje, ignorarlo
                    if (CrmWhatsappMensaje::where('wamid', $wamid)->exists()) {
                        $duplicados++;
                        continue;
                    }

                    $telNormalizado = self::normalizarTelefono($from);
                    $entidad = self::buscarEntidadPorTelefono($telNormalizado);

                    $extraido = self::extraerContenidoMensaje($msg);

                    $fechaMensaje = !empty($msg['timestamp'])
                        ? Carbon::createFromTimestamp((int) $msg['timestamp'])
                        : now();

                    CrmWhatsappMensaje::create([
                        'wamid' => $wamid,
                        'telefono_origen' => $from,
                        'telefono_normalizado' => $telNormalizado,
                        'nombre_perfil_wa' => $perfiles[$from] ?? null,
                        'phone_number_id' => $phoneNumberId,
                        'tipo_entidad' => $entidad['tipo_entidad'],
                        'id_entidad' => $entidad['id_entidad'],
                        'direccion' => 'ENTRANTE',
                        'tipo_contenido' => $extraido['tipo'],
                        'cuerpo' => $extraido['cuerpo'],
                        'media_id' => $extraido['media_id'],
                        'media_mime' => $extraido['media_mime'],
                        'media_filename' => $extraido['media_filename'],
                        'leido' => false,
                        'fecha_mensaje' => $fechaMensaje,
                        'payload_json' => $msg,
                    ]);

                    $guardados++;
                }
            }
        }

        return ['guardados' => $guardados, 'duplicados' => $duplicados];
    }

    /**
     * Extrae texto legible y metadatos de adjuntos según el tipo de mensaje de Meta.
     */
    private static function extraerContenidoMensaje(array $msg): array
    {
        $tipo = strtolower((string) ($msg['type'] ?? 'unknown'));
        $cuerpo = null;
        $mediaId = null;
        $mediaMime = null;
        $mediaFilename = null;

        switch ($tipo) {
            case 'text':
                $cuerpo = $msg['text']['body'] ?? '';
                break;

            case 'image':
                $mediaId = $msg['image']['id'] ?? null;
                $mediaMime = $msg['image']['mime_type'] ?? null;
                $cuerpo = $msg['image']['caption'] ?? '[Imagen recibida]';
                break;

            case 'audio':
                $mediaId = $msg['audio']['id'] ?? null;
                $mediaMime = $msg['audio']['mime_type'] ?? null;
                $cuerpo = '[Nota de voz / Audio recibido]';
                break;

            case 'document':
                $mediaId = $msg['document']['id'] ?? null;
                $mediaMime = $msg['document']['mime_type'] ?? null;
                $mediaFilename = $msg['document']['filename'] ?? null;
                $cuerpo = $msg['document']['caption']
                    ?? ($mediaFilename ? "[Documento: {$mediaFilename}]" : '[Documento recibido]');
                break;

            case 'video':
                $mediaId = $msg['video']['id'] ?? null;
                $mediaMime = $msg['video']['mime_type'] ?? null;
                $cuerpo = $msg['video']['caption'] ?? '[Video recibido]';
                break;

            case 'sticker':
                $mediaId = $msg['sticker']['id'] ?? null;
                $mediaMime = $msg['sticker']['mime_type'] ?? null;
                $cuerpo = '[Sticker recibido]';
                break;

            case 'location':
                $lat = $msg['location']['latitude'] ?? '';
                $lng = $msg['location']['longitude'] ?? '';
                $nombre = $msg['location']['name'] ?? '';
                $cuerpo = trim("[Ubicación] {$nombre} ({$lat}, {$lng})");
                break;

            case 'button':
                $cuerpo = $msg['button']['text'] ?? '[Botón presionado]';
                break;

            case 'interactive':
                $cuerpo = $msg['interactive']['button_reply']['title']
                    ?? $msg['interactive']['list_reply']['title']
                    ?? '[Respuesta interactiva]';
                break;

            case 'contacts':
                $primerNombre = $msg['contacts'][0]['name']['formatted_name'] ?? '';
                $cuerpo = $primerNombre ? "[Contacto compartido: {$primerNombre}]" : '[Contacto compartido]';
                break;

            default:
                $cuerpo = "[Mensaje tipo: {$tipo}]";
                break;
        }

        return [
            'tipo' => $tipo,
            'cuerpo' => $cuerpo,
            'media_id' => $mediaId,
            'media_mime' => $mediaMime,
            'media_filename' => $mediaFilename,
        ];
    }
}
