@extends('layouts.app')

@section('title', 'Metas Comerciales')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">

    <div class="sm:flex sm:items-center sm:justify-between border-b border-slate-200 pb-4">
        <div>
            <nav class="flex items-center space-x-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-800">Dashboard</a>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-300"></i>
                <span class="text-slate-800 font-medium">Metas Comerciales</span>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Metas de Actividad y Facturación</h1>
            <p class="text-xs text-slate-500 mt-1">
                Configura los objetivos diarios de llamadas/visitas (30–50 contactos) y las metas mensuales de venta en USD para cada vendedor.
            </p>
        </div>

        <form method="GET" action="{{ route('metas.index') }}" class="mt-3 sm:mt-0 flex items-center space-x-2">
            <select name="mes" onchange="this.form.submit()" class="py-1.5 px-3 text-xs rounded-lg border border-slate-300 font-semibold focus:ring-2 focus:ring-brand-600 bg-white">
                @for($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" {{ $mes == $m ? 'selected' : '' }}>
                        {{ \Carbon\Carbon::create(2026, $m, 1)->locale('es')->monthName }}
                    </option>
                @endfor
            </select>

            <select name="anio" onchange="this.form.submit()" class="py-1.5 px-3 text-xs rounded-lg border border-slate-300 font-semibold focus:ring-2 focus:ring-brand-600 bg-white">
                @for($y = 2025; $y <= 2027; $y++)
                    <option value="{{ $y }}" {{ $anio == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endfor
            </select>
        </form>
    </div>

    <form method="POST" action="{{ route('metas.store') }}" class="space-y-6">
        @csrf
        <input type="hidden" name="mes" value="{{ $mes }}">
        <input type="hidden" name="anio" value="{{ $anio }}">

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between text-xs font-bold uppercase tracking-wider text-slate-700">
                <span>Vendedores en Cartera</span>
                <span>Periodo: {{ \Carbon\Carbon::create(2026, $mes, 1)->locale('es')->monthName }} {{ $anio }}</span>
            </div>

            <div class="divide-y divide-slate-200">
                @foreach($vendedores as $v)
                    @php
                        $m = $metas[$v->id_usuario] ?? null;
                    @endphp
                    <div class="p-5 flex flex-wrap items-center justify-between gap-4">
                        <div class="min-w-[200px]">
                            <div class="font-bold text-slate-900 text-sm">
                                {{ $v->nombre_completo ?: $v->username }}
                            </div>
                            <div class="text-[11px] text-slate-400 font-mono">
                                {{ $v->email }} | Cel: {{ $v->celular }}
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-4 text-xs">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">
                                    Meta Contactos / Día (Llamadas)
                                </label>
                                <div class="relative w-36">
                                    <input type="number" name="metas[{{ $v->id_usuario }}][meta_contactos_diarios]"
                                        value="{{ $m ? $m->meta_contactos_diarios : 30 }}" min="1" max="150" required
                                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 font-mono font-bold focus:ring-2 focus:ring-brand-600">
                                </div>
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">
                                    Meta Facturación Cerrada ($)
                                </label>
                                <div class="relative w-44">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 font-bold">$</span>
                                    <input type="number" step="0.01" name="metas[{{ $v->id_usuario }}][meta_monto_cerrado]"
                                        value="{{ $m ? $m->meta_monto_cerrado : '15000.00' }}" min="0" required
                                        class="w-full pl-7 pr-3 py-2 text-sm rounded-lg border border-slate-300 font-mono font-bold focus:ring-2 focus:ring-brand-600">
                                </div>
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">
                                    Meta Cotizada ($)
                                </label>
                                <div class="relative w-44">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 font-bold">$</span>
                                    <input type="number" step="0.01" name="metas[{{ $v->id_usuario }}][meta_monto_cotizado]"
                                        value="{{ $m ? $m->meta_monto_cotizado : '30000.00' }}" min="0"
                                        class="w-full pl-7 pr-3 py-2 text-sm rounded-lg border border-slate-300 font-mono focus:ring-2 focus:ring-brand-600">
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="p-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between">
                <span class="text-xs text-slate-500">
                    <i class="fa-solid fa-circle-info text-brand-600 mr-1"></i> Estos valores alimentan el semáforo de desempeño diario y mensual del Dashboard.
                </span>
                <button type="submit" class="px-6 py-2.5 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow transition">
                    <i class="fa-solid fa-floppy-disk mr-1.5"></i> Guardar Metas del Mes
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
