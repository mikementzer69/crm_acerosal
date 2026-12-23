<?php

namespace App\Http\Controllers;

use App\Models\Crm\CrmProspecto;
use App\Models\Crm\CrmWhatsappMensaje;
use App\Models\Erp\Cliente;
use App\Services\WhatsappCrmService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WhatsappInboxController extends Controller
{
    /**
     * Bandeja de conversaciones de WhatsApp recibidas (solo lectura + vinculación a Prospecto/Cliente).
     */
    public function index(Request $request)
    {
        WhatsappCrmService::ensureTablesExist();

        $filtroTipo = strtoupper((string) $request->get('tipo', 'TODOS'));
        $soloNoLeidos = $request->boolean('no_leidos');
        $busqueda = trim((string) $request->get('search', ''));

        // Resumen agrupado por teléfono normalizado (último mensaje + conteo de no leídos)
        $subQuery = DB::table('crm_whatsapp_mensajes')
            ->select(
                'telefono_normalizado',
                DB::raw('MAX(id) as ultimo_id'),
                DB::raw('COUNT(*) as total_mensajes'),
                DB::raw('SUM(CASE WHEN leido = 0 THEN 1 ELSE 0 END) as no_leidos')
            )
            ->groupBy('telefono_normalizado');

        $query = DB::table('crm_whatsapp_mensajes as m')
            ->joinSub($subQuery, 'g', function ($join) {
                $join->on('m.id', '=', 'g.ultimo_id');
            })
            ->select('m.*', 'g.total_mensajes', 'g.no_leidos');

        if (in_array($filtroTipo, ['CLIENTE', 'PROSPECTO', 'DESCONOCIDO'], true)) {
            $query->where('m.tipo_entidad', $filtroTipo);
        }

        if ($soloNoLeidos) {
            $query->where('g.no_leidos', '>', 0);
        }

        if ($busqueda !== '') {
            $telBusq = WhatsappCrmService::normalizarTelefono($busqueda);
            $query->where(function ($q) use ($busqueda, $telBusq) {
                $q->where('m.nombre_perfil_wa', 'LIKE', "%{$busqueda}%")
                  ->orWhere('m.telefono_origen', 'LIKE', "%{$busqueda}%")
                  ->orWhere('m.cuerpo', 'LIKE', "%{$busqueda}%");
                if (strlen($telBusq) >= 3) {
                    $q->orWhere('m.telefono_normalizado', 'LIKE', "%{$telBusq}%");
                }
            });
        }

        $conversaciones = $query->orderByDesc('m.fecha_mensaje')
            ->orderByDesc('m.id')
            ->get();

        // Precargar nombres de prospectos y clientes vinculados para evitar N+1
        $idsProspectos = $conversaciones->where('tipo_entidad', 'PROSPECTO')->pluck('id_entidad')->filter()->unique();
        $idsClientes = $conversaciones->where('tipo_entidad', 'CLIENTE')->pluck('id_entidad')->filter()->unique();

        $prospectosMap = $idsProspectos->isNotEmpty()
            ? CrmProspecto::whereIn('id', $idsProspectos)->get()->keyBy('id')
            : collect();

        $clientesMap = $idsClientes->isNotEmpty()
            ? Cliente::whereIn('id_cliente', $idsClientes)->get()->keyBy('id_cliente')
            : collect();

        foreach ($conversaciones as $conv) {
            $conv->entidad_nombre = null;
            $conv->entidad_codigo = null;
            if ($conv->tipo_entidad === 'PROSPECTO' && isset($prospectosMap[$conv->id_entidad])) {
                $p = $prospectosMap[$conv->id_entidad];
                $conv->entidad_nombre = $p->nombre . ($p->empresa ? " ({$p->empresa})" : '');
            } elseif ($conv->tipo_entidad === 'CLIENTE' && isset($clientesMap[$conv->id_entidad])) {
                $c = $clientesMap[$conv->id_entidad];
                $conv->entidad_nombre = $c->nombre;
                $conv->entidad_codigo = $c->codigo;
            }
        }

        // Conversación seleccionada
        $telActivo = $request->get('tel');
        if ($telActivo) {
            $telActivo = WhatsappCrmService::normalizarTelefono($telActivo);
        } elseif ($conversaciones->isNotEmpty()) {
            $telActivo = $conversaciones->first()->telefono_normalizado;
        }

        $conversacionActiva = null;
        $mensajesActivos = collect();

        if ($telActivo) {
            $conversacionActiva = $conversaciones->firstWhere('telefono_normalizado', $telActivo);
            $mensajesActivos = CrmWhatsappMensaje::where('telefono_normalizado', $telActivo)
                ->orderBy('fecha_mensaje', 'asc')
                ->orderBy('id', 'asc')
                ->get();
        }

        // Estadísticas superiores
        $stats = [
            'total_mensajes' => CrmWhatsappMensaje::count(),
            'no_leidos' => CrmWhatsappMensaje::where('leido', false)->count(),
            'conversaciones' => DB::table('crm_whatsapp_mensajes')->distinct('telefono_normalizado')->count('telefono_normalizado'),
            'desconocidos' => DB::table('crm_whatsapp_mensajes')
                ->where('tipo_entidad', 'DESCONOCIDO')
                ->distinct('telefono_normalizado')
                ->count('telefono_normalizado'),
        ];

        return view('whatsapp.index', compact(
            'conversaciones',
            'conversacionActiva',
            'mensajesActivos',
            'telActivo',
            'filtroTipo',
            'soloNoLeidos',
            'busqueda',
            'stats'
        ));
    }

    /**
     * Marca como leídos todos los mensajes de un número.
     */
    public function marcarLeido($telefono)
    {
        WhatsappCrmService::ensureTablesExist();
        $telNorm = WhatsappCrmService::normalizarTelefono($telefono);

        $actualizados = CrmWhatsappMensaje::where('telefono_normalizado', $telNorm)
            ->where('leido', false)
            ->update([
                'leido' => true,
                'id_usuario_leido' => auth()->id(),
                'leido_at' => now(),
            ]);

        return back()->with('success', $actualizados > 0
            ? "Se marcaron {$actualizados} mensaje(s) como leídos."
            : 'Esta conversación ya estaba al día.');
    }
}
