@extends('layouts.app')

@section('title', 'Tareas & Control de SLA')

@section('content')
<div class="space-y-6" x-data="{ modalCompletar: false, tareaSeleccionada: null, numeroOd: '', clienteNombre: '' }">

    <!-- Encabezado -->
    <div class="sm:flex sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Motor de Tareas y Control de SLA</h1>
            <p class="text-sm text-slate-500 mt-1">
                Agenda comercial automatizada: seguimiento a cotizaciones en espera y control estricto de días hábiles.
            </p>
        </div>
    </div>

    <!-- Indicador de Rendimiento SLA (Semáforo Gerencial) -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
            <div class="flex items-center space-x-2">
                <span class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center font-bold">
                    <i class="fa-solid fa-stopwatch"></i>
                </span>
                <div>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-800">
                        Indicador de Calidad y Cumplimiento de SLA (Atendidos a Tiempo)
                    </h2>
                    <p class="text-[11px] text-slate-400">Medido contra días hábiles reales (excluyendo fines de semana y asuetos salvadoreños).</p>
                </div>
            </div>
            <div class="flex items-center space-x-2">
                <span class="text-xs text-slate-500">Tasa de cumplimiento:</span>
                <span class="font-mono font-extrabold text-sm px-2.5 py-0.5 rounded-full {{ $stats['sla_cumplimiento'] >= 85 ? 'bg-emerald-100 text-emerald-800' : ($stats['sla_cumplimiento'] >= 70 ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                    {{ $stats['sla_cumplimiento'] }}%
                </span>
            </div>
        </div>

        <!-- Pestañas de Semáforo -->
        <div class="flex flex-wrap items-center gap-2 pt-1">
            <a href="{{ route('tareas.index', array_merge(request()->query(), ['tab' => 'vencidas'])) }}" 
               class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestana === 'vencidas' ? 'bg-rose-600 text-white shadow-sm' : 'bg-rose-50 text-rose-800 hover:bg-rose-100' }}">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span>Vencidas (Fuera de SLA)</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $pestana === 'vencidas' ? 'bg-white text-rose-700' : 'bg-rose-200 text-rose-900' }}">
                    {{ $stats['vencidas'] }}
                </span>
            </a>

            <a href="{{ route('tareas.index', array_merge(request()->query(), ['tab' => 'hoy'])) }}" 
               class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestana === 'hoy' ? 'bg-amber-500 text-white shadow-sm' : 'bg-amber-50 text-amber-800 hover:bg-amber-100' }}">
                <i class="fa-solid fa-bell"></i>
                <span>Tocar Hoy</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $pestana === 'hoy' ? 'bg-white text-amber-700' : 'bg-amber-200 text-amber-900' }}">
                    {{ $stats['hoy'] }}
                </span>
            </a>

            <a href="{{ route('tareas.index', array_merge(request()->query(), ['tab' => 'proximas'])) }}" 
               class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestana === 'proximas' ? 'bg-brand-600 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                <i class="fa-solid fa-calendar-days"></i>
                <span>Próximos Días</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $pestana === 'proximas' ? 'bg-white text-brand-700' : 'bg-slate-200 text-slate-800' }}">
                    {{ $stats['proximas'] }}
                </span>
            </a>

            <a href="{{ route('tareas.index', array_merge(request()->query(), ['tab' => 'completadas'])) }}" 
               class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center space-x-2 {{ $pestana === 'completadas' ? 'bg-emerald-700 text-white shadow-sm' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100' }}">
                <i class="fa-solid fa-circle-check"></i>
                <span>Historial Realizado</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $pestana === 'completadas' ? 'bg-white text-emerald-700' : 'bg-emerald-200 text-emerald-900' }}">
                    {{ $stats['completadas'] }}
                </span>
            </a>
        </div>
    </div>

    <!-- Filtro por Vendedor -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('tareas.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <input type="hidden" name="tab" value="{{ $pestana }}">

            <div class="sm:col-span-5">
                <label class="block text-xs font-medium text-slate-600 mb-1">Filtrar por Vendedor Responsable</label>
                <select name="vendedor" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                    <option value="">Todos los vendedores</option>
                    @foreach($vendedores as $v)
                        <option value="{{ $v->id_usuario }}" {{ request('vendedor') == $v->id_usuario ? 'selected' : '' }}>
                            {{ $v->nombre_completo ?: $v->username }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2 flex space-x-1">
                <button type="submit" class="w-full py-2 px-3 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-lg transition">
                    <i class="fa-solid fa-filter mr-1"></i> Filtrar
                </button>
                @if(request()->filled('vendedor'))
                    <a href="{{ route('tareas.index', ['tab' => $pestana]) }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-lg transition">
                        <i class="fa-solid fa-xmark"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Lista / Tabla de Tareas -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase font-semibold">
                    <tr>
                        <th class="px-5 py-3.5">Fecha Programada</th>
                        <th class="px-5 py-3.5">Referencia (Cotización / Contacto)</th>
                        <th class="px-5 py-3.5">Medio</th>
                        <th class="px-5 py-3.5">Instrucción / Motivo</th>
                        <th class="px-5 py-3.5">Vendedor Asignado</th>
                        <th class="px-5 py-3.5 text-center">Estado SLA</th>
                        <th class="px-5 py-3.5 text-right">Acción</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($tareas as $tarea)
                        @php
                            $esVencida = $tarea->estado === 'PENDIENTE' && $tarea->fecha_programada < $hoy;
                            $esHoy = $tarea->estado === 'PENDIENTE' && $tarea->fecha_programada === $hoy;
                            $clienteNombre = $tarea->ordenDespacho?->cliente?->nombre ?: ($tarea->cliente?->nombre ?: ($tarea->prospecto?->nombre ?: 'Sin cliente'));
                            $odNumero = $tarea->ordenDespacho?->numero_orden ?: '';
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition text-xs">
                            <td class="px-5 py-4 whitespace-nowrap font-mono font-bold">
                                <div class="{{ $esVencida ? 'text-rose-600' : ($esHoy ? 'text-amber-600' : 'text-slate-800') }}">
                                    {{ \Carbon\Carbon::parse($tarea->fecha_programada)->format('d/m/Y') }}
                                </div>
                                <div class="text-[10px] font-normal text-slate-400">
                                    {{ \Carbon\Carbon::parse($tarea->fecha_programada)->diffForHumans() }}
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                @if($tarea->ordenDespacho)
                                    <a href="{{ route('cotizaciones.show', $tarea->ordenDespacho->id_orden_despacho) }}" class="font-mono font-bold text-brand-600 hover:underline flex items-center">
                                        <i class="fa-solid fa-file-invoice text-slate-400 mr-1"></i> {{ $tarea->ordenDespacho->numero_orden }}
                                    </a>
                                @endif
                                <div class="font-bold text-slate-900 mt-0.5">{{ $clienteNombre }}</div>
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded text-[11px] font-medium 
                                    @if($tarea->medio_contacto === 'WHATSAPP') bg-emerald-50 text-emerald-700 border border-emerald-200
                                    @else bg-blue-50 text-blue-700 border border-blue-200 @endif">
                                    {{ $tarea->medio_contacto }}
                                </span>
                            </td>

                            <td class="px-5 py-4 max-w-sm">
                                <p class="text-slate-600 leading-relaxed">{{ $tarea->notas }}</p>
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap font-semibold text-slate-700">
                                {{ $tarea->vendedorAsignado?->nombre_completo ?: $tarea->vendedorAsignado?->username }}
                            </td>

                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                @if($tarea->estado === 'PENDIENTE')
                                    @if($esVencida)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 animate-pulse">
                                            <i class="fa-solid fa-triangle-exclamation mr-1"></i> VENCIDA
                                        </span>
                                    @elseif($esHoy)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                            <i class="fa-solid fa-bell mr-1"></i> TOCA HOY
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                                            A TIEMPO
                                        </span>
                                    @endif
                                @else
                                    @if($tarea->atendido_a_tiempo)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                            <i class="fa-solid fa-check mr-1"></i> A TIEMPO
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800">
                                            <i class="fa-solid fa-xmark mr-1"></i> FUERA SLA
                                        </span>
                                    @endif
                                @endif
                            </td>

                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                @if($tarea->estado === 'PENDIENTE')
                                    <button @click="tareaSeleccionada = {{ $tarea->id }}; numeroOd = '{{ $odNumero }}'; clienteNombre = '{{ addslashes($clienteNombre) }}'; modalCompletar = true"
                                        class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold bg-brand-600 hover:bg-brand-700 text-white shadow-sm transition">
                                        <i class="fa-solid fa-phone-volume mr-1 text-[10px]"></i> Atender
                                    </button>
                                @else
                                    <span class="text-slate-400 text-xs italic">
                                        {{ $tarea->resultado }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-500 text-xs">
                                <i class="fa-solid fa-clipboard-check text-2xl text-slate-300 mb-2"></i>
                                <p>No hay tareas en esta categoría para los filtros seleccionados.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tareas->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $tareas->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL: COMPLETAR TAREA DE SEGUIMIENTO -->
    <div x-show="modalCompletar" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 space-y-4" @click.outside="modalCompletar = false">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900 flex items-center">
                        <i class="fa-solid fa-phone-volume text-brand-600 mr-2"></i> Registrar Resultado de Seguimiento
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Contacto: <strong class="text-slate-800" x-text="clienteNombre"></strong>
                        <span x-show="numeroOd" class="font-mono text-brand-600 font-bold ml-1" x-text="'(' + numeroOd + ')'"></span>
                    </p>
                </div>
                <button @click="modalCompletar = false" class="text-slate-400 hover:text-slate-600">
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
                            <option value="CORREO">Correo Electrónico</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">¿Quién ejecutó la llamada?</label>
                        <select name="id_usuario_ejecuto" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                            @foreach($vendedores as $v)
                                <option value="{{ $v->id_usuario }}">
                                    {{ $v->nombre_completo ?: $v->username }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Resultado de la Gestión</label>
                        <select name="resultado" x-model="resultado" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 font-semibold focus:ring-2 focus:ring-brand-600">
                            <option value="INTERESADO">Interesado (Sigue evaluando / pendiente de decisión)</option>
                            <option value="PIDE_DESCUENTO">Pide Descuento / Negociando precio</option>
                            <option value="NO_CONTESTO">No Contestó (Volver a llamar)</option>
                            <option value="REPROGRAMADO">Reprogramado a petición del cliente</option>
                            <option value="VENTA_CERRADA">Venta Cerrada (Aprobado)</option>
                            <option value="PERDIDA">Cotización Perdida</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Detalle / Notas de la Gestión <span class="text-rose-500">*</span></label>
                    <textarea name="notas" rows="3" required placeholder="Explique lo conversado, acuerdos, dudas o compromisos..."
                        class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600"></textarea>
                </div>

                <div class="p-3 bg-slate-50 rounded-lg border border-slate-200" x-show="resultado !== 'VENTA_CERRADA' && resultado !== 'PERDIDA'">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Reprogramar siguiente seguimiento en:</label>
                    <select name="reprogramar_dias" class="py-1 px-2.5 text-xs rounded border border-slate-300">
                        <option value="2">2 días hábiles</option>
                        <option value="3" selected>3 días hábiles (Estándar)</option>
                        <option value="5">5 días hábiles</option>
                    </select>
                    <span class="text-[10px] text-slate-400 block mt-1">El sistema calculará automáticamente omitiendo fines de semana y días de asueto.</span>
                </div>

                <div class="flex justify-end space-x-2 pt-2">
                    <button type="button" @click="modalCompletar = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">
                        Cancelar
                    </button>
                    <button type="submit" class="px-5 py-2 text-xs font-bold bg-brand-600 hover:bg-brand-700 text-white rounded-lg shadow">
                        Completar y Guardar SLA
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
