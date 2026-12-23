@props([
    'mensajes' => collect(),
    'titulo' => 'Historial de WhatsApp',
    'telefonoLink' => null,
])

@php
    $cantidadWa = $mensajes ? $mensajes->count() : 0;
    $noLeidosWa = $mensajes ? $mensajes->where('leido', false)->count() : 0;
@endphp

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden" x-data="{ waAbierto: {{ $cantidadWa > 0 ? 'true' : 'false' }} }">
    <div class="px-5 py-3.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 bg-emerald-50/40 cursor-pointer"
         @click="waAbierto = !waAbierto">
        <div class="flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-emerald-600 text-white flex items-center justify-center text-sm shadow-sm">
                <i class="fa-brands fa-whatsapp"></i>
            </span>
            <div>
                <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                    <span>{{ $titulo }}</span>
                    <span class="font-mono text-[10px] px-2 py-0.5 rounded-full bg-white border border-slate-200 text-slate-600">{{ $cantidadWa }}</span>
                    @if($noLeidosWa > 0)
                        <span class="text-[10px] px-2 py-0.5 rounded-full bg-emerald-600 text-white font-bold">{{ $noLeidosWa }} nuevo(s)</span>
                    @endif
                </h2>
                <p class="text-[11px] text-slate-500">Mensajes entrantes registrados automáticamente desde WhatsApp (solo lectura).</p>
            </div>
        </div>

        <div class="flex items-center gap-2" @click.stop>
            @if($telefonoLink && $cantidadWa > 0)
                <a href="{{ route('whatsapp.index', ['tel' => \App\Services\WhatsappCrmService::normalizarTelefono($telefonoLink)]) }}"
                   class="text-[11px] font-bold text-emerald-700 hover:underline px-2 py-1">
                    Abrir en bandeja →
                </a>
            @endif
            <button type="button" @click="waAbierto = !waAbierto" class="p-1 text-slate-400 hover:text-slate-700">
                <i class="fa-solid fa-chevron-down text-xs transition-transform" :class="waAbierto ? 'rotate-180' : ''"></i>
            </button>
        </div>
    </div>

    <div x-show="waAbierto" x-cloak class="p-4 bg-slate-50/70">
        @if($cantidadWa > 0)
            <div class="space-y-2.5 max-h-80 overflow-y-auto pr-1">
                @foreach($mensajes as $msg)
                    <div class="rounded-xl rounded-tl-sm bg-white border {{ $msg->leido ? 'border-slate-200' : 'border-emerald-400' }} px-3.5 py-2.5 shadow-sm max-w-[92%]">
                        @if($msg->tipo_contenido !== 'text')
                            <div class="text-[10px] font-bold uppercase text-emerald-700 mb-0.5">
                                <i class="fa-solid fa-paperclip mr-1"></i>{{ $msg->etiqueta_tipo_contenido }}
                            </div>
                        @endif
                        <p class="text-xs text-slate-800 whitespace-pre-line leading-relaxed">{{ $msg->cuerpo }}</p>
                        <div class="mt-1 flex items-center justify-end gap-2 text-[10px] text-slate-400 font-mono">
                            @if(!$msg->leido)
                                <span class="text-emerald-600 font-bold font-sans">Nuevo</span>
                            @endif
                            <span>{{ $msg->fecha_mensaje->format('d/m/Y h:i A') }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-center text-xs text-slate-400 py-3">
                No hay mensajes de WhatsApp registrados todavía para este contacto.
            </p>
        @endif
    </div>
</div>
