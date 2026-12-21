<?php

namespace App\Http\Controllers;

use App\Models\Crm\CrmCalculo;
use App\Models\Crm\CrmCotizacionSeguimiento;
use App\Models\Crm\CrmInteraccion;
use App\Models\Crm\CrmProspecto;
use App\Models\Crm\CrmTareaSeguimiento;
use App\Models\Erp\Familia;
use App\Models\Erp\OrdenDespacho;
use App\Services\CalculoCrmService;
use App\Services\SlaCalculatorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CalculadoraController extends Controller
{
    /**
     * Devuelve los productos activos de una calidad (familia) con su factor lb/m,
     * tolerancia y disponibilidad real en lotes (misma consulta que el cotizador del ERP).
     */
    public function productosPorFamilia($idFamilia)
    {
        try {
            $familia = Familia::findOrFail($idFamilia);
            $idEmpresa = $familia->id_empresa ?: (auth()->user()?->id_empresa ?: null);

            $lotesQuery = DB::table('lotes')
                ->select('id_producto', DB::raw('SUM(cantidad_total_metros) as metros_lotes'))
                ->where(function ($q) {
                    $q->where('eliminado', 0)->orWhereNull('eliminado');
                })
                ->where('cantidad_total_metros', '>', 0);

            if ($idEmpresa) {
                $lotesQuery->where('id_empresa', $idEmpresa);
            }
            $lotesActivos = $lotesQuery->groupBy('id_producto');

            $prodQuery = DB::table('productos as p')
                ->join('familias as f', 'p.id_familia', '=', 'f.id_familia')
                ->leftJoin('ubicaciones as u', 'p.id_ubicacion', '=', 'u.id_ubicacion')
                ->leftJoinSub($lotesActivos, 'la', function ($join) {
                    $join->on('p.id_producto', '=', 'la.id_producto');
                })
                ->where('p.id_familia', $idFamilia)
                ->where(function ($q) {
                    $q->where('p.eliminado', 0)->orWhereNull('p.eliminado');
                });

            if ($idEmpresa) {
                $prodQuery->where('p.id_empresa', $idEmpresa);
            }

            $productos = $prodQuery->select(
                'p.id_producto',
                'p.id_familia',
                'p.id_empresa',
                'p.codigo',
                'p.descripcion',
                'p.milimetros',
                'p.pulgadas',
                'p.tolerancia',
                'p.peso_lb_mts',
                'p.precio_venta_sin_iva',
                'p.stock_actual',
                'p.stock_metros',
                'f.nombre as familia_nombre',
                'u.nombre as nombre_ubicacion',
                DB::raw('COALESCE(la.metros_lotes, 0) as metros_disponibles')
            )
            ->get()
            ->sort(function ($a, $b) {
                $strA = trim(($a->milimetros ?: $a->descripcion) . ' ' . ($a->pulgadas ?? ''));
                $strB = trim(($b->milimetros ?: $b->descripcion) . ' ' . ($b->pulgadas ?? ''));
                return strnatcasecmp($strA, $strB);
            })
            ->values();

            return response()->json($productos);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Guarda un nuevo cálculo directamente desde la ficha de un prospecto existente.
     */
    public function storeParaProspecto(Request $request, $idProspecto)
    {
        $prospecto = CrmProspecto::findOrFail($idProspecto);

        $validated = $request->validate([
            'calculo_items' => 'required|string',
            'calculo_observaciones' => 'nullable|string|max:1000',
            'calculo_motivo_precio' => 'nullable|string|max:50',
            'crear_seguimiento_calculo' => 'nullable|boolean',
            'dias_seguimiento_calculo' => 'nullable|integer|min:1|max:30',
        ]);

        $items = json_decode($validated['calculo_items'], true);
        if (!is_array($items) || empty($items)) {
            return back()->with('error', 'Debe agregar al menos un material en la calculadora antes de guardar.');
        }

        DB::beginTransaction();
        try {
            $idUsuario = (int) (auth()->id() ?: ($prospecto->id_usuario_asignado ?: 1));
            $crearSeg = $request->boolean('crear_seguimiento_calculo', true);
            $diasSla = (int) ($validated['dias_seguimiento_calculo'] ?? 3);

            $calculo = CalculoCrmService::crearCalculoParaProspecto(
                $prospecto,
                $items,
                $idUsuario,
                $validated['calculo_observaciones'] ?? null,
                $validated['calculo_motivo_precio'] ?? null,
                $crearSeg,
                $diasSla,
                'WHATSAPP',
                $idUsuario
            );

            DB::commit();

            return redirect()->route('prospectos.show', $prospecto->id)
                ->with('success', "Cálculo [{$calculo->codigo}] guardado por $" . number_format((float) $calculo->total_con_iva, 2) . ' (IVA incl.)' . ($crearSeg ? ' con tarea de seguimiento SLA creada.' : '.'));
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'No se pudo guardar el cálculo: ' . $e->getMessage());
        }
    }

    /**
     * Crea o reprograma una tarea de seguimiento SLA a partir de un cálculo guardado.
     */
    public function programarSeguimiento(Request $request, $idCalculo)
    {
        CalculoCrmService::ensureTablesExist();
        $calculo = CrmCalculo::with('prospecto')->findOrFail($idCalculo);

        $validated = $request->validate([
            'medio_contacto' => 'required|in:WHATSAPP,LLAMADA,CORREO,VISITA',
            'dias_habiles' => 'required|integer|min:1|max:30',
            'notas' => 'nullable|string|max:500',
        ]);

        $idUsuario = (int) (auth()->id() ?: $calculo->id_usuario);
        $fechaSla = SlaCalculatorService::calcularFechaSla(now(), (int) $validated['dias_habiles']);

        DB::beginTransaction();
        try {
            CrmTareaSeguimiento::create([
                'id_prospecto' => $calculo->id_prospecto,
                'id_cliente' => $calculo->id_cliente ?: $calculo->prospecto?->id_cliente_convertido,
                'id_usuario_asignado' => $calculo->prospecto?->id_usuario_asignado ?: $calculo->id_usuario,
                'id_usuario_delegado' => $idUsuario,
                'fecha_programada' => $fechaSla->toDateString(),
                'medio_contacto' => $validated['medio_contacto'],
                'estado' => 'PENDIENTE',
                'notas' => ($validated['notas'] ? $validated['notas'] . ' — ' : '')
                    . "Seguimiento a cálculo [{$calculo->codigo}] ($" . number_format((float) $calculo->total_con_iva, 2) . ' IVA incl.).',
            ]);

            if ($calculo->estado === 'GUARDADO') {
                $calculo->update(['estado' => 'EN_SEGUIMIENTO']);
            }

            if ($calculo->prospecto && $calculo->prospecto->estado === 'NUEVO') {
                $calculo->prospecto->update(['estado' => 'EN_SEGUIMIENTO']);
            }

            DB::commit();

            return back()->with('success', "Seguimiento programado para el {$fechaSla->format('d/m/Y')} sobre el cálculo [{$calculo->codigo}].");
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Error al programar seguimiento: ' . $e->getMessage());
        }
    }

    /**
     * Consulta en tiempo real los lotes y piezas disponibles en el ERP para cada línea
     * guardada en crm_calculos_detalle antes de generar la cotización formal OD-XXXXXX.
     */
    public function disponibilidadParaCotizacion($idCalculo)
    {
        try {
            CalculoCrmService::ensureTablesExist();
            $calculo = CrmCalculo::with('detalles')->findOrFail($idCalculo);
            $idEmpresa = $calculo->id_empresa ?: (auth()->user()?->id_empresa ?: 1);

            $lineas = [];
            foreach ($calculo->detalles as $det) {
                $lotes = DB::table('lotes')
                    ->where('id_producto', $det->id_producto)
                    ->where('id_empresa', $idEmpresa)
                    ->where('eliminado', 0)
                    ->where('cantidad_total_metros', '>', 0)
                    ->orderBy('cantidad_total_metros', 'asc')
                    ->get();

                $lotesFormateados = [];
                $puedeCubrirAlgunLote = false;

                foreach ($lotes as $l) {
                    $piezas = DB::table('piezas')
                        ->where('id_lote', $l->id_lote)
                        ->where('id_empresa', $idEmpresa)
                        ->where('eliminado', 0)
                        ->where('cantidad_metros_actual', '>', 0.01)
                        ->orderBy('cantidad_metros_actual', 'asc')
                        ->orderBy('codigo', 'asc')
                        ->get(['id_pieza', 'codigo', 'cantidad_metros_actual']);

                    // Verificar si este lote tiene piezas capaces de cubrir los cortes o metros pedidos
                    $cortesRestantes = max(1, (int) $det->cantidad_cortes);
                    $medidaCorte = (float) $det->medida_unitaria;
                    $tolCorte = (float) $det->tolerancia_unitaria_mts;

                    if ($cortesRestantes > 1) {
                        foreach ($piezas as $pz) {
                            $disp = (float) $pz->cantidad_metros_actual;
                            while ($cortesRestantes > 0 && round($disp, 4) >= round($medidaCorte, 4)) {
                                $consumo = min($disp, $medidaCorte + $tolCorte);
                                $disp = round($disp - $consumo, 4);
                                $cortesRestantes--;
                            }
                        }
                        $loteCubre = ($cortesRestantes === 0);
                    } else {
                        $sumaPiezas = (float) $piezas->sum('cantidad_metros_actual');
                        $loteCubre = round($sumaPiezas, 4) >= round((float) $det->cantidad_metros, 4);
                    }

                    if ($loteCubre) {
                        $puedeCubrirAlgunLote = true;
                    }

                    $lotesFormateados[] = [
                        'id_lote' => $l->id_lote,
                        'codigo' => $l->codigo,
                        'metros_disponibles' => round((float) $l->cantidad_total_metros, 4),
                        'cubre_solicitud' => $loteCubre,
                        'piezas' => $piezas->map(fn ($pz) => [
                            'id_pieza' => $pz->id_pieza,
                            'codigo' => $pz->codigo,
                            'metros' => round((float) $pz->cantidad_metros_actual, 4),
                        ])->values(),
                    ];
                }

                $lineas[] = [
                    'id_detalle_calculo' => $det->id,
                    'id_familia' => $det->id_familia,
                    'nombre_familia' => $det->nombre_familia,
                    'id_producto' => $det->id_producto,
                    'descripcion_producto' => $det->descripcion_producto,
                    'medida_solicitada' => $det->medida_solicitada,
                    'cantidad_cortes' => (int) $det->cantidad_cortes,
                    'medida_unitaria' => (float) $det->medida_unitaria,
                    'cantidad_metros' => (float) $det->cantidad_metros,
                    'tolerancia_unitaria_mts' => (float) $det->tolerancia_unitaria_mts,
                    'peso_lb_mts' => (float) $det->peso_lb_mts,
                    'precio_venta_sin_iva' => (float) $det->precio_venta_sin_iva,
                    'subtotal' => (float) $det->subtotal,
                    'tiene_stock_suficiente' => $puedeCubrirAlgunLote,
                    'lotes' => $lotesFormateados,
                ];
            }

            return response()->json([
                'status' => 'success',
                'codigo_calculo' => $calculo->codigo,
                'subtotal_sin_iva' => (float) $calculo->subtotal_sin_iva,
                'iva' => (float) $calculo->iva,
                'total_con_iva' => (float) $calculo->total_con_iva,
                'lineas' => $lineas,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Genera la Cotización Formal OD-XXXXXX en `ordenes_despacho` (estado COTIZACION,
     * sin descontar inventario) leyendo los detalles guardados en `crm_calculos_detalle`.
     */
    public function generarCotizacionFormal(Request $request, $idCalculo)
    {
        CalculoCrmService::ensureTablesExist();
        $calculo = CrmCalculo::with(['detalles', 'prospecto'])->findOrFail($idCalculo);

        if ($calculo->id_orden_despacho) {
            return redirect()->route('cotizaciones.show', $calculo->id_orden_despacho)
                ->with('success', "Este cálculo ya tiene generada la cotización formal.");
        }

        $idCliente = $calculo->id_cliente ?: $calculo->prospecto?->id_cliente_convertido;
        if (!$idCliente) {
            return back()->with('error', 'Primero debe convertir el prospecto a Cliente ERP antes de generar la cotización formal OD.');
        }

        if ($calculo->detalles->isEmpty()) {
            return back()->with('error', 'El cálculo seleccionado no tiene materiales registrados.');
        }

        $asignaciones = $request->input('asignaciones', []);
        $observaciones = $request->input('observaciones', $calculo->observaciones);
        $idEmpresa = (int) ($calculo->id_empresa ?: (auth()->user()?->id_empresa ?: 1));
        $idVendedor = (int) ($calculo->prospecto?->id_usuario_asignado ?: ($calculo->id_usuario ?: (auth()->id() ?: 1)));

        DB::beginTransaction();
        try {
            $numeroOrden = CalculoCrmService::generarSiguienteNumeroOrdenErp();

            $orden = OrdenDespacho::create([
                'numero_orden' => $numeroOrden,
                'fecha' => now()->toDateString(),
                'id_cliente' => $idCliente,
                'id_usuario' => $idVendedor,
                'estado' => 'COTIZACION',
                'facturado' => 0,
                'observaciones' => $observaciones ?: "Generada desde cálculo CRM {$calculo->codigo}",
                'motivo_precio' => $calculo->motivo_precio,
                'id_empresa' => $idEmpresa,
            ]);

            // Control de metros ya asignados por id_pieza dentro de esta misma cotización
            $metrosUsadosPorPieza = [];

            foreach ($calculo->detalles as $det) {
                $asig = $asignaciones[$det->id] ?? [];
                $idLoteElegido = !empty($asig['id_lote']) ? (int) $asig['id_lote'] : null;
                $idPiezaElegida = !empty($asig['id_pieza']) ? (int) $asig['id_pieza'] : null;

                $productoErp = DB::table('productos')
                    ->where('id_producto', $det->id_producto)
                    ->first();

                $pesoPorMetro = (float) ($productoErp->peso_lb_mts ?? $det->peso_lb_mts);
                $tolMtsProducto = (float) ($productoErp->tolerancia ?? $det->tolerancia_unitaria_mts);
                $precioVenta = (float) $det->precio_venta_sin_iva;

                // Buscar piezas disponibles (de la pieza elegida, del lote elegido, o auto del mejor lote con stock)
                $piezasQuery = DB::table('piezas')
                    ->where('id_producto', $det->id_producto)
                    ->where('id_empresa', $idEmpresa)
                    ->where('eliminado', 0)
                    ->where('cantidad_metros_actual', '>', 0.01);

                if ($idPiezaElegida) {
                    $piezasQuery->where('id_pieza', $idPiezaElegida);
                } elseif ($idLoteElegido) {
                    $piezasQuery->where('id_lote', $idLoteElegido);
                }

                $piezasCandidatas = $piezasQuery
                    ->orderBy('cantidad_metros_actual', 'asc')
                    ->orderBy('codigo', 'asc')
                    ->get();

                $piezasDisponibles = [];
                foreach ($piezasCandidatas as $pz) {
                    $usado = (float) ($metrosUsadosPorPieza[$pz->id_pieza] ?? 0);
                    $disp = round((float) $pz->cantidad_metros_actual - $usado, 4);
                    if ($disp > 0.0001) {
                        $piezasDisponibles[] = (object) [
                            'id_pieza' => (int) $pz->id_pieza,
                            'id_lote' => (int) $pz->id_lote,
                            'codigo' => $pz->codigo,
                            'available' => $disp,
                        ];
                    }
                }

                if (empty($piezasDisponibles)) {
                    throw new \RuntimeException(
                        "No hay piezas con inventario disponible en el ERP para '{$det->nombre_familia} - {$det->descripcion_producto}'. "
                        . "Puede reportarlo en Demanda Sin Stock o seleccionar otro lote."
                    );
                }

                $cortes = max(1, (int) $det->cantidad_cortes);
                $medidaUnitaria = round((float) $det->medida_unitaria, 4);
                $extracciones = [];

                if ($cortes > 1) {
                    // Modo múltiples cortes (igual al cotizador del ERP: una fila por corte que luego cotizacion_imprimir agrupa)
                    $faltantes = $cortes;
                    foreach ($piezasDisponibles as $pObj) {
                        while ($faltantes > 0 && round($pObj->available, 4) >= $medidaUnitaria) {
                            $consumoReal = min($pObj->available, round($medidaUnitaria + $tolMtsProducto, 4));
                            $tolAplicada = max(0, round($consumoReal - $medidaUnitaria, 4));
                            $extracciones[] = [
                                'id_pieza' => $pObj->id_pieza,
                                'id_lote' => $pObj->id_lote,
                                'metros' => $medidaUnitaria,
                                'merma_mts' => $tolAplicada,
                            ];
                            $pObj->available = round($pObj->available - $consumoReal, 4);
                            $metrosUsadosPorPieza[$pObj->id_pieza] = round(($metrosUsadosPorPieza[$pObj->id_pieza] ?? 0) + $consumoReal, 4);
                            $faltantes--;
                        }
                        if ($faltantes === 0) {
                            break;
                        }
                    }

                    if ($faltantes > 0) {
                        throw new \RuntimeException(
                            "Stock insuficiente para '{$det->nombre_familia} - {$det->descripcion_producto}': "
                            . "se requieren {$cortes} cortes de {$medidaUnitaria}m, pero solo alcanzan " . ($cortes - $faltantes) . " corte(s) en el lote seleccionado."
                        );
                    }
                } else {
                    // Modo alcanzar total de metros (1 corte o tramo)
                    $metrosFaltantes = round((float) $det->cantidad_metros, 4);
                    foreach ($piezasDisponibles as $pObj) {
                        if ($metrosFaltantes <= 0) {
                            break;
                        }
                        $despachar = round(min($metrosFaltantes, $pObj->available), 4);
                        $consumoReal = min($pObj->available, round($despachar + $tolMtsProducto, 4));
                        $tolAplicada = max(0, round($consumoReal - $despachar, 4));

                        $extracciones[] = [
                            'id_pieza' => $pObj->id_pieza,
                            'id_lote' => $pObj->id_lote,
                            'metros' => $despachar,
                            'merma_mts' => $tolAplicada,
                        ];

                        $pObj->available = round($pObj->available - $consumoReal, 4);
                        $metrosUsadosPorPieza[$pObj->id_pieza] = round(($metrosUsadosPorPieza[$pObj->id_pieza] ?? 0) + $consumoReal, 4);
                        $metrosFaltantes = round($metrosFaltantes - $despachar, 4);
                    }

                    if ($metrosFaltantes > 0.01) {
                        throw new \RuntimeException(
                            "Metros insuficientes en inventario para '{$det->nombre_familia} - {$det->descripcion_producto}': "
                            . "faltan " . number_format($metrosFaltantes, 4) . " m por cubrir."
                        );
                    }
                }

                // Insertar filas en ordenes_despacho_detalle con los campos exactos del ERP
                foreach ($extracciones as $ext) {
                    $pesoNeto = round($ext['metros'] * $pesoPorMetro, 4);
                    $mermaLbs = round($ext['merma_mts'] * $pesoPorMetro, 4);

                    DB::table('ordenes_despacho_detalle')->insert([
                        'id_orden_despacho' => $orden->id_orden_despacho,
                        'id_familia' => $det->id_familia,
                        'id_producto' => $det->id_producto,
                        'id_lote' => $ext['id_lote'],
                        'id_pieza' => $ext['id_pieza'],
                        'medida_solicitada' => $det->medida_solicitada,
                        'cantidad_metros' => $ext['metros'],
                        'cantidad_libras' => $pesoNeto,
                        'merma_metros' => $ext['merma_mts'],
                        'merma_libras' => $mermaLbs,
                        'precio_venta_sin_iva' => $precioVenta,
                        'id_empresa' => $idEmpresa,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            // Registrar seguimiento CRM de la nueva cotización OD-XXXXXX
            CrmCotizacionSeguimiento::updateOrInsert(
                ['id_orden_despacho' => $orden->id_orden_despacho],
                [
                    'estado_crm' => 'EN_ESPERA',
                    'permite_recontacto' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            // Crear tarea automática de seguimiento SLA para la cotización formal
            $fechaSla = SlaCalculatorService::calcularFechaSla(now(), 3);
            CrmTareaSeguimiento::create([
                'id_orden_despacho' => $orden->id_orden_despacho,
                'id_prospecto' => $calculo->id_prospecto,
                'id_cliente' => $idCliente,
                'id_usuario_asignado' => $idVendedor,
                'id_usuario_delegado' => auth()->id() ?: $idVendedor,
                'fecha_programada' => $fechaSla->toDateString(),
                'medio_contacto' => 'WHATSAPP',
                'estado' => 'PENDIENTE',
                'notas' => "Seguimiento a Cotización Formal {$numeroOrden} (originada del cálculo {$calculo->codigo}).",
            ]);

            // Bitácora de interacciones (en cliente y en prospecto si aplica)
            CrmInteraccion::create([
                'tipo_entidad' => $calculo->id_prospecto ? 'PROSPECTO' : 'CLIENTE',
                'id_entidad' => $calculo->id_prospecto ?: $idCliente,
                'id_usuario_cartera' => $idVendedor,
                'id_usuario_registro' => auth()->id() ?: $idVendedor,
                'canal' => 'WHATSAPP',
                'asunto' => "Cotización Formal {$numeroOrden} generada desde [{$calculo->codigo}]",
                'detalle' => "Se leyeron los materiales guardados del cálculo {$calculo->codigo} y se emitió la Cotización Formal {$numeroOrden} en estado COTIZACION (sin descontar inventario).",
                'fecha_interaccion' => now(),
                'requiere_seguimiento' => true,
            ]);

            // Marcar el cálculo CRM como convertido a OD formal
            $calculo->update([
                'id_cliente' => $idCliente,
                'estado' => 'CONVERTIDO_OD',
                'id_orden_despacho' => $orden->id_orden_despacho,
            ]);

            DB::commit();

            return redirect()->route('cotizaciones.show', $orden->id_orden_despacho)
                ->with('success', "¡Cotización Formal {$numeroOrden} generada exitosamente a partir del cálculo [{$calculo->codigo}]!");
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'No se pudo generar la cotización formal: ' . $e->getMessage());
        }
    }
}
