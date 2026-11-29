@extends('layouts.app')

@section('title', 'Nuevo Taller Aliado')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <nav class="flex items-center space-x-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('talleres.index') }}" class="hover:text-slate-800">Talleres Aliados</a>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-300"></i>
                <span class="text-slate-800 font-medium">Nuevo Taller</span>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Afiliar Nuevo Taller Aliado</h1>
            <p class="text-xs text-slate-500 mt-1">
                Registra talleres mecánicos, de torno o soldadura que puedan referir clientes o recibir promociones.
            </p>
        </div>
        <a href="{{ route('talleres.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
            <i class="fa-solid fa-arrow-left mr-1"></i> Cancelar
        </a>
    </div>

    <form method="POST" action="{{ route('talleres.store') }}" class="space-y-6">
        @csrf

        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center">
                    <i class="fa-solid fa-wrench text-brand-600 mr-2"></i> Datos del Taller
                </h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Nombre del Taller / Empresa <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="nombre_taller" value="{{ old('nombre_taller') }}" required placeholder="Ej: Maquinados Industriales del Centro"
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                </div>

                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Propietario / Maestro de Taller <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="propietario_contacto" value="{{ old('propietario_contacto') }}" required placeholder="Ej: Don Manuel Guzmán"
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                </div>

                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Teléfono <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="telefono" value="{{ old('telefono') }}" required placeholder="2200-0000"
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                </div>

                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        WhatsApp Móvil
                    </label>
                    <input type="text" name="whatsapp" value="{{ old('whatsapp') }}" placeholder="7000-0000"
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Dirección del Taller
                    </label>
                    <input type="text" name="direccion" value="{{ old('direccion') }}" placeholder="Calle, número, municipio..."
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                </div>

                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Vendedor / Gestor de la Alianza
                    </label>
                    <select name="id_usuario_gestor" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                        <option value="">Seleccione vendedor...</option>
                        @foreach($vendedores as $v)
                            <option value="{{ $v->id_usuario }}" {{ old('id_usuario_gestor') == $v->id_usuario ? 'selected' : '' }}>
                                {{ $v->nombre_completo ?: $v->username }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Acuerdo / Beneficio Ofrecido
                    </label>
                    <input type="text" name="comision_o_beneficio" value="{{ old('comision_o_beneficio') }}" placeholder="Ej: 5% descuento o catálogo gratis"
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                </div>

                <div class="sm:col-span-2 p-3 bg-slate-50 rounded-lg border border-slate-200" x-data="{ entregado: {{ old('material_promocional_entregado') ? 'true' : 'false' }} }">
                    <label class="flex items-center space-x-2 text-xs font-semibold text-slate-800 cursor-pointer">
                        <input type="checkbox" name="material_promocional_entregado" value="1" x-model="entregado" class="rounded text-brand-600">
                        <span>¿Se le entregó material promocional (calcomanía en fachada, afiche o gorra)?</span>
                    </label>

                    <div x-show="entregado" class="mt-2 pt-2 border-t border-slate-200 text-xs" x-cloak>
                        <label class="block text-slate-600 mb-1">Fecha de entrega:</label>
                        <input type="date" name="fecha_entrega_material" value="{{ old('fecha_entrega_material', now()->toDateString()) }}"
                            class="py-1 px-2.5 text-xs rounded border border-slate-300">
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Notas / Especialidad del Taller</label>
                    <textarea name="notas" rows="2" placeholder="Especialidades: torno, fresadora, soldadura TIG, tipo de maquinaria que reparan..."
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">{{ old('notas') }}</textarea>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end space-x-3">
            <a href="{{ route('talleres.index') }}" class="px-5 py-2.5 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Cancelar
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold shadow-md">
                <i class="fa-solid fa-floppy-disk mr-2"></i> Afiliar Taller
            </button>
        </div>
    </form>
</div>
@endsection
