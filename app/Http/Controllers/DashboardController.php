<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Erp\OrdenDespacho;
use App\Models\Erp\UsuarioErp;
use App\Models\Crm\CrmCotizacionSeguimiento;
use App\Models\Crm\CrmDemandaInsatisfecha;
use App\Models\Crm\CrmInteraccion;
use App\Models\Crm\CrmTareaSeguimiento;
use App\Models\Crm\CrmProspecto;
use App\Models\Crm\CrmMetaVendedor;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Tablero de Control Gerencial (KPIs Comerciales y Rendimiento de Operaciones).
     */
    public function index(Request $request)
    {
        $mes = (int) $request->get('mes', Carbon::now()->month);
        $anio = (int) $request->get('anio', Carbon::now()->year);
        $hoy = Carbon::today()->toDateString();

        // 1. Métricas Globales de Cotizaciones (Cierre y Conversión, excluyendo órdenes anuladas)
        $cotizacionesMes = OrdenDespacho::whereYear('fecha', $anio)
            ->whereMonth('fecha', $mes)
            ->whereRaw("UPPER(TRIM(COALESCE(estado, ''))) != 'ANULADA'")
            ->with(['detalles', 'seguimientoCrm'])
            ->get();

        $montoCotizadoTotal = $cotizacionesMes->sum('total_sin_iva');
        $totalCotizacionesEmitidas = $cotizacionesMes->count();

        // Ganadas vs Perdidas
        $ganadasConteo = $cotizacionesMes->filter(function ($c) {
            return $c->es_finalizada_erp || ($c->seguimientoCrm && $c->seguimientoCrm->estado_crm === 'GANADA');
        })->count();

        $montoGanado = $cotizacionesMes->filter(function ($c) {
            return $c->es_finalizada_erp || ($c->seguimientoCrm && $c->seguimientoCrm->estado_crm === 'GANADA');
        })->sum('total_sin_iva');

        $perdidasConteo = CrmCotizacionSeguimiento::where('estado_crm', 'PERDIDA')
            ->whereYear('updated_at', $anio)
            ->whereMonth('updated_at', $mes)
            ->count();

        $enEsperaConteo = $cotizacionesMes->filter(function ($c) {
            return $c->espera && (!$c->seguimientoCrm || $c->seguimientoCrm->estado_crm === 'EN_ESPERA');
        })->count();

        $totalCerradasOD = $ganadasConteo + $perdidasConteo;
        $tasaConversion = $totalCerradasOD > 0 ? round(($ganadasConteo / $totalCerradasOD) * 100, 1) : 0;

        // 2. Control de SLA y Calidad de Atención
        $tareasMes = CrmTareaSeguimiento::whereYear('fecha_programada', $anio)
            ->whereMonth('fecha_programada', $mes)
            ->get();

        $tareasCompletadas = $tareasMes->where('estado', 'COMPLETADA')->count();
        $tareasATiempo = $tareasMes->where('estado', 'COMPLETADA')->where('atendido_a_tiempo', true)->count();
        $porcentajeSla = $tareasCompletadas > 0 ? round(($tareasATiempo / $tareasCompletadas) * 100) : 100;
        $tareasVencidasPendientes = CrmTareaSeguimiento::where('estado', 'PENDIENTE')
            ->whereDate('fecha_programada', '<', $hoy)
            ->count();

        // 3. Distribución de Motivos de Pérdida
        $motivosPerdida = CrmCotizacionSeguimiento::where('estado_crm', 'PERDIDA')
            ->select('motivo_perdida', DB::raw('count(*) as total'))
            ->groupBy('motivo_perdida')
            ->orderBy('total', 'desc')
            ->get();

        // 4. Demanda Insatisfecha (Top de Aceros y Medidas Solicitadas Sin Stock)
        $topDemandaStock = CrmDemandaInsatisfecha::select('descripcion_material', 'medida_solicitada', DB::raw('count(*) as solicitudes'), DB::raw('sum(cantidad_solicitada) as volumen'))
            ->groupBy('descripcion_material', 'medida_solicitada')
            ->orderBy('solicitudes', 'desc')
            ->take(5)
            ->get();

        // 5. Tabla de Rendimiento por Vendedor (Contactos hoy, mes, ventas y metas)
        $vendedores = UsuarioErp::where('inactivo', 0)->orderBy('nombre')->get();
        $rendimientoVendedores = [];

        foreach ($vendedores as $v) {
            $contactosHoy = CrmInteraccion::where('id_usuario_cartera', $v->id_usuario)
                ->whereDate('fecha_interaccion', $hoy)
                ->count();

            $contactosMes = CrmInteraccion::where('id_usuario_cartera', $v->id_usuario)
                ->whereYear('fecha_interaccion', $anio)
                ->whereMonth('fecha_interaccion', $mes)
                ->count();

            // Metas configuradas para este vendedor
            $meta = CrmMetaVendedor::where('id_usuario', $v->id_usuario)
                ->where('mes', $mes)
                ->where('anio', $anio)
                ->first();

            $metaDiaria = $meta ? $meta->meta_contactos_diarios : 30;
            $metaMonto = $meta ? (float) $meta->meta_monto_cerrado : 0.00;

            // Ventas cerradas por el vendedor en el mes
            $ventasVendedor = OrdenDespacho::where('id_usuario', $v->id_usuario)
                ->whereRaw("UPPER(TRIM(COALESCE(estado, ''))) IN ('FINALIZADA', 'DESPACHADA', 'FACTURADA')")
                ->whereYear('fecha', $anio)
                ->whereMonth('fecha', $mes)
                ->with('detalles')
                ->get()
                ->sum('total_sin_iva');

            $porcentajeMetaVenta = $metaMonto > 0 ? min(100, round(($ventasVendedor / $metaMonto) * 100)) : 0;
            $porcentajeContactosHoy = min(100, round(($contactosHoy / $metaDiaria) * 100));

            $rendimientoVendedores[] = [
                'id_usuario' => $v->id_usuario,
                'nombre' => $v->nombre_completo ?: $v->username,
                'contactos_hoy' => $contactosHoy,
                'meta_diaria' => $metaDiaria,
                'porcentaje_contactos_hoy' => $porcentajeContactosHoy,
                'contactos_mes' => $contactosMes,
                'ventas_mes' => $ventasVendedor,
                'meta_monto' => $metaMonto,
                'porcentaje_meta_venta' => $porcentajeMetaVenta,
            ];
        }

        // Prospectos captados este mes
        $prospectosNuevosMes = CrmProspecto::whereYear('created_at', $anio)
            ->whereMonth('created_at', $mes)
            ->count();

        $prospectosConvertidosMes = CrmProspecto::where('estado', 'CONVERTIDO')
            ->whereYear('updated_at', $anio)
            ->whereMonth('updated_at', $mes)
            ->count();

        return view('dashboard.index', compact(
            'mes',
            'anio',
            'montoCotizadoTotal',
            'totalCotizacionesEmitidas',
            'ganadasConteo',
            'montoGanado',
            'perdidasConteo',
            'enEsperaConteo',
            'tasaConversion',
            'porcentajeSla',
            'tareasVencidasPendientes',
            'motivosPerdida',
            'topDemandaStock',
            'rendimientoVendedores',
            'prospectosNuevosMes',
            'prospectosConvertidosMes'
        ));
    }
}
