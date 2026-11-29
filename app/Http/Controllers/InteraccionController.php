<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Crm\CrmInteraccion;
use App\Models\Crm\CrmProspecto;
use App\Models\Crm\CrmTareaSeguimiento;
use App\Models\Erp\Cliente;
use App\Models\Erp\UsuarioErp;
use App\Services\SlaCalculatorService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class InteraccionController extends Controller
{
    /**
     * Bitácora general de interacciones y control de actividad diaria (30-50 contactos/día).
     */
    public function index(Request $request)
    {
        $fechaFiltro = $request->get('fecha', Carbon::today()->toDateString());

        $query = CrmInteraccion::with(['vendedorCartera', 'usuarioRegistro']);

        if ($request->filled('fecha')) {
            $query->whereDate('fecha_interaccion', $fechaFiltro);
        }

        if ($request->filled('canal')) {
            $query->where('canal', $request->get('canal'));
        }

        if ($request->filled('vendedor_cartera')) {
            $query->where('id_usuario_cartera', $request->get('vendedor_cartera'));
        }

        if ($request->filled('usuario_registro')) {
            $query->where('id_usuario_registro', $request->get('usuario_registro'));
        }

        $interacciones = $query->orderBy('fecha_interaccion', 'desc')->paginate(20)->withQueryString();

        // Mapear entidades (cargar nombres de prospectos o clientes)
        $prospectosIds = $interacciones->where('tipo_entidad', 'PROSPECTO')->pluck('id_entidad')->unique();
        $clientesIds = $interacciones->where('tipo_entidad', 'CLIENTE')->pluck('id_entidad')->unique();

        $prospectosMap = CrmProspecto::whereIn('id', $prospectosIds)->pluck('nombre', 'id');
        $clientesMap = Cliente::whereIn('id_cliente', $clientesIds)->pluck('nombre', 'id_cliente');

        // Métricas de actividad para el día seleccionado
        $vendedores = UsuarioErp::where('inactivo', 0)->orderBy('nombre')->get();

        $actividadVendedores = [];
        foreach ($vendedores as $v) {
            $conteoDia = CrmInteraccion::where('id_usuario_cartera', $v->id_usuario)
                ->whereDate('fecha_interaccion', $fechaFiltro)
                ->count();

            $meta = 30; // Meta base diaria
            $porcentaje = min(100, round(($conteoDia / $meta) * 100));

            $actividadVendedores[] = [
                'id_usuario' => $v->id_usuario,
                'nombre' => $v->nombre_completo ?: $v->username,
                'contactos_hoy' => $conteoDia,
                'meta' => $meta,
                'porcentaje' => $porcentaje,
            ];
        }

        $totalContactosDia = CrmInteraccion::whereDate('fecha_interaccion', $fechaFiltro)->count();

        return view('interacciones.index', compact(
            'interacciones',
            'prospectosMap',
            'clientesMap',
            'vendedores',
            'actividadVendedores',
            'totalContactosDia',
            'fechaFiltro'
        ));
    }

    /**
     * Formulario rápido para registrar interacción independiente.
     */
    public function create()
    {
        $vendedores = UsuarioErp::where('inactivo', 0)->orderBy('nombre')->get();
        $prospectos = CrmProspecto::orderBy('nombre')->get();
        $clientes = Cliente::orderBy('nombre')->take(100)->get();

        return view('interacciones.create', compact('vendedores', 'prospectos', 'clientes'));
    }

    /**
     * Almacenar interacción en la bitácora (desde prospecto, cliente o registro express).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'tipo_entidad' => 'required|in:PROSPECTO,CLIENTE',
            'id_entidad' => 'required|integer',
            'id_usuario_cartera' => 'required|exists:usuarios,id_usuario',
            'id_usuario_registro' => 'required|exists:usuarios,id_usuario',
            'canal' => 'required|string|in:LLAMADA_ENTRANTE,LLAMADA_SALIENTE,WHATSAPP,VISITA_CALLE,CORREO',
            'asunto' => 'required|string|max:150',
            'detalle' => 'required|string',
            'fecha_interaccion' => 'nullable|date',
            'requiere_seguimiento' => 'nullable|boolean',
            'dias_habiles_seguimiento' => 'nullable|integer|min:1|max:30',
        ]);

        DB::beginTransaction();
        try {
            $fechaInteraccion = $validated['fecha_interaccion'] ? Carbon::parse($validated['fecha_interaccion']) : now();

            $interaccion = CrmInteraccion::create([
                'tipo_entidad' => $validated['tipo_entidad'],
                'id_entidad' => $validated['id_entidad'],
                'id_usuario_cartera' => $validated['id_usuario_cartera'],
                'id_usuario_registro' => $validated['id_usuario_registro'],
                'canal' => $validated['canal'],
                'asunto' => $validated['asunto'],
                'detalle' => $validated['detalle'],
                'fecha_interaccion' => $fechaInteraccion,
                'requiere_seguimiento' => $request->has('requiere_seguimiento'),
            ]);

            // Si se marcó que requiere seguimiento, crear automáticamente la tarea con cálculo de días hábiles reales
            if ($request->has('requiere_seguimiento')) {
                $diasHabiles = $validated['dias_habiles_seguimiento'] ?? 3;
                $fechaProgramada = SlaCalculatorService::calcularFechaSla($fechaInteraccion, $diasHabiles);

                CrmTareaSeguimiento::create([
                    'id_prospecto' => $validated['tipo_entidad'] === 'PROSPECTO' ? $validated['id_entidad'] : null,
                    'id_cliente' => $validated['tipo_entidad'] === 'CLIENTE' ? $validated['id_entidad'] : null,
                    'id_usuario_asignado' => $validated['id_usuario_cartera'],
                    'id_usuario_delegado' => $validated['id_usuario_registro'],
                    'fecha_programada' => $fechaProgramada->toDateString(),
                    'medio_contacto' => $validated['canal'] === 'VISITA_CALLE' ? 'VISITA' : ($validated['canal'] === 'WHATSAPP' ? 'WHATSAPP' : 'LLAMADA'),
                    'estado' => 'PENDIENTE',
                    'notas' => "Seguimiento programado derivado de interacción: " . $validated['asunto'],
                ]);
            }

            // Si es un prospecto nuevo y se registró interacción, pasarlo a EN_SEGUIMIENTO
            if ($validated['tipo_entidad'] === 'PROSPECTO') {
                $prospecto = CrmProspecto::find($validated['id_entidad']);
                if ($prospecto && $prospecto->estado === 'NUEVO') {
                    $prospecto->update(['estado' => 'EN_SEGUIMIENTO']);
                }
            }

            DB::commit();

            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Interacción registrada con éxito.']);
            }

            return back()->with('success', 'Interacción registrada exitosamente en la bitácora.');
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', 'Error al registrar la interacción: ' . $e->getMessage());
        }
    }
}
