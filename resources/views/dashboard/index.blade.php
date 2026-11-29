@extends('layouts.app')

@section('title', 'Dashboard Gerencial de Ventas')

@section('content')
<div class="space-y-6">

    <!-- Encabezado con selector de periodo -->
    <div class="sm:flex sm:items-center sm:justify-between border-b border-slate-200 pb-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Tablero de Control y KPIs Comerciales</h1>
            <p class="text-xs text-slate-500 mt-1">
                Monitoreo ejecutivo en tiempo real: actividad diaria, conversión de cotizaciones OD, control de SLA y compras de aceros.
            </p>
        </div>

        <form method="GET" action="{{ route('dashboard') }}" class="mt-3 sm:mt-0 flex items-center space-x-2">
            <select name="mes" onchange="this.form.submit()" class="py-1.5 px-3 text-xs rounded-lg border border-slate-300 font-semibold focus:ring-2 focus:ring-brand-600 bg-white">
                @for($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" {{ $mes == $m ? 'selected' : '' }}>
                        {{ \Carbon\Carbon::create(2026, $m, 1)->locale('es')->monthName }}
                    </option>
                @endfor
            </select>

            <select name="anio" onchange="this.form.submit()" class="py-1.5 px-3 text-xs rounded-lg border border-slate-300 font-semibold focus:ring-2 focus:ring-brand-600 bg-white">
                @for($y = 2025; $y <= 2027; $y++)
                    <option value="{{ $y }}" {{ $anio == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endfor
            </select>
        </form>
    </div>

    <!-- 1. Tarjetas de KPIs Principales -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        
        <!-- Ventas Cerradas -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-2">
            <div class="flex items-center justify-between text-xs font-bold text-emerald-700 uppercase tracking-wider">
                <span>Ventas Ganadas / Aprobadas</span>
                <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i class="fa-solid fa-circle-check"></i>
                </span>
            </div>
            <div class="text-2xl font-mono font-extrabold text-slate-900">
                ${{ number_format($montoGanado, 2) }}
            </div>
            <div class="text-[11px] text-slate-500 flex items-center justify-between pt-1 border-t border-slate-100">
                <span>{{ $ganadasConteo }} cotización(es) cerrada(s)</span>
                <span class="text-emerald-600 font-semibold">Facturado ERP</span>
            </div>
        </div>

        <!-- Total Cotizado -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-2">
            <div class="flex items-center justify-between text-xs font-bold text-brand-700 uppercase tracking-wider">
                <span>Total Cotizado (Mes)</span>
                <span class="w-7 h-7 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center">
                    <i class="fa-solid fa-file-invoice-dollar"></i>
                </span>
            </div>
            <div class="text-2xl font-mono font-extrabold text-slate-900">
                ${{ number_format($montoCotizadoTotal, 2) }}
            </div>
            <div class="text-[11px] text-slate-500 flex items-center justify-between pt-1 border-t border-slate-100">
                <span>{{ $totalCotizacionesEmitidas }} cotización(es) emitidas</span>
                <span class="text-amber-600 font-semibold">{{ $enEsperaConteo }} en espera</span>
            </div>
        </div>

        <!-- Tasa de Conversión Real -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-2">
            <div class="flex items-center justify-between text-xs font-bold text-purple-700 uppercase tracking-wider">
                <span>Tasa de Conversión Real</span>
                <span class="w-7 h-7 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center">
                    <i class="fa-solid fa-arrow-trend-up"></i>
                </span>
            </div>
            <div class="text-2xl font-mono font-extrabold text-slate-900 flex items-baseline space-x-1">
                <span>{{ $tasaConversion }}%</span>
                <span class="text-xs font-normal text-slate-400">cierre</span>
            </div>
            <div class="text-[11px] text-slate-500 flex items-center justify-between pt-1 border-t border-slate-100">
                <span>{{ $ganadasConteo }} ganadas vs {{ $perdidasConteo }} perdidas</span>
                <span class="text-purple-600 font-semibold">OD Aprobadas</span>
            </div>
        </div>

        <!-- SLA y Calidad de Atención -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-2">
            <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider {{ $porcentajeSla >= 85 ? 'text-emerald-700' : 'text-amber-700' }}">
                <span>Cumplimiento SLA</span>
                <span class="w-7 h-7 rounded-lg {{ $porcentajeSla >= 85 ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600' }} flex items-center justify-center">
                    <i class="fa-solid fa-stopwatch"></i>
                </span>
            </div>
            <div class="text-2xl font-mono font-extrabold text-slate-900 flex items-baseline space-x-1">
                <span>{{ $porcentajeSla }}%</span>
                <span class="text-xs font-normal text-slate-400">a tiempo</span>
            </div>
            <div class="text-[11px] text-slate-500 flex items-center justify-between pt-1 border-t border-slate-100">
                @if($tareasVencidasPendientes > 0)
                    <span class="text-rose-600 font-bold flex items-center">
                        <i class="fa-solid fa-triangle-exclamation mr-1"></i> {{ $tareasVencidasPendientes }} vencida(s)
                    </span>
                @else
                    <span class="text-emerald-600 font-semibold">0 tareas atrasadas</span>
                @endif
                <a href="{{ route('tareas.index') }}" class="text-brand-600 hover:underline">Ver agenda</a>
            </div>
        </div>
    </div>

    <!-- 2. Tabla de Productividad Comercial por Vendedor -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center">
                    <i class="fa-solid fa-users text-brand-600 mr-2"></i> Productividad y Cumplimiento de Metas por Vendedor
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Control de llamadas diarias (meta 30–50 contactos) y facturación acumulada del mes.
                </p>
            </div>
            <a href="{{ route('metas.index', ['mes' => $mes, 'anio' => $anio]) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                <i class="fa-solid fa-sliders mr-1.5"></i> Configurar Metas
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase font-semibold">
                    <tr>
                        <th class="px-4 py-3">Vendedor</th>
                        <th class="px-4 py-3">Contactos Hoy (Meta Diaria)</th>
                        <th class="px-4 py-3 text-center">Contactos Acumulados Mes</th>
                        <th class="px-4 py-3">Ventas Cerradas Mes</th>
                        <th class="px-4 py-3 text-right">Meta de Facturación</th>
                        <th class="px-4 py-3 text-center">Cumplimiento Venta</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($rendimientoVendedores as $rv)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-slate-900 text-sm">{{ $rv['nombre'] }}</div>
                            </td>

                            <td class="px-4 py-3.5 min-w-[200px]">
                                <div class="flex items-center justify-between font-mono font-bold text-slate-700 mb-1">
                                    <span>{{ $rv['contactos_hoy'] }} / {{ $rv['meta_diaria'] }} contactos</span>
                                    <span class="{{ $rv['contactos_hoy'] >= $rv['meta_diaria'] ? 'text-emerald-700' : 'text-slate-500' }}">
                                        {{ $rv['porcentaje_contactos_hoy'] }}%
                                    </span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full rounded-full transition-all {{ $rv['contactos_hoy'] >= $rv['meta_diaria'] ? 'bg-emerald-500' : ($rv['contactos_hoy'] >= 15 ? 'bg-amber-500' : 'bg-brand-600') }}"
                                         style="width: {{ $rv['porcentaje_contactos_hoy'] }}%"></div>
                                </div>
                            </td>

                            <td class="px-4 py-3.5 text-center font-mono font-bold text-slate-800 text-sm">
                                {{ $rv['contactos_mes'] }}
                            </td>

                            <td class="px-4 py-3.5 font-mono font-bold text-slate-900">
                                ${{ number_format($rv['ventas_mes'], 2) }}
                            </td>

                            <td class="px-4 py-3.5 text-right font-mono text-slate-600">
                                ${{ number_format($rv['meta_monto'], 2) }}
                            </td>

                            <td class="px-4 py-3.5 text-center">
                                @if($rv['meta_monto'] > 0)
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold font-mono {{ $rv['porcentaje_meta_venta'] >= 100 ? 'bg-emerald-100 text-emerald-800' : ($rv['porcentaje_meta_venta'] >= 60 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700') }}">
                                        {{ $rv['porcentaje_meta_venta'] }}%
                                    </span>
                                @else
                                    <span class="text-slate-400 italic">Sin meta</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- 3. Grid: Motivos de Pérdida vs Demanda Insatisfecha -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- Distribución de Motivos de Pérdida -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
            <div class="border-b border-slate-100 pb-3 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center">
                        <i class="fa-solid fa-chart-pie text-rose-500 mr-2"></i> ¿Por qué se pierden las cotizaciones?
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">Análisis de motivos obligatorios registrados por las vendedoras.</p>
                </div>
                <span class="text-xs font-bold text-rose-700 bg-rose-50 px-2 py-0.5 rounded border border-rose-200">
                    {{ $perdidasConteo }} perdidas en el mes
                </span>
            </div>

            <div class="space-y-3 pt-1">
                @php
                    $totalMotivos = $motivosPerdida->sum('total');
                @endphp
                @forelse($motivosPerdida as $mot)
                    @php
                        $porcMot = $totalMotivos > 0 ? round(($mot->total / $totalMotivos) * 100) : 0;
                    @endphp
                    <div class="space-y-1 text-xs">
                        <div class="flex items-center justify-between font-semibold text-slate-700">
                            <span>
                                @if($mot->motivo_perdida === 'PRECIO') <i class="fa-solid fa-dollar-sign text-rose-500 mr-1"></i> Precio alto frente a competencia
                                @elseif($mot->motivo_perdida === 'TIEMPO_ENTREGA') <i class="fa-solid fa-truck-fast text-amber-500 mr-1"></i> Tiempo de entrega o corte largo
                                @elseif($mot->motivo_perdida === 'COMPETENCIA') <i class="fa-solid fa-building text-blue-500 mr-1"></i> Se fue con otro proveedor
                                @elseif($mot->motivo_perdida === 'SIN_STOCK') <i class="fa-solid fa-boxes-stacked text-purple-500 mr-1"></i> Falta de material / medida
                                @elseif($mot->motivo_perdida === 'SIN_RESPUESTA') <i class="fa-solid fa-phone-slash text-slate-400 mr-1"></i> Cliente no contestó llamadas
                                @else {{ $mot->motivo_perdida }} @endif
                            </span>
                            <span class="font-mono">{{ $mot->total }} ({{ $porcMot }}%)</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full bg-rose-500" style="width: {{ $porcMot }}%"></div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-8 text-slate-400 text-xs">
                        <i class="fa-solid fa-check-circle text-2xl text-emerald-400 mb-1"></i>
                        <p>No hay cotizaciones perdidas registradas en este periodo.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Demanda Insatisfecha / Inteligencia para Compras -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
            <div class="border-b border-slate-100 pb-3 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center">
                        <i class="fa-solid fa-boxes-packing text-amber-500 mr-2"></i> Aceros Más Solicitados Sin Stock
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">Qué materiales y medidas especiales debe abastecer o importar compras.</p>
                </div>
                <a href="{{ route('demanda.index') }}" class="text-xs font-semibold text-brand-600 hover:underline">
                    Ver catálogo
                </a>
            </div>

            <div class="space-y-3 pt-1">
                @forelse($topDemandaStock as $top)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between text-xs">
                        <div>
                            <div class="font-bold text-slate-900">{{ $top->descripcion_material }}</div>
                            <div class="text-[11px] text-slate-500 font-mono mt-0.5">
                                Medida: <strong>{{ $top->medida_solicitada }}</strong>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="px-2 py-0.5 rounded-full font-bold text-[10px] bg-amber-100 text-amber-900">
                                {{ $top->solicitudes }} peticione(s)
                            </span>
                            <div class="text-[10px] text-slate-400 font-mono mt-0.5">Vol: {{ number_format($top->volumen, 1) }}</div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-8 text-slate-400 text-xs">
                        <i class="fa-solid fa-boxes-stacked text-2xl text-slate-300 mb-1"></i>
                        <p>No se reportaron pérdidas por falta de inventario en este periodo.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- 4. Resumen de Prospectos del Periodo -->
    <div class="bg-gradient-to-r from-slate-900 to-steel-900 rounded-2xl p-6 text-white shadow-md flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="text-xs font-bold uppercase tracking-wider text-brand-300 flex items-center space-x-2">
                <i class="fa-solid fa-address-book"></i>
                <span>Captación y Conversión de Prospectos Pre-Venta</span>
            </div>
            <p class="text-xs text-slate-300 mt-1 max-w-xl">
                Prospectos capturados sin exigir datos fiscales y promovidos a la tabla formal de clientes del ERP al realizar su primera compra.
            </p>
        </div>

        <div class="flex items-center space-x-6 text-center">
            <div>
                <span class="text-2xl font-bold font-mono text-white">{{ $prospectosNuevosMes }}</span>
                <span class="block text-[11px] text-slate-400 uppercase tracking-wider font-semibold">Leads Nuevos</span>
            </div>
            <div class="h-8 w-px bg-slate-700"></div>
            <div>
                <span class="text-2xl font-bold font-mono text-emerald-400">{{ $prospectosConvertidosMes }}</span>
                <span class="block text-[11px] text-emerald-300 uppercase tracking-wider font-semibold">Convertidos a ERP</span>
            </div>
        </div>
    </div>

</div>
@endsection
