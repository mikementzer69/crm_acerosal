@extends('layouts.app')

@section('title', 'Cotizaciones OD')

@section('content')
<div class="space-y-6">

    <!-- Encabezado -->
    <div class="sm:flex sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Cotizaciones OD-XXXXXX</h1>
            <p class="text-sm text-slate-500 mt-1">
                Seguimiento comercial a cotizaciones del ERP: control de cotizaciones en espera, cierre de ventas y motivos de pérdida.
            </p>
        </div>
    </div>

    <!-- Tarjetas de Métricas -->
    <div class="grid grid-cols-2 sm:grid-cols-6 gap-3">
        <a href="{{ route('cotizaciones.index') }}" class="p-3.5 bg-white rounded-xl border border-slate-200 hover:border-brand-600 transition shadow-sm">
            <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">Total Órdenes</span>
            <div class="text-xl font-bold text-slate-900 mt-1">{{ $stats['total'] }}</div>
        </a>
        <a href="{{ route('cotizaciones.index', ['estado_crm' => 'EN_ESPERA']) }}" class="p-3.5 bg-white rounded-xl border border-slate-200 hover:border-brand-600 transition shadow-sm">
            <span class="text-xs font-medium text-amber-600 uppercase tracking-wider">En Espera (SLA)</span>
            <div class="text-xl font-bold text-amber-700 mt-1">{{ $stats['en_espera'] }}</div>
        </a>
        <a href="{{ route('cotizaciones.index', ['estado_crm' => 'GANADA']) }}" class="p-3.5 bg-white rounded-xl border border-slate-200 hover:border-brand-600 transition shadow-sm">
            <span class="text-xs font-medium text-emerald-600 uppercase tracking-wider">Aprobadas / Ganadas</span>
            <div class="text-xl font-bold text-emerald-700 mt-1">{{ $stats['ganadas'] }}</div>
        </a>
        <a href="{{ route('cotizaciones.index', ['estado_crm' => 'PERDIDA']) }}" class="p-3.5 bg-white rounded-xl border border-slate-200 hover:border-brand-600 transition shadow-sm">
            <span class="text-xs font-medium text-rose-600 uppercase tracking-wider">No Cerradas / Perdidas</span>
            <div class="text-xl font-bold text-rose-700 mt-1">{{ $stats['perdidas'] }}</div>
        </a>
        <a href="{{ route('cotizaciones.index', ['estado_crm' => 'ANULADA']) }}" class="p-3.5 bg-white rounded-xl border border-slate-200 hover:border-brand-600 transition shadow-sm">
            <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">Anuladas ERP</span>
            <div class="text-xl font-bold text-slate-600 mt-1">{{ $stats['anuladas'] ?? 0 }}</div>
        </a>
        <a href="{{ route('demanda.index') }}" class="p-3.5 bg-white rounded-xl border border-slate-200 hover:border-brand-600 transition shadow-sm">
            <span class="text-xs font-medium text-purple-600 uppercase tracking-wider">Demanda Sin Stock</span>
            <div class="text-xl font-bold text-purple-700 mt-1">{{ $stats['demandas_stock'] }}</div>
        </a>
    </div>

    <!-- Filtros de Búsqueda -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('cotizaciones.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-4">
                <label class="block text-xs font-medium text-slate-600 mb-1">Buscar por # OD-, Cliente o Vendedor...</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Ej: OD-000280, San Benito, CLI-N..." 
                        class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                </div>
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-600 mb-1">Estado</label>
                <select name="estado_crm" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                    <option value="">Todos los estados</option>
                    <option value="EN_ESPERA" {{ request('estado_crm') === 'EN_ESPERA' ? 'selected' : '' }}>En Espera / Pendiente</option>
                    <option value="GANADA" {{ request('estado_crm') === 'GANADA' ? 'selected' : '' }}>Ganada / Despachada</option>
                    <option value="PERDIDA" {{ request('estado_crm') === 'PERDIDA' ? 'selected' : '' }}>Perdida / No Cerrada</option>
                    <option value="ANULADA" {{ request('estado_crm') === 'ANULADA' ? 'selected' : '' }}>Anulada en ERP</option>
                </select>
            </div>

            <div class="sm:col-span-3">
                <label class="block text-xs font-medium text-slate-600 mb-1">Vendedor Asignado</label>
                <select name="vendedor" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                    <option value="">Cualquier vendedor</option>
                    @foreach($vendedores as $v)
                        <option value="{{ $v->id_usuario }}" {{ request('vendedor') == $v->id_usuario ? 'selected' : '' }}>
                            {{ $v->nombre_completo ?: $v->username }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-600 mb-1">Ordenar por</label>
                <select name="orden" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600" onchange="this.form.submit()">
                    <option value="recientes" {{ request('orden', 'recientes') === 'recientes' ? 'selected' : '' }}>Últimas ingresadas (# OD)</option>
                    <option value="fecha_desc" {{ request('orden') === 'fecha_desc' ? 'selected' : '' }}>Fecha documento</option>
                    <option value="antiguas" {{ request('orden') === 'antiguas' ? 'selected' : '' }}>Más antiguas primero</option>
                </select>
            </div>

            <div class="sm:col-span-1 flex space-x-1">
                <button type="submit" class="w-full py-2 px-3 bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold rounded-lg transition" title="Filtrar">
                    <i class="fa-solid fa-filter"></i>
                </button>
                @if(request()->anyFilled(['search', 'estado_crm', 'vendedor']) || request('orden', 'recientes') !== 'recientes')
                    <a href="{{ route('cotizaciones.index') }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 text-sm font-semibold rounded-lg transition" title="Limpiar">
                        <i class="fa-solid fa-xmark"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabla de Cotizaciones -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase font-semibold">
                    <tr>
                        <th class="px-5 py-3.5">Número Orden</th>
                        <th class="px-5 py-3.5">Fecha</th>
                        <th class="px-5 py-3.5">Cliente</th>
                        <th class="px-5 py-3.5 text-right">Monto sin IVA</th>
                        <th class="px-5 py-3.5">Vendedor</th>
                        <th class="px-5 py-3.5">Estado CRM / ERP</th>
                        <th class="px-5 py-3.5 text-right">Acción</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($cotizaciones as $cot)
                        @php
                            $seg = $cot->seguimientoCrm;
                            $esAnulada = $cot->es_anulada;
                            $esPerdida = !$esAnulada && $seg && $seg->estado_crm === 'PERDIDA';
                            $esGanada = !$esAnulada && ($cot->es_finalizada_erp || ($seg && $seg->estado_crm === 'GANADA'));
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition {{ $esAnulada ? 'opacity-65' : '' }}">
                            <td class="px-5 py-4 whitespace-nowrap">
                                <a href="{{ route('cotizaciones.show', $cot->id_orden_despacho) }}" class="font-mono font-bold text-brand-600 hover:text-brand-800 flex items-center">
                                    <i class="fa-solid fa-file-invoice text-slate-400 mr-1.5 text-xs"></i>
                                    {{ $cot->numero_orden }}
                                </a>
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap text-xs text-slate-500 font-mono">
                                {{ \Carbon\Carbon::parse($cot->fecha)->format('d/m/Y') }}
                            </td>

                            <td class="px-5 py-4">
                                <div class="font-bold text-slate-800 text-xs">
                                    {{ $cot->cliente?->nombre ?: 'Sin cliente asignado' }}
                                </div>
                                @if($cot->cliente?->codigo)
                                    <div class="text-[10px] text-slate-400 font-mono">
                                        [{{ $cot->cliente->codigo }}]
                                    </div>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="font-bold font-mono text-slate-900 text-sm">
                                    ${{ number_format($cot->total_sin_iva, 2) }}
                                </div>
                                <div class="text-[10px] text-slate-400">
                                    {{ $cot->detalles->count() }} ítem(s)
                                </div>
                            </td>

                            <td class="px-5 py-4 text-xs whitespace-nowrap">
                                <div class="font-semibold text-slate-700">
                                    {{ $cot->vendedor?->nombre_completo ?: ($cot->vendedor?->username ?: 'No asignado') }}
                                </div>
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap">
                                @if($esAnulada)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-slate-200 text-slate-700">
                                        <i class="fa-solid fa-ban mr-1 text-[10px]"></i> ANULADA ERP
                                    </span>
                                @elseif($esPerdida)
                                    <div>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800">
                                            <i class="fa-solid fa-circle-xmark mr-1 text-[10px]"></i> PERDIDA
                                        </span>
                                        <div class="text-[10px] font-semibold text-rose-700 mt-0.5">
                                            Motivo: {{ $seg->motivo_perdida }}
                                        </div>
                                    </div>
                                @elseif($esGanada)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                                        <i class="fa-solid fa-circle-check mr-1 text-[10px]"></i> GANADA / DESPACHADA
                                    </span>
                                @else
                                    <div>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                                            <i class="fa-solid fa-clock mr-1 text-[10px]"></i> EN ESPERA
                                        </span>
                                        @if($cot->tareas->where('estado', 'PENDIENTE')->first())
                                            <div class="text-[10px] text-amber-700 mt-0.5 font-medium">
                                                <i class="fa-solid fa-bell text-[9px] mr-1"></i> Tarea programada
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <a href="{{ route('cotizaciones.show', $cot->id_orden_despacho) }}" class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-brand-50 hover:text-brand-700 text-slate-700 transition">
                                    <span>Gestionar</span>
                                    <i class="fa-solid fa-chevron-right text-[10px] ml-1.5"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-500 text-xs">
                                No se encontraron cotizaciones con los criterios seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($cotizaciones->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $cotizaciones->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
