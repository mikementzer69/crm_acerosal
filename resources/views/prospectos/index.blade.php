@extends('layouts.app')

@section('title', 'Prospectos (Leads)')

@section('content')
<div class="space-y-6">

    <!-- Encabezado de página -->
    <div class="sm:flex sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Prospectos y Clientes Potenciales</h1>
            <p class="text-sm text-slate-500 mt-1">
                Gestión ágil de contactos pre-cotización sin requerimiento de datos fiscales inmediatos.
            </p>
        </div>
        <div class="mt-4 sm:mt-0">
            <a href="{{ route('prospectos.create') }}" class="inline-flex items-center px-4 py-2.5 rounded-lg text-sm font-semibold bg-brand-600 hover:bg-brand-700 text-white shadow-sm transition">
                <i class="fa-solid fa-user-plus mr-2"></i> Crear Prospecto
            </a>
        </div>
    </div>

    <!-- Tarjetas de Métricas -->
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        <a href="{{ route('prospectos.index') }}" class="p-3.5 bg-white rounded-xl border border-slate-200 hover:border-brand-600 transition shadow-sm">
            <span class="text-xs font-medium text-slate-500 uppercase tracking-wider">Total</span>
            <div class="text-xl font-bold text-slate-900 mt-1">{{ $stats['total'] }}</div>
        </a>
        <a href="{{ route('prospectos.index', ['estado' => 'NUEVO']) }}" class="p-3.5 bg-white rounded-xl border border-slate-200 hover:border-brand-600 transition shadow-sm">
            <span class="text-xs font-medium text-sky-600 uppercase tracking-wider">Nuevos</span>
            <div class="text-xl font-bold text-sky-700 mt-1">{{ $stats['nuevos'] }}</div>
        </a>
        <a href="{{ route('prospectos.index', ['estado' => 'EN_SEGUIMIENTO']) }}" class="p-3.5 bg-white rounded-xl border border-slate-200 hover:border-brand-600 transition shadow-sm">
            <span class="text-xs font-medium text-amber-600 uppercase tracking-wider">En Seguimiento</span>
            <div class="text-xl font-bold text-amber-700 mt-1">{{ $stats['en_seguimiento'] }}</div>
        </a>
        <a href="{{ route('prospectos.index', ['estado' => 'COTIZADO']) }}" class="p-3.5 bg-white rounded-xl border border-slate-200 hover:border-brand-600 transition shadow-sm">
            <span class="text-xs font-medium text-purple-600 uppercase tracking-wider">Cotizados</span>
            <div class="text-xl font-bold text-purple-700 mt-1">{{ $stats['cotizados'] }}</div>
        </a>
        <a href="{{ route('prospectos.index', ['estado' => 'CONVERTIDO']) }}" class="p-3.5 bg-white rounded-xl border border-slate-200 hover:border-brand-600 transition shadow-sm col-span-2 sm:col-span-1">
            <span class="text-xs font-medium text-emerald-600 uppercase tracking-wider">Clientes ERP</span>
            <div class="text-xl font-bold text-emerald-700 mt-1">{{ $stats['convertidos'] }}</div>
        </a>
    </div>

    <!-- Filtros de Búsqueda -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('prospectos.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-4">
                <label class="block text-xs font-medium text-slate-600 mb-1">Buscar por Nombre, Empresa, Teléfono...</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Ej. Mauricio, 71223344, Rivas..." 
                        class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600 focus:border-transparent">
                </div>
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-600 mb-1">Estado</label>
                <select name="estado" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                    <option value="">Todos los estados</option>
                    <option value="NUEVO" {{ request('estado') === 'NUEVO' ? 'selected' : '' }}>NUEVO</option>
                    <option value="EN_SEGUIMIENTO" {{ request('estado') === 'EN_SEGUIMIENTO' ? 'selected' : '' }}>EN SEGUIMIENTO</option>
                    <option value="COTIZADO" {{ request('estado') === 'COTIZADO' ? 'selected' : '' }}>COTIZADO</option>
                    <option value="CONVERTIDO" {{ request('estado') === 'CONVERTIDO' ? 'selected' : '' }}>CONVERTIDO</option>
                    <option value="DESCARTADO" {{ request('estado') === 'DESCARTADO' ? 'selected' : '' }}>DESCARTADO</option>
                </select>
            </div>

            <div class="sm:col-span-3">
                <label class="block text-xs font-medium text-slate-600 mb-1">Vendedor Asignado</label>
                <select name="vendedor" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                    <option value="">Cualquier vendedor</option>
                    @foreach($vendedores as $v)
                        <option value="{{ $v->id_usuario }}" {{ request('vendedor') == $v->id_usuario ? 'selected' : '' }}>
                            {{ $v->nombre_completo ?: $v->username }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-600 mb-1">Canal</label>
                <select name="canal" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                    <option value="">Cualquier canal</option>
                    <option value="WHATSAPP" {{ request('canal') === 'WHATSAPP' ? 'selected' : '' }}>WhatsApp</option>
                    <option value="LLAMADA" {{ request('canal') === 'LLAMADA' ? 'selected' : '' }}>Llamada</option>
                    <option value="VISITA" {{ request('canal') === 'VISITA' ? 'selected' : '' }}>Visita Calle</option>
                    <option value="TALLER_ALIADO" {{ request('canal') === 'TALLER_ALIADO' ? 'selected' : '' }}>Taller Aliado</option>
                </select>
            </div>

            <div class="sm:col-span-1 flex space-x-1">
                <button type="submit" class="w-full py-2 px-3 bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold rounded-lg transition" title="Filtrar">
                    <i class="fa-solid fa-filter"></i>
                </button>
                @if(request()->anyFilled(['search', 'estado', 'vendedor', 'canal']))
                    <a href="{{ route('prospectos.index') }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 text-sm font-semibold rounded-lg transition" title="Limpiar">
                        <i class="fa-solid fa-xmark"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabla de Prospectos -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase font-semibold">
                    <tr>
                        <th class="px-5 py-3.5">Prospecto / Contacto</th>
                        <th class="px-5 py-3.5">Canal y Referente</th>
                        <th class="px-5 py-3.5">Vendedor Asignado</th>
                        <th class="px-5 py-3.5 text-center">Boletín</th>
                        <th class="px-5 py-3.5">Estado</th>
                        <th class="px-5 py-3.5 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($prospectos as $prospecto)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-4">
                                <div class="font-bold text-slate-900">
                                    <a href="{{ route('prospectos.show', $prospecto->id) }}" class="hover:text-brand-600">
                                        {{ $prospecto->nombre }}
                                    </a>
                                </div>
                                @if($prospecto->empresa)
                                    <div class="text-xs text-slate-500 font-medium flex items-center mt-0.5">
                                        <i class="fa-regular fa-building text-[10px] mr-1 text-slate-400"></i>
                                        {{ $prospecto->empresa }}
                                    </div>
                                @endif
                                <div class="flex items-center space-x-3 mt-1.5 text-xs text-slate-500">
                                    @if($prospecto->whatsapp)
                                        <a href="https://wa.me/503{{ preg_replace('/[^0-9]/', '', $prospecto->whatsapp) }}" target="_blank" 
                                           class="inline-flex items-center text-emerald-600 hover:text-emerald-700 font-medium">
                                            <i class="fa-brands fa-whatsapp mr-1 text-emerald-500"></i> {{ $prospecto->whatsapp }}
                                        </a>
                                    @endif
                                    @if($prospecto->telefono && $prospecto->telefono !== $prospecto->whatsapp)
                                        <span class="inline-flex items-center text-slate-600">
                                            <i class="fa-solid fa-phone text-[10px] mr-1 text-slate-400"></i> {{ $prospecto->telefono }}
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-700">
                                    @if($prospecto->canal_adquisicion === 'WHATSAPP')
                                        <i class="fa-brands fa-whatsapp text-emerald-500 mr-1.5"></i> WhatsApp
                                    @elseif($prospecto->canal_adquisicion === 'LLAMADA')
                                        <i class="fa-solid fa-phone text-blue-500 mr-1.5"></i> Llamada
                                    @elseif($prospecto->canal_adquisicion === 'VISITA')
                                        <i class="fa-solid fa-person-walking text-amber-500 mr-1.5"></i> Visita Calle
                                    @elseif($prospecto->canal_adquisicion === 'TALLER_ALIADO')
                                        <i class="fa-solid fa-wrench text-rose-500 mr-1.5"></i> Taller Aliado
                                    @else
                                        {{ $prospecto->canal_adquisicion }}
                                    @endif
                                </span>
                                @if($prospecto->tallerReferente)
                                    <div class="text-[11px] text-slate-500 mt-1 truncate max-w-[180px]" title="{{ $prospecto->tallerReferente->nombre_taller }}">
                                        Ref: {{ $prospecto->tallerReferente->nombre_taller }}
                                    </div>
                                @endif
                            </td>

                            <td class="px-5 py-4">
                                @if($prospecto->vendedorAsignado)
                                    <div class="text-xs font-semibold text-slate-800">
                                        {{ $prospecto->vendedorAsignado->nombre_completo ?: $prospecto->vendedorAsignado->username }}
                                    </div>
                                    <div class="text-[10px] text-slate-400 font-mono">
                                        {{ $prospecto->vendedorAsignado->email }}
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400 italic">Sin asignar</span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-center">
                                @if($prospecto->acepta_boletin_tecnico)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-100 text-emerald-800" title="Acepta boletín técnico (Cumplimiento de datos)">
                                        <i class="fa-solid fa-check mr-1 text-[9px]"></i> SÍ
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-slate-100 text-slate-500">
                                        NO
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4">
                                @if($prospecto->estado === 'NUEVO')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-sky-100 text-sky-800">
                                        <i class="fa-solid fa-sparkles mr-1 text-[10px]"></i> NUEVO
                                    </span>
                                @elseif($prospecto->estado === 'EN_SEGUIMIENTO')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                        <i class="fa-solid fa-clock-rotate-left mr-1 text-[10px]"></i> SEGUIMIENTO
                                    </span>
                                @elseif($prospecto->estado === 'COTIZADO')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-purple-100 text-purple-800">
                                        <i class="fa-solid fa-file-invoice mr-1 text-[10px]"></i> COTIZADO
                                    </span>
                                @elseif($prospecto->estado === 'CONVERTIDO')
                                    <div>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                            <i class="fa-solid fa-circle-check mr-1 text-[10px]"></i> CLIENTE ERP
                                        </span>
                                        @if($prospecto->clienteConvertido)
                                            <div class="text-[11px] font-mono font-bold text-slate-700 mt-0.5">
                                                [{{ $prospecto->clienteConvertido->codigo }}]
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">
                                        {{ $prospecto->estado }}
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-right">
                                <div class="flex items-center justify-end space-x-2">
                                    <a href="{{ route('prospectos.show', $prospecto->id) }}" class="p-1.5 text-slate-500 hover:text-brand-600 hover:bg-slate-100 rounded-lg transition" title="Ver ficha y bitácora">
                                        <i class="fa-solid fa-arrow-right text-sm"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-500">
                                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                    <i class="fa-solid fa-users-slash text-xl"></i>
                                </div>
                                <p class="text-sm font-medium text-slate-600">No se encontraron prospectos con los filtros actuales.</p>
                                <a href="{{ route('prospectos.create') }}" class="inline-block mt-3 text-xs font-semibold text-brand-600 hover:underline">
                                    + Registrar nuevo prospecto
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($prospectos->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $prospectos->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
