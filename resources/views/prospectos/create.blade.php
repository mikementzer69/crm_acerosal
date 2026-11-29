@extends('layouts.app')

@section('title', 'Nuevo Prospecto')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <!-- Encabezado con migas de pan -->
    <div class="flex items-center justify-between">
        <div>
            <nav class="flex items-center space-x-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('prospectos.index') }}" class="hover:text-slate-800">Prospectos</a>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-300"></i>
                <span class="text-slate-800 font-medium">Nuevo Prospecto Ligero</span>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Registro Rápido de Prospecto</h1>
            <p class="text-xs text-slate-500 mt-1">
                Crea el contacto solo con nombre y teléfono. No se requieren datos fiscales (NRC, NIT, Giro) hasta el momento de facturación.
            </p>
        </div>
        <a href="{{ route('prospectos.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
            <i class="fa-solid fa-arrow-left mr-1"></i> Cancelar
        </a>
    </div>

    <form method="POST" action="{{ route('prospectos.store') }}" class="space-y-6">
        @csrf

        <!-- Tarjeta de Datos de Contacto -->
        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center">
                    <i class="fa-solid fa-address-card text-brand-600 mr-2"></i> 1. Información Básica del Contacto
                </h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Nombre del Contacto <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="nombre" value="{{ old('nombre') }}" required placeholder="Ej: Ing. Mauricio Rivas"
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                </div>

                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Empresa / Taller / Negocio
                    </label>
                    <input type="text" name="empresa" value="{{ old('empresa') }}" placeholder="Ej: Industrias Metálicas Rivas"
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                </div>

                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        WhatsApp (Directo para mensajes)
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400 text-xs">
                            <i class="fa-brands fa-whatsapp text-emerald-500"></i>
                        </span>
                        <input type="text" name="whatsapp" value="{{ old('whatsapp') }}" placeholder="7000-0000"
                            class="w-full pl-8 pr-3 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                    </div>
                </div>

                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Teléfono Fijo / Secundario
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400 text-xs">
                            <i class="fa-solid fa-phone text-slate-400"></i>
                        </span>
                        <input type="text" name="telefono" value="{{ old('telefono') }}" placeholder="2200-0000"
                            class="w-full pl-8 pr-3 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Correo Electrónico
                    </label>
                    <input type="email" name="correo" value="{{ old('correo') }}" placeholder="contacto@empresa.com"
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                </div>
            </div>
        </div>

        <!-- Tarjeta de Atribución y Asignación -->
        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-5" x-data="{ canal: '{{ old('canal_adquisicion', 'WHATSAPP') }}' }">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center">
                    <i class="fa-solid fa-bullhorn text-brand-600 mr-2"></i> 2. Canal de Adquisición y Cartera
                </h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        ¿Cómo nos conoció? (Canal) <span class="text-rose-500">*</span>
                    </label>
                    <select name="canal_adquisicion" x-model="canal" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                        <option value="WHATSAPP">WhatsApp Empresarial</option>
                        <option value="LLAMADA">Llamada telefónica entrante</option>
                        <option value="VISITA">Visita de calle / Campo</option>
                        <option value="TALLER_ALIADO">Referido por Taller Aliado</option>
                        <option value="RECOMENDACION">Recomendación de cliente</option>
                        <option value="REDES">Redes Sociales / Web</option>
                        <option value="OTRO">Otro canal</option>
                    </select>
                </div>

                <div class="sm:col-span-1" x-show="canal === 'TALLER_ALIADO'" x-cloak>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Taller Aliado que lo recomendó
                    </label>
                    <select name="id_taller_referente" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                        <option value="">Seleccione el taller...</option>
                        @foreach($talleres as $taller)
                            <option value="{{ $taller->id }}" {{ old('id_taller_referente') == $taller->id ? 'selected' : '' }}>
                                {{ $taller->nombre_taller }} ({{ $taller->propietario_contacto }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Vendedor Responsable (Cartera)
                    </label>
                    <select name="id_usuario_asignado" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                        <option value="">Sin asignar por ahora</option>
                        @foreach($vendedores as $v)
                            <option value="{{ $v->id_usuario }}" {{ old('id_usuario_asignado') == $v->id_usuario ? 'selected' : '' }}>
                                {{ $v->nombre_completo ?: $v->username }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="flex items-center space-x-2.5 p-3 rounded-lg bg-slate-50 border border-slate-200 cursor-pointer hover:bg-slate-100 transition">
                        <input type="checkbox" name="acepta_boletin_tecnico" value="1" {{ old('acepta_boletin_tecnico') ? 'checked' : '' }}
                            class="h-4 w-4 text-brand-600 focus:ring-brand-600 border-slate-300 rounded">
                        <div class="text-xs">
                            <span class="font-bold text-slate-800">Consentimiento de Boletín Técnico y Novedades</span>
                            <p class="text-slate-500">El cliente autoriza recibir fichas técnicas de aceros y novedades comerciales por WhatsApp/Correo (Cumplimiento de datos).</p>
                        </div>
                    </label>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Notas Generales / Materiales de interés
                    </label>
                    <textarea name="notas" rows="2" placeholder="Ej: Preguntó por barras redondas de 4140 bonificado o flechas inoxidables..."
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">{{ old('notas') }}</textarea>
                </div>
            </div>
        </div>

        <!-- Tarjeta Opcional: Registrar Primera Interacción Inmediatamente -->
        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-4" x-data="{ registrarContacto: true }">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center">
                    <i class="fa-solid fa-phone-volume text-brand-600 mr-2"></i> 3. Registro Inmediato de Primer Contacto
                </h2>
                <label class="flex items-center space-x-2 text-xs font-semibold cursor-pointer">
                    <input type="checkbox" x-model="registrarContacto" class="rounded text-brand-600">
                    <span class="text-slate-700">Registrar en bitácora ahora</span>
                </label>
            </div>

            <div x-show="registrarContacto" class="space-y-4 pt-1" x-cloak>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            ¿Quién atendió o digitó la llamada? (Digitador)
                        </label>
                        <select name="primer_contacto_digitador" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                            @foreach($vendedores as $v)
                                <option value="{{ $v->id_usuario }}" {{ old('primer_contacto_digitador') == $v->id_usuario ? 'selected' : '' }}>
                                    {{ $v->nombre_completo ?: $v->username }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[10px] text-slate-400 mt-1">
                            Permite separar quién digitó (ej. Karina/Rosmery) de a quién pertenece la cartera (ej. Julio en calle).
                        </p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            Motivo / Asunto
                        </label>
                        <input type="text" name="primer_contacto_asunto" value="{{ old('primer_contacto_asunto', 'Llamada inicial de cotización') }}"
                            class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            Detalle de la conversación o requerimiento
                        </label>
                        <textarea name="primer_contacto_detalle" rows="2" placeholder="Detalle qué solicitó el cliente, medidas, urgencia o acuerdo alcanzado..."
                            class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">{{ old('primer_contacto_detalle') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Botones de Acción -->
        <div class="flex items-center justify-end space-x-3 pt-2">
            <a href="{{ route('prospectos.index') }}" class="px-5 py-2.5 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                Cancelar
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold shadow-md transition">
                <i class="fa-solid fa-floppy-disk mr-2"></i> Guardar Prospecto
            </button>
        </div>
    </form>
</div>
@endsection
