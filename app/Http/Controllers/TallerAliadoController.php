<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Crm\CrmTallerAliado;
use App\Models\Erp\UsuarioErp;
use App\Models\Erp\Departamento;

class TallerAliadoController extends Controller
{
    public function index()
    {
        $talleres = CrmTallerAliado::with(['gestor', 'prospectosReferidos'])
            ->orderBy('nombre_taller')
            ->paginate(15);

        return view('talleres.index', compact('talleres'));
    }

    public function create()
    {
        $vendedores = UsuarioErp::where('inactivo', 0)->orderBy('nombre')->get();
        $departamentos = Departamento::orderBy('depto_nombre')->get();

        return view('talleres.create', compact('vendedores', 'departamentos'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre_taller' => 'required|string|max:150',
            'propietario_contacto' => 'required|string|max:120',
            'telefono' => 'required|string|max:30',
            'whatsapp' => 'nullable|string|max:30',
            'direccion' => 'nullable|string',
            'material_promocional_entregado' => 'nullable|boolean',
            'fecha_entrega_material' => 'nullable|date',
            'id_usuario_gestor' => 'nullable|exists:usuarios,id_usuario',
            'comision_o_beneficio' => 'nullable|string|max:150',
            'notas' => 'nullable|string',
        ]);

        CrmTallerAliado::create([
            'nombre_taller' => $validated['nombre_taller'],
            'propietario_contacto' => $validated['propietario_contacto'],
            'telefono' => $validated['telefono'],
            'whatsapp' => $validated['whatsapp'] ?? null,
            'direccion' => $validated['direccion'] ?? null,
            'material_promocional_entregado' => $request->has('material_promocional_entregado'),
            'fecha_entrega_material' => $validated['fecha_entrega_material'] ?? null,
            'id_usuario_gestor' => $validated['id_usuario_gestor'] ?? null,
            'comision_o_beneficio' => $validated['comision_o_beneficio'] ?? null,
            'notas' => $validated['notas'] ?? null,
            'activo' => true,
        ]);

        return redirect()->route('talleres.index')->with('success', 'Taller aliado registrado correctamente.');
    }
}
