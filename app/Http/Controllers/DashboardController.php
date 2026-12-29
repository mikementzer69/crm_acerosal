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
use App\Models\Crm\CrmAsueto;
use App\Models\Erp\Cliente;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Tablero de Control Gerencial (KPIs Comerciales y Rendimiento de Operaciones).
     */
    public function index(Request $request)
    {
        $mes = max(1, min(12, (int) $request->get('mes', Carbon::now()->month)));
        $anio = max(2024, min(2035, (int) $request->get('anio', Carbon::now()->year)));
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

        // 6. Agenda / Calendario Interactivo Mensual y Actividades por Día (por rol de usuario)
        $usuarioActual = auth()->user();
        $esSupervisorAgenda = $usuarioActual && method_exists($usuarioActual, 'esSupervisorOAdmin')
            ? $usuarioActual->esSupervisorOAdmin()
            : false;

        if (!$esSupervisorAgenda) {
            $agendaVendedor = (string) ($usuarioActual?->id_usuario ?? '');
            $idUsuarioFiltroAgenda = $usuarioActual?->id_usuario ? (int) $usuarioActual->id_usuario : null;
        } else {
            $agendaVendedor = (string) $request->get('agenda_vendedor', 'todos');
            if ($agendaVendedor === 'mio' && $usuarioActual?->id_usuario) {
                $idUsuarioFiltroAgenda = (int) $usuarioActual->id_usuario;
            } elseif (ctype_digit($agendaVendedor)) {
                $idUsuarioFiltroAgenda = (int) $agendaVendedor;
            } else {
                $agendaVendedor = 'todos';
                $idUsuarioFiltroAgenda = null;
            }
        }

        $inicioMes = Carbon::createFromDate($anio, $mes, 1)->startOfDay();
        $diasEnMes = $inicioMes->daysInMonth;
        $mesAntCarbon = $inicioMes->copy()->subMonth();
        $mesSigCarbon = $inicioMes->copy()->addMonth();

        $fechaReq = $request->get('fecha');
        if ($fechaReq && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaReq)) {
            $cReq = Carbon::parse($fechaReq);
            $fechaSeleccionada = ($cReq->year === $anio && $cReq->month === $mes)
                ? $cReq->toDateString()
                : (($hoy >= $inicioMes->toDateString() && $hoy <= $inicioMes->copy()->endOfMonth()->toDateString()) ? $hoy : $inicioMes->toDateString());
        } else {
            $fechaSeleccionada = ($hoy >= $inicioMes->toDateString() && $hoy <= $inicioMes->copy()->endOfMonth()->toDateString())
                ? $hoy
                : $inicioMes->toDateString();
        }

        $asuetosMap = CrmAsueto::whereYear('fecha', $anio)
            ->whereMonth('fecha', $mes)
            ->get()
            ->mapWithKeys(function ($a) {
                return [Carbon::parse($a->fecha)->toDateString() => $a->descripcion];
            });

        $agendaDias = [];
        for ($d = 1; $d <= $diasEnMes; $d++) {
            $cDia = Carbon::createFromDate($anio, $mes, $d);
            $fStr = $cDia->toDateString();
            $agendaDias[$fStr] = [
                'fecha' => $fStr,
                'dia' => $d,
                'es_hoy' => $fStr === $hoy,
                'es_fin_semana' => $cDia->isWeekend(),
                'titulo_largo' => mb_convert_case($cDia->locale('es')->translatedFormat('l, d \d\e F \d\e Y'), MB_CASE_TITLE, 'UTF-8'),
                'asueto' => $asuetosMap[$fStr] ?? null,
                'conteos' => [
                    'vencidas' => 0,
                    'pendientes' => 0,
                    'completadas' => 0,
                    'recontactos' => 0,
                    'contactos_bitacora' => 0,
                ],
                'items' => [],
            ];
        }

        $formatearTelefonoWa = function (?string $raw): ?string {
            if (!$raw) {
                return null;
            }
            $digitos = preg_replace('/\D/', '', $raw);
            if (strlen($digitos) === 8) {
                return '503' . $digitos;
            }
            return strlen($digitos) >= 10 ? $digitos : null;
        };

        $mapearTareaAgenda = function (CrmTareaSeguimiento $t) use ($hoy, $formatearTelefonoWa): array {
            $fProg = Carbon::parse($t->fecha_programada)->toDateString();
            $subtipo = $t->estado === 'COMPLETADA'
                ? 'COMPLETADA'
                : ($fProg < $hoy ? 'VENCIDA' : 'PENDIENTE');

            $contactoNombre = $t->ordenDespacho?->cliente?->nombre
                ?: ($t->cliente?->nombre
                ?: ($t->prospecto?->nombre
                ?: 'Recordatorio / Actividad interna'));

            $rawTel = $t->prospecto?->whatsapp
                ?: ($t->prospecto?->telefono
                ?: ($t->cliente?->telefono
                ?: ($t->ordenDespacho?->cliente?->telefono ?: null)));

            return [
                'id' => $t->id,
                'origen' => 'TAREA',
                'subtipo' => $subtipo,
                'fecha_programada' => $fProg,
                'fecha_corta' => Carbon::parse($t->fecha_programada)->format('d/m/Y'),
                'medio' => $t->medio_contacto ?: 'LLAMADA',
                'contacto' => $contactoNombre,
                'numero_od' => $t->ordenDespacho?->numero_orden ?: '',
                'url_detalle' => $t->id_orden_despacho
                    ? route('cotizaciones.show', $t->id_orden_despacho)
                    : ($t->id_prospecto ? route('prospectos.show', $t->id_prospecto) : null),
                'etiqueta_vinculo' => $t->ordenDespacho
                    ? $t->ordenDespacho->numero_orden
                    : ($t->id_prospecto ? 'Prospecto' : ($t->id_cliente ? 'Cliente ERP' : 'Recordatorio')),
                'telefono_wa' => $formatearTelefonoWa($rawTel),
                'notas' => (string) ($t->notas ?? ''),
                'vendedor' => $t->vendedorAsignado?->nombre_completo ?: ($t->vendedorAsignado?->username ?: 'Sin asignar'),
                'resultado' => $t->resultado,
                'atendido_a_tiempo' => $t->atendido_a_tiempo,
                'puede_completar' => $t->estado === 'PENDIENTE',
            ];
        };

        // 6.1 Tareas programadas dentro del mes visualizado
        $tareasAgendaQuery = CrmTareaSeguimiento::whereYear('fecha_programada', $anio)
            ->whereMonth('fecha_programada', $mes)
            ->where('estado', '!=', 'CANCELADA')
            ->with(['ordenDespacho.cliente', 'prospecto', 'cliente', 'vendedorAsignado']);

        if ($idUsuarioFiltroAgenda) {
            $tareasAgendaQuery->where(function ($q) use ($idUsuarioFiltroAgenda) {
                $q->where('id_usuario_asignado', $idUsuarioFiltroAgenda)
                  ->orWhere('id_usuario_delegado', $idUsuarioFiltroAgenda);
            });
        }

        foreach ($tareasAgendaQuery->orderBy('id', 'asc')->get() as $t) {
            $fProg = Carbon::parse($t->fecha_programada)->toDateString();
            if (!isset($agendaDias[$fProg])) {
                continue;
            }
            $item = $mapearTareaAgenda($t);
            $agendaDias[$fProg]['items'][] = $item;

            if ($item['subtipo'] === 'VENCIDA') {
                $agendaDias[$fProg]['conteos']['vencidas']++;
            } elseif ($item['subtipo'] === 'COMPLETADA') {
                $agendaDias[$fProg]['conteos']['completadas']++;
            } else {
                $agendaDias[$fProg]['conteos']['pendientes']++;
            }
        }

        // 6.2 Recontactos de cotizaciones perdidas programados en el mes
        $recontactosQuery = CrmCotizacionSeguimiento::where('estado_crm', 'PERDIDA')
            ->where('permite_recontacto', true)
            ->whereNotNull('fecha_recontacto')
            ->whereYear('fecha_recontacto', $anio)
            ->whereMonth('fecha_recontacto', $mes)
            ->with(['ordenDespacho.cliente', 'ordenDespacho.vendedor']);

        if ($idUsuarioFiltroAgenda) {
            $recontactosQuery->whereHas('ordenDespacho', function ($q) use ($idUsuarioFiltroAgenda) {
                $q->where('id_usuario', $idUsuarioFiltroAgenda);
            });
        }

        foreach ($recontactosQuery->get() as $rec) {
            $fRec = Carbon::parse($rec->fecha_recontacto)->toDateString();
            if (!isset($agendaDias[$fRec]) || !$rec->ordenDespacho) {
                continue;
            }
            $cli = $rec->ordenDespacho->cliente;
            $agendaDias[$fRec]['items'][] = [
                'id' => 'rec-' . $rec->id,
                'origen' => 'RECONTACTO',
                'subtipo' => 'RECONTACTO',
                'fecha_programada' => $fRec,
                'fecha_corta' => Carbon::parse($rec->fecha_recontacto)->format('d/m/Y'),
                'medio' => 'LLAMADA',
                'contacto' => $cli?->nombre ?: 'Cliente ERP',
                'numero_od' => $rec->ordenDespacho->numero_orden,
                'url_detalle' => route('cotizaciones.show', $rec->id_orden_despacho),
                'etiqueta_vinculo' => 'Recontacto ' . $rec->ordenDespacho->numero_orden,
                'telefono_wa' => $formatearTelefonoWa($cli?->telefono),
                'notas' => "Recontactar cliente (Motivo anterior: {$rec->motivo_perdida}). " . ($rec->detalle_motivo_perdida ?? ''),
                'vendedor' => $rec->ordenDespacho->vendedor?->nombre_completo ?: 'Sin asignar',
                'resultado' => null,
                'atendido_a_tiempo' => null,
                'puede_completar' => false,
            ];
            $agendaDias[$fRec]['conteos']['recontactos']++;
        }

        // 6.3 Conteo diario de bitácora de contactos registrados en el mes
        $interaccionesConteoQuery = CrmInteraccion::whereYear('fecha_interaccion', $anio)
            ->whereMonth('fecha_interaccion', $mes);

        if ($idUsuarioFiltroAgenda) {
            $interaccionesConteoQuery->where('id_usuario_cartera', $idUsuarioFiltroAgenda);
        }

        $conteosBitacoraPorDia = $interaccionesConteoQuery
            ->select(DB::raw('DATE(fecha_interaccion) as dia'), DB::raw('COUNT(*) as total'))
            ->groupBy(DB::raw('DATE(fecha_interaccion)'))
            ->pluck('total', 'dia');

        foreach ($conteosBitacoraPorDia as $diaStr => $totalBit) {
            if (isset($agendaDias[$diaStr])) {
                $agendaDias[$diaStr]['conteos']['contactos_bitacora'] = (int) $totalBit;
            }
        }

        // 6.4 Tareas vencidas acumuladas (anteriores a hoy) para mostrarlas al abrir el día Hoy
        $vencidasQuery = CrmTareaSeguimiento::where('estado', 'PENDIENTE')
            ->whereDate('fecha_programada', '<', $hoy)
            ->with(['ordenDespacho.cliente', 'prospecto', 'cliente', 'vendedorAsignado']);

        if ($idUsuarioFiltroAgenda) {
            $vencidasQuery->where(function ($q) use ($idUsuarioFiltroAgenda) {
                $q->where('id_usuario_asignado', $idUsuarioFiltroAgenda)
                  ->orWhere('id_usuario_delegado', $idUsuarioFiltroAgenda);
            });
        }

        $tareasVencidasAnteriores = $vencidasQuery
            ->orderBy('fecha_programada', 'asc')
            ->take(15)
            ->get()
            ->map($mapearTareaAgenda)
            ->values();

        // 6.5 Construcción de celdas de cuadrícula mensual (Lunes = col 1 ... Domingo = col 7)
        $blancosInicio = $inicioMes->dayOfWeekIso - 1;
        $totalOcupadas = $blancosInicio + $diasEnMes;
        $blancosFin = (7 - ($totalOcupadas % 7)) % 7;

        $celdasCalendario = [];
        for ($i = 0; $i < $blancosInicio; $i++) {
            $celdasCalendario[] = null;
        }
        foreach ($agendaDias as $fStr => $datosDia) {
            $celdasCalendario[] = $fStr;
        }
        for ($i = 0; $i < $blancosFin; $i++) {
            $celdasCalendario[] = null;
        }

        $navAgenda = [
            'nombre_mes' => mb_convert_case($inicioMes->locale('es')->monthName, MB_CASE_TITLE, 'UTF-8') . ' ' . $anio,
            'ant_mes' => $mesAntCarbon->month,
            'ant_anio' => $mesAntCarbon->year,
            'sig_mes' => $mesSigCarbon->month,
            'sig_anio' => $mesSigCarbon->year,
            'hoy_fecha' => $hoy,
            'hoy_mes' => Carbon::today()->month,
            'hoy_anio' => Carbon::today()->year,
        ];

        $clientesAgenda = Cliente::orderBy('nombre')
            ->select('id_cliente', 'codigo', 'nombre')
            ->take(250)
            ->get();

        $prospectosAgenda = CrmProspecto::whereNotIn('estado', ['CONVERTIDO', 'DESCARTADO'])
            ->orderBy('nombre')
            ->select('id', 'nombre', 'empresa')
            ->take(200)
            ->get();

        return view('dashboard.index', compact(
            'mes',
            'anio',
            'hoy',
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
            'prospectosConvertidosMes',
            'vendedores',
            'esSupervisorAgenda',
            'agendaVendedor',
            'fechaSeleccionada',
            'agendaDias',
            'tareasVencidasAnteriores',
            'celdasCalendario',
            'navAgenda',
            'clientesAgenda',
            'prospectosAgenda'
        ));
    }
}
