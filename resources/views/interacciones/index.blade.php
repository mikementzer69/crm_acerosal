@extends('layouts.app')

@section('title', 'Bitácora de Interacciones')

@section('content')
<div class="space-y-6">

    <!-- Encabezado -->
    <div class="sm:flex sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Bitácora de Interacciones y Actividad Diaria</h1>
            <p class="text-sm text-slate-500 mt-1">
                Monitoreo de llamadas, WhatsApp y visitas en calle frente a la meta comercial de 30–50 contactos/día.
            </p>
        </div>
        <div class="mt-4 sm:mt-0">
            <a href="{{ route('interacciones.create') }}" class="inline-flex items-center px-4 py-2.5 rounded-lg text-sm font-semibold bg-brand-600 hover:bg-brand-700 text-white shadow-sm transition">
                <i class="fa-solid fa-phone-volume mr-2"></i> Registrar Contacto
            </a>
        </div>
    </div>

    <!-- Panel de Actividad Diaria por Vendedor (Termómetro de Contactos) -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div class="flex items-center space-x-2">
                <span class="w-7 h-7 rounded-lg bg-brand-50 text-brand-700 flex items-center justify-center text-xs font-bold">
                    <i class="fa-solid fa-gauge-high"></i>
                </span>
                <div>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-800">
                        Cumplimiento de Actividad Diaria (Fecha: {{ \Carbon\Carbon::parse($fechaFiltro)->format('d/m/Y') }})
                    </h2>
                    <p class="text-[11px] text-slate-400">Total de gestiones registradas hoy: <strong>{{ $totalContactosDia }}</strong></p>
                </div>
            </div>
            <form method="GET" action="{{ route('interacciones.index') }}" class="flex items-center space-x-2">
                <input type="date" name="fecha" value="{{ $fechaFiltro }}" onchange="this.form.submit()"
                    class="py-1 px-2.5 text-xs rounded-lg border border-slate-300 font-semibold focus:ring-2 focus:ring-brand-600">
            </form>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach($actividadVendedores as $act)
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-800">{{ $act['nombre'] }}</span>
                        <span class="font-mono font-bold {{ $act['contactos_hoy'] >= 30 ? 'text-emerald-700' : 'text-slate-700' }}">
                            {{ $act['contactos_hoy'] }} / {{ $act['meta'] }}
                        </span>
                    </div>

                    <!-- Barra de Progreso -->
                    <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden">
                        <div class="h-full rounded-full transition-all duration-500 {{ $act['contactos_hoy'] >= 30 ? 'bg-emerald-500' : ($act['contactos_hoy'] >= 15 ? 'bg-amber-500' : 'bg-brand-600') }}"
                             style="width: {{ $act['porcentaje'] }}%"></div>
                    </div>

                    <div class="flex items-center justify-between text-[10px] text-slate-500">
                        <span>{{ $act['porcentaje'] }}% de meta</span>
                        @if($act['contactos_hoy'] >= 30)
                            <span class="text-emerald-600 font-semibold flex items-center">
                                <i class="fa-solid fa-circle-check mr-1 text-[9px]"></i> Meta alcanzada
                            </span>
                        @else
                            <span class="text-slate-400">Faltan {{ max(0, $act['meta'] - $act['contactos_hoy']) }}</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Filtros de la Bitácora -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('interacciones.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <input type="hidden" name="fecha" value="{{ $fechaFiltro }}">

            <div class="sm:col-span-3">
                <label class="block text-xs font-medium text-slate-600 mb-1">Canal de Contacto</label>
                <select name="canal" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                    <option value="">Todos los canales</option>
                    <option value="LLAMADA_SALIENTE" {{ request('canal') === 'LLAMADA_SALIENTE' ? 'selected' : '' }}>Llamada Saliente</option>
                    <option value="LLAMADA_ENTRANTE" {{ request('canal') === 'LLAMADA_ENTRANTE' ? 'selected' : '' }}>Llamada Entrante</option>
                    <option value="WHATSAPP" {{ request('canal') === 'WHATSAPP' ? 'selected' : '' }}>WhatsApp</option>
                    <option value="VISITA_CALLE" {{ request('canal') === 'VISITA_CALLE' ? 'selected' : '' }}>Visita de Calle</option>
                    <option value="CORREO" {{ request('canal') === 'CORREO' ? 'selected' : '' }}>Correo Electrónico</option>
                </select>
            </div>

            <div class="sm:col-span-4">
                <label class="block text-xs font-medium text-slate-600 mb-1">Vendedor en Cartera</label>
                <select name="vendedor_cartera" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                    <option value="">Cualquier vendedor</option>
                    @foreach($vendedores as $v)
                        <option value="{{ $v->id_usuario }}" {{ request('vendedor_cartera') == $v->id_usuario ? 'selected' : '' }}>
                            {{ $v->nombre_completo ?: $v->username }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-3">
                <label class="block text-xs font-medium text-slate-600 mb-1">¿Quién Digitó?</label>
                <select name="usuario_registro" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                    <option value="">Cualquier digitador</option>
                    @foreach($vendedores as $v)
                        <option value="{{ $v->id_usuario }}" {{ request('usuario_registro') == $v->id_usuario ? 'selected' : '' }}>
                            {{ $v->nombre_completo ?: $v->username }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2 flex space-x-1">
                <button type="submit" class="w-full py-2 px-3 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-lg transition">
                    <i class="fa-solid fa-filter mr-1"></i> Filtrar
                </button>
                <a href="{{ route('interacciones.index') }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-lg transition">
                    <i class="fa-solid fa-xmark"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Tabla de Interacciones -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase font-semibold">
                    <tr>
                        <th class="px-5 py-3.5">Fecha y Hora</th>
                        <th class="px-5 py-3.5">Contacto / Entidad</th>
                        <th class="px-5 py-3.5">Canal</th>
                        <th class="px-5 py-3.5">Asunto y Detalle</th>
                        <th class="px-5 py-3.5">Cartera / Digitador</th>
                        <th class="px-5 py-3.5 text-center">SLA</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($interacciones as $interaccion)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-4 whitespace-nowrap text-xs text-slate-500 font-mono">
                                <div class="font-bold text-slate-800">{{ $interaccion->fecha_interaccion->format('d/m/Y') }}</div>
                                <div>{{ $interaccion->fecha_interaccion->format('h:i A') }}</div>
                            </td>

                            <td class="px-5 py-4">
                                @if($interaccion->tipo_entidad === 'PROSPECTO')
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 mb-1">
                                        PROSPECTO
                                    </span>
                                    <div class="font-bold text-slate-900 text-xs">
                                        <a href="{{ route('prospectos.show', $interaccion->id_entidad) }}" class="hover:text-brand-600">
                                            {{ $prospectosMap[$interaccion->id_entidad] ?? 'Prospecto #' . $interaccion->id_entidad }}
                                        </a>
                                    </div>
                                @else
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 mb-1">
                                        CLIENTE ERP
                                    </span>
                                    <div class="font-bold text-slate-900 text-xs">
                                        {{ $clientesMap[$interaccion->id_entidad] ?? 'Cliente #' . $interaccion->id_entidad }}
                                    </div>
                                @endif
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium 
                                    @if($interaccion->canal === 'WHATSAPP') bg-emerald-50 text-emerald-700 border border-emerald-200
                                    @elseif($interaccion->canal === 'VISITA_CALLE') bg-amber-50 text-amber-800 border border-amber-200
                                    @else bg-blue-50 text-blue-700 border border-blue-200 @endif">
                                    @if($interaccion->canal === 'WHATSAPP')
                                        <i class="fa-brands fa-whatsapp mr-1 text-emerald-500"></i> WhatsApp
                                    @elseif($interaccion->canal === 'VISITA_CALLE')
                                        <i class="fa-solid fa-person-walking mr-1 text-amber-500"></i> Visita
                                    @else
                                        <i class="fa-solid fa-phone mr-1 text-blue-500"></i> Llamada
                                    @endif
                                </span>
                            </td>

                            <td class="px-5 py-4 max-w-md">
                                <div class="font-bold text-slate-800 text-xs">{{ $interaccion->asunto }}</div>
                                <div class="text-xs text-slate-500 mt-1 line-clamp-2 leading-relaxed">
                                    {{ $interaccion->detalle }}
                                </div>
                            </td>

                            <td class="px-5 py-4 text-xs">
                                <div class="text-slate-800 font-semibold">
                                    <span class="text-slate-400 font-normal">Cartera:</span> 
                                    {{ $interaccion->vendedorCartera?->nombre_completo ?: $interaccion->vendedorCartera?->username }}
                                </div>
                                <div class="text-slate-500 text-[11px] mt-0.5">
                                    <span class="text-slate-400">Digitó:</span> 
                                    {{ $interaccion->usuarioRegistro?->nombre_completo ?: $interaccion->usuarioRegistro?->username }}
                                </div>
                            </td>

                            <td class="px-5 py-4 text-center">
                                @if($interaccion->requiere_seguimiento)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800" title="Generó tarea de seguimiento">
                                        <i class="fa-solid fa-bell mr-1"></i> TAREA
                                    </span>
                                @else
                                    <span class="text-slate-300 text-xs">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-500">
                                <i class="fa-solid fa-clipboard-check text-2xl text-slate-300 mb-2"></i>
                                <p class="text-xs">No se encontraron interacciones para esta fecha o criterios.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($interacciones->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $interacciones->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
