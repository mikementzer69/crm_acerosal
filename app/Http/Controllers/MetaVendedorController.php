<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Crm\CrmMetaVendedor;
use App\Models\Erp\UsuarioErp;
use Carbon\Carbon;

class MetaVendedorController extends Controller
{
    /**
     * Listado y edición de metas comerciales por vendedor.
     */
    public function index(Request $request)
    {
        $mes = (int) $request->get('mes', Carbon::now()->month);
        $anio = (int) $request->get('anio', Carbon::now()->year);

        $vendedores = UsuarioErp::where('inactivo', 0)->orderBy('nombre')->get();
        $metas = CrmMetaVendedor::where('mes', $mes)->where('anio', $anio)->get()->keyBy('id_usuario');

        return view('metas.index', compact('vendedores', 'metas', 'mes', 'anio'));
    }

    /**
     * Guardar o actualizar metas comerciales.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'mes' => 'required|integer|min:1|max:12',
            'anio' => 'required|integer|min:2020|max:2035',
            'metas' => 'required|array',
            'metas.*.meta_contactos_diarios' => 'required|integer|min:1',
            'metas.*.meta_monto_cotizado' => 'nullable|numeric|min:0',
            'metas.*.meta_monto_cerrado' => 'nullable|numeric|min:0',
        ]);

        foreach ($validated['metas'] as $idUsuario => $datos) {
            CrmMetaVendedor::updateOrInsert(
                [
                    'id_usuario' => $idUsuario,
                    'mes' => $validated['mes'],
                    'anio' => $validated['anio'],
                ],
                [
                    'meta_contactos_diarios' => $datos['meta_contactos_diarios'] ?? 30,
                    'meta_monto_cotizado' => $datos['meta_monto_cotizado'] ?? 0.00,
                    'meta_monto_cerrado' => $datos['meta_monto_cerrado'] ?? 0.00,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        return back()->with('success', "Metas comerciales actualizadas correctamente para el periodo {$validated['mes']}/{$validated['anio']}.");
    }
}
