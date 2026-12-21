<?php

namespace App\Services;

use App\Models\Crm\CrmCalculo;
use App\Models\Crm\CrmCalculoDetalle;
use App\Models\Crm\CrmInteraccion;
use App\Models\Crm\CrmProspecto;
use App\Models\Crm\CrmTareaSeguimiento;
use App\Models\Erp\Familia;
use App\Models\Erp\Producto;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CalculoCrmService
{
    /**
     * Garantiza que las tablas crm_calculos y crm_calculos_detalle existan en la BD
     * incluso si aún no se ha corrido `php artisan migrate` manualmente.
     */
    public static function ensureTablesExist(): void
    {
        try {
            if (!Schema::hasTable('crm_calculos')) {
                Schema::create('crm_calculos', function (Blueprint $table) {
                    $table->id();
                    $table->string('codigo', 30)->unique();
                    $table->foreignId('id_prospecto')->nullable()->constrained('crm_prospectos')->nullOnDelete();
                    $table->integer('id_cliente')->nullable()->index();
                    $table->integer('id_usuario')->index();
                    $table->integer('id_empresa')->default(1)->index();
                    $table->decimal('total_metros', 12, 4)->default(0);
                    $table->decimal('total_libras', 12, 4)->default(0);
                    $table->decimal('subtotal_sin_iva', 12, 2)->default(0);
                    $table->decimal('iva', 12, 2)->default(0);
                    $table->decimal('total_con_iva', 12, 2)->default(0);
                    $table->string('estado', 30)->default('GUARDADO');
                    $table->integer('id_orden_despacho')->nullable()->index();
                    $table->string('motivo_precio', 50)->nullable();
                    $table->text('observaciones')->nullable();
                    $table->timestamps();
                });
            }

            if (!Schema::hasTable('crm_calculos_detalle')) {
                Schema::create('crm_calculos_detalle', function (Blueprint $table) {
                    $table->id();
                    $table->foreignId('id_calculo')->constrained('crm_calculos')->cascadeOnDelete();
                    $table->integer('id_familia')->index();
                    $table->string('nombre_familia', 150);
                    $table->integer('id_producto')->index();
                    $table->string('descripcion_producto', 255);
                    $table->string('medida_solicitada', 200)->nullable();
                    $table->unsignedInteger('cantidad_cortes')->default(1);
                    $table->decimal('medida_unitaria', 12, 4)->default(0);
                    $table->string('unidad_entrada', 10)->default('mts');
                    $table->decimal('valor_entrada', 12, 4)->nullable();
                    $table->decimal('cantidad_metros', 12, 4)->default(0);
                    $table->decimal('peso_lb_mts', 12, 4)->default(0);
                    $table->decimal('tolerancia_unitaria_mts', 12, 4)->default(0);
                    $table->decimal('merma_metros', 12, 4)->default(0);
                    $table->decimal('cantidad_libras', 12, 4)->default(0);
                    $table->decimal('merma_libras', 12, 4)->default(0);
                    $table->string('tipo_precio', 20)->default('lista');
                    $table->decimal('precio_venta_sin_iva', 12, 4)->default(0);
                    $table->decimal('precio_unitario_corte', 12, 2)->default(0);
                    $table->decimal('subtotal', 12, 2)->default(0);
                    $table->boolean('tenia_stock')->default(true);
                    $table->timestamps();
                });
            }
        } catch (\Throwable $e) {
            // Si la conexión MySQL no está disponible aún, fallará más adelante de forma controlada
        }
    }

    /**
     * Obtiene todas las calidades (familias) activas del ERP para el buscador del CRM.
     */
    public static function obtenerFamiliasActivas()
    {
        try {
            return DB::table('familias as f')
                ->leftJoin('empresas as e', 'f.id_empresa', '=', 'e.id_empresa')
                ->where(function ($q) {
                    $q->where('f.inactivo', 0)->orWhereNull('f.inactivo');
                })
                ->select(
                    'f.id_familia',
                    'f.id_empresa',
                    'f.codigo',
                    'f.nombre',
                    'f.descripcion',
                    'f.detalle_color',
                    'f.ubicacion',
                    'f.precio_lista',
                    'f.precio_especial',
                    'f.precio_autorizado',
                    'e.nombre as empresa_nombre'
                )
                ->orderBy('f.id_empresa', 'asc')
                ->orderBy('f.nombre', 'asc')
                ->get();
        } catch (\Throwable $e) {
            return Familia::where(function ($q) {
                $q->where('inactivo', 0)->orWhereNull('inactivo');
            })->orderBy('nombre')->get();
        }
    }

    /**
     * Genera el siguiente correlativo CALC-XXXXXX.
     */
    public static function generarSiguienteCodigoCalculo(): string
    {
        $maxId = (int) (DB::table('crm_calculos')->max('id') ?? 0);
        $siguiente = $maxId + 1;
        $codigo = 'CALC-' . str_pad((string) $siguiente, 6, '0', STR_PAD_LEFT);

        while (DB::table('crm_calculos')->where('codigo', $codigo)->exists()) {
            $siguiente++;
            $codigo = 'CALC-' . str_pad((string) $siguiente, 6, '0', STR_PAD_LEFT);
        }

        return $codigo;
    }

    /**
     * Genera el siguiente correlativo OD-XXXXXX libre en ordenes_despacho (misma lógica del ERP).
     */
    public static function generarSiguienteNumeroOrdenErp(): string
    {
        $maxId = (int) (DB::table('ordenes_despacho')->max('id_orden_despacho') ?? 0);
        $maxNum = (int) (DB::table('ordenes_despacho')
            ->where('numero_orden', 'LIKE', 'OD-%')
            ->select(DB::raw("MAX(CAST(SUBSTRING(numero_orden, 4) AS UNSIGNED)) as max_num"))
            ->value('max_num') ?? 0);

        $siguiente = max($maxId, $maxNum) + 1;
        $numero = 'OD-' . str_pad((string) $siguiente, 6, '0', STR_PAD_LEFT);

        while (DB::table('ordenes_despacho')->where('numero_orden', $numero)->exists()) {
            $siguiente++;
            $numero = 'OD-' . str_pad((string) $siguiente, 6, '0', STR_PAD_LEFT);
        }

        return $numero;
    }

    /**
     * Procesa y guarda un cálculo CRM recalculando con las reglas exactas del cotizador del ERP:
     * - Precio por libra desde `familias` (precio_lista o precio_especial si precio_autorizado === 'S')
     * - Peso lb/m y tolerancia en metros desde `productos`
     * - Subtotal línea = round((medida_unitaria + tolerancia_unitaria) * peso_lb_mts * precio_lb * cantidad_cortes, 2)
     */
    public static function crearCalculoParaProspecto(
        CrmProspecto $prospecto,
        array $itemsRaw,
        int $idUsuario,
        ?string $observaciones = null,
        ?string $motivoPrecio = null,
        bool $crearSeguimiento = true,
        int $diasHabilesSla = 3,
        string $canalInteraccion = 'WHATSAPP',
        ?int $idDigitador = null
    ): CrmCalculo {
        self::ensureTablesExist();

        if (empty($itemsRaw)) {
            throw new \InvalidArgumentException('Debe agregar al menos un material a la calculadora.');
        }

        $lineasPreparadas = [];
        $totalMetros = 0.0;
        $totalLibras = 0.0;
        $totalSubtotal = 0.0;
        $usaPrecioEspecial = false;
        $idEmpresaDetectada = auth()->user()?->id_empresa ?: 1;

        foreach ($itemsRaw as $idx => $item) {
            $idFamilia = (int) ($item['id_familia'] ?? 0);
            $idProducto = (int) ($item['id_producto'] ?? 0);
            $cantidadCortes = max(1, (int) ($item['cantidad_cortes'] ?? 1));
            $medidaUnitaria = round((float) ($item['medida_unitaria'] ?? 0), 4);

            if ($idFamilia <= 0 || $idProducto <= 0 || $medidaUnitaria <= 0) {
                throw new \InvalidArgumentException('La línea #' . ($idx + 1) . ' tiene datos incompletos de calidad, producto o medida.');
            }

            $familia = Familia::find($idFamilia);
            $producto = Producto::find($idProducto);

            if (!$familia || !$producto) {
                throw new \InvalidArgumentException('El material seleccionado en la línea #' . ($idx + 1) . ' no existe en el catálogo del ERP.');
            }

            if (!empty($familia->id_empresa)) {
                $idEmpresaDetectada = (int) $familia->id_empresa;
            }

            // Regla exacta del ERP para Precio de Lista vs Precio Especial autorizado
            $tipoPrecioSolicitado = ($item['tipo_precio'] ?? 'lista') === 'especial' ? 'especial' : 'lista';
            $tipoPrecioAplicado = 'lista';
            $precioPorLibra = (float) ($familia->precio_lista ?? 0);

            if (
                $tipoPrecioSolicitado === 'especial'
                && (float) ($familia->precio_especial ?? 0) > 0
                && strtoupper(trim((string) ($familia->precio_autorizado ?? 'N'))) === 'S'
            ) {
                $precioPorLibra = (float) $familia->precio_especial;
                $tipoPrecioAplicado = 'especial';
                $usaPrecioEspecial = true;
            }

            if ($precioPorLibra <= 0) {
                throw new \InvalidArgumentException("La calidad '{$familia->nombre}' no tiene precio configurado en el ERP.");
            }

            $pesoPorMetro = round((float) ($producto->peso_lb_mts ?? 0), 4);
            $toleranciaUnitaria = round((float) ($producto->tolerancia ?? 0), 4);

            $cantidadMetrosLinea = round($medidaUnitaria * $cantidadCortes, 4);
            $mermaMetrosLinea = round($toleranciaUnitaria * $cantidadCortes, 4);
            $cantidadLibrasNetas = round($cantidadMetrosLinea * $pesoPorMetro, 4);
            $mermaLibrasLinea = round($mermaMetrosLinea * $pesoPorMetro, 4);

            // Fórmula idéntica a cotizacion_imprimir.blade.php del ERP:
            // librasPorCorte = pesoPorMetro * (largoPedido + mermaPorCorte)
            // subtotalFila = round(librasPorCorte * precioPorLibra * cantidadCortes, 2)
            $largoConMerma = $medidaUnitaria + $toleranciaUnitaria;
            if ($pesoPorMetro > 0) {
                $librasPorCorte = $pesoPorMetro * $largoConMerma;
                $precioUnitarioCorte = round($librasPorCorte * $precioPorLibra, 2);
                $subtotalFila = round($librasPorCorte * $precioPorLibra * $cantidadCortes, 2);
            } else {
                $unidadesBase = $largoConMerma > 0 ? $largoConMerma : 1;
                $precioUnitarioCorte = round($unidadesBase * $precioPorLibra, 2);
                $subtotalFila = round($unidadesBase * $precioPorLibra * $cantidadCortes, 2);
            }

            // Construir etiqueta descriptiva del producto igual al cotizador ERP
            $partesDesc = [];
            if (!empty($producto->milimetros) && (string) $producto->milimetros !== '0') {
                $strMm = trim((string) $producto->milimetros);
                $partesDesc[] = preg_match('/mm/i', $strMm) ? $strMm : ($strMm . ' mm');
            }
            if (!empty($producto->pulgadas) && (string) $producto->pulgadas !== '-') {
                $strPlg = trim((string) $producto->pulgadas);
                $partesDesc[] = preg_match('/plg|pulg/i', $strPlg) ? $strPlg : ($strPlg . ' plg');
            }
            $descripcionProducto = !empty($partesDesc)
                ? (($producto->descripcion ? $producto->descripcion . ' (' . implode(' / ', $partesDesc) . ')' : implode(' | ', $partesDesc)))
                : ($producto->descripcion ?: ($producto->codigo ?: 'Producto #' . $producto->id_producto));

            $teniaStock = (bool) ($item['tenia_stock'] ?? ((float) ($producto->stock_metros ?? 0) > 0));

            $lineasPreparadas[] = [
                'id_familia' => $familia->id_familia,
                'nombre_familia' => $familia->nombre,
                'id_producto' => $producto->id_producto,
                'descripcion_producto' => mb_substr($descripcionProducto, 0, 255),
                'medida_solicitada' => !empty($item['medida_solicitada']) ? mb_substr(trim((string) $item['medida_solicitada']), 0, 200) : null,
                'cantidad_cortes' => $cantidadCortes,
                'medida_unitaria' => $medidaUnitaria,
                'unidad_entrada' => in_array($item['unidad_entrada'] ?? 'mts', ['mts', 'plg', 'ft', 'cm', 'mm'], true) ? $item['unidad_entrada'] : 'mts',
                'valor_entrada' => isset($item['valor_entrada']) ? (float) $item['valor_entrada'] : $medidaUnitaria,
                'cantidad_metros' => $cantidadMetrosLinea,
                'peso_lb_mts' => $pesoPorMetro,
                'tolerancia_unitaria_mts' => $toleranciaUnitaria,
                'merma_metros' => $mermaMetrosLinea,
                'cantidad_libras' => $cantidadLibrasNetas,
                'merma_libras' => $mermaLibrasLinea,
                'tipo_precio' => $tipoPrecioAplicado,
                'precio_venta_sin_iva' => $precioPorLibra,
                'precio_unitario_corte' => $precioUnitarioCorte,
                'subtotal' => $subtotalFila,
                'tenia_stock' => $teniaStock,
            ];

            $totalMetros += $cantidadMetrosLinea;
            $totalLibras += ($cantidadLibrasNetas + $mermaLibrasLinea);
            $totalSubtotal += $subtotalFila;
        }

        $subtotalSinIva = round($totalSubtotal, 2);
        $iva = round($subtotalSinIva * 0.13, 2);
        $totalConIva = round($subtotalSinIva + $iva, 2);

        $calculo = CrmCalculo::create([
            'codigo' => self::generarSiguienteCodigoCalculo(),
            'id_prospecto' => $prospecto->id,
            'id_cliente' => $prospecto->id_cliente_convertido ?: null,
            'id_usuario' => $idUsuario,
            'id_empresa' => $idEmpresaDetectada,
            'total_metros' => round($totalMetros, 4),
            'total_libras' => round($totalLibras, 4),
            'subtotal_sin_iva' => $subtotalSinIva,
            'iva' => $iva,
            'total_con_iva' => $totalConIva,
            'estado' => $crearSeguimiento ? 'EN_SEGUIMIENTO' : 'GUARDADO',
            'motivo_precio' => $usaPrecioEspecial ? ($motivoPrecio ?: '1') : null,
            'observaciones' => $observaciones,
        ]);

        $resumenLineas = [];
        foreach ($lineasPreparadas as $linea) {
            $linea['id_calculo'] = $calculo->id;
            CrmCalculoDetalle::create($linea);

            $etiquetaCortes = $linea['cantidad_cortes'] > 1
                ? "{$linea['cantidad_cortes']} cortes de " . number_format($linea['medida_unitaria'], 4) . 'm'
                : '1 corte de ' . number_format($linea['medida_unitaria'], 4) . 'm';

            $resumenLineas[] = "• {$linea['nombre_familia']} - {$linea['descripcion_producto']}"
                . ($linea['medida_solicitada'] ? " [{$linea['medida_solicitada']}]" : '')
                . ": {$etiquetaCortes} (+" . number_format($linea['tolerancia_unitaria_mts'], 4) . "m tol.) = $"
                . number_format($linea['subtotal'], 2) . ' S/IVA';
        }

        // Actualizar estado del prospecto si aún no es cliente convertido
        if ($prospecto->estado !== 'CONVERTIDO') {
            $prospecto->update(['estado' => 'COTIZADO']);
        }

        // Registrar interacción automática en bitácora para sumar a la meta diaria
        $detalleBitacora = "Cálculo rápido [{$calculo->codigo}] registrado en calculadora CRM:\n"
            . implode("\n", $resumenLineas)
            . "\nSubtotal S/IVA: $" . number_format($subtotalSinIva, 2)
            . " | IVA (13%): $" . number_format($iva, 2)
            . " | Total Cotizado: $" . number_format($totalConIva, 2)
            . ($observaciones ? "\nNotas: {$observaciones}" : '');

        CrmInteraccion::create([
            'tipo_entidad' => 'PROSPECTO',
            'id_entidad' => $prospecto->id,
            'id_usuario_cartera' => $prospecto->id_usuario_asignado ?: $idUsuario,
            'id_usuario_registro' => $idDigitador ?: $idUsuario,
            'canal' => $canalInteraccion,
            'asunto' => "Pre-cotización en Calculadora [{$calculo->codigo}] - Total $" . number_format($totalConIva, 2),
            'detalle' => $detalleBitacora,
            'fecha_interaccion' => now(),
            'requiere_seguimiento' => $crearSeguimiento,
        ]);

        // Crear tarea de seguimiento SLA si aplica
        if ($crearSeguimiento) {
            $fechaProgramada = SlaCalculatorService::calcularFechaSla(now(), max(1, $diasHabilesSla));
            CrmTareaSeguimiento::create([
                'id_prospecto' => $prospecto->id,
                'id_cliente' => $prospecto->id_cliente_convertido ?: null,
                'id_usuario_asignado' => $prospecto->id_usuario_asignado ?: $idUsuario,
                'id_usuario_delegado' => $idDigitador ?: $idUsuario,
                'fecha_programada' => $fechaProgramada->toDateString(),
                'medio_contacto' => in_array($canalInteraccion, ['WHATSAPP', 'CORREO'], true) ? $canalInteraccion : 'LLAMADA',
                'estado' => 'PENDIENTE',
                'notas' => "Dar seguimiento a cálculo [{$calculo->codigo}] por $" . number_format($totalConIva, 2) . " IVA incl. Verificar cierre y conversión a cliente/cotización formal.",
            ]);
        }

        return $calculo->load('detalles');
    }
}
