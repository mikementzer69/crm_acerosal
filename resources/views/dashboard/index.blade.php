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
            @if(!empty($agendaVendedor))
                <input type="hidden" name="agenda_vendedor" value="{{ $agendaVendedor }}">
            @endif
            <select name="mes" onchange="this.form.submit()" class="py-1.5 px-3 text-xs rounded-lg border border-slate-300 font-semibold focus:ring-2 focus:ring-brand-600 bg-white capitalize">
                @for($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" {{ $mes == $m ? 'selected' : '' }}>
                        {{ \Carbon\Carbon::create(2026, $m, 1)->locale('es')->monthName }}
                    </option>
                @endfor
            </select>

            <select name="anio" onchange="this.form.submit()" class="py-1.5 px-3 text-xs rounded-lg border border-slate-300 font-semibold focus:ring-2 focus:ring-brand-600 bg-white">
                @for($y = 2025; $y <= 2028; $y++)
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
                <a href="#agenda-comercial" class="text-brand-600 hover:underline">Ver agenda</a>
            </div>
        </div>
    </div>

    <!-- 1.5 Agenda Comercial Interactiva: Calendario Mensual + Actividades del Día -->
    <div id="agenda-comercial"
         class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6 space-y-5"
         x-data="{
             selectedDate: @js($fechaSeleccionada),
             days: @js($agendaDias),
             vencidasAnteriores: @js($tareasVencidasAnteriores),
             mostrarVencidasAnt: false,
             modalNuevaActividad: false,
             formFecha: @js($fechaSeleccionada),
             tipoVinculo: 'NINGUNO',
             modalCompletar: false,
             tareaSeleccionada: null,
             tareaContacto: '',
             tareaOd: '',
             get currentDay() {
                 return this.days[this.selectedDate] || {
                     fecha: this.selectedDate,
                     titulo_largo: this.selectedDate,
                     es_hoy: false,
                     asueto: null,
                     conteos: { vencidas: 0, pendientes: 0, completadas: 0, recontactos: 0, contactos_bitacora: 0 },
                     items: []
                 };
             },
             abrirNuevaActividad(fecha) {
                 this.formFecha = fecha || this.selectedDate;
                 this.modalNuevaActividad = true;
             },
             abrirCompletar(item) {
                 this.tareaSeleccionada = item.id;
                 this.tareaContacto = item.contacto || '';
                 this.tareaOd = item.numero_od || '';
                 this.modalCompletar = true;
             }
         }">

        <!-- Cabecera y Controles del Calendario -->
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div class="flex items-center space-x-3">
                <span class="w-9 h-9 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center text-base shadow-sm border border-brand-100">
                    <i class="fa-regular fa-calendar-check"></i>
                </span>
                <div>
                    <div class="flex items-center space-x-2">
                        <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">
                            Agenda Comercial y Actividades
                        </h2>
                        @if(!$esSupervisorAgenda)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-brand-50 text-brand-700 border border-brand-200">
                                Mi Agenda
                            </span>
                        @elseif($agendaVendedor === 'mio')
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-brand-50 text-brand-700 border border-brand-200">
                                Mis Actividades
                            </span>
                        @elseif($agendaVendedor === 'todos')
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                                Todo el Equipo
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Selecciona cualquier día del calendario para consultar seguimientos SLA, recontactos o programar actividades.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if($esSupervisorAgenda)
                    <form method="GET" action="{{ route('dashboard') }}" class="inline-flex items-center">
                        <input type="hidden" name="mes" value="{{ $mes }}">
                        <input type="hidden" name="anio" value="{{ $anio }}">
                        <select name="agenda_vendedor" onchange="this.form.submit()"
                                class="py-1.5 px-3 text-xs rounded-lg border border-slate-300 font-semibold text-slate-700 bg-slate-50 hover:bg-white focus:ring-2 focus:ring-brand-600">
                            <option value="todos" {{ $agendaVendedor === 'todos' ? 'selected' : '' }}>👥 Todo el equipo</option>
                            <option value="mio" {{ $agendaVendedor === 'mio' ? 'selected' : '' }}>👤 Mis actividades ({{ auth()->user()?->nombre ?: auth()->user()?->username }})</option>
                            @foreach($vendedores as $vend)
                                <option value="{{ $vend->id_usuario }}" {{ (string) $agendaVendedor === (string) $vend->id_usuario ? 'selected' : '' }}>
                                    {{ $vend->nombre_completo ?: $vend->username }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif

                <!-- Navegación de Mes -->
                <div class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 p-0.5">
                    <a href="{{ route('dashboard', ['mes' => $navAgenda['ant_mes'], 'anio' => $navAgenda['ant_anio'], 'agenda_vendedor' => $agendaVendedor]) }}"
                       class="px-2.5 py-1 text-xs text-slate-600 hover:text-slate-900 hover:bg-white rounded-md transition" title="Mes anterior">
                        <i class="fa-solid fa-chevron-left text-[10px]"></i>
                    </a>
                    <span class="px-3 py-1 text-xs font-bold text-slate-800 min-w-[120px] text-center">
                        {{ $navAgenda['nombre_mes'] }}
                    </span>
                    <a href="{{ route('dashboard', ['mes' => $navAgenda['sig_mes'], 'anio' => $navAgenda['sig_anio'], 'agenda_vendedor' => $agendaVendedor]) }}"
                       class="px-2.5 py-1 text-xs text-slate-600 hover:text-slate-900 hover:bg-white rounded-md transition" title="Mes siguiente">
                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                    </a>
                </div>

                @if($mes == $navAgenda['hoy_mes'] && $anio == $navAgenda['hoy_anio'])
                    <button type="button" @click="selectedDate = '{{ $navAgenda['hoy_fecha'] }}'"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 transition">
                        Hoy
                    </button>
                @else
                    <a href="{{ route('dashboard', ['mes' => $navAgenda['hoy_mes'], 'anio' => $navAgenda['hoy_anio'], 'fecha' => $navAgenda['hoy_fecha'], 'agenda_vendedor' => $agendaVendedor]) }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 transition">
                        Ir a Hoy
                    </a>
                @endif

                <button type="button" @click="abrirNuevaActividad(selectedDate)"
                        class="inline-flex items-center px-3.5 py-1.5 rounded-lg text-xs font-bold bg-brand-600 hover:bg-brand-700 text-white shadow-sm transition">
                    <i class="fa-solid fa-calendar-plus mr-1.5"></i> Agendar Actividad
                </button>
            </div>
        </div>

        <!-- Cuerpo Dividido: Calendario Mensual (Izquierda) + Agenda del Día (Derecha) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- Columna Izquierda: Cuadrícula de Calendario Mensual -->
            <div class="lg:col-span-7 space-y-3">
                <div class="rounded-xl border border-slate-200 overflow-hidden bg-slate-200 gap-px grid grid-cols-7">
                    <!-- Días de la semana -->
                    @foreach(['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $idxDia => $nomDia)
                        <div class="bg-slate-50 py-2 text-center text-[11px] font-bold uppercase tracking-wider {{ $idxDia >= 5 ? 'text-slate-400' : 'text-slate-600' }}">
                            {{ $nomDia }}
                        </div>
                    @endforeach

                    <!-- Celdas del mes -->
                    @foreach($celdasCalendario as $fCelda)
                        @if($fCelda === null)
                            <div class="bg-slate-50/70 min-h-[78px] sm:min-h-[88px]"></div>
                        @else
                            @php
                                $dInfo = $agendaDias[$fCelda];
                                $c = $dInfo['conteos'];
                                $tieneEventos = ($c['vencidas'] + $c['pendientes'] + $c['completadas'] + $c['recontactos']) > 0;
                            @endphp
                            <button type="button"
                                    @click="selectedDate = '{{ $fCelda }}'"
                                    :class="selectedDate === '{{ $fCelda }}'
                                        ? 'ring-2 ring-inset ring-brand-600 bg-brand-50/60 z-10'
                                        : '{{ $dInfo['asueto'] ? 'bg-indigo-50/40 hover:bg-indigo-50/70' : ($dInfo['es_fin_semana'] ? 'bg-slate-50/60 hover:bg-slate-100/70' : 'bg-white hover:bg-slate-50') }}'"
                                    class="min-h-[78px] sm:min-h-[88px] p-1.5 sm:p-2 text-left flex flex-col justify-between transition relative focus:outline-none">

                                <div class="flex items-center justify-between w-full">
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-xs font-bold
                                        {{ $dInfo['es_hoy'] ? 'bg-brand-600 text-white shadow-sm' : ($dInfo['es_fin_semana'] ? 'text-slate-400' : 'text-slate-700') }}">
                                        {{ $dInfo['dia'] }}
                                    </span>

                                    @if($c['contactos_bitacora'] > 0)
                                        <span class="text-[10px] font-mono text-slate-400" title="{{ $c['contactos_bitacora'] }} contacto(s) en bitácora">
                                            <i class="fa-solid fa-phone text-[8px]"></i> {{ $c['contactos_bitacora'] }}
                                        </span>
                                    @endif
                                </div>

                                @if($dInfo['asueto'])
                                    <div class="text-[9px] font-semibold text-indigo-700 bg-indigo-100/80 px-1 py-0.5 rounded truncate w-full mt-0.5" title="Asueto: {{ $dInfo['asueto'] }}">
                                        {{ $dInfo['asueto'] }}
                                    </div>
                                @endif

                                <div class="flex flex-wrap gap-1 mt-1">
                                    @if($c['vencidas'] > 0)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-extrabold bg-rose-100 text-rose-800" title="{{ $c['vencidas'] }} vencida(s)">
                                            {{ $c['vencidas'] }}
                                        </span>
                                    @endif
                                    @if($c['pendientes'] > 0)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-extrabold bg-amber-100 text-amber-800" title="{{ $c['pendientes'] }} pendiente(s)">
                                            {{ $c['pendientes'] }}
                                        </span>
                                    @endif
                                    @if($c['recontactos'] > 0)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-extrabold bg-purple-100 text-purple-800" title="{{ $c['recontactos'] }} recontacto(s)">
                                            {{ $c['recontactos'] }}
                                        </span>
                                    @endif
                                    @if($c['completadas'] > 0)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-extrabold bg-emerald-100 text-emerald-800" title="{{ $c['completadas'] }} completada(s)">
                                            {{ $c['completadas'] }}
                                        </span>
                                    @endif
                                </div>
                            </button>
                        @endif
                    @endforeach
                </div>

                <!-- Leyenda del Calendario -->
                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500 px-1">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="inline-flex items-center"><span class="w-2.5 h-2.5 rounded bg-rose-400 mr-1.5"></span> Vencidas</span>
                        <span class="inline-flex items-center"><span class="w-2.5 h-2.5 rounded bg-amber-400 mr-1.5"></span> Pendientes</span>
                        <span class="inline-flex items-center"><span class="w-2.5 h-2.5 rounded bg-purple-400 mr-1.5"></span> Recontactos</span>
                        <span class="inline-flex items-center"><span class="w-2.5 h-2.5 rounded bg-emerald-400 mr-1.5"></span> Completadas</span>
                        <span class="inline-flex items-center"><span class="w-2.5 h-2.5 rounded bg-indigo-200 mr-1.5"></span> Asueto oficial</span>
                    </div>
                    <a href="{{ route('tareas.index') }}" class="text-brand-600 font-semibold hover:underline">
                        Ir al módulo Tareas & SLA &rarr;
                    </a>
                </div>
            </div>

            <!-- Columna Derecha: Panel de Actividades del Día Seleccionado -->
            <div class="lg:col-span-5 bg-slate-50 rounded-2xl border border-slate-200 p-4 sm:p-5 flex flex-col justify-between min-h-[430px]">
                <div class="space-y-3">
                    <!-- Encabezado del Día Seleccionado -->
                    <div class="flex items-start justify-between gap-2 border-b border-slate-200 pb-3">
                        <div>
                            <div class="flex items-center space-x-2">
                                <h3 class="text-sm font-extrabold text-slate-900" x-text="currentDay.titulo_largo"></h3>
                                <span x-show="currentDay.es_hoy" x-cloak
                                      class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-brand-600 text-white">
                                    HOY
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                <span x-text="currentDay.items.length"></span> actividad(es) programada(s) en esta fecha
                            </p>
                        </div>

                        <button type="button" @click="abrirNuevaActividad(selectedDate)"
                                class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-white hover:bg-brand-50 text-brand-700 border border-slate-200 hover:border-brand-300 transition shrink-0">
                            <i class="fa-solid fa-plus mr-1 text-[10px]"></i> Agendar aquí
                        </button>
                    </div>

                    <!-- Aviso si es Día de Asueto Oficial -->
                    <div x-show="currentDay.asueto" x-cloak
                         class="p-2.5 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-900 text-xs flex items-center space-x-2">
                        <i class="fa-solid fa-umbrella-beach text-indigo-500"></i>
                        <span><strong>Asueto oficial:</strong> <span x-text="currentDay.asueto"></span> (excluido del cálculo SLA).</span>
                    </div>

                    <!-- Alerta de Vencidas de Días Anteriores (visible al consultar Hoy) -->
                    <div x-show="currentDay.es_hoy && vencidasAnteriores.length > 0" x-cloak
                         class="rounded-xl bg-rose-50 border border-rose-200 p-3 space-y-2">
                        <button type="button" @click="mostrarVencidasAnt = !mostrarVencidasAnt"
                                class="w-full flex items-center justify-between text-left text-xs font-bold text-rose-800">
                            <span class="flex items-center">
                                <i class="fa-solid fa-triangle-exclamation text-rose-600 mr-1.5"></i>
                                <span x-text="vencidasAnteriores.length"></span> seguimiento(s) vencido(s) de días anteriores
                            </span>
                            <span class="text-[11px] underline" x-text="mostrarVencidasAnt ? 'Ocultar' : 'Ver y atender'"></span>
                        </button>

                        <div x-show="mostrarVencidasAnt" x-cloak class="space-y-2 pt-2 border-t border-rose-200/70 max-h-48 overflow-y-auto">
                            <template x-for="venc in vencidasAnteriores" :key="'venc-' + venc.id">
                                <div class="p-2.5 rounded-lg bg-white border border-rose-200 flex items-start justify-between gap-2 text-xs">
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900 truncate" x-text="venc.contacto"></div>
                                        <div class="text-[10px] text-rose-700 font-mono">
                                            Prog: <span x-text="venc.fecha_corta"></span>
                                            <span x-show="venc.numero_od" x-text="' • ' + venc.numero_od"></span>
                                            <span x-text="' • ' + venc.vendedor"></span>
                                        </div>
                                        <p class="text-[11px] text-slate-600 line-clamp-1 mt-0.5" x-text="venc.notas"></p>
                                    </div>
                                    <button type="button" @click="abrirCompletar(venc)"
                                            class="px-2.5 py-1 rounded-md bg-rose-600 hover:bg-rose-700 text-white font-bold text-[11px] shrink-0">
                                        Atender
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Lista de Actividades del Día -->
                    <div class="space-y-2.5 max-h-[340px] overflow-y-auto pr-0.5">
                        <template x-for="item in currentDay.items" :key="item.origen + '-' + item.id">
                            <div class="p-3.5 rounded-xl border shadow-sm transition text-xs space-y-2"
                                 :class="{
                                     'bg-white border-slate-200 border-l-4 border-l-amber-500': item.subtipo === 'PENDIENTE',
                                     'bg-rose-50/50 border-rose-200 border-l-4 border-l-rose-600': item.subtipo === 'VENCIDA',
                                     'bg-purple-50/40 border-purple-200 border-l-4 border-l-purple-500': item.subtipo === 'RECONTACTO',
                                     'bg-white/80 border-slate-200 border-l-4 border-l-emerald-500 opacity-85': item.subtipo === 'COMPLETADA'
                                 }">

                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                            <!-- Estado Pill -->
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold"
                                                  :class="{
                                                      'bg-amber-100 text-amber-800': item.subtipo === 'PENDIENTE',
                                                      'bg-rose-100 text-rose-800': item.subtipo === 'VENCIDA',
                                                      'bg-purple-100 text-purple-800': item.subtipo === 'RECONTACTO',
                                                      'bg-emerald-100 text-emerald-800': item.subtipo === 'COMPLETADA'
                                                  }"
                                                  x-text="item.subtipo"></span>

                                            <!-- Medio Pill -->
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-semibold"
                                                  x-text="item.medio"></span>

                                            <!-- Vínculo OD / Prospecto -->
                                            <template x-if="item.url_detalle">
                                                <a :href="item.url_detalle"
                                                   class="px-1.5 py-0.5 rounded bg-brand-50 text-brand-700 hover:bg-brand-100 font-mono font-bold text-[10px] transition"
                                                   x-text="item.etiqueta_vinculo"></a>
                                            </template>
                                            <template x-if="!item.url_detalle">
                                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 text-[10px]"
                                                      x-text="item.etiqueta_vinculo"></span>
                                            </template>
                                        </div>

                                        <div class="font-bold text-slate-900 text-sm leading-snug" x-text="item.contacto"></div>
                                    </div>
                                </div>

                                <p class="text-slate-600 leading-relaxed whitespace-pre-line" x-text="item.notas"></p>

                                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
                                    <span class="text-[11px] text-slate-400">
                                        <i class="fa-regular fa-user mr-1"></i>
                                        <strong class="text-slate-600" x-text="item.vendedor"></strong>
                                    </span>

                                    <div class="flex items-center space-x-1.5">
                                        <template x-if="item.telefono_wa">
                                            <a :href="'https://wa.me/' + item.telefono_wa" target="_blank"
                                               class="inline-flex items-center px-2 py-1 rounded-md bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-semibold text-[11px] border border-emerald-200 transition"
                                               title="Contactar por WhatsApp">
                                                <i class="fa-brands fa-whatsapp mr-1"></i> WhatsApp
                                            </a>
                                        </template>

                                        <template x-if="item.url_detalle && !item.puede_completar">
                                            <a :href="item.url_detalle"
                                               class="inline-flex items-center px-2.5 py-1 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-[11px] transition">
                                                Abrir ficha &rarr;
                                            </a>
                                        </template>

                                        <template x-if="item.puede_completar">
                                            <button type="button" @click="abrirCompletar(item)"
                                                    class="inline-flex items-center px-2.5 py-1 rounded-md bg-brand-600 hover:bg-brand-700 text-white font-bold text-[11px] shadow-sm transition">
                                                <i class="fa-solid fa-check mr-1 text-[10px]"></i> Atender
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- Estado Vacío del Día -->
                        <div x-show="currentDay.items.length === 0" x-cloak
                             class="py-12 text-center space-y-2.5">
                            <div class="w-11 h-11 rounded-full bg-white border border-slate-200 text-slate-300 flex items-center justify-center mx-auto text-lg shadow-sm">
                                <i class="fa-regular fa-calendar"></i>
                            </div>
                            <div class="text-xs font-semibold text-slate-600">
                                Sin actividades programadas para esta fecha
                            </div>
                            <p class="text-[11px] text-slate-400 max-w-xs mx-auto">
                                Puedes agendar una llamada, visita a cliente o recordatorio para este día.
                            </p>
                            <button type="button" @click="abrirNuevaActividad(selectedDate)"
                                    class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold bg-brand-600 hover:bg-brand-700 text-white shadow-sm transition">
                                <i class="fa-solid fa-plus mr-1.5"></i> Programar actividad
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Pie del Panel Diario: Resumen de Bitácora -->
                <div class="mt-4 pt-3 border-t border-slate-200 flex items-center justify-between text-xs text-slate-500">
                    <span>
                        <i class="fa-solid fa-clipboard-list text-brand-600 mr-1"></i>
                        Contactos en bitácora ese día: <strong class="text-slate-800 font-mono" x-text="currentDay.conteos.contactos_bitacora"></strong>
                    </span>
                    <a :href="'{{ route('interacciones.index') }}?fecha=' + selectedDate"
                       class="text-brand-600 font-semibold hover:underline">
                        Ver bitácora &rarr;
                    </a>
                </div>
            </div>
        </div>

        <!-- MODAL 1: AGENDAR NUEVA ACTIVIDAD / RECORDATORIO -->
        <div x-show="modalNuevaActividad" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4" x-cloak>
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 space-y-4" @click.outside="modalNuevaActividad = false">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 flex items-center">
                            <i class="fa-solid fa-calendar-plus text-brand-600 mr-2"></i> Agendar Actividad en Calendario
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">Programa una llamada, visita o recordatorio comercial en una fecha específica.</p>
                    </div>
                    <button type="button" @click="modalNuevaActividad = false" class="text-slate-400 hover:text-slate-600">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('tareas.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="origen_dashboard" value="1">
                    <input type="hidden" name="agenda_vendedor" value="{{ $agendaVendedor }}">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Fecha Programada <span class="text-rose-500">*</span></label>
                            <input type="date" name="fecha_programada" x-model="formFecha" required
                                   class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 font-semibold focus:ring-2 focus:ring-brand-600">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tipo / Medio <span class="text-rose-500">*</span></label>
                            <select name="medio_contacto" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 font-semibold focus:ring-2 focus:ring-brand-600">
                                <option value="LLAMADA">📞 Llamada Telefónica</option>
                                <option value="WHATSAPP">💬 Mensaje WhatsApp</option>
                                <option value="VISITA">🚗 Visita en Calle / Planta</option>
                                <option value="REUNION">🤝 Reunión Comercial</option>
                                <option value="CORREO">✉️ Correo Electrónico</option>
                            </select>
                        </div>
                    </div>

                    @if($esSupervisorAgenda)
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Asignar a Vendedor</label>
                            <select name="id_usuario_asignado" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                                @foreach($vendedores as $v)
                                    @php
                                        $preselectVend = ctype_digit((string) $agendaVendedor)
                                            ? ((int) $agendaVendedor === (int) $v->id_usuario)
                                            : ((int) auth()->id() === (int) $v->id_usuario);
                                    @endphp
                                    <option value="{{ $v->id_usuario }}" {{ $preselectVend ? 'selected' : '' }}>
                                        {{ $v->nombre_completo ?: $v->username }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="space-y-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Vincular con (Opcional)</label>
                            <select name="tipo_vinculo" x-model="tipoVinculo"
                                    class="w-full py-1.5 px-3 text-xs rounded-lg border border-slate-300 bg-white focus:ring-2 focus:ring-brand-600">
                                <option value="NINGUNO">Recordatorio / Actividad libre</option>
                                <option value="COTIZACION">Cotización / Orden OD-XXXXXX</option>
                                <option value="CLIENTE">Cliente del ERP</option>
                                <option value="PROSPECTO">Prospecto (Lead CRM)</option>
                            </select>
                        </div>

                        <div x-show="tipoVinculo === 'COTIZACION'" x-cloak>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Número de Orden OD-</label>
                            <input type="text" name="numero_orden" placeholder="Ej: OD-000280 o 280"
                                   class="w-full py-1.5 px-3 text-xs rounded-lg border border-slate-300 font-mono bg-white focus:ring-2 focus:ring-brand-600">
                        </div>

                        <div x-show="tipoVinculo === 'CLIENTE'" x-cloak>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Seleccionar Cliente ERP</label>
                            <select name="id_cliente" class="w-full py-1.5 px-3 text-xs rounded-lg border border-slate-300 bg-white focus:ring-2 focus:ring-brand-600">
                                <option value="">-- Seleccione un cliente --</option>
                                @foreach($clientesAgenda as $cli)
                                    <option value="{{ $cli->id_cliente }}">
                                        {{ $cli->nombre }} {{ $cli->codigo ? '['.$cli->codigo.']' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div x-show="tipoVinculo === 'PROSPECTO'" x-cloak>
                            <label class="block text-[11px] font-medium text-slate-600 mb-1">Seleccionar Prospecto</label>
                            <select name="id_prospecto" class="w-full py-1.5 px-3 text-xs rounded-lg border border-slate-300 bg-white focus:ring-2 focus:ring-brand-600">
                                <option value="">-- Seleccione un prospecto --</option>
                                @foreach($prospectosAgenda as $pros)
                                    <option value="{{ $pros->id }}">
                                        {{ $pros->nombre }} {{ $pros->empresa ? '('.$pros->empresa.')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Asunto de la Actividad <span class="text-rose-500">*</span></label>
                        <input type="text" name="asunto" required maxlength="150"
                               placeholder="Ej: Llamar para confirmar medida de barra 4140"
                               class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Notas / Detalles Adicionales</label>
                        <textarea name="notas" rows="2" maxlength="1000"
                                  placeholder="Instrucciones, materiales de interés o acuerdos previos..."
                                  class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600"></textarea>
                    </div>

                    <div class="flex justify-end space-x-2 pt-2">
                        <button type="button" @click="modalNuevaActividad = false"
                                class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">
                            Cancelar
                        </button>
                        <button type="submit"
                                class="px-5 py-2 text-xs font-bold bg-brand-600 hover:bg-brand-700 text-white rounded-lg shadow">
                            <i class="fa-solid fa-check mr-1"></i> Guardar en Agenda
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL 2: COMPLETAR / ATENDER ACTIVIDAD DESDE EL DASHBOARD -->
        <div x-show="modalCompletar" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4" x-cloak>
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 space-y-4" @click.outside="modalCompletar = false">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 flex items-center">
                            <i class="fa-solid fa-phone-volume text-brand-600 mr-2"></i> Registrar Resultado de Actividad
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Contacto: <strong class="text-slate-800" x-text="tareaContacto"></strong>
                            <span x-show="tareaOd" class="font-mono text-brand-600 font-bold ml-1" x-text="'(' + tareaOd + ')'"></span>
                        </p>
                    </div>
                    <button type="button" @click="modalCompletar = false" class="text-slate-400 hover:text-slate-600">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                <form :action="'{{ url('tareas') }}/' + tareaSeleccionada + '/completar'" method="POST" class="space-y-4" x-data="{ resultado: 'INTERESADO' }">
                    @csrf

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Medio Utilizado</label>
                            <select name="medio_contacto" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                                <option value="WHATSAPP">WhatsApp</option>
                                <option value="LLAMADA">Llamada Telefónica</option>
                                <option value="VISITA">Visita en Calle</option>
                                <option value="REUNION">Reunión</option>
                                <option value="CORREO">Correo Electrónico</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Ejecutado por</label>
                            <select name="id_usuario_ejecuto" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                                @foreach($vendedores as $v)
                                    <option value="{{ $v->id_usuario }}" {{ (int) auth()->id() === (int) $v->id_usuario ? 'selected' : '' }}>
                                        {{ $v->nombre_completo ?: $v->username }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Resultado de la Gestión</label>
                            <select name="resultado" x-model="resultado" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 font-semibold focus:ring-2 focus:ring-brand-600">
                                <option value="INTERESADO">Completada / Cliente interesado (En seguimiento)</option>
                                <option value="PIDE_DESCUENTO">Pide Descuento / Negociando precio</option>
                                <option value="NO_CONTESTO">No Contestó (Reprogramar llamada)</option>
                                <option value="REPROGRAMADO">Reprogramado a nueva fecha</option>
                                <option value="VENTA_CERRADA">Actividad finalizada sin seguimiento adicional</option>
                                <option value="PERDIDA">Descartado / Cotización perdida</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Detalle / Notas del Resultado <span class="text-rose-500">*</span></label>
                        <textarea name="notas" rows="3" required placeholder="Resumen de lo conversado o resultado de la actividad..."
                                  class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600"></textarea>
                    </div>

                    <div class="p-3 bg-slate-50 rounded-lg border border-slate-200" x-show="resultado !== 'VENTA_CERRADA' && resultado !== 'PERDIDA'">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Reprogramar siguiente seguimiento en:</label>
                        <select name="reprogramar_dias" class="py-1 px-2.5 text-xs rounded border border-slate-300">
                            <option value="1">1 día hábil</option>
                            <option value="2">2 días hábiles</option>
                            <option value="3" selected>3 días hábiles (Estándar SLA)</option>
                            <option value="5">5 días hábiles</option>
                        </select>
                        <span class="text-[10px] text-slate-400 block mt-1">Calcula automáticamente omitiendo fines de semana y asuetos oficiales.</span>
                    </div>

                    <div class="flex justify-end space-x-2 pt-2">
                        <button type="button" @click="modalCompletar = false"
                                class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">
                            Cancelar
                        </button>
                        <button type="submit"
                                class="px-5 py-2 text-xs font-bold bg-brand-600 hover:bg-brand-700 text-white rounded-lg shadow">
                            Completar Actividad
                        </button>
                    </div>
                </form>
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
