@extends('layouts.app')

@section('title', 'Registrar Contacto')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <nav class="flex items-center space-x-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('interacciones.index') }}" class="hover:text-slate-800">Bitácora</a>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-300"></i>
                <span class="text-slate-800 font-medium">Nuevo Contacto</span>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Registrar Contacto / Actividad</h1>
            <p class="text-xs text-slate-500 mt-1">
                Suma a la meta diaria de 30–50 contactos. Soporta llamadas en nombre de otros vendedores (ej. Julio en calle digitado por Karina).
            </p>
        </div>
        <a href="{{ route('interacciones.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
            <i class="fa-solid fa-arrow-left mr-1"></i> Cancelar
        </a>
    </div>

    <form method="POST" action="{{ route('interacciones.store') }}" class="space-y-6" x-data="{ entidadTipo: 'PROSPECTO', seguimiento: false }">
        @csrf

        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center">
                    <i class="fa-solid fa-user-tag text-brand-600 mr-2"></i> 1. Destinatario del Contacto
                </h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">¿A quién contactó?</label>
                    <select name="tipo_entidad" x-model="entidadTipo" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 font-semibold focus:ring-2 focus:ring-brand-600">
                        <option value="PROSPECTO">A un Prospecto (Lead pre-cotización)</option>
                        <option value="CLIENTE">A un Cliente existente del ERP</option>
                    </select>
                </div>

                <div x-show="entidadTipo === 'PROSPECTO'">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Seleccionar Prospecto</label>
                    <select name="id_entidad" :disabled="entidadTipo !== 'PROSPECTO'" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                        @foreach($prospectos as $p)
                            <option value="{{ $p->id }}">{{ $p->nombre }} {{ $p->empresa ? "({$p->empresa})" : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="entidadTipo === 'CLIENTE'" x-cloak>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Seleccionar Cliente ERP</label>
                    <select name="id_entidad" :disabled="entidadTipo !== 'CLIENTE'" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                        @foreach($clientes as $c)
                            <option value="{{ $c->id_cliente }}">[{{ $c->codigo }}] {{ $c->nombre }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center">
                    <i class="fa-solid fa-phone-volume text-brand-600 mr-2"></i> 2. Datos de la Gestión
                </h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Medio / Canal</label>
                    <select name="canal" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                        <option value="LLAMADA_SALIENTE">Llamada Saliente</option>
                        <option value="LLAMADA_ENTRANTE">Llamada Entrante</option>
                        <option value="WHATSAPP">WhatsApp</option>
                        <option value="VISITA_CALLE">Visita de Calle</option>
                        <option value="CORREO">Correo Electrónico</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Fecha y Hora</label>
                    <input type="datetime-local" name="fecha_interaccion" value="{{ now()->format('Y-m-d\TH:i') }}"
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Vendedor Responsable (Cartera)
                    </label>
                    <select name="id_usuario_cartera" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                        @foreach($vendedores as $v)
                            <option value="{{ $v->id_usuario }}">
                                {{ $v->nombre_completo ?: $v->username }}
                            </option>
                        @endforeach
                    </select>
                    <p class="text-[10px] text-slate-400 mt-1">A quién se le cuenta para su meta diaria.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        ¿Quién está digitando?
                    </label>
                    <select name="id_usuario_registro" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                        @foreach($vendedores as $v)
                            <option value="{{ $v->id_usuario }}">
                                {{ $v->nombre_completo ?: $v->username }}
                            </option>
                        @endforeach
                    </select>
                    <p class="text-[10px] text-slate-400 mt-1">Vendedora en oficina que toma el reporte.</p>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Asunto de la Llamada / Contacto <span class="text-rose-500">*</span></label>
                    <input type="text" name="asunto" required placeholder="Ej: Seguimiento a cotización de planchas de acero"
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Detalle de la Conversación <span class="text-rose-500">*</span></label>
                    <textarea name="detalle" rows="3" required placeholder="Qué se habló, necesidades de corte, dudas de precio, o acuerdos..."
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600"></textarea>
                </div>

                <div class="sm:col-span-2 p-3 bg-slate-50 rounded-lg border border-slate-200">
                    <label class="flex items-center space-x-2 text-xs font-semibold text-slate-800 cursor-pointer">
                        <input type="checkbox" name="requiere_seguimiento" value="1" x-model="seguimiento" class="rounded text-brand-600">
                        <span>Requiere seguimiento (Crear tarea automática de SLA en días hábiles)</span>
                    </label>

                    <div x-show="seguimiento" class="mt-2 pt-2 border-t border-slate-200 text-xs" x-cloak>
                        <label class="block text-slate-600 mb-1">Programar próxima llamada en:</label>
                        <select name="dias_habiles_seguimiento" class="py-1 px-2 text-xs rounded border border-slate-300">
                            <option value="2">2 días hábiles</option>
                            <option value="3" selected>3 días hábiles (SLA estándar)</option>
                            <option value="5">5 días hábiles</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end space-x-3">
            <a href="{{ route('interacciones.index') }}" class="px-5 py-2.5 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Cancelar
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold shadow-md">
                <i class="fa-solid fa-floppy-disk mr-2"></i> Guardar en Bitácora
            </button>
        </div>
    </form>
</div>
@endsection
