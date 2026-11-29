@extends('layouts.app')

@section('title', 'Demanda Sin Stock')

@section('content')
<div class="space-y-6" x-data="{ modalEstado: false, demandaSeleccionada: null, nuevoEstado: 'PENDIENTE_COMPRAS' }">

    <!-- Encabezado -->
    <div class="sm:flex sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Demanda Insatisfecha (Ventas Perdidas por Stock)</h1>
            <p class="text-sm text-slate-500 mt-1">
                Registro de materiales y medidas especiales que no estaban en existencia. Inteligencia comercial para el departamento de compras e importaciones.
            </p>
        </div>
        <div class="mt-4 sm:mt-0">
            <a href="{{ route('demanda.create') }}" class="inline-flex items-center px-4 py-2.5 rounded-lg text-sm font-semibold bg-brand-600 hover:bg-brand-700 text-white shadow-sm transition">
                <i class="fa-solid fa-plus mr-2"></i> Reportar Material Sin Stock
            </a>
        </div>
    </div>

    <!-- Tarjetas de Métricas -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="p-4 bg-white rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">Total Demandas</span>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ $stats['total'] }}</div>
        </div>
        <div class="p-4 bg-white rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-medium text-amber-600 uppercase tracking-wider">Pendiente Compras</span>
            <div class="text-2xl font-bold text-amber-700 mt-1">{{ $stats['pendientes'] }}</div>
        </div>
        <div class="p-4 bg-white rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-medium text-blue-600 uppercase tracking-wider">En Orden a Proveedor</span>
            <div class="text-2xl font-bold text-blue-700 mt-1">{{ $stats['en_orden'] }}</div>
        </div>
        <div class="p-4 bg-white rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-medium text-emerald-600 uppercase tracking-wider">Ya Disponible / Llegó</span>
            <div class="text-2xl font-bold text-emerald-700 mt-1">{{ $stats['disponibles'] }}</div>
        </div>
    </div>

    <!-- Ranking para el Departamento de Compras -->
    <div class="bg-gradient-to-r from-slate-900 to-slate-800 text-white rounded-2xl p-5 shadow-md">
        <div class="flex items-center space-x-2 text-xs font-bold uppercase tracking-wider text-brand-300 mb-3">
            <i class="fa-solid fa-chart-simple text-amber-400 text-sm"></i>
            <span>Top Materiales Especiales Más Solicitados (Para Importación o Abastecimiento)</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            @forelse($rankingMateriales as $rank)
                <div class="bg-white/10 backdrop-blur rounded-xl p-3 border border-white/10 flex items-center justify-between">
                    <div>
                        <div class="font-bold text-sm text-white truncate max-w-[200px]" title="{{ $rank->descripcion_material }}">
                            {{ $rank->descripcion_material }}
                        </div>
                        <div class="text-[11px] text-slate-300 mt-0.5">
                            Volumen solicitado: <strong>{{ number_format($rank->volumen_total, 2) }}</strong>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-amber-400 text-slate-950 font-extrabold text-xs">
                        {{ $rank->total_solicitudes }} peticione(s)
                    </span>
                </div>
            @empty
                <div class="col-span-3 text-xs text-slate-400 text-center py-2">
                    Aún no hay suficientes registros de demanda para generar el ranking.
                </div>
            @endforelse
        </div>
    </div>

    <!-- Filtros de Búsqueda -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('demanda.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-5">
                <label class="block text-xs font-medium text-slate-600 mb-1">Buscar Material o Medida...</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Ej: K-110, 4140, 2 pulgadas, AR400..." 
                        class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                </div>
            </div>

            <div class="sm:col-span-3">
                <label class="block text-xs font-medium text-slate-600 mb-1">Estado de Abastecimiento</label>
                <select name="estado" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                    <option value="">Todos los estados</option>
                    <option value="PENDIENTE_COMPRAS" {{ request('estado') === 'PENDIENTE_COMPRAS' ? 'selected' : '' }}>Pendiente Compras</option>
                    <option value="SOLICITADO_A_PROVEEDOR" {{ request('estado') === 'SOLICITADO_A_PROVEEDOR' ? 'selected' : '' }}>En Orden con Proveedor</option>
                    <option value="DISPONIBLE" {{ request('estado') === 'DISPONIBLE' ? 'selected' : '' }}>Disponible en Bodega</option>
                    <option value="DESCARTADO" {{ request('estado') === 'DESCARTADO' ? 'selected' : '' }}>Descartado</option>
                </select>
            </div>

            <div class="sm:col-span-3">
                <label class="block text-xs font-medium text-slate-600 mb-1">Motivo</label>
                <select name="motivo" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                    <option value="">Cualquier motivo</option>
                    <option value="SIN_EXISTENCIA" {{ request('motivo') === 'SIN_EXISTENCIA' ? 'selected' : '' }}>Sin Existencia en Bodega</option>
                    <option value="MEDIDA_NO_DISPONIBLE" {{ request('motivo') === 'MEDIDA_NO_DISPONIBLE' ? 'selected' : '' }}>Medida No Disponible</option>
                    <option value="TIEMPO_IMPORTACION_LARGO" {{ request('motivo') === 'TIEMPO_IMPORTACION_LARGO' ? 'selected' : '' }}>Tiempo Importación Largo</option>
                </select>
            </div>

            <div class="sm:col-span-1 flex space-x-1">
                <button type="submit" class="w-full py-2 px-3 bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold rounded-lg transition" title="Filtrar">
                    <i class="fa-solid fa-filter"></i>
                </button>
                @if(request()->anyFilled(['search', 'estado', 'motivo']))
                    <a href="{{ route('demanda.index') }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 text-sm font-semibold rounded-lg transition" title="Limpiar">
                        <i class="fa-solid fa-xmark"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabla de Demandas -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase font-semibold">
                    <tr>
                        <th class="px-5 py-3.5">Material Requerido</th>
                        <th class="px-5 py-3.5">Medida Solicitada</th>
                        <th class="px-5 py-3.5 text-right">Cantidad</th>
                        <th class="px-5 py-3.5">Cliente / Prospecto</th>
                        <th class="px-5 py-3.5">Vendedor</th>
                        <th class="px-5 py-3.5 text-center">Estado Compras</th>
                        <th class="px-5 py-3.5 text-right">Acción</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($demandas as $dem)
                        <tr class="hover:bg-slate-50/80 transition text-xs">
                            <td class="px-5 py-4">
                                <div class="font-bold text-slate-900 text-sm">
                                    {{ $dem->descripcion_material }}
                                </div>
                                <div class="text-[10px] text-slate-400 mt-0.5">
                                    Motivo: <strong>{{ $dem->motivo }}</strong> | Registrado: {{ $dem->fecha_registro->format('d/m/Y') }}
                                </div>
                                @if($dem->ordenDespacho)
                                    <div class="text-[10px] text-brand-600 font-mono mt-0.5">
                                        Cotización vinculada: <a href="{{ route('cotizaciones.show', $dem->ordenDespacho->id_orden_despacho) }}" class="underline font-bold">{{ $dem->ordenDespacho->numero_orden }}</a>
                                    </div>
                                @endif
                            </td>

                            <td class="px-5 py-4">
                                <span class="font-mono bg-slate-100 px-2 py-0.5 rounded text-slate-800 font-semibold">
                                    {{ $dem->medida_solicitada }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-right font-mono font-bold text-slate-800">
                                {{ number_format($dem->cantidad_solicitada, 2) }} {{ $dem->unidad_medida }}
                            </td>

                            <td class="px-5 py-4">
                                @if($dem->cliente)
                                    <div class="font-semibold text-slate-800">{{ $dem->cliente->nombre }}</div>
                                    <span class="text-[10px] font-mono text-emerald-700 bg-emerald-50 px-1 py-0.5 rounded">Cliente ERP [{{ $dem->cliente->codigo }}]</span>
                                @elseif($dem->prospecto)
                                    <div class="font-semibold text-slate-800">{{ $dem->prospecto->nombre }}</div>
                                    <span class="text-[10px] font-mono text-amber-700 bg-amber-50 px-1 py-0.5 rounded">Prospecto</span>
                                @else
                                    <span class="text-slate-400 italic">No especificado</span>
                                @endif
                            </td>

                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-700">
                                    {{ $dem->usuario?->nombre_completo ?: $dem->usuario?->username }}
                                </div>
                            </td>

                            <td class="px-5 py-4 text-center">
                                @if($dem->estado_abastecimiento === 'DISPONIBLE')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                        <i class="fa-solid fa-circle-check mr-1"></i> EN BODEGA
                                    </span>
                                @elseif($dem->estado_abastecimiento === 'SOLICITADO_A_PROVEEDOR')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">
                                        <i class="fa-solid fa-truck-ramp-box mr-1"></i> SOLICITADO
                                    </span>
                                @elseif($dem->estado_abastecimiento === 'DESCARTADO')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
                                        DESCARTADO
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                        <i class="fa-solid fa-clock mr-1"></i> PENDIENTE COMPRAS
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-right">
                                <button @click="demandaSeleccionada = {{ $dem->id }}; nuevoEstado = '{{ $dem->estado_abastecimiento }}'; modalEstado = true"
                                    class="inline-flex items-center px-2.5 py-1 rounded text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                                    <i class="fa-solid fa-arrow-right-arrow-left mr-1 text-[10px]"></i> Estado
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-500 text-xs">
                                No hay registros de demandas insatisfechas con estos filtros.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($demandas->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $demandas->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL: ACTUALIZAR ESTADO DE ABASTECIMIENTO -->
    <div x-show="modalEstado" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4" @click.outside="modalEstado = false">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900 flex items-center">
                    <i class="fa-solid fa-truck-ramp-box text-brand-600 mr-2"></i> Actualizar Estado para Compras
                </h3>
                <button @click="modalEstado = false" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form :action="'{{ url('demanda') }}/' + demandaSeleccionada + '/estado'" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nuevo Estado</label>
                    <select name="estado_abastecimiento" x-model="nuevoEstado" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 font-semibold focus:ring-2 focus:ring-brand-600">
                        <option value="PENDIENTE_COMPRAS">Pendiente Compras (En análisis de costo)</option>
                        <option value="SOLICITADO_A_PROVEEDOR">Solicitado a Proveedor / En camino</option>
                        <option value="DISPONIBLE">Disponible en Bodega (Genera alerta al vendedor)</option>
                        <option value="DESCARTADO">Descartado (No se importará por volumen mínimo)</option>
                    </select>
                    <p x-show="nuevoEstado === 'DISPONIBLE'" class="text-[11px] text-emerald-700 font-medium mt-1 bg-emerald-50 p-2 rounded border border-emerald-200" x-cloak>
                        <i class="fa-solid fa-bell mr-1"></i> Se generará automáticamente una tarea de seguimiento para que el vendedor llame al cliente e informe que el material ya está disponible.
                    </p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nota o Comentario de Compras</label>
                    <textarea name="nota_compras" rows="2" placeholder="Ej: Pedido en tránsito con proveedor, fecha estimada 15 días..."
                        class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600"></textarea>
                </div>

                <div class="flex justify-end space-x-2 pt-2">
                    <button type="button" @click="modalEstado = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">
                        Cancelar
                    </button>
                    <button type="submit" class="px-5 py-2 text-xs font-bold bg-brand-600 hover:bg-brand-700 text-white rounded-lg shadow">
                        Guardar Estado
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
