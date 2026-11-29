@extends('layouts.app')

@section('title', 'Editar Prospecto - ' . $prospecto->nombre)

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <nav class="flex items-center space-x-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('prospectos.index') }}" class="hover:text-slate-800">Prospectos</a>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-300"></i>
                <a href="{{ route('prospectos.show', $prospecto->id) }}" class="hover:text-slate-800">{{ $prospecto->nombre }}</a>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-300"></i>
                <span class="text-slate-800 font-medium">Editar</span>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Editar Datos de Prospecto</h1>
        </div>
        <a href="{{ route('prospectos.show', $prospecto->id) }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
            <i class="fa-solid fa-arrow-left mr-1"></i> Volver a la ficha
        </a>
    </div>

    <form method="POST" action="{{ route('prospectos.update', $prospecto->id) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center">
                    <i class="fa-solid fa-address-card text-brand-600 mr-2"></i> Información Básica
                </h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Nombre del Contacto <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="nombre" value="{{ old('nombre', $prospecto->nombre) }}" required
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                </div>

                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Empresa / Taller
                    </label>
                    <input type="text" name="empresa" value="{{ old('empresa', $prospecto->empresa) }}"
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                </div>

                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        WhatsApp (Móvil)
                    </label>
                    <input type="text" name="whatsapp" value="{{ old('whatsapp', $prospecto->whatsapp) }}"
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                </div>

                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Teléfono Secundario
                    </label>
                    <input type="text" name="telefono" value="{{ old('telefono', $prospecto->telefono) }}"
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Correo Electrónico
                    </label>
                    <input type="email" name="correo" value="{{ old('correo', $prospecto->correo) }}"
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                </div>
            </div>
        </div>

        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-5" x-data="{ canal: '{{ old('canal_adquisicion', $prospecto->canal_adquisicion) }}' }">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center">
                    <i class="fa-solid fa-bullhorn text-brand-600 mr-2"></i> Canal y Estado
                </h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Estado del Prospecto</label>
                    <select name="estado" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                        <option value="NUEVO" {{ old('estado', $prospecto->estado) === 'NUEVO' ? 'selected' : '' }}>NUEVO</option>
                        <option value="EN_SEGUIMIENTO" {{ old('estado', $prospecto->estado) === 'EN_SEGUIMIENTO' ? 'selected' : '' }}>EN SEGUIMIENTO</option>
                        <option value="COTIZADO" {{ old('estado', $prospecto->estado) === 'COTIZADO' ? 'selected' : '' }}>COTIZADO</option>
                        <option value="CONVERTIDO" {{ old('estado', $prospecto->estado) === 'CONVERTIDO' ? 'selected' : '' }}>CONVERTIDO A CLIENTE</option>
                        <option value="DESCARTADO" {{ old('estado', $prospecto->estado) === 'DESCARTADO' ? 'selected' : '' }}>DESCARTADO</option>
                    </select>
                </div>

                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Vendedor Asignado</label>
                    <select name="id_usuario_asignado" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                        <option value="">Sin asignar</option>
                        @foreach($vendedores as $v)
                            <option value="{{ $v->id_usuario }}" {{ old('id_usuario_asignado', $prospecto->id_usuario_asignado) == $v->id_usuario ? 'selected' : '' }}>
                                {{ $v->nombre_completo ?: $v->username }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Canal de Adquisición</label>
                    <select name="canal_adquisicion" x-model="canal" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                        <option value="WHATSAPP">WhatsApp</option>
                        <option value="LLAMADA">Llamada telefónica</option>
                        <option value="VISITA">Visita de Calle</option>
                        <option value="TALLER_ALIADO">Taller Aliado</option>
                        <option value="RECOMENDACION">Recomendación</option>
                        <option value="REDES">Redes Sociales / Web</option>
                        <option value="OTRO">Otro</option>
                    </select>
                </div>

                <div class="sm:col-span-1" x-show="canal === 'TALLER_ALIADO'" x-cloak>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Taller Aliado Referente</label>
                    <select name="id_taller_referente" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                        <option value="">Seleccione taller...</option>
                        @foreach($talleres as $taller)
                            <option value="{{ $taller->id }}" {{ old('id_taller_referente', $prospecto->id_taller_referente) == $taller->id ? 'selected' : '' }}>
                                {{ $taller->nombre_taller }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="flex items-center space-x-2.5 p-3 rounded-lg bg-slate-50 border border-slate-200 cursor-pointer">
                        <input type="checkbox" name="acepta_boletin_tecnico" value="1" {{ old('acepta_boletin_tecnico', $prospecto->acepta_boletin_tecnico) ? 'checked' : '' }}
                            class="h-4 w-4 text-brand-600 focus:ring-brand-600 border-slate-300 rounded">
                        <span class="text-xs font-semibold text-slate-700">Consentimiento de Boletín Técnico y Novedades</span>
                    </label>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Notas / Material de Interés</label>
                    <textarea name="notas" rows="3" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">{{ old('notas', $prospecto->notas) }}</textarea>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end space-x-3">
            <a href="{{ route('prospectos.show', $prospecto->id) }}" class="px-5 py-2.5 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Cancelar
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold shadow-md">
                Guardar Cambios
            </button>
        </div>
    </form>
</div>
@endsection
