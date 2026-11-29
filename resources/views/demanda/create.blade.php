@extends('layouts.app')

@section('title', 'Reportar Demanda Sin Stock')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <nav class="flex items-center space-x-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('demanda.index') }}" class="hover:text-slate-800">Demanda Sin Stock</a>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-300"></i>
                <span class="text-slate-800 font-medium">Nuevo Registro</span>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Reportar Demanda Sin Existencia</h1>
            <p class="text-xs text-slate-500 mt-1">
                Registra materiales de acero, medidas especiales o calidades que los clientes solicitaron pero que no hay en bodega.
            </p>
        </div>
        <a href="{{ route('demanda.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
            <i class="fa-solid fa-arrow-left mr-1"></i> Cancelar
        </a>
    </div>

    <form method="POST" action="{{ route('demanda.store') }}" class="space-y-6" x-data="{ tipoEntidad: 'CLIENTE' }">
        @csrf

        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center">
                    <i class="fa-solid fa-boxes-packing text-brand-600 mr-2"></i> 1. Material y Medida Solicitada
                </h2>
            </div>

            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Descripción del Material / Calidad de Acero <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="descripcion_material" value="{{ old('descripcion_material') }}" required placeholder="Ej: Acero Bohler K-110 Redondo, Acero D2, SAE 4140, Plancha AR400..."
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-1">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            Medida Solicitada <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="medida_solicitada" value="{{ old('medida_solicitada') }}" required placeholder="Ej: 2 pulg x 1.5 metros"
                            class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                    </div>

                    <div class="sm:col-span-1">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            Cantidad Requerida <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" step="0.01" name="cantidad_solicitada" value="{{ old('cantidad_solicitada', 1) }}" required
                            class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                    </div>

                    <div class="sm:col-span-1">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            Unidad de Medida <span class="text-rose-500">*</span>
                        </label>
                        <select name="unidad_medida" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                            <option value="metros">Metros</option>
                            <option value="libras">Libras</option>
                            <option value="piezas">Piezas / Barras</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Motivo por el que no se atendió <span class="text-rose-500">*</span></label>
                    <select name="motivo" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                        <option value="SIN_EXISTENCIA">Sin Existencia en Bodega (Agotado total)</option>
                        <option value="MEDIDA_NO_DISPONIBLE">Medida No Disponible (Hay otra medida pero no la solicitada)</option>
                        <option value="TIEMPO_IMPORTACION_LARGO">Tiempo de Importación Largo (Cliente no puede esperar)</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm space-y-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center">
                    <i class="fa-solid fa-user-tag text-brand-600 mr-2"></i> 2. Solicitante y Vendedor
                </h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tipo de Solicitante</label>
                    <select name="tipo_entidad" x-model="tipoEntidad" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                        <option value="CLIENTE">Cliente Formal del ERP</option>
                        <option value="PROSPECTO">Prospecto (Lead)</option>
                    </select>
                </div>

                <div x-show="tipoEntidad === 'CLIENTE'">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Seleccionar Cliente</label>
                    <select name="id_entidad" :disabled="tipoEntidad !== 'CLIENTE'" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                        @foreach($clientes as $c)
                            <option value="{{ $c->id_cliente }}">[{{ $c->codigo }}] {{ $c->nombre }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="tipoEntidad === 'PROSPECTO'" x-cloak>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Seleccionar Prospecto</label>
                    <select name="id_entidad" :disabled="tipoEntidad !== 'PROSPECTO'" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                        @foreach($prospectos as $p)
                            <option value="{{ $p->id }}">{{ $p->nombre }} ({{ $p->empresa ?: 'Sin empresa' }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Vendedor que Recibió la Solicitud <span class="text-rose-500">*</span></label>
                    <select name="id_usuario" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                        @foreach($vendedores as $v)
                            <option value="{{ $v->id_usuario }}">
                                {{ $v->nombre_completo ?: $v->username }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Notas para Compras / Aplicación</label>
                    <textarea name="notas" rows="3" placeholder="Detalle si el cliente compraría periódicamente este material, urgencia o requisitos técnicos..."
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">{{ old('notas') }}</textarea>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end space-x-3">
            <a href="{{ route('demanda.index') }}" class="px-5 py-2.5 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Cancelar
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold shadow-md">
                <i class="fa-solid fa-floppy-disk mr-2"></i> Registrar Demanda Sin Stock
            </button>
        </div>
    </form>
</div>
@endsection
