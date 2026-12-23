@extends('layouts.app')

@section('title', 'WhatsApp Recibidos')

@section('content')
<div class="space-y-5">

    <!-- Encabezado -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center shadow-sm">
                    <i class="fa-brands fa-whatsapp text-xl"></i>
                </span>
                WhatsApp Recibidos
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                Historial de mensajes entrantes vinculados automáticamente por número a tus Prospectos y Clientes ERP (solo lectura).
            </p>
        </div>

        <div class="flex items-center gap-2 text-xs">
            <span class="inline-flex items-center px-3 py-1.5 rounded-lg bg-slate-100 border border-slate-200 text-slate-600 font-mono">
                <i class="fa-solid fa-webhook mr-1.5 text-emerald-600"></i>
                Webhook: /api/whatsapp/webhook
            </span>
        </div>
    </div>

    <!-- Métricas rápidas -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <a href="{{ route('whatsapp.index') }}" class="p-3.5 bg-white rounded-xl border border-slate-200 hover:border-brand-600 transition shadow-sm">
            <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Conversaciones</span>
            <div class="text-xl font-bold text-slate-900 mt-1">{{ $stats['conversaciones'] }}</div>
        </a>
        <a href="{{ route('whatsapp.index', ['no_leidos' => 1]) }}" class="p-3.5 bg-white rounded-xl border border-slate-200 hover:border-emerald-600 transition shadow-sm">
            <span class="text-[11px] font-semibold text-emerald-600 uppercase tracking-wider">No Leídos</span>
            <div class="text-xl font-bold text-emerald-700 mt-1">{{ $stats['no_leidos'] }}</div>
        </a>
        <a href="{{ route('whatsapp.index', ['tipo' => 'DESCONOCIDO']) }}" class="p-3.5 bg-white rounded-xl border border-slate-200 hover:border-amber-500 transition shadow-sm">
            <span class="text-[11px] font-semibold text-amber-600 uppercase tracking-wider">Sin Identificar</span>
            <div class="text-xl font-bold text-amber-700 mt-1">{{ $stats['desconocidos'] }}</div>
        </a>
        <div class="p-3.5 bg-white rounded-xl border border-slate-200 shadow-sm">
            <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Total Mensajes</span>
            <div class="text-xl font-bold text-slate-900 mt-1">{{ $stats['total_mensajes'] }}</div>
        </div>
    </div>

    <!-- Filtros -->
    <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('whatsapp.index') }}" class="flex flex-col sm:flex-row sm:items-center gap-2.5">
            <div class="relative flex-1">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </span>
                <input type="text" name="search" value="{{ $busqueda }}" placeholder="Buscar por teléfono, nombre de perfil o texto del mensaje..."
                    class="w-full pl-9 pr-3 py-2 text-xs sm:text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-600">
            </div>

            <select name="tipo" class="py-2 px-3 text-xs sm:text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                <option value="TODOS" {{ $filtroTipo === 'TODOS' ? 'selected' : '' }}>Todos</option>
                <option value="CLIENTE" {{ $filtroTipo === 'CLIENTE' ? 'selected' : '' }}>Clientes ERP</option>
                <option value="PROSPECTO" {{ $filtroTipo === 'PROSPECTO' ? 'selected' : '' }}>Prospectos</option>
                <option value="DESCONOCIDO" {{ $filtroTipo === 'DESCONOCIDO' ? 'selected' : '' }}>Sin Identificar</option>
            </select>

            <label class="inline-flex items-center space-x-2 text-xs font-semibold text-slate-700 px-2 cursor-pointer">
                <input type="checkbox" name="no_leidos" value="1" {{ $soloNoLeidos ? 'checked' : '' }} class="rounded text-emerald-600">
                <span>Solo no leídos</span>
            </label>

            <div class="flex items-center gap-1.5">
                <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-lg transition">
                    Filtrar
                </button>
                @if($busqueda !== '' || $filtroTipo !== 'TODOS' || $soloNoLeidos)
                    <a href="{{ route('whatsapp.index') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-lg transition">
                        Limpiar
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Bandeja dividida: Lista de conversaciones + Historial tipo chat -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

        <!-- Columna izquierda: Lista de conversaciones -->
        <div class="lg:col-span-4 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-600 uppercase tracking-wider flex items-center justify-between">
                <span>Conversaciones</span>
                <span class="font-mono text-slate-400">{{ $conversaciones->count() }}</span>
            </div>

            <div class="divide-y divide-slate-100 max-h-[600px] overflow-y-auto">
                @forelse($conversaciones as $conv)
                    @php
                        $esActiva = $telActivo === $conv->telefono_normalizado;
                        $telDisp = strlen($conv->telefono_normalizado) === 8
                            ? substr($conv->telefono_normalizado, 0, 4) . '-' . substr($conv->telefono_normalizado, 4)
                            : $conv->telefono_origen;
                    @endphp
                    <a href="{{ route('whatsapp.index', array_filter(['tel' => $conv->telefono_normalizado, 'tipo' => $filtroTipo !== 'TODOS' ? $filtroTipo : null, 'no_leidos' => $soloNoLeidos ? 1 : null, 'search' => $busqueda !== '' ? $busqueda : null])) }}"
                       class="block px-4 py-3.5 transition {{ $esActiva ? 'bg-emerald-50/80 border-l-4 border-emerald-600' : 'hover:bg-slate-50' }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <div class="font-bold text-sm text-slate-900 truncate">
                                    {{ $conv->entidad_nombre ?: ($conv->nombre_perfil_wa ?: $telDisp) }}
                                </div>
                                <div class="text-[11px] text-slate-500 font-mono flex items-center gap-1.5 mt-0.5">
                                    <i class="fa-brands fa-whatsapp text-emerald-500"></i>
                                    <span>{{ $telDisp }}</span>
                                    @if($conv->tipo_entidad === 'CLIENTE')
                                        <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9px] font-bold font-sans">CLIENTE</span>
                                    @elseif($conv->tipo_entidad === 'PROSPECTO')
                                        <span class="px-1.5 py-0.5 rounded bg-brand-100 text-brand-800 text-[9px] font-bold font-sans">PROSPECTO</span>
                                    @else
                                        <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-bold font-sans">NUEVO</span>
                                    @endif
                                </div>
                            </div>

                            <div class="text-right shrink-0">
                                <div class="text-[10px] text-slate-400 font-mono">
                                    {{ \Carbon\Carbon::parse($conv->fecha_mensaje)->format('d/m H:i') }}
                                </div>
                                @if((int) $conv->no_leidos > 0)
                                    <span class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full bg-emerald-600 text-white text-[10px] font-bold mt-1">
                                        {{ $conv->no_leidos }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <p class="text-xs text-slate-600 truncate mt-1.5">
                            {{ $conv->cuerpo ?: '[' . strtoupper($conv->tipo_contenido) . ']' }}
                        </p>
                    </a>
                @empty
                    <div class="p-8 text-center text-xs text-slate-400">
                        <i class="fa-brands fa-whatsapp text-3xl text-slate-300 mb-2 block"></i>
                        Aún no se han recibido mensajes de WhatsApp en el CRM.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Columna derecha: Historial de mensajes de la conversación activa -->
        <div class="lg:col-span-8 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden flex flex-col min-h-[460px]">
            @if($conversacionActiva)
                @php
                    $telActivoFmt = strlen($conversacionActiva->telefono_normalizado) === 8
                        ? substr($conversacionActiva->telefono_normalizado, 0, 4) . '-' . substr($conversacionActiva->telefono_normalizado, 4)
                        : $conversacionActiva->telefono_origen;
                @endphp

                <!-- Header del chat -->
                <div class="px-5 py-3.5 bg-steel-900 text-white flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="font-bold text-sm sm:text-base flex items-center flex-wrap gap-2">
                            <span>{{ $conversacionActiva->entidad_nombre ?: ($conversacionActiva->nombre_perfil_wa ?: $telActivoFmt) }}</span>
                            @if($conversacionActiva->entidad_codigo)
                                <span class="text-[11px] font-mono px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                                    {{ $conversacionActiva->entidad_codigo }}
                                </span>
                            @endif
                        </div>
                        <div class="text-[11px] text-slate-300 font-mono flex items-center gap-2 mt-0.5">
                            <span><i class="fa-brands fa-whatsapp text-emerald-400 mr-1"></i> {{ $conversacionActiva->telefono_origen }}</span>
                            @if($conversacionActiva->nombre_perfil_wa && $conversacionActiva->entidad_nombre)
                                <span class="text-slate-400">· Perfil WA: {{ $conversacionActiva->nombre_perfil_wa }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if((int) $conversacionActiva->no_leidos > 0)
                            <form method="POST" action="{{ route('whatsapp.marcar-leido', $conversacionActiva->telefono_normalizado) }}">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-700 hover:bg-slate-600 text-white transition">
                                    <i class="fa-solid fa-check-double mr-1 text-emerald-400"></i> Marcar leído
                                </button>
                            </form>
                        @endif

                        @if($conversacionActiva->tipo_entidad === 'PROSPECTO' && $conversacionActiva->id_entidad)
                            <a href="{{ route('prospectos.show', $conversacionActiva->id_entidad) }}"
                               class="px-3 py-1.5 rounded-lg text-xs font-bold bg-brand-600 hover:bg-brand-700 text-white transition">
                                <i class="fa-solid fa-user mr-1"></i> Ver Prospecto
                            </a>
                        @elseif($conversacionActiva->tipo_entidad === 'DESCONOCIDO')
                            <a href="{{ route('prospectos.create', ['whatsapp' => $telActivoFmt, 'nombre' => $conversacionActiva->nombre_perfil_wa ?: '']) }}"
                               class="px-3 py-1.5 rounded-lg text-xs font-bold bg-amber-500 hover:bg-amber-600 text-slate-950 transition shadow-sm">
                                <i class="fa-solid fa-user-plus mr-1"></i> Crear Prospecto con este número
                            </a>
                        @endif

                        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $conversacionActiva->telefono_origen) }}" target="_blank"
                           class="px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition">
                            <i class="fa-brands fa-whatsapp mr-1"></i> Abrir en WA
                        </a>
                    </div>
                </div>

                <!-- Mensajes -->
                <div class="flex-1 p-5 space-y-3 bg-slate-100/80 max-h-[500px] overflow-y-auto">
                    @foreach($mensajesActivos as $msg)
                        <div class="flex justify-start">
                            <div class="max-w-[85%] sm:max-w-[75%] rounded-2xl rounded-tl-sm bg-white border {{ $msg->leido ? 'border-slate-200' : 'border-emerald-400 ring-1 ring-emerald-200' }} px-4 py-2.5 shadow-sm">
                                @if($msg->tipo_contenido !== 'text')
                                    <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 mb-1 flex items-center gap-1">
                                        @if($msg->tipo_contenido === 'image') <i class="fa-regular fa-image"></i>
                                        @elseif($msg->tipo_contenido === 'audio') <i class="fa-solid fa-microphone"></i>
                                        @elseif($msg->tipo_contenido === 'document') <i class="fa-regular fa-file-lines"></i>
                                        @elseif($msg->tipo_contenido === 'location') <i class="fa-solid fa-location-dot"></i>
                                        @else <i class="fa-solid fa-paperclip"></i> @endif
                                        <span>{{ $msg->etiqueta_tipo_contenido }}</span>
                                    </div>
                                @endif

                                <p class="text-sm text-slate-800 whitespace-pre-line leading-relaxed">{{ $msg->cuerpo }}</p>

                                <div class="mt-1.5 flex items-center justify-end gap-2 text-[10px] text-slate-400 font-mono">
                                    @if(!$msg->leido)
                                        <span class="text-emerald-600 font-bold font-sans">Nuevo</span>
                                    @endif
                                    <span>{{ $msg->fecha_mensaje->format('d/m/Y h:i A') }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Footer informativo (Fase 1 solo lectura) -->
                <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 text-[11px] text-slate-500 flex items-center justify-between gap-2">
                    <span>
                        <i class="fa-solid fa-circle-info text-brand-600 mr-1"></i>
                        Historial en modo <strong>solo lectura</strong>. Para responder, usa <strong>Abrir en WA</strong>.
                    </span>
                    <span class="font-mono">{{ $mensajesActivos->count() }} mensaje(s)</span>
                </div>
            @else
                <div class="flex-1 flex flex-col items-center justify-center p-10 text-center text-slate-400">
                    <div class="w-16 h-16 rounded-full bg-emerald-50 text-emerald-500 flex items-center justify-center mb-3">
                        <i class="fa-brands fa-whatsapp text-3xl"></i>
                    </div>
                    <h2 class="text-sm font-bold text-slate-700">Selecciona una conversación</h2>
                    <p class="text-xs text-slate-500 mt-1 max-w-sm">
                        Cuando un cliente o prospecto escriba al WhatsApp empresarial, sus mensajes aparecerán aquí vinculados por número.
                    </p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
