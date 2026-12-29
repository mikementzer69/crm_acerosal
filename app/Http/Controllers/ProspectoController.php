<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Crm\CrmCalculo;
use App\Models\Crm\CrmProspecto;
use App\Models\Crm\CrmInteraccion;
use App\Models\Crm\CrmTallerAliado;
use App\Models\Crm\CrmTareaSeguimiento;
use App\Models\Erp\UsuarioErp;
use App\Models\Erp\Cliente;
use App\Models\Erp\Departamento;
use App\Models\Erp\Municipio;
use App\Models\Erp\ClienteGiroNegocio;
use App\Services\CalculoCrmService;
use App\Services\SlaCalculatorService;
use App\Services\WhatsappCrmService;
use Illuminate\Support\Facades\DB;

class ProspectoController extends Controller
{
    /**
     * Listado de prospectos con filtros de búsqueda y estado.
     */
    public function index(Request $request)
    {
        $query = CrmProspecto::with(['vendedorAsignado', 'tallerReferente', 'clienteConvertido']);

        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'LIKE', "%{$search}%")
                  ->orWhere('empresa', 'LIKE', "%{$search}%")
                  ->orWhere('telefono', 'LIKE', "%{$search}%")
                  ->orWhere('whatsapp', 'LIKE', "%{$search}%")
                  ->orWhere('correo', 'LIKE', "%{$search}%");
            });
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->get('estado'));
        }

        if ($request->filled('vendedor')) {
            $query->where('id_usuario_asignado', $request->get('vendedor'));
        }

        if ($request->filled('canal')) {
            $query->where('canal_adquisicion', $request->get('canal'));
        }

        $prospectos = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        // Estadísticas rápidas para las métricas superiores
        $stats = [
            'total' => CrmProspecto::count(),
            'nuevos' => CrmProspecto::where('estado', 'NUEVO')->count(),
            'en_seguimiento' => CrmProspecto::where('estado', 'EN_SEGUIMIENTO')->count(),
            'cotizados' => CrmProspecto::where('estado', 'COTIZADO')->count(),
            'convertidos' => CrmProspecto::where('estado', 'CONVERTIDO')->count(),
        ];

        $vendedores = UsuarioErp::where('inactivo', 0)->orderBy('nombre')->get();
        $talleres = CrmTallerAliado::where('activo', 1)->orderBy('nombre_taller')->get();

        return view('prospectos.index', compact('prospectos', 'stats', 'vendedores', 'talleres'));
    }

    /**
     * Formulario para nuevo prospecto ligero + mini-calculadora integrada.
     */
    public function create()
    {
        CalculoCrmService::ensureTablesExist();

        $vendedores = UsuarioErp::where('inactivo', 0)->orderBy('nombre')->get();
        $talleres = CrmTallerAliado::where('activo', 1)->orderBy('nombre_taller')->get();
        $familias = CalculoCrmService::obtenerFamiliasActivas();

        return view('prospectos.create', compact('vendedores', 'talleres', 'familias'));
    }

    /**
     * Limpia un teléfono dejando los últimos 8 dígitos locales (El Salvador) para comparación flexible.
     */
    private function normalizarTelefonoBusqueda(?string $valor): string
    {
        $digitos = preg_replace('/\D/', '', (string) $valor);
        if (strlen($digitos) > 8 && str_starts_with($digitos, '503')) {
            $digitos = substr($digitos, 3);
        }
        return strlen($digitos) > 8 ? substr($digitos, -8) : $digitos;
    }

    /**
     * Expresión SQL compatible con MySQL y MariaDB para limpiar guiones/espacios/prefijos de teléfono.
     */
    private function sqlTelefonoLimpio(string $columna): string
    {
        return "RIGHT(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE({$columna}, ''), '-', ''), ' ', ''), '+', ''), '(', ''), ')', ''), 8)";
    }

    /**
     * Buscador AJAX en tiempo real contra `clientes` (ERP) y `crm_prospectos` para evitar duplicados.
     */
    public function verificarDuplicados(Request $request)
    {
        $nombre = trim((string) $request->get('nombre', ''));
        $empresa = trim((string) $request->get('empresa', ''));
        $correo = trim((string) $request->get('correo', ''));
        $telWa = $this->normalizarTelefonoBusqueda($request->get('whatsapp'));
        $telFijo = $this->normalizarTelefonoBusqueda($request->get('telefono'));

        $telefonosValidos = array_values(array_unique(array_filter(
            [$telWa, $telFijo],
            fn ($t) => strlen($t) >= 6
        )));

        $tieneCriterioTexto = mb_strlen($nombre) >= 3 || mb_strlen($empresa) >= 3 || mb_strlen($correo) >= 5;

        if (empty($telefonosValidos) && !$tieneCriterioTexto) {
            return response()->json(['clientes' => [], 'prospectos' => []]);
        }

        // 1. Buscar coincidencias en `clientes` (ERP)
        $clientesErp = Cliente::query()
            ->where(function ($q) use ($nombre, $empresa, $correo, $telefonosValidos) {
                foreach ($telefonosValidos as $tel) {
                    if (strlen($tel) === 8) {
                        $q->orWhereRaw($this->sqlTelefonoLimpio('telefono') . ' = ?', [$tel]);
                    } else {
                        $q->orWhereRaw($this->sqlTelefonoLimpio('telefono') . ' LIKE ?', ["%{$tel}%"]);
                    }
                }
                if (mb_strlen($correo) >= 5) {
                    $q->orWhere('correo', 'LIKE', "%{$correo}%");
                }
                if (mb_strlen($nombre) >= 3) {
                    $q->orWhere('nombre', 'LIKE', "%{$nombre}%")
                      ->orWhere('nombre_comercial', 'LIKE', "%{$nombre}%")
                      ->orWhere('contacto_principal', 'LIKE', "%{$nombre}%");
                }
                if (mb_strlen($empresa) >= 3) {
                    $q->orWhere('nombre', 'LIKE', "%{$empresa}%")
                      ->orWhere('nombre_comercial', 'LIKE', "%{$empresa}%");
                }
            })
            ->orderByDesc('id_cliente')
            ->take(5)
            ->get(['id_cliente', 'codigo', 'nombre', 'nombre_comercial', 'contacto_principal', 'telefono', 'correo', 'nrc', 'nit', 'tipo_cliente']);

        $idsClientesEncontrados = $clientesErp->pluck('id_cliente')->all();
        $expedientesPorCliente = !empty($idsClientesEncontrados)
            ? CrmProspecto::whereIn('id_cliente_convertido', $idsClientesEncontrados)->pluck('id', 'id_cliente_convertido')
            : collect();

        $clientesPayload = $clientesErp->map(function ($c) use ($expedientesPorCliente) {
            $idExp = $expedientesPorCliente[$c->id_cliente] ?? null;
            return [
                'id_cliente' => $c->id_cliente,
                'codigo' => $c->codigo ?: ('ID-' . $c->id_cliente),
                'nombre' => $c->nombre,
                'nombre_comercial' => $c->nombre_comercial,
                'contacto_principal' => $c->contacto_principal,
                'telefono' => $c->telefono,
                'correo' => $c->correo,
                'nrc' => $c->nrc,
                'nit' => $c->nit,
                'tipo_cliente' => $c->tipo_cliente,
                'id_prospecto_vinculado' => $idExp,
                'url_expediente' => $idExp ? route('prospectos.show', $idExp) : null,
            ];
        })->values();

        // 2. Buscar coincidencias en `crm_prospectos` (excluyendo los que ya salieron arriba como cliente convertido)
        $prospectosCrm = CrmProspecto::with(['vendedorAsignado', 'clienteConvertido'])
            ->when($expedientesPorCliente->isNotEmpty(), function ($q) use ($expedientesPorCliente) {
                $q->whereNotIn('id', $expedientesPorCliente->values()->all());
            })
            ->where(function ($q) use ($nombre, $empresa, $correo, $telefonosValidos) {
                foreach ($telefonosValidos as $tel) {
                    if (strlen($tel) === 8) {
                        $q->orWhereRaw($this->sqlTelefonoLimpio('whatsapp') . ' = ?', [$tel])
                          ->orWhereRaw($this->sqlTelefonoLimpio('telefono') . ' = ?', [$tel]);
                    } else {
                        $q->orWhereRaw($this->sqlTelefonoLimpio('whatsapp') . ' LIKE ?', ["%{$tel}%"])
                          ->orWhereRaw($this->sqlTelefonoLimpio('telefono') . ' LIKE ?', ["%{$tel}%"]);
                    }
                }
                if (mb_strlen($correo) >= 5) {
                    $q->orWhere('correo', 'LIKE', "%{$correo}%");
                }
                if (mb_strlen($nombre) >= 3) {
                    $q->orWhere('nombre', 'LIKE', "%{$nombre}%")
                      ->orWhere('empresa', 'LIKE', "%{$nombre}%");
                }
                if (mb_strlen($empresa) >= 3) {
                    $q->orWhere('empresa', 'LIKE', "%{$empresa}%")
                      ->orWhere('nombre', 'LIKE', "%{$empresa}%");
                }
            })
            ->orderByDesc('updated_at')
            ->take(5)
            ->get();

        $prospectosPayload = $prospectosCrm->map(function ($p) {
            return [
                'id' => $p->id,
                'nombre' => $p->nombre,
                'empresa' => $p->empresa,
                'whatsapp' => $p->whatsapp,
                'telefono' => $p->telefono,
                'correo' => $p->correo,
                'estado' => $p->estado,
                'codigo_cliente' => $p->clienteConvertido?->codigo,
                'vendedor' => $p->vendedorAsignado?->nombre_completo ?: ($p->vendedorAsignado?->username ?: 'Sin asignar'),
                'url_show' => route('prospectos.show', $p->id),
            ];
        })->values();

        return response()->json([
            'clientes' => $clientesPayload,
            'prospectos' => $prospectosPayload,
        ]);
    }

    /**
     * Almacenar nuevo prospecto ligero, contacto rápido y/o cálculo de materiales con seguimiento SLA.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:150',
            'empresa' => 'nullable|string|max:150',
            'telefono' => 'nullable|string|max:30|required_without:whatsapp',
            'whatsapp' => 'nullable|string|max:30|required_without:telefono',
            'correo' => 'nullable|email|max:120',
            'canal_adquisicion' => 'nullable|string|max:50',
            'id_taller_referente' => 'nullable|exists:crm_talleres_aliados,id',
            'id_usuario_asignado' => 'nullable|exists:usuarios,id_usuario',
            'acepta_boletin_tecnico' => 'nullable|boolean',
            'notas' => 'nullable|string|max:1000',
            'primer_contacto_asunto' => 'nullable|string|max:150',
            'primer_contacto_detalle' => 'nullable|string',
            'primer_contacto_digitador' => 'nullable|exists:usuarios,id_usuario',
            'accion_guardado' => 'nullable|string|max:40',
            'calculo_items' => 'nullable|string',
            'calculo_observaciones' => 'nullable|string|max:1000',
            'calculo_motivo_precio' => 'nullable|string|max:50',
            'crear_seguimiento_calculo' => 'nullable|boolean',
            'dias_seguimiento_calculo' => 'nullable|integer|min:1|max:30',
            'id_cliente_erp_existente' => 'nullable|integer|exists:clientes,id_cliente',
            'id_prospecto_existente' => 'nullable|integer|exists:crm_prospectos,id',
            'forzar_creacion_duplicado' => 'nullable|boolean',
        ], [
            'telefono.required_without' => 'Debe registrar al menos un número de WhatsApp o Teléfono del contacto.',
            'whatsapp.required_without' => 'Debe registrar al menos un número de WhatsApp o Teléfono del contacto.',
        ]);

        $itemsCalculo = [];
        if (!empty($validated['calculo_items'])) {
            $decoded = json_decode($validated['calculo_items'], true);
            if (is_array($decoded)) {
                $itemsCalculo = $decoded;
            }
        }

        $idUsuarioLogueado = (int) (auth()->id() ?: 1);
        $idCartera = (int) (!empty($validated['id_usuario_asignado']) ? $validated['id_usuario_asignado'] : $idUsuarioLogueado);
        $idDigitador = (int) (!empty($validated['primer_contacto_digitador']) ? $validated['primer_contacto_digitador'] : $idUsuarioLogueado);
        $canalAdq = !empty($validated['canal_adquisicion']) ? $validated['canal_adquisicion'] : 'WHATSAPP';
        $canalBitacora = $canalAdq === 'VISITA' ? 'VISITA_CALLE' : ($canalAdq === 'LLAMADA' ? 'LLAMADA_ENTRANTE' : 'WHATSAPP');
        $esGuardadoRapido = ($validated['accion_guardado'] ?? '') === 'contacto_rapido';

        $idClienteExistente = !empty($validated['id_cliente_erp_existente']) ? (int) $validated['id_cliente_erp_existente'] : null;
        $idProspectoExistente = !empty($validated['id_prospecto_existente']) ? (int) $validated['id_prospecto_existente'] : null;

        // Candado anti-duplicados en Backend (si no seleccionó un cliente/prospecto existente ni confirmó forzar)
        if (!$idClienteExistente && !$idProspectoExistente && !$request->boolean('forzar_creacion_duplicado')) {
            $tels8 = array_values(array_unique(array_filter([
                $this->normalizarTelefonoBusqueda($validated['whatsapp'] ?? null),
                $this->normalizarTelefonoBusqueda($validated['telefono'] ?? null),
            ], fn ($t) => strlen($t) === 8)));

            if (!empty($tels8)) {
                // 1) Revisar si el teléfono ya pertenece a un Prospecto en el CRM
                $prospectoDuplicado = CrmProspecto::with('clienteConvertido')
                    ->where(function ($q) use ($tels8) {
                        foreach ($tels8 as $t8) {
                            $q->orWhereRaw($this->sqlTelefonoLimpio('whatsapp') . ' = ?', [$t8])
                              ->orWhereRaw($this->sqlTelefonoLimpio('telefono') . ' = ?', [$t8]);
                        }
                    })
                    ->first();

                if ($prospectoDuplicado) {
                    return back()->withInput()->with('duplicado_bloqueado', [
                        'tipo' => 'PROSPECTO',
                        'id' => $prospectoDuplicado->id,
                        'titulo' => $prospectoDuplicado->nombre . ($prospectoDuplicado->empresa ? " ({$prospectoDuplicado->empresa})" : ''),
                        'telefono' => $prospectoDuplicado->whatsapp ?: $prospectoDuplicado->telefono,
                        'codigo_erp' => $prospectoDuplicado->clienteConvertido?->codigo,
                        'url' => route('prospectos.show', $prospectoDuplicado->id),
                    ]);
                }

                // 2) Revisar si el teléfono ya pertenece a un Cliente formal del ERP
                $clienteDuplicado = Cliente::where(function ($q) use ($tels8) {
                    foreach ($tels8 as $t8) {
                        $q->orWhereRaw($this->sqlTelefonoLimpio('telefono') . ' = ?', [$t8]);
                    }
                })->first();

                if ($clienteDuplicado) {
                    return back()->withInput()->with('duplicado_bloqueado', [
                        'tipo' => 'CLIENTE',
                        'id' => $clienteDuplicado->id_cliente,
                        'titulo' => '[' . ($clienteDuplicado->codigo ?: $clienteDuplicado->id_cliente) . '] ' . $clienteDuplicado->nombre,
                        'telefono' => $clienteDuplicado->telefono,
                        'codigo_erp' => $clienteDuplicado->codigo,
                        'url' => null,
                    ]);
                }
            }
        }

        DB::beginTransaction();
        try {
            // Resolver la entidad: Prospecto existente, Cliente ERP existente (sin duplicar), o Prospecto nuevo
            if ($idProspectoExistente) {
                $prospecto = CrmProspecto::findOrFail($idProspectoExistente);
                $mensajeExito = "Gestión agregada al expediente existente de {$prospecto->nombre} (sin duplicar contacto).";
            } elseif ($idClienteExistente) {
                $clienteErp = Cliente::findOrFail($idClienteExistente);
                $prospecto = CrmProspecto::where('id_cliente_convertido', $clienteErp->id_cliente)->first();

                if (!$prospecto) {
                    $prospecto = CrmProspecto::create([
                        'nombre' => $validated['nombre'] ?: ($clienteErp->contacto_principal ?: $clienteErp->nombre),
                        'empresa' => $validated['empresa'] ?? ($clienteErp->nombre_comercial ?: $clienteErp->nombre),
                        'telefono' => $validated['telefono'] ?? $clienteErp->telefono,
                        'whatsapp' => $validated['whatsapp'] ?? $clienteErp->telefono,
                        'correo' => $validated['correo'] ?? $clienteErp->correo,
                        'canal_adquisicion' => $canalAdq,
                        'id_taller_referente' => $validated['id_taller_referente'] ?? null,
                        'id_usuario_asignado' => $idCartera,
                        'acepta_boletin_tecnico' => $request->has('acepta_boletin_tecnico'),
                        'estado' => 'CONVERTIDO',
                        'id_cliente_convertido' => $clienteErp->id_cliente,
                        'notas' => $validated['notas'] ?? ('Expediente CRM vinculado al Cliente ERP existente [' . ($clienteErp->codigo ?: $clienteErp->id_cliente) . ']'),
                    ]);
                }

                $mensajeExito = "Gestión vinculada directamente al Cliente ERP [{$clienteErp->codigo}] {$clienteErp->nombre} (sin duplicar cliente).";
            } else {
                $prospecto = CrmProspecto::create([
                    'nombre' => $validated['nombre'],
                    'empresa' => $validated['empresa'] ?? null,
                    'telefono' => $validated['telefono'] ?? null,
                    'whatsapp' => $validated['whatsapp'] ?? null,
                    'correo' => $validated['correo'] ?? null,
                    'canal_adquisicion' => $canalAdq,
                    'id_taller_referente' => $validated['id_taller_referente'] ?? null,
                    'id_usuario_asignado' => $idCartera,
                    'acepta_boletin_tecnico' => $request->has('acepta_boletin_tecnico'),
                    'estado' => 'NUEVO',
                    'notas' => $validated['notas'] ?? null,
                ]);

                $mensajeExito = "Prospecto {$prospecto->nombre} registrado correctamente.";
            }

            // Caso A: Viene con líneas calculadas en la Mini-Calculadora
            if (!empty($itemsCalculo)) {
                $crearSeg = $request->boolean('crear_seguimiento_calculo', true);
                $diasSla = (int) ($validated['dias_seguimiento_calculo'] ?? 3);

                $calculo = CalculoCrmService::crearCalculoParaProspecto(
                    $prospecto,
                    $itemsCalculo,
                    $idCartera,
                    $validated['calculo_observaciones'] ?? ($validated['primer_contacto_detalle'] ?? null),
                    $validated['calculo_motivo_precio'] ?? null,
                    $crearSeg,
                    $diasSla,
                    $canalBitacora,
                    $idDigitador
                );

                $mensajeExito = "Prospecto {$prospecto->nombre} y cálculo [{$calculo->codigo}] por $"
                    . number_format((float) $calculo->total_con_iva, 2) . ' guardados con éxito'
                    . ($crearSeg ? ' + seguimiento SLA programado.' : '.');
            }
            // Caso B: Guardado rápido de datos básicos del contacto para darle seguimiento
            elseif ($esGuardadoRapido) {
                $diasSla = (int) ($validated['dias_seguimiento_calculo'] ?? 2);
                $fechaSla = SlaCalculatorService::calcularFechaSla(now(), $diasSla);

                CrmInteraccion::create([
                    'tipo_entidad' => 'PROSPECTO',
                    'id_entidad' => $prospecto->id,
                    'id_usuario_cartera' => $idCartera,
                    'id_usuario_registro' => $idDigitador,
                    'canal' => $canalBitacora,
                    'asunto' => 'Captura rápida de contacto para seguimiento',
                    'detalle' => !empty($validated['primer_contacto_detalle'])
                        ? $validated['primer_contacto_detalle']
                        : 'Contacto capturado desde registro rápido para dar seguimiento comercial y cotizar materiales.',
                    'fecha_interaccion' => now(),
                    'requiere_seguimiento' => true,
                ]);

                CrmTareaSeguimiento::create([
                    'id_prospecto' => $prospecto->id,
                    'id_cliente' => $prospecto->id_cliente_convertido ?: null,
                    'id_usuario_asignado' => $idCartera,
                    'id_usuario_delegado' => $idDigitador,
                    'fecha_programada' => $fechaSla->toDateString(),
                    'medio_contacto' => !empty($prospecto->whatsapp) ? 'WHATSAPP' : 'LLAMADA',
                    'estado' => 'PENDIENTE',
                    'notas' => 'Contactar al contacto capturado en registro rápido para levantar requerimiento y medidas.',
                ]);

                if ($prospecto->estado !== 'CONVERTIDO') {
                    $prospecto->update(['estado' => 'EN_SEGUIMIENTO']);
                }
                $mensajeExito = "Contacto {$prospecto->nombre} guardado con tarea de seguimiento para el {$fechaSla->format('d/m/Y')}.";
            }
            // Caso C: Registro estándar con detalle opcional de primer contacto
            elseif (!empty($validated['primer_contacto_detalle'])) {
                CrmInteraccion::create([
                    'tipo_entidad' => 'PROSPECTO',
                    'id_entidad' => $prospecto->id,
                    'id_usuario_cartera' => $idCartera,
                    'id_usuario_registro' => $idDigitador,
                    'canal' => $canalBitacora,
                    'asunto' => $validated['primer_contacto_asunto'] ?? 'Primer contacto / Solicitud de información',
                    'detalle' => $validated['primer_contacto_detalle'],
                    'fecha_interaccion' => now(),
                    'requiere_seguimiento' => true,
                ]);

                $fechaSla = SlaCalculatorService::calcularFechaSla(now(), 3);
                CrmTareaSeguimiento::create([
                    'id_prospecto' => $prospecto->id,
                    'id_cliente' => $prospecto->id_cliente_convertido ?: null,
                    'id_usuario_asignado' => $idCartera,
                    'id_usuario_delegado' => $idDigitador,
                    'fecha_programada' => $fechaSla->toDateString(),
                    'medio_contacto' => !empty($prospecto->whatsapp) ? 'WHATSAPP' : 'LLAMADA',
                    'estado' => 'PENDIENTE',
                    'notas' => 'Dar seguimiento a solicitud inicial: ' . mb_substr($validated['primer_contacto_detalle'], 0, 180),
                ]);

                if ($prospecto->estado !== 'CONVERTIDO') {
                    $prospecto->update(['estado' => 'EN_SEGUIMIENTO']);
                }
            }
            // Caso D: Se vinculó a un Cliente ERP o Prospecto existente con nota general
            elseif ($idClienteExistente || $idProspectoExistente) {
                CrmInteraccion::create([
                    'tipo_entidad' => 'PROSPECTO',
                    'id_entidad' => $prospecto->id,
                    'id_usuario_cartera' => $idCartera,
                    'id_usuario_registro' => $idDigitador,
                    'canal' => $canalBitacora,
                    'asunto' => $validated['primer_contacto_asunto'] ?? 'Nuevo contacto de cliente / prospecto existente',
                    'detalle' => !empty($validated['notas'])
                        ? $validated['notas']
                        : 'Contacto atendido y vinculado a su expediente existente sin duplicar registro.',
                    'fecha_interaccion' => now(),
                    'requiere_seguimiento' => false,
                ]);
            }

            // Vincular retroactivamente cualquier mensaje previo de WhatsApp que haya entrado con este número
            WhatsappCrmService::vincularMensajesAProspecto($prospecto);

            DB::commit();

            return redirect()->route('prospectos.show', $prospecto->id)
                ->with('success', $mensajeExito);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error al guardar el prospecto: ' . $e->getMessage());
        }
    }

    /**
     * Vista 360° del prospecto (información, cálculos guardados, bitácora y conversión).
     */
    public function show($id)
    {
        CalculoCrmService::ensureTablesExist();

        $prospecto = CrmProspecto::with([
            'vendedorAsignado',
            'tallerReferente',
            'clienteConvertido',
            'tareas' => function ($q) {
                $q->orderBy('fecha_programada', 'desc');
            },
            'calculos' => function ($q) {
                $q->with(['detalles', 'vendedor', 'ordenDespacho'])->orderBy('created_at', 'desc');
            },
            'interacciones' => function ($q) {
                $q->with(['vendedorCartera', 'usuarioRegistro'])->orderBy('fecha_interaccion', 'desc');
            }
        ])->findOrFail($id);

        $vendedores = UsuarioErp::where('inactivo', 0)->orderBy('nombre')->get();
        $talleres = CrmTallerAliado::where('activo', 1)->orderBy('nombre_taller')->get();
        $giros = ClienteGiroNegocio::orderBy('descripcion')->take(100)->get();
        $departamentos = Departamento::orderBy('depto_nombre')->get();
        $familias = CalculoCrmService::obtenerFamiliasActivas();
        $mensajesWhatsapp = WhatsappCrmService::obtenerMensajesDeProspecto($prospecto);

        return view('prospectos.show', compact('prospecto', 'vendedores', 'talleres', 'giros', 'departamentos', 'familias', 'mensajesWhatsapp'));
    }

    /**
     * Formulario de edición.
     */
    public function edit($id)
    {
        $prospecto = CrmProspecto::findOrFail($id);
        $vendedores = UsuarioErp::where('inactivo', 0)->orderBy('nombre')->get();
        $talleres = CrmTallerAliado::where('activo', 1)->orderBy('nombre_taller')->get();

        return view('prospectos.edit', compact('prospecto', 'vendedores', 'talleres'));
    }

    /**
     * Actualizar datos del prospecto.
     */
    public function update(Request $request, $id)
    {
        $prospecto = CrmProspecto::findOrFail($id);

        $validated = $request->validate([
            'nombre' => 'required|string|max:150',
            'empresa' => 'nullable|string|max:150',
            'telefono' => 'nullable|string|max:30',
            'whatsapp' => 'nullable|string|max:30',
            'correo' => 'nullable|email|max:120',
            'canal_adquisicion' => 'required|string|max:50',
            'id_taller_referente' => 'nullable|exists:crm_talleres_aliados,id',
            'id_usuario_asignado' => 'nullable|exists:usuarios,id_usuario',
            'estado' => 'required|string|max:30',
            'acepta_boletin_tecnico' => 'nullable|boolean',
            'notas' => 'nullable|string|max:1000',
        ]);

        $prospecto->update([
            'nombre' => $validated['nombre'],
            'empresa' => $validated['empresa'] ?? null,
            'telefono' => $validated['telefono'] ?? null,
            'whatsapp' => $validated['whatsapp'] ?? null,
            'correo' => $validated['correo'] ?? null,
            'canal_adquisicion' => $validated['canal_adquisicion'],
            'id_taller_referente' => $validated['id_taller_referente'] ?? null,
            'id_usuario_asignado' => $validated['id_usuario_asignado'] ?? null,
            'estado' => $validated['estado'],
            'acepta_boletin_tecnico' => $request->has('acepta_boletin_tecnico'),
            'notas' => $validated['notas'] ?? null,
        ]);

        WhatsappCrmService::vincularMensajesAProspecto($prospecto);

        return redirect()->route('prospectos.show', $prospecto->id)
            ->with('success', 'Prospecto actualizado correctamente.');
    }

    /**
     * Conversión de Prospecto a Cliente formal del ERP (cuando va a facturar/comprar).
     * Solicita datos tributarios (NRC, NIT, Giro, etc.) e inserta en la tabla `clientes`.
     */
    public function convertirACliente(Request $request, $id)
    {
        $prospecto = CrmProspecto::findOrFail($id);

        if ($prospecto->estado === 'CONVERTIDO' && $prospecto->id_cliente_convertido) {
            return back()->with('error', 'Este prospecto ya ha sido convertido previamente a cliente.');
        }

        $validated = $request->validate([
            'tipo_cliente' => 'required|in:JURIDICO,NATURAL',
            'nombre_fiscal' => 'required|string|max:150',
            'nombre_comercial' => 'nullable|string|max:150',
            'nrc' => 'nullable|string|max:20',
            'nit' => 'nullable|string|max:20',
            'dui' => 'nullable|string|max:10',
            'id_giro' => 'nullable|integer',
            'direccion' => 'nullable|string',
            'departamento' => 'nullable|string|max:80',
            'ciudad' => 'nullable|string|max:80',
            'limite_credito' => 'nullable|numeric|min:0',
            'dias_credito' => 'nullable|integer|min:0',
            'id_usuario_registro' => 'required|exists:usuarios,id_usuario',
        ]);

        DB::beginTransaction();
        try {
            // Verificar que no exista ya un cliente en el ERP con el mismo NRC, NIT o DUI para no duplicarlo
            $nrcLimpio = !empty($validated['nrc']) ? preg_replace('/[^0-9]/', '', $validated['nrc']) : '';
            $nitLimpio = !empty($validated['nit']) ? preg_replace('/[^0-9]/', '', $validated['nit']) : '';
            $duiLimpio = !empty($validated['dui']) ? preg_replace('/[^0-9]/', '', $validated['dui']) : '';

            if ($nrcLimpio !== '' || $nitLimpio !== '' || $duiLimpio !== '') {
                $clienteFiscalExistente = Cliente::where(function ($q) use ($nrcLimpio, $nitLimpio, $duiLimpio) {
                    if ($nrcLimpio !== '') {
                        $q->orWhereRaw("REPLACE(REPLACE(COALESCE(nrc, ''), '-', ''), ' ', '') = ?", [$nrcLimpio]);
                    }
                    if ($nitLimpio !== '') {
                        $q->orWhereRaw("REPLACE(REPLACE(COALESCE(nit, ''), '-', ''), ' ', '') = ?", [$nitLimpio]);
                    }
                    if ($duiLimpio !== '') {
                        $q->orWhereRaw("REPLACE(REPLACE(COALESCE(dui, ''), '-', ''), ' ', '') = ?", [$duiLimpio]);
                    }
                })->first();

                if ($clienteFiscalExistente) {
                    DB::rollBack();
                    return back()->with('error', "Ya existe un cliente en el ERP con ese NRC/NIT/DUI: [{$clienteFiscalExistente->codigo}] {$clienteFiscalExistente->nombre}. No se creó un registro duplicado.");
                }
            }

            // Generar correlativo automático para el cliente en el ERP (ej: CLI-J006 o CLI-N006)
            $prefijo = $validated['tipo_cliente'] === 'JURIDICO' ? 'CLI-J' : 'CLI-N';
            $ultimoCodigo = DB::table('clientes')
                ->where('codigo', 'LIKE', "{$prefijo}%")
                ->orderBy('codigo', 'desc')
                ->value('codigo');

            $nuevoNumero = 1;
            if ($ultimoCodigo && preg_match('/(\d+)$/', $ultimoCodigo, $matches)) {
                $nuevoNumero = ((int) $matches[1]) + 1;
            }
            $nuevoCodigo = $prefijo . str_pad($nuevoNumero, 3, '0', STR_PAD_LEFT);

            // Crear el registro en la tabla oficial `clientes` de acerosal
            $cliente = Cliente::create([
                'codigo' => $nuevoCodigo,
                'nombre' => mb_strtoupper($validated['nombre_fiscal']),
                'nombre_comercial' => $validated['nombre_comercial'] ? mb_strtoupper($validated['nombre_comercial']) : null,
                'tipo_cliente' => $validated['tipo_cliente'],
                'nrc' => $validated['nrc'] ?? null,
                'nit' => $validated['nit'] ?? null,
                'dui' => $validated['dui'] ?? null,
                'id_giro' => $validated['id_giro'] ?? null,
                'telefono' => $prospecto->whatsapp ?: $prospecto->telefono,
                'correo' => $prospecto->correo,
                'contacto_principal' => $prospecto->nombre,
                'direccion' => $validated['direccion'] ?? null,
                'departamento' => $validated['departamento'] ?? 'SAN SALVADOR',
                'ciudad' => $validated['ciudad'] ?? 'SAN SALVADOR',
                'pais' => 'El Salvador',
                'limite_credito' => $validated['limite_credito'] ?? 0.00,
                'dias_credito' => $validated['dias_credito'] ?? 0,
                'estado' => 'ACTIVO',
                'notas' => 'Convertido desde prospecto CRM #' . $prospecto->id . ' (Canal: ' . $prospecto->canal_adquisicion . ')',
            ]);

            // Actualizar prospecto enlazándolo con su nuevo ID de cliente
            $prospecto->update([
                'estado' => 'CONVERTIDO',
                'id_cliente_convertido' => $cliente->id_cliente,
            ]);

            // Enlazar automáticamente todos los cálculos previos del prospecto con el nuevo Cliente ERP
            CalculoCrmService::ensureTablesExist();
            CrmCalculo::where('id_prospecto', $prospecto->id)
                ->whereNull('id_cliente')
                ->update(['id_cliente' => $cliente->id_cliente]);

            // Promover también los mensajes de WhatsApp del prospecto al nuevo Cliente ERP
            WhatsappCrmService::vincularMensajesAClientePorConversion($prospecto, (int) $cliente->id_cliente);

            // Registrar la interacción de conversión en la bitácora
            CrmInteraccion::create([
                'tipo_entidad' => 'PROSPECTO',
                'id_entidad' => $prospecto->id,
                'id_usuario_cartera' => $prospecto->id_usuario_asignado ?? $validated['id_usuario_registro'],
                'id_usuario_registro' => $validated['id_usuario_registro'],
                'canal' => 'LLAMADA_SALIENTE',
                'asunto' => '¡Prospecto Convertido a Cliente ERP!',
                'detalle' => "El prospecto completó sus datos fiscales y fue convertido a Cliente formal en el ERP con código {$nuevoCodigo}. Ya puede emitirse cotización aprobada o despacho.",
                'fecha_interaccion' => now(),
                'requiere_seguimiento' => false,
            ]);

            DB::commit();

            return redirect()->route('prospectos.show', $prospecto->id)
                ->with('success', "¡Éxito! El prospecto fue promovido a Cliente formal con código [{$nuevoCodigo}].");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error al convertir el prospecto: ' . $e->getMessage());
        }
    }
}
