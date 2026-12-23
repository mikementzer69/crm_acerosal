@extends('layouts.app')

@section('title', 'Cotización ' . $cotizacion->numero_orden)

@section('content')
@php
    $seg = $cotizacion->seguimientoCrm;
    $esAnulada = $cotizacion->es_anulada;
    $esPerdida = !$esAnulada && $seg && $seg->estado_crm === 'PERDIDA';
    $esGanada = !$esAnulada && ($cotizacion->es_finalizada_erp || ($seg && $seg->estado_crm === 'GANADA'));
    $enEspera = !$esAnulada && !$esPerdida && !$esGanada;
@endphp

<div class="space-y-6" x-data="{ modalPerdida: false, modalSeguimiento: false, modalDemanda: false }">

    <!-- Encabezado y Navegación -->
    <div class="sm:flex sm:items-center sm:justify-between border-b border-slate-200 pb-4">
        <div>
            <nav class="flex items-center space-x-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('cotizaciones.index') }}" class="hover:text-slate-800">Cotizaciones</a>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-300"></i>
                <span class="text-slate-800 font-medium">{{ $cotizacion->numero_orden }}</span>
            </nav>
            <div class="flex items-center space-x-3">
                <h1 class="text-2xl font-bold font-mono text-slate-900 tracking-tight">{{ $cotizacion->numero_orden }}</h1>
                @if($esAnulada)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-200 text-slate-700 border border-slate-300">
                        <i class="fa-solid fa-ban mr-1 text-slate-600"></i> ANULADA EN ERP
                    </span>
                @elseif($esPerdida)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200">
                        <i class="fa-solid fa-circle-xmark mr-1 text-rose-600"></i> NO CERRADA / PERDIDA ({{ $seg->motivo_perdida }})
                    </span>
                @elseif($esGanada)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                        <i class="fa-solid fa-circle-check mr-1 text-emerald-600"></i> GANADA / DESPACHO APROBADO
                    </span>
                @else
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                        <i class="fa-solid fa-clock mr-1 text-amber-600"></i> EN ESPERA DE CIERRE
                    </span>
                @endif
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
                Emisión: <strong>{{ \Carbon\Carbon::parse($cotizacion->fecha)->format('d/m/Y') }}</strong> | 
                Vendedor: <strong>{{ $cotizacion->vendedor?->nombre_completo ?: ($cotizacion->vendedor?->username ?: 'No asignado') }}</strong>
            </p>
        </div>

        <!-- Botones de Acción Comercial -->
        <div class="mt-4 sm:mt-0 flex flex-wrap items-center gap-2">
            @if($enEspera)
                <button @click="modalSeguimiento = true" class="inline-flex items-center px-3.5 py-2 rounded-lg text-xs font-bold bg-brand-600 hover:bg-brand-700 text-white shadow-sm transition">
                    <i class="fa-solid fa-phone-volume mr-1.5"></i> Registrar Seguimiento SLA
                </button>

                <form method="POST" action="{{ route('cotizaciones.ganada', $cotizacion->id_orden_despacho) }}" onsubmit="return confirm('¿Aprobar despacho y marcar cotización como GANADA?');">
                    @csrf
                    <button type="submit" class="inline-flex items-center px-3.5 py-2 rounded-lg text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm transition">
                        <i class="fa-solid fa-check-double mr-1.5"></i> Aprobar Despacho (Ganada)
                    </button>
                </form>

                <button @click="modalPerdida = true" class="inline-flex items-center px-3.5 py-2 rounded-lg text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white shadow-sm transition">
                    <i class="fa-solid fa-ban mr-1.5"></i> Marcar Perdida
                </button>
            @endif

            <button @click="modalDemanda = true" class="inline-flex items-center px-3 py-2 rounded-lg text-xs font-semibold bg-slate-800 hover:bg-slate-900 text-slate-100 shadow-sm transition">
                <i class="fa-solid fa-boxes-packing mr-1.5 text-amber-400"></i> Reportar Falta de Stock
            </button>
        </div>
    </div>

    <!-- Si la cotización fue marcada como PERDIDA: Panel Explicativo -->
    @if($esPerdida)
        <div class="bg-rose-50 border border-rose-200 rounded-xl p-5 space-y-3">
            <div class="flex items-center justify-between text-rose-900 font-bold text-sm">
                <div class="flex items-center space-x-2">
                    <i class="fa-solid fa-triangle-exclamation text-rose-500 text-lg"></i>
                    <span>Motivo Obligatorio de Pérdida: [{{ $seg->motivo_perdida }}]</span>
                </div>
                @if($seg->permite_recontacto)
                    <span class="text-xs font-semibold px-2 py-0.5 rounded bg-rose-100 text-rose-800 border border-rose-200">
                        <i class="fa-solid fa-calendar-check mr-1"></i> Recontactar: {{ $seg->fecha_recontacto ? \Carbon\Carbon::parse($seg->fecha_recontacto)->format('d/m/Y') : 'Sí' }}
                    </span>
                @endif
            </div>

            <p class="text-xs text-rose-950 leading-relaxed bg-white/70 p-3 rounded-lg border border-rose-100 whitespace-pre-line">
                {{ $seg->detalle_motivo_perdida }}
            </p>

            @if($seg->competidor_nombre)
                <div class="text-xs text-rose-800">
                    Competidor mencionado: <strong>{{ $seg->competidor_nombre }}</strong>
                </div>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Columna Principal: Detalle de Ítems Cotizados -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Tabla de Materiales / Aceros Cotizados -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                    <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider flex items-center">
                        <i class="fa-solid fa-layer-group text-brand-600 mr-2"></i> Materiales y Medidas Cotizadas
                    </h2>
                    <span class="text-xs text-slate-500 font-mono">{{ $cotizacion->detalles->count() }} producto(s)</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-slate-500 text-xs uppercase font-semibold">
                            <tr>
                                <th class="px-4 py-3">Material / Código</th>
                                <th class="px-4 py-3">Medida Solicitada / Corte</th>
                                <th class="px-4 py-3 text-right">Cantidad</th>
                                <th class="px-4 py-3 text-right">Precio Sin IVA</th>
                                <th class="px-4 py-3 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach($cotizacion->detalles as $det)
                                <tr class="hover:bg-slate-50/80 transition text-xs">
                                    <td class="px-4 py-3.5">
                                        <div class="font-bold text-slate-900">
                                            {{ $det->producto?->descripcion ?: 'Producto #' . $det->id_producto }}
                                        </div>
                                        @if($det->producto?->codigo)
                                            <div class="text-[10px] text-slate-400 font-mono">
                                                Cód: {{ $det->producto->codigo }} | Dim: {{ $det->producto->pulgadas }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3.5">
                                        <span class="font-mono text-slate-700 bg-slate-100 px-2 py-0.5 rounded text-[11px]">
                                            {{ $det->medida_solicitada ?: 'Estándar según catálogo' }}
                                        </span>
                                    </td>

                                    <td class="px-4 py-3.5 text-right font-mono">
                                        <div>{{ number_format($det->cantidad_metros, 2) }} mts</div>
                                        <div class="text-[10px] text-slate-400">{{ number_format($det->cantidad_libras, 2) }} lbs</div>
                                    </td>

                                    <td class="px-4 py-3.5 text-right font-mono text-slate-700">
                                        ${{ number_format($det->precio_venta_sin_iva, 2) }}
                                    </td>

                                    <td class="px-4 py-3.5 text-right font-mono font-bold text-slate-900">
                                        ${{ number_format($det->subtotal, 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-slate-50 border-t-2 border-slate-200">
                            <tr>
                                <td colspan="4" class="px-4 py-3 text-right font-bold text-slate-700 uppercase tracking-wider text-xs">
                                    Total Cotizado Sin IVA:
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-extrabold text-base text-slate-900">
                                    ${{ number_format($cotizacion->total_sin_iva, 2) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Demanda Insatisfecha vinculada a esta cotización -->
            @if($cotizacion->demandasInsatisfechas->count() > 0)
                <div class="bg-amber-50 border border-amber-200 rounded-xl p-5 space-y-3">
                    <div class="flex items-center space-x-2 text-amber-900 font-bold text-xs uppercase tracking-wider">
                        <i class="fa-solid fa-boxes-packing text-amber-600 text-sm"></i>
                        <span>Demandas de Stock Reportadas para Compras</span>
                    </div>
                    <div class="space-y-2">
                        @foreach($cotizacion->demandasInsatisfechas as $dem)
                            <div class="p-3 bg-white rounded-lg border border-amber-100 flex items-center justify-between text-xs">
                                <div>
                                    <div class="font-bold text-slate-800">{{ $dem->descripcion_material }}</div>
                                    <div class="text-slate-500 font-mono text-[11px] mt-0.5">Medida: {{ $dem->medida_solicitada }} ({{ $dem->cantidad_solicitada }} {{ $dem->unidad_medida }})</div>
                                </div>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold 
                                    @if($dem->estado_abastecimiento === 'DISPONIBLE') bg-emerald-100 text-emerald-800
                                    @elseif($dem->estado_abastecimiento === 'SOLICITADO_A_PROVEEDOR') bg-blue-100 text-blue-800
                                    @else bg-amber-100 text-amber-800 @endif">
                                    {{ $dem->estado_abastecimiento }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Historial de WhatsApp del Cliente -->
            @include('whatsapp.partials.historial_card', [
                'mensajes' => $mensajesWhatsapp ?? collect(),
                'titulo' => 'Mensajes de WhatsApp del Cliente',
                'telefonoLink' => $cotizacion->cliente?->telefono,
            ])

            <!-- Historial de Tareas y Seguimiento SLA -->
            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider flex items-center">
                            <i class="fa-solid fa-clock-rotate-left text-brand-600 mr-2"></i> Historial de Tareas SLA y Seguimientos
                        </h2>
                        <p class="text-[11px] text-slate-500">Control de llamadas programadas por días hábiles y cumplimiento a tiempo.</p>
                    </div>
                </div>

                <div class="space-y-3">
                    @forelse($cotizacion->tareas as $tarea)
                        <div class="p-3.5 rounded-xl border {{ $tarea->estado === 'COMPLETADA' ? 'bg-slate-50 border-slate-200' : 'bg-amber-50/50 border-amber-200' }} text-xs space-y-2">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-2">
                                    <span class="font-semibold text-slate-700">
                                        <i class="fa-solid fa-phone text-slate-400 mr-1 text-[11px]"></i>
                                        Programada para: <strong>{{ \Carbon\Carbon::parse($tarea->fecha_programada)->format('d/m/Y') }}</strong>
                                    </span>
                                    @if($tarea->estado === 'PENDIENTE')
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                            PENDIENTE
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                            COMPLETADA
                                        </span>
                                    @endif
                                </div>

                                @if($tarea->fecha_ejecutada)
                                    <div>
                                        @if($tarea->atendido_a_tiempo)
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 flex items-center">
                                                <i class="fa-solid fa-circle-check mr-1 text-[9px]"></i> SLA: A TIEMPO
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800 flex items-center">
                                                <i class="fa-solid fa-triangle-exclamation mr-1 text-[9px]"></i> SLA: FUERA DE TIEMPO
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            @if($tarea->notas)
                                <p class="text-slate-600 bg-white p-2.5 rounded-lg border border-slate-200/80 leading-relaxed">
                                    {{ $tarea->notas }}
                                </p>
                            @endif

                            <div class="text-[10px] text-slate-400 flex items-center justify-between pt-1">
                                <span>Vendedor Asignado: <strong>{{ $tarea->vendedorAsignado?->nombre_completo ?: 'No asignado' }}</strong></span>
                                @if($tarea->fecha_ejecutada)
                                    <span>Ejecutada el: {{ \Carbon\Carbon::parse($tarea->fecha_ejecutada)->format('d/m/Y h:i A') }}</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-6 text-slate-400 text-xs">
                            No hay seguimientos registrados para esta cotización todavía.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Columna Lateral: Ficha del Cliente -->
        <div class="space-y-6">
            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 border-b border-slate-100 pb-2">
                    Datos del Cliente
                </h2>

                <div class="space-y-3 text-xs">
                    <div>
                        <span class="text-slate-400 block font-medium">Nombre / Razón Social:</span>
                        <div class="font-bold text-slate-900 text-sm mt-0.5">
                            {{ $cotizacion->cliente?->nombre }}
                        </div>
                        @if($cotizacion->cliente?->codigo)
                            <span class="text-[10px] font-mono font-bold text-brand-600">
                                [{{ $cotizacion->cliente->codigo }}]
                            </span>
                        @endif
                    </div>

                    @if($cotizacion->cliente?->telefono)
                        <div>
                            <span class="text-slate-400 block font-medium">WhatsApp / Teléfono:</span>
                            <a href="https://wa.me/503{{ preg_replace('/[^0-9]/', '', $cotizacion->cliente->telefono) }}" target="_blank"
                               class="text-emerald-600 font-semibold hover:underline inline-flex items-center mt-0.5">
                                <i class="fa-brands fa-whatsapp text-emerald-500 mr-1 text-sm"></i> {{ $cotizacion->cliente->telefono }}
                            </a>
                        </div>
                    @endif

                    @if($cotizacion->cliente?->correo)
                        <div>
                            <span class="text-slate-400 block font-medium">Correo Electrónico:</span>
                            <span class="text-slate-800 font-semibold">{{ $cotizacion->cliente->correo }}</span>
                        </div>
                    @endif

                    @if($cotizacion->cliente?->nrc)
                        <div>
                            <span class="text-slate-400 block font-medium">NRC:</span>
                            <span class="font-mono text-slate-700 font-semibold">{{ $cotizacion->cliente->nrc }}</span>
                        </div>
                    @endif

                    @if($cotizacion->cliente?->direccion)
                        <div class="pt-2 border-t border-slate-100">
                            <span class="text-slate-400 block font-medium">Dirección:</span>
                            <span class="text-slate-600 leading-relaxed">{{ $cotizacion->cliente->direccion }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL: MARCAR COTIZACIÓN COMO PERDIDA CON MOTIVO OBLIGATORIO -->
    <div x-show="modalPerdida" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 space-y-4" @click.outside="modalPerdida = false"
             x-data="{ motivo: 'PRECIO', registrarDemanda: false }">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900 flex items-center">
                    <i class="fa-solid fa-ban text-rose-600 mr-2"></i> Registrar Motivo de Cotización Perdida
                </h3>
                <button @click="modalPerdida = false" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('cotizaciones.perdida', $cotizacion->id_orden_despacho) }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Motivo Estandarizado de Pérdida <span class="text-rose-500">*</span></label>
                    <select name="motivo_perdida" x-model="motivo" @change="if(motivo === 'SIN_STOCK') registrarDemanda = true" required
                        class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 font-semibold focus:ring-2 focus:ring-rose-600">
                        <option value="PRECIO">PRECIO (La competencia ofreció mejor precio)</option>
                        <option value="TIEMPO_ENTREGA">TIEMPO DE ENTREGA (Tiempo de corte o entrega muy largo)</option>
                        <option value="COMPETENCIA">COMPETENCIA (El cliente prefirió a otro proveedor)</option>
                        <option value="SIN_STOCK">FALTA DE STOCK / MEDIDA (No había en existencia)</option>
                        <option value="SIN_RESPUESTA">SIN RESPUESTA (No contestó llamadas ni WhatsApp)</option>
                        <option value="OTRO">OTRO MOTIVO</option>
                    </select>
                </div>

                <div x-show="motivo === 'COMPETENCIA' || motivo === 'PRECIO'" x-cloak>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre del Competidor (Si lo mencionó)</label>
                    <input type="text" name="competidor_nombre" placeholder="Ej: Aceros Centroamérica, Distribuidora..."
                        class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-rose-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Detalle Obligatorio de la Pérdida <span class="text-rose-500">*</span></label>
                    <textarea name="detalle_motivo_perdida" rows="3" required placeholder="Explique por qué no se cerró la venta, comentarios del cliente o diferencias..."
                        class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-rose-600"></textarea>
                </div>

                <!-- Si fue por falta de stock o el vendedor lo marca -->
                <div class="p-3 bg-amber-50 rounded-lg border border-amber-200" x-show="motivo === 'SIN_STOCK' || registrarDemanda">
                    <label class="flex items-center space-x-2 text-xs font-semibold text-amber-900 cursor-pointer">
                        <input type="checkbox" name="registrar_demanda" value="1" x-model="registrarDemanda" class="rounded text-amber-600">
                        <span>Registrar en Demanda Insatisfecha para Compras / Importación</span>
                    </label>

                    <div x-show="registrarDemanda" class="mt-2 space-y-2 pt-2 border-t border-amber-200/80 text-xs" x-cloak>
                        <div>
                            <label class="block text-[11px] font-semibold text-amber-900 mb-0.5">Material Solicitado</label>
                            <input type="text" name="descripcion_material" placeholder="Ej: Acero K-110 redondo o 4140"
                                class="w-full py-1.5 px-2.5 text-xs rounded border border-amber-300">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[11px] font-semibold text-amber-900 mb-0.5">Medida Requerida</label>
                                <input type="text" name="medida_solicitada" placeholder="Ej: 2 pulg x 1.5 metros"
                                    class="w-full py-1.5 px-2.5 text-xs rounded border border-amber-300">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-amber-900 mb-0.5">Cantidad</label>
                                <input type="number" step="0.01" name="cantidad_solicitada" value="1"
                                    class="w-full py-1.5 px-2.5 text-xs rounded border border-amber-300">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="p-3 bg-slate-50 rounded-lg border border-slate-200" x-data="{ recontacto: true }">
                    <label class="flex items-center space-x-2 text-xs font-semibold text-slate-800 cursor-pointer">
                        <input type="checkbox" name="permite_recontacto" value="1" x-model="recontacto" class="rounded text-brand-600">
                        <span>¿Permite recontacto futuro? (Cliente potencial a recuperar)</span>
                    </label>
                    <div x-show="recontacto" class="mt-2 text-xs" x-cloak>
                        <label class="block text-slate-600 mb-1">Fecha sugerida para volver a contactar:</label>
                        <input type="date" name="fecha_recontacto" value="{{ now()->addDays(15)->toDateString() }}"
                            class="py-1 px-2.5 text-xs rounded border border-slate-300">
                    </div>
                </div>

                <div class="flex justify-end space-x-2 pt-2">
                    <button type="button" @click="modalPerdida = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">
                        Cancelar
                    </button>
                    <button type="submit" class="px-5 py-2 text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white rounded-lg shadow">
                        Confirmar Pérdida
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: REGISTRAR SEGUIMIENTO SLA -->
    <div x-show="modalSeguimiento" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 space-y-4" @click.outside="modalSeguimiento = false">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900 flex items-center">
                    <i class="fa-solid fa-phone-volume text-brand-600 mr-2"></i> Registrar Seguimiento a Cotización
                </h3>
                <button @click="modalSeguimiento = false" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('cotizaciones.seguimiento', $cotizacion->id_orden_despacho) }}" class="space-y-4" x-data="{ resultado: 'INTERESADO' }">
                @csrf

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Medio de Contacto</label>
                        <select name="medio_contacto" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                            <option value="WHATSAPP">WhatsApp</option>
                            <option value="LLAMADA">Llamada Telefónica</option>
                            <option value="VISITA">Visita en Persona</option>
                            <option value="CORREO">Correo Electrónico</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">¿Quién realizó la gestión?</label>
                        <select name="id_usuario" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                            @foreach($vendedores as $v)
                                <option value="{{ $v->id_usuario }}" {{ $cotizacion->id_usuario == $v->id_usuario ? 'selected' : '' }}>
                                    {{ $v->nombre_completo ?: $v->username }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Resultado de la Gestión</label>
                        <select name="resultado" x-model="resultado" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 font-semibold focus:ring-2 focus:ring-brand-600">
                            <option value="INTERESADO">Interesado (Sigue evaluando / pendiente de decisión)</option>
                            <option value="PIDE_DESCUENTO">Pide Descuento / Negociación de precio</option>
                            <option value="NO_CONTESTO">No Contestó (Volver a llamar)</option>
                            <option value="REPROGRAMADO">Reprogramado a petición del cliente</option>
                            <option value="VENTA_CERRADA">Venta Cerrada (Va a pagar / autorizó)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Detalle de la Conversación <span class="text-rose-500">*</span></label>
                    <textarea name="notas" rows="3" required placeholder="Escriba qué indicó el cliente, observaciones de corte, pago o entrega..."
                        class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600"></textarea>
                </div>

                <div class="p-3 bg-slate-50 rounded-lg border border-slate-200" x-show="resultado !== 'VENTA_CERRADA'">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Reprogramar siguiente seguimiento en:</label>
                    <select name="reprogramar_dias" class="py-1 px-2.5 text-xs rounded border border-slate-300">
                        <option value="2">2 días hábiles</option>
                        <option value="3" selected>3 días hábiles (SLA estándar)</option>
                        <option value="5">5 días hábiles</option>
                    </select>
                    <span class="text-[10px] text-slate-400 block mt-1">El sistema calculará automáticamente omitiendo fines de semana y asuetos.</span>
                </div>

                <div class="flex justify-end space-x-2 pt-2">
                    <button type="button" @click="modalSeguimiento = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">
                        Cancelar
                    </button>
                    <button type="submit" class="px-5 py-2 text-xs font-bold bg-brand-600 hover:bg-brand-700 text-white rounded-lg shadow">
                        Guardar Seguimiento
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL: REPORTAR DEMANDA INSATISFECHA (FALTA DE STOCK) -->
    <div x-show="modalDemanda" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 space-y-4" @click.outside="modalDemanda = false">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900 flex items-center">
                    <i class="fa-solid fa-boxes-packing text-amber-600 mr-2"></i> Reportar Material Sin Existencia para Compras
                </h3>
                <button @click="modalDemanda = false" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('demanda.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="id_orden_despacho" value="{{ $cotizacion->id_orden_despacho }}">
                <input type="hidden" name="tipo_entidad" value="CLIENTE">
                <input type="hidden" name="id_entidad" value="{{ $cotizacion->id_cliente }}">
                <input type="hidden" name="id_usuario" value="{{ $cotizacion->id_usuario ?: 1 }}">

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Descripción del Material Requerido <span class="text-rose-500">*</span></label>
                    <input type="text" name="descripcion_material" required placeholder="Ej: Acero Bohler K-110 Redondo, Acero D2, Hardox 450..."
                        class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-amber-600">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Medida Solicitada <span class="text-rose-500">*</span></label>
                        <input type="text" name="medida_solicitada" required placeholder="Ej: 2 pulg x 1.5 metros"
                            class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-amber-600">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Motivo <span class="text-rose-500">*</span></label>
                        <select name="motivo" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-amber-600">
                            <option value="SIN_EXISTENCIA">Sin Existencia en Bodega</option>
                            <option value="MEDIDA_NO_DISPONIBLE">Medida No Disponible</option>
                            <option value="TIEMPO_IMPORTACION_LARGO">Tiempo de Importación Largo</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Cantidad <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" name="cantidad_solicitada" value="1" required
                            class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-amber-600">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Unidad de Medida <span class="text-rose-500">*</span></label>
                        <select name="unidad_medida" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-amber-600">
                            <option value="metros">Metros</option>
                            <option value="libras">Libras</option>
                            <option value="piezas">Piezas / Barras</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Notas para Compras / Urgencia</label>
                    <textarea name="notas" rows="2" placeholder="Detalle si el cliente espera respuesta, urgencia del trabajo o aplicación mecánica..."
                        class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-amber-600"></textarea>
                </div>

                <div class="flex justify-end space-x-2 pt-2">
                    <button type="button" @click="modalDemanda = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">
                        Cancelar
                    </button>
                    <button type="submit" class="px-5 py-2 text-xs font-bold bg-amber-600 hover:bg-amber-700 text-white rounded-lg shadow">
                        Enviar a Compras
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
