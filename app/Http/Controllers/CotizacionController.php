<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Erp\OrdenDespacho;
use App\Models\Erp\UsuarioErp;
use App\Models\Crm\CrmCotizacionSeguimiento;
use App\Models\Crm\CrmTareaSeguimiento;
use App\Models\Crm\CrmDemandaInsatisfecha;
use App\Models\Crm\CrmInteraccion;
use App\Services\SlaCalculatorService;
use App\Services\WhatsappCrmService;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CotizacionController extends Controller
{
    /**
     * Bandeja de cotizaciones OD-XXXXXX cruzadas con seguimiento CRM.
     */
    public function index(Request $request)
    {
        $query = OrdenDespacho::with(['cliente', 'vendedor', 'detalles.producto', 'seguimientoCrm', 'tareas']);

        // Búsqueda por número OD-, cliente o vendedor
        if ($request->filled('search')) {
            $search = trim($request->get('search'));
            $query->where(function ($q) use ($search) {
                $q->where('numero_orden', 'LIKE', "%{$search}%")
                  ->orWhereHas('cliente', function ($qc) use ($search) {
                      $qc->where('nombre', 'LIKE', "%{$search}%")
                         ->orWhere('codigo', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('vendedor', function ($qv) use ($search) {
                      $qv->where('nombre', 'LIKE', "%{$search}%")
                         ->orWhere('apellidos', 'LIKE', "%{$search}%")
                         ->orWhere('username', 'LIKE', "%{$search}%");
                  });
            });
        }

        // Filtro por Vendedor
        if ($request->filled('vendedor')) {
            $query->where('id_usuario', $request->get('vendedor'));
        }

        // Filtro por Estado CRM / ERP
        if ($request->filled('estado_crm')) {
            $estadoCrm = $request->get('estado_crm');
            if ($estadoCrm === 'ANULADA') {
                $query->whereRaw("UPPER(TRIM(COALESCE(estado, ''))) = 'ANULADA'");
            } elseif ($estadoCrm === 'PERDIDA') {
                $query->whereRaw("UPPER(TRIM(COALESCE(estado, ''))) != 'ANULADA'")
                      ->whereHas('seguimientoCrm', function ($q) {
                          $q->where('estado_crm', 'PERDIDA');
                      });
            } elseif ($estadoCrm === 'GANADA') {
                $query->whereRaw("UPPER(TRIM(COALESCE(estado, ''))) != 'ANULADA'")
                      ->where(function ($q) {
                          $q->whereRaw("UPPER(TRIM(COALESCE(estado, ''))) IN ('FINALIZADA', 'DESPACHADA', 'FACTURADA')")
                            ->orWhereHas('seguimientoCrm', function ($qs) {
                                $qs->where('estado_crm', 'GANADA');
                            });
                      });
            } elseif ($estadoCrm === 'EN_ESPERA') {
                $query->whereRaw("UPPER(TRIM(COALESCE(estado, ''))) IN ('COTIZACION', 'ESPERA', 'BORRADOR')")
                      ->where(function ($q2) {
                          $q2->whereDoesntHave('seguimientoCrm')
                             ->orWhereHas('seguimientoCrm', function ($qs) {
                                 $qs->where('estado_crm', 'EN_ESPERA');
                             });
                      });
            }
        }

        // Ordenar por últimas ingresadas (id_orden_despacho DESC, igual que en el ERP) para que las órdenes nuevas aparezcan siempre arriba
        $orden = $request->get('orden', 'recientes');
        if ($orden === 'fecha_desc') {
            $query->orderByDesc('fecha')->orderByDesc('id_orden_despacho');
        } elseif ($orden === 'antiguas') {
            $query->orderBy('id_orden_despacho', 'asc');
        } else {
            $query->orderByDesc('id_orden_despacho');
        }

        $perPage = in_array((int) $request->get('per_page', 15), [15, 25, 50, 100], true)
            ? (int) $request->get('per_page', 15)
            : 15;

        $cotizaciones = $query->paginate($perPage)->withQueryString();

        // Métricas de cotizaciones
        $stats = [
            'total' => OrdenDespacho::count(),
            'en_espera' => OrdenDespacho::whereRaw("UPPER(TRIM(COALESCE(estado, ''))) IN ('COTIZACION', 'ESPERA', 'BORRADOR')")
                ->where(function ($q) {
                    $q->whereDoesntHave('seguimientoCrm')
                      ->orWhereHas('seguimientoCrm', function ($qs) {
                          $qs->where('estado_crm', 'EN_ESPERA');
                      });
                })->count(),
            'ganadas' => OrdenDespacho::whereRaw("UPPER(TRIM(COALESCE(estado, ''))) != 'ANULADA'")
                ->where(function ($q) {
                    $q->whereRaw("UPPER(TRIM(COALESCE(estado, ''))) IN ('FINALIZADA', 'DESPACHADA', 'FACTURADA')")
                      ->orWhereHas('seguimientoCrm', function ($qs) {
                          $qs->where('estado_crm', 'GANADA');
                      });
                })->count(),
            'perdidas' => OrdenDespacho::whereRaw("UPPER(TRIM(COALESCE(estado, ''))) != 'ANULADA'")
                ->whereHas('seguimientoCrm', function ($qs) {
                    $qs->where('estado_crm', 'PERDIDA');
                })->count(),
            'anuladas' => OrdenDespacho::whereRaw("UPPER(TRIM(COALESCE(estado, ''))) = 'ANULADA'")->count(),
            'demandas_stock' => CrmDemandaInsatisfecha::count(),
        ];

        $vendedores = UsuarioErp::where('inactivo', 0)->orderBy('nombre')->get();

        return view('cotizaciones.index', compact('cotizaciones', 'stats', 'vendedores'));
    }

    /**
     * Vista 360° de la cotización OD-XXXXXX (artículos, precios, medidas, tareas y pérdida).
     */
    public function show($id)
    {
        $cotizacion = OrdenDespacho::with([
            'cliente',
            'vendedor',
            'detalles.producto',
            'seguimientoCrm',
            'tareas' => function ($q) {
                $q->orderBy('fecha_programada', 'desc');
            },
            'demandasInsatisfechas'
        ])->findOrFail($id);

        $vendedores = UsuarioErp::where('inactivo', 0)->orderBy('nombre')->get();
        $mensajesWhatsapp = $cotizacion->cliente
            ? WhatsappCrmService::obtenerMensajesDeCliente((int) $cotizacion->cliente->id_cliente, $cotizacion->cliente->telefono)
            : collect();

        return view('cotizaciones.show', compact('cotizacion', 'vendedores', 'mensajesWhatsapp'));
    }

    /**
     * Marcar cotización como NO CERRADA / PERDIDA con motivo obligatorio.
     */
    public function marcarPerdida(Request $request, $id)
    {
        $cotizacion = OrdenDespacho::findOrFail($id);

        $validated = $request->validate([
            'motivo_perdida' => 'required|in:PRECIO,TIEMPO_ENTREGA,COMPETENCIA,SIN_STOCK,SIN_RESPUESTA,OTRO',
            'detalle_motivo_perdida' => 'required|string',
            'competidor_nombre' => 'nullable|string|max:100',
            'permite_recontacto' => 'nullable|boolean',
            'fecha_recontacto' => 'nullable|date',
            // Registro automático de demanda insatisfecha si fue por falta de stock
            'registrar_demanda' => 'nullable|boolean',
            'descripcion_material' => 'nullable|string|max:255',
            'medida_solicitada' => 'nullable|string|max:100',
            'cantidad_solicitada' => 'nullable|numeric',
        ]);

        DB::beginTransaction();
        try {
            // Actualizar o crear el registro en crm_cotizacion_seguimiento
            CrmCotizacionSeguimiento::updateOrInsert(
                ['id_orden_despacho' => $cotizacion->id_orden_despacho],
                [
                    'estado_crm' => 'PERDIDA',
                    'motivo_perdida' => $validated['motivo_perdida'],
                    'detalle_motivo_perdida' => $validated['detalle_motivo_perdida'],
                    'competidor_nombre' => $validated['competidor_nombre'] ?? null,
                    'permite_recontacto' => $request->has('permite_recontacto'),
                    'fecha_recontacto' => $validated['fecha_recontacto'] ?? null,
                    'updated_at' => now(),
                ]
            );

            // Cerrar tareas pendientes asociadas marcándolas como PERDIDA
            CrmTareaSeguimiento::where('id_orden_despacho', $cotizacion->id_orden_despacho)
                ->where('estado', 'PENDIENTE')
                ->update([
                    'estado' => 'COMPLETADA',
                    'resultado' => 'PERDIDA',
                    'fecha_ejecutada' => now(),
                    'atendido_a_tiempo' => true,
                    'notas' => 'Cotización marcada como perdida: ' . $validated['detalle_motivo_perdida'],
                ]);

            // Si el motivo fue falta de stock o se solicitó registrar demanda insatisfecha
            if ($validated['motivo_perdida'] === 'SIN_STOCK' || $request->has('registrar_demanda')) {
                CrmDemandaInsatisfecha::create([
                    'id_orden_despacho' => $cotizacion->id_orden_despacho,
                    'id_cliente' => $cotizacion->id_cliente,
                    'id_usuario' => $cotizacion->id_usuario ?: 1,
                    'descripcion_material' => $validated['descripcion_material'] ?? 'Material de cotización ' . $cotizacion->numero_orden,
                    'medida_solicitada' => $validated['medida_solicitada'] ?? 'Según detalle de cotización',
                    'cantidad_solicitada' => $validated['cantidad_solicitada'] ?? 1,
                    'unidad_medida' => 'metros',
                    'motivo' => 'SIN_EXISTENCIA',
                    'estado_abastecimiento' => 'PENDIENTE_COMPRAS',
                    'fecha_registro' => now(),
                    'notas' => "Venta perdida registrada desde cotización {$cotizacion->numero_orden}. Detalle: " . $validated['detalle_motivo_perdida'],
                ]);
            }

            // Registrar interacción en la bitácora
            CrmInteraccion::create([
                'tipo_entidad' => 'CLIENTE',
                'id_entidad' => $cotizacion->id_cliente,
                'id_usuario_cartera' => $cotizacion->id_usuario ?: 1,
                'id_usuario_registro' => auth()->id() ?? ($cotizacion->id_usuario ?: 1),
                'canal' => 'LLAMADA_SALIENTE',
                'asunto' => "Cotización {$cotizacion->numero_orden} no cerrada / perdida",
                'detalle' => "Motivo: [{$validated['motivo_perdida']}]. " . $validated['detalle_motivo_perdida'],
                'fecha_interaccion' => now(),
                'requiere_seguimiento' => $request->has('permite_recontacto'),
            ]);

            DB::commit();

            return redirect()->route('cotizaciones.show', $cotizacion->id_orden_despacho)
                ->with('success', "Cotización {$cotizacion->numero_orden} registrada como PERDIDA con motivo obligatorio.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error al procesar la cotización: ' . $e->getMessage());
        }
    }

    /**
     * Marcar cotización como GANADA / APROBADA PARA DESPACHO.
     */
    public function marcarGanada(Request $request, $id)
    {
        $cotizacion = OrdenDespacho::findOrFail($id);

        DB::beginTransaction();
        try {
            // Actualizar estado en el ERP
            $cotizacion->update(['estado' => 'FINALIZADA']);

            // Actualizar en CRM
            CrmCotizacionSeguimiento::updateOrInsert(
                ['id_orden_despacho' => $cotizacion->id_orden_despacho],
                [
                    'estado_crm' => 'GANADA',
                    'motivo_perdida' => null,
                    'detalle_motivo_perdida' => null,
                    'updated_at' => now(),
                ]
            );

            // Cerrar tareas pendientes
            CrmTareaSeguimiento::where('id_orden_despacho', $cotizacion->id_orden_despacho)
                ->where('estado', 'PENDIENTE')
                ->update([
                    'estado' => 'COMPLETADA',
                    'resultado' => 'VENTA_CERRADA',
                    'fecha_ejecutada' => now(),
                    'atendido_a_tiempo' => true,
                    'notas' => 'Venta cerrada y aprobada para despacho.',
                ]);

            DB::commit();

            return redirect()->route('cotizaciones.show', $cotizacion->id_orden_despacho)
                ->with('success', "¡Excelente! La cotización {$cotizacion->numero_orden} fue marcada como GANADA / DESPACHO APROBADO.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error al actualizar cotización: ' . $e->getMessage());
        }
    }

    /**
     * Registrar seguimiento y recalcular SLA.
     */
    public function registrarSeguimiento(Request $request, $id)
    {
        $cotizacion = OrdenDespacho::findOrFail($id);

        $validated = $request->validate([
            'medio_contacto' => 'required|in:WHATSAPP,LLAMADA,CORREO,VISITA',
            'resultado' => 'required|in:INTERESADO,PIDE_DESCUENTO,NO_CONTESTO,REPROGRAMADO,VENTA_CERRADA,PERDIDA',
            'notas' => 'required|string',
            'id_usuario' => 'required|exists:usuarios,id_usuario',
            'reprogramar_dias' => 'nullable|integer|min:1|max:30',
        ]);

        DB::beginTransaction();
        try {
            $ahora = now();

            // Buscar si había una tarea pendiente para esta cotización y completarla con control de SLA
            $tarea = CrmTareaSeguimiento::where('id_orden_despacho', $cotizacion->id_orden_despacho)
                ->where('estado', 'PENDIENTE')
                ->first();

            if ($tarea) {
                $aTiempo = SlaCalculatorService::esAtendidoATiempo($tarea->fecha_programada, $ahora);
                $tarea->update([
                    'fecha_ejecutada' => $ahora,
                    'medio_contacto' => $validated['medio_contacto'],
                    'resultado' => $validated['resultado'],
                    'atendido_a_tiempo' => $aTiempo,
                    'estado' => 'COMPLETADA',
                    'notas' => $validated['notas'],
                ]);
            } else {
                // Si no había tarea previa, registrar el seguimiento como completado directo
                CrmTareaSeguimiento::create([
                    'id_orden_despacho' => $cotizacion->id_orden_despacho,
                    'id_cliente' => $cotizacion->id_cliente,
                    'id_usuario_asignado' => $cotizacion->id_usuario ?: $validated['id_usuario'],
                    'id_usuario_delegado' => $validated['id_usuario'],
                    'fecha_programada' => $ahora->toDateString(),
                    'fecha_ejecutada' => $ahora,
                    'medio_contacto' => $validated['medio_contacto'],
                    'resultado' => $validated['resultado'],
                    'atendido_a_tiempo' => true,
                    'estado' => 'COMPLETADA',
                    'notas' => $validated['notas'],
                ]);
            }

            // Si el resultado requiere reprogramación (sigue en espera o pidió descuento o no contestó)
            if (in_array($validated['resultado'], ['INTERESADO', 'PIDE_DESCUENTO', 'NO_CONTESTO', 'REPROGRAMADO'])) {
                $diasHabiles = $validated['reprogramar_dias'] ?? 3;
                $proximaFecha = SlaCalculatorService::calcularFechaSla($ahora, $diasHabiles);

                CrmTareaSeguimiento::create([
                    'id_orden_despacho' => $cotizacion->id_orden_despacho,
                    'id_cliente' => $cotizacion->id_cliente,
                    'id_usuario_asignado' => $cotizacion->id_usuario ?: $validated['id_usuario'],
                    'id_usuario_delegado' => $validated['id_usuario'],
                    'fecha_programada' => $proximaFecha->toDateString(),
                    'medio_contacto' => $validated['medio_contacto'],
                    'estado' => 'PENDIENTE',
                    'notas' => "Reprogramación de seguimiento. Último resultado: [{$validated['resultado']}]. {$validated['notas']}",
                ]);
            }

            // Registrar en la bitácora general de interacciones
            CrmInteraccion::create([
                'tipo_entidad' => 'CLIENTE',
                'id_entidad' => $cotizacion->id_cliente,
                'id_usuario_cartera' => $cotizacion->id_usuario ?: $validated['id_usuario'],
                'id_usuario_registro' => $validated['id_usuario'],
                'canal' => $validated['medio_contacto'] === 'WHATSAPP' ? 'WHATSAPP' : 'LLAMADA_SALIENTE',
                'asunto' => "Seguimiento a cotización {$cotizacion->numero_orden}",
                'detalle' => "Resultado: [{$validated['resultado']}]. " . $validated['notas'],
                'fecha_interaccion' => $ahora,
                'requiere_seguimiento' => in_array($validated['resultado'], ['INTERESADO', 'PIDE_DESCUENTO', 'NO_CONTESTO', 'REPROGRAMADO']),
            ]);

            DB::commit();

            return redirect()->route('cotizaciones.show', $cotizacion->id_orden_despacho)
                ->with('success', 'Seguimiento registrado con éxito en el sistema.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error al registrar seguimiento: ' . $e->getMessage());
        }
    }
}
