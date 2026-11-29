@extends('layouts.app')

@section('title', 'Talleres Aliados')

@section('content')
<div class="space-y-6">

    <!-- Encabezado -->
    <div class="sm:flex sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Red de Talleres Aliados</h1>
            <p class="text-sm text-slate-500 mt-1">
                Catálogo de talleres mecánicos e industriales afiliados, control de material publicitario (calcomanías) y prospectos referidos.
            </p>
        </div>
        <div class="mt-4 sm:mt-0">
            <a href="{{ route('talleres.create') }}" class="inline-flex items-center px-4 py-2.5 rounded-lg text-sm font-semibold bg-brand-600 hover:bg-brand-700 text-white shadow-sm transition">
                <i class="fa-solid fa-plus mr-2"></i> Nuevo Taller Aliado
            </a>
        </div>
    </div>

    <!-- Tabla de Talleres -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase font-semibold">
                    <tr>
                        <th class="px-5 py-3.5">Taller / Propietario</th>
                        <th class="px-5 py-3.5">Contacto</th>
                        <th class="px-5 py-3.5 text-center">Material Promocional</th>
                        <th class="px-5 py-3.5 text-center">Prospectos Referidos</th>
                        <th class="px-5 py-3.5">Gestor Comercial</th>
                        <th class="px-5 py-3.5">Beneficio / Comisión</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($talleres as $taller)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-4">
                                <div class="font-bold text-slate-900 text-sm">
                                    {{ $taller->nombre_taller }}
                                </div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    <i class="fa-regular fa-user text-slate-400 mr-1"></i> {{ $taller->propietario_contacto }}
                                </div>
                                @if($taller->direccion)
                                    <div class="text-[11px] text-slate-400 mt-0.5">
                                        <i class="fa-solid fa-location-dot text-slate-300 mr-1"></i> {{ $taller->direccion }}
                                    </div>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-xs">
                                <div><i class="fa-solid fa-phone text-slate-400 mr-1"></i> {{ $taller->telefono }}</div>
                                @if($taller->whatsapp)
                                    <a href="https://wa.me/503{{ preg_replace('/[^0-9]/', '', $taller->whatsapp) }}" target="_blank"
                                       class="text-emerald-600 font-semibold hover:underline inline-flex items-center mt-1">
                                        <i class="fa-brands fa-whatsapp text-emerald-500 mr-1"></i> {{ $taller->whatsapp }}
                                    </a>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-center">
                                @if($taller->material_promocional_entregado)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800" title="Calcomanía/afiches entregados">
                                        <i class="fa-solid fa-certificate mr-1 text-emerald-600"></i> Calcomanía instalada
                                    </span>
                                    @if($taller->fecha_entrega_material)
                                        <div class="text-[10px] text-slate-400 mt-0.5">{{ $taller->fecha_entrega_material->format('d/m/Y') }}</div>
                                    @endif
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-500">
                                        Pendiente entrega
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-center">
                                <a href="{{ route('prospectos.index', ['canal' => 'TALLER_ALIADO']) }}" class="inline-flex items-center px-2.5 py-1 rounded-lg bg-brand-50 text-brand-700 font-bold text-xs hover:bg-brand-100 transition">
                                    <i class="fa-solid fa-users mr-1.5 text-brand-500"></i>
                                    {{ $taller->prospectosReferidos->count() }}
                                </a>
                            </td>

                            <td class="px-5 py-4 text-xs">
                                <div class="font-semibold text-slate-800">
                                    {{ $taller->gestor?->nombre_completo ?: $taller->gestor?->username }}
                                </div>
                            </td>

                            <td class="px-5 py-4 text-xs text-slate-600 max-w-xs">
                                {{ $taller->comision_o_beneficio ?: 'Sin beneficio registrado' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-500 text-xs">
                                No hay talleres aliados registrados todavía.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($talleres->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $talleres->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
