<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Crm\CrmTareaSeguimiento;
use App\Models\Crm\CrmInteraccion;
use App\Models\Erp\UsuarioErp;
use App\Services\SlaCalculatorService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TareaSeguimientoController extends Controller
{
    /**
     * Agenda de tareas de seguimiento y control de SLA.
     */
    public function index(Request $request)
    {
        $hoy = Carbon::today()->toDateString();

        $query = CrmTareaSeguimiento::with([
            'ordenDespacho.cliente',
            'prospecto',
            'cliente',
            'vendedorAsignado',
            'vendedorDelegado'
        ]);

        if ($request->filled('vendedor')) {
            $query->where('id_usuario_asignado', $request->get('vendedor'));
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->get('estado'));
        }

        // Segmentación por semáforo de tiempo
        $pestana = $request->get('tab', 'hoy');

        if ($pestana === 'vencidas') {
            $query->where('estado', 'PENDIENTE')->whereDate('fecha_programada', '<', $hoy);
        } elseif ($pestana === 'hoy') {
            $query->where('estado', 'PENDIENTE')->whereDate('fecha_programada', '=', $hoy);
        } elseif ($pestana === 'proximas') {
            $query->where('estado', 'PENDIENTE')->whereDate('fecha_programada', '>', $hoy);
        } elseif ($pestana === 'completadas') {
            $query->where('estado', 'COMPLETADA');
        }

        $tareas = $query->orderBy('fecha_programada', 'asc')->paginate(15)->withQueryString();

        // Conteo general para los contadores / badges
        $baseQuery = CrmTareaSeguimiento::query();
        if ($request->filled('vendedor')) {
            $baseQuery->where('id_usuario_asignado', $request->get('vendedor'));
        }

        $stats = [
            'vencidas' => (clone $baseQuery)->where('estado', 'PENDIENTE')->whereDate('fecha_programada', '<', $hoy)->count(),
            'hoy' => (clone $baseQuery)->where('estado', 'PENDIENTE')->whereDate('fecha_programada', '=', $hoy)->count(),
            'proximas' => (clone $baseQuery)->where('estado', 'PENDIENTE')->whereDate('fecha_programada', '>', $hoy)->count(),
            'completadas' => (clone $baseQuery)->where('estado', 'COMPLETADA')->count(),
            'a_tiempo' => (clone $baseQuery)->where('estado', 'COMPLETADA')->where('atendido_a_tiempo', true)->count(),
        ];

        // Porcentaje de cumplimiento de SLA
        $stats['sla_cumplimiento'] = $stats['completadas'] > 0
            ? round(($stats['a_tiempo'] / $stats['completadas']) * 100)
            : 100;

        $vendedores = UsuarioErp::where('inactivo', 0)->orderBy('nombre')->get();

        return view('tareas.index', compact('tareas', 'stats', 'vendedores', 'pestana', 'hoy'));
    }

    /**
     * Completar una tarea de seguimiento con registro de resultado y cálculo de SLA.
     */
    public function completar(Request $request, $id)
    {
        $tarea = CrmTareaSeguimiento::findOrFail($id);

        $validated = $request->validate([
            'medio_contacto' => 'required|in:WHATSAPP,LLAMADA,CORREO,VISITA',
            'resultado' => 'required|in:INTERESADO,PIDE_DESCUENTO,NO_CONTESTO,REPROGRAMADO,VENTA_CERRADA,PERDIDA',
            'notas' => 'required|string',
            'id_usuario_ejecuto' => 'required|exists:usuarios,id_usuario',
            'reprogramar_dias' => 'nullable|integer|min:1|max:30',
        ]);

        DB::beginTransaction();
        try {
            $ahora = now();
            $atendidoATiempo = SlaCalculatorService::esAtendidoATiempo($tarea->fecha_programada, $ahora);

            $tarea->update([
                'fecha_ejecutada' => $ahora,
                'medio_contacto' => $validated['medio_contacto'],
                'resultado' => $validated['resultado'],
                'atendido_a_tiempo' => $atendidoATiempo,
                'id_usuario_delegado' => $validated['id_usuario_ejecuto'],
                'estado' => 'COMPLETADA',
                'notas' => $validated['notas'],
            ]);

            // Si el cliente pide reprogramar o sigue interesado, crear siguiente tarea en N días hábiles
            if (in_array($validated['resultado'], ['INTERESADO', 'PIDE_DESCUENTO', 'NO_CONTESTO', 'REPROGRAMADO'])) {
                $diasHabiles = $validated['reprogramar_dias'] ?? 3;
                $proximaFecha = SlaCalculatorService::calcularFechaSla($ahora, $diasHabiles);

                CrmTareaSeguimiento::create([
                    'id_orden_despacho' => $tarea->id_orden_despacho,
                    'id_prospecto' => $tarea->id_prospecto,
                    'id_cliente' => $tarea->id_cliente,
                    'id_usuario_asignado' => $tarea->id_usuario_asignado,
                    'id_usuario_delegado' => $validated['id_usuario_ejecuto'],
                    'fecha_programada' => $proximaFecha->toDateString(),
                    'medio_contacto' => $validated['medio_contacto'],
                    'estado' => 'PENDIENTE',
                    'notas' => "Reprogramación derivada de tarea #{$tarea->id}. Último resultado: {$validated['resultado']}",
                ]);
            }

            // Registrar también en la bitácora de interacciones
            CrmInteraccion::create([
                'tipo_entidad' => $tarea->id_prospecto ? 'PROSPECTO' : 'CLIENTE',
                'id_entidad' => $tarea->id_prospecto ?: ($tarea->id_cliente ?: 1),
                'id_usuario_cartera' => $tarea->id_usuario_asignado,
                'id_usuario_registro' => $validated['id_usuario_ejecuto'],
                'canal' => $validated['medio_contacto'] === 'WHATSAPP' ? 'WHATSAPP' : ($validated['medio_contacto'] === 'VISITA' ? 'VISITA_CALLE' : 'LLAMADA_SALIENTE'),
                'asunto' => "Seguimiento ejecutado (" . ($atendidoATiempo ? 'A tiempo' : 'Fuera de tiempo') . ")",
                'detalle' => "Resultado: [{$validated['resultado']}]. {$validated['notas']}",
                'fecha_interaccion' => $ahora,
                'requiere_seguimiento' => in_array($validated['resultado'], ['INTERESADO', 'PIDE_DESCUENTO', 'NO_CONTESTO', 'REPROGRAMADO']),
            ]);

            DB::commit();

            return back()->with('success', 'Tarea de seguimiento completada con éxito. Cumplimiento de SLA registrado.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error al completar la tarea: ' . $e->getMessage());
        }
    }
}
