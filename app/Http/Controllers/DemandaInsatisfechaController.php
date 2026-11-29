<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Crm\CrmDemandaInsatisfecha;
use App\Models\Crm\CrmProspecto;
use App\Models\Crm\CrmTareaSeguimiento;
use App\Models\Erp\Cliente;
use App\Models\Erp\OrdenDespacho;
use App\Models\Erp\UsuarioErp;
use App\Models\Erp\Producto;
use Illuminate\Support\Facades\DB;

class DemandaInsatisfechaController extends Controller
{
    /**
     * Reporte y gestión de demanda insatisfecha (ventas perdidas por falta de stock).
     * Módulo de enlace directo para Compras e Importaciones.
     */
    public function index(Request $request)
    {
        $query = CrmDemandaInsatisfecha::with(['ordenDespacho', 'prospecto', 'cliente', 'usuario', 'producto']);

        if ($request->filled('estado')) {
            $query->where('estado_abastecimiento', $request->get('estado'));
        }

        if ($request->filled('motivo')) {
            $query->where('motivo', $request->get('motivo'));
        }

        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('descripcion_material', 'LIKE', "%{$search}%")
                  ->orWhere('medida_solicitada', 'LIKE', "%{$search}%")
                  ->orWhere('notas', 'LIKE', "%{$search}%");
            });
        }

        $demandas = $query->orderBy('fecha_registro', 'desc')->paginate(15)->withQueryString();

        // Resumen para compras (Top de materiales más pedidos sin stock)
        $rankingMateriales = CrmDemandaInsatisfecha::select('descripcion_material', DB::raw('count(*) as total_solicitudes'), DB::raw('sum(cantidad_solicitada) as volumen_total'))
            ->groupBy('descripcion_material')
            ->orderBy('total_solicitudes', 'desc')
            ->take(5)
            ->get();

        $stats = [
            'total' => CrmDemandaInsatisfecha::count(),
            'pendientes' => CrmDemandaInsatisfecha::where('estado_abastecimiento', 'PENDIENTE_COMPRAS')->count(),
            'en_orden' => CrmDemandaInsatisfecha::where('estado_abastecimiento', 'SOLICITADO_A_PROVEEDOR')->count(),
            'disponibles' => CrmDemandaInsatisfecha::where('estado_abastecimiento', 'DISPONIBLE')->count(),
        ];

        return view('demanda.index', compact('demandas', 'rankingMateriales', 'stats'));
    }

    /**
     * Formulario para registrar demanda insatisfecha manual.
     */
    public function create()
    {
        $vendedores = UsuarioErp::where('inactivo', 0)->orderBy('nombre')->get();
        $prospectos = CrmProspecto::orderBy('nombre')->get();
        $clientes = Cliente::orderBy('nombre')->take(100)->get();
        $productos = Producto::orderBy('descripcion')->take(100)->get();

        return view('demanda.create', compact('vendedores', 'prospectos', 'clientes', 'productos'));
    }

    /**
     * Guardar registro de demanda insatisfecha.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'descripcion_material' => 'required|string|max:255',
            'medida_solicitada' => 'required|string|max:100',
            'cantidad_solicitada' => 'required|numeric|min:0.01',
            'unidad_medida' => 'required|string|max:20',
            'motivo' => 'required|in:SIN_EXISTENCIA,MEDIDA_NO_DISPONIBLE,TIEMPO_IMPORTACION_LARGO',
            'id_usuario' => 'required|exists:usuarios,id_usuario',
            'tipo_entidad' => 'nullable|in:PROSPECTO,CLIENTE',
            'id_entidad' => 'nullable|integer',
            'id_orden_despacho' => 'nullable|exists:ordenes_despacho,id_orden_despacho',
            'id_producto' => 'nullable|exists:productos,id_producto',
            'notas' => 'nullable|string',
        ]);

        CrmDemandaInsatisfecha::create([
            'id_orden_despacho' => $validated['id_orden_despacho'] ?? null,
            'id_prospecto' => ($validated['tipo_entidad'] ?? null) === 'PROSPECTO' ? $validated['id_entidad'] : null,
            'id_cliente' => ($validated['tipo_entidad'] ?? null) === 'CLIENTE' ? $validated['id_entidad'] : null,
            'id_usuario' => $validated['id_usuario'],
            'id_producto' => $validated['id_producto'] ?? null,
            'descripcion_material' => $validated['descripcion_material'],
            'medida_solicitada' => $validated['medida_solicitada'],
            'cantidad_solicitada' => $validated['cantidad_solicitada'],
            'unidad_medida' => $validated['unidad_medida'],
            'motivo' => $validated['motivo'],
            'estado_abastecimiento' => 'PENDIENTE_COMPRAS',
            'fecha_registro' => now(),
            'notas' => $validated['notas'] ?? null,
        ]);

        return redirect()->route('demanda.index')
            ->with('success', 'Demanda insatisfecha registrada para el departamento de compras e importaciones.');
    }

    /**
     * Actualizar estado de abastecimiento (Compras informa que ya llegó o está en orden).
     */
    public function updateEstado(Request $request, $id)
    {
        $demanda = CrmDemandaInsatisfecha::findOrFail($id);

        $validated = $request->validate([
            'estado_abastecimiento' => 'required|in:PENDIENTE_COMPRAS,SOLICITADO_A_PROVEEDOR,DISPONIBLE,DESCARTADO',
            'nota_compras' => 'nullable|string',
        ]);

        $nuevoEstado = $validated['estado_abastecimiento'];
        $nota = $validated['nota_compras'] ? " [Compras: {$validated['nota_compras']}]" : '';

        $demanda->update([
            'estado_abastecimiento' => $nuevoEstado,
            'notas' => $demanda->notas . $nota,
        ]);

        // Si compras marca DISPONIBLE (el material ya llegó a bodega), generar tarea automática para el vendedor
        if ($nuevoEstado === 'DISPONIBLE') {
            CrmTareaSeguimiento::create([
                'id_orden_despacho' => $demanda->id_orden_despacho,
                'id_prospecto' => $demanda->id_prospecto,
                'id_cliente' => $demanda->id_cliente,
                'id_usuario_asignado' => $demanda->id_usuario,
                'id_usuario_delegado' => $demanda->id_usuario,
                'fecha_programada' => now()->toDateString(),
                'medio_contacto' => 'LLAMADA',
                'estado' => 'PENDIENTE',
                'notas' => "¡Material disponible en bodega! Recontactar al cliente por solicitud de: {$demanda->descripcion_material} ({$demanda->medida_solicitada}).",
            ]);
        }

        return back()->with('success', "Estado de abastecimiento actualizado a [{$nuevoEstado}].");
    }
}
