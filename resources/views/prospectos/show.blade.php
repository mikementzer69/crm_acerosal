@extends('layouts.app')

@section('title', $prospecto->nombre . ' - Detalle')

@section('content')
<div class="space-y-6"
     x-data="fichaProspectoCrm({
        urlDisponibilidadBase: '{{ url('calculadora') }}',
        urlGenerarOdBase: '{{ url('calculadora') }}',
        urlSeguimientoCalcBase: '{{ url('calculadora') }}'
     })">

    <!-- Encabezado y Navegación -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between border-b border-slate-200 pb-4 gap-4">
        <div>
            <nav class="flex items-center space-x-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('prospectos.index') }}" class="hover:text-slate-800">Prospectos</a>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-300"></i>
                <span class="text-slate-800 font-medium">{{ $prospecto->nombre }}</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">{{ $prospecto->nombre }}</h1>
                @if($prospecto->estado === 'CONVERTIDO')
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                        <i class="fa-solid fa-circle-check mr-1 text-emerald-600"></i> Cliente ERP [{{ $prospecto->clienteConvertido?->codigo }}]
                    </span>
                @elseif($prospecto->estado === 'COTIZADO')
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-purple-100 text-purple-800 border border-purple-200">
                        <i class="fa-solid fa-calculator mr-1 text-purple-600"></i> Prospecto Pre-Cotizado
                    </span>
                @else
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                        <i class="fa-solid fa-circle-dot mr-1 text-amber-600"></i> Prospecto ({{ $prospecto->estado }})
                    </span>
                @endif
            </div>
            @if($prospecto->empresa)
                <p class="text-xs text-slate-500 mt-0.5 font-medium flex items-center">
                    <i class="fa-regular fa-building text-slate-400 mr-1.5"></i> {{ $prospecto->empresa }}
                </p>
            @endif
        </div>

        <!-- Botones de Acción Superior (Responsive) -->
        <div class="flex flex-wrap items-center gap-2">
            @if($prospecto->whatsapp)
                <a href="https://wa.me/503{{ preg_replace('/[^0-9]/', '', $prospecto->whatsapp) }}?text=Hola%20{{ urlencode($prospecto->nombre) }},%20le%20saludamos%20de%20Aceros%20de%20El%20Salvador..." target="_blank"
                   class="inline-flex items-center px-3 py-2 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm transition">
                    <i class="fa-brands fa-whatsapp text-sm mr-1.5"></i> WhatsApp
                </a>
            @endif

            <button type="button" @click="calculadoraNuevaAbierta = !calculadoraNuevaAbierta"
                class="inline-flex items-center px-3.5 py-2 rounded-lg text-xs font-bold bg-amber-500 hover:bg-amber-600 text-slate-950 shadow-sm transition">
                <i class="fa-solid fa-calculator mr-1.5"></i>
                <span x-text="calculadoraNuevaAbierta ? 'Cerrar Calculadora' : 'Nueva Pre-Cotización'"></span>
            </button>

            <button type="button" @click="modalInteraccion = true"
                class="inline-flex items-center px-3.5 py-2 rounded-lg text-xs font-semibold bg-slate-800 hover:bg-slate-900 text-white shadow-sm transition">
                <i class="fa-solid fa-phone-volume mr-1.5 text-brand-400"></i> Registrar Contacto
            </button>

            @if($prospecto->estado !== 'CONVERTIDO')
                <button type="button" @click="modalConvertir = true"
                    class="inline-flex items-center px-3.5 py-2 rounded-lg text-xs font-bold bg-emerald-700 hover:bg-emerald-800 text-white shadow-sm transition">
                    <i class="fa-solid fa-file-signature mr-1.5"></i> Convertir a Cliente ERP
                </button>
            @endif

            <a href="{{ route('prospectos.edit', $prospecto->id) }}" class="p-2 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition" title="Editar prospecto">
                <i class="fa-solid fa-pen-to-square"></i>
            </a>
        </div>
    </div>

    <!-- PANEL DESPLEGABLE: NUEVO CÁLCULO EN MINI-CALCULADORA PARA ESTE PROSPECTO -->
    <div x-show="calculadoraNuevaAbierta" x-cloak x-transition class="space-y-3">
        <form method="POST" action="{{ route('prospectos.calculos.store', $prospecto->id) }}" class="space-y-3">
            @csrf
            @include('prospectos.partials.mini_calculadora', ['familias' => $familias])

            <div class="flex flex-wrap items-center justify-end gap-2">
                <button type="button" @click="calculadoraNuevaAbierta = false"
                    class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-600 hover:bg-slate-100">
                    Cancelar
                </button>
                <button type="submit"
                    class="px-6 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs sm:text-sm font-bold shadow-md transition">
                    <i class="fa-solid fa-floppy-disk mr-1.5"></i> Guardar Cálculo en Historial del Prospecto
                </button>
            </div>
        </form>
    </div>

    <!-- Contenido en 2 Columnas -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Columna Izquierda: Ficha del Prospecto y Tareas Pendientes -->
        <div class="space-y-6">

            <!-- Tarjeta Datos de Contacto y Atribución -->
            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 border-b border-slate-100 pb-2">
                    Ficha de Prospecto
                </h2>

                <div class="space-y-3 text-xs">
                    <div>
                        <span class="text-slate-400 block font-medium">WhatsApp / Móvil:</span>
                        @if($prospecto->whatsapp)
                            <a href="https://wa.me/503{{ preg_replace('/[^0-9]/', '', $prospecto->whatsapp) }}" target="_blank" class="text-emerald-600 font-semibold hover:underline flex items-center mt-0.5">
                                <i class="fa-brands fa-whatsapp mr-1 text-emerald-500"></i> {{ $prospecto->whatsapp }}
                            </a>
                        @else
                            <span class="text-slate-500 italic">No registrado</span>
                        @endif
                    </div>

                    <div>
                        <span class="text-slate-400 block font-medium">Teléfono:</span>
                        <span class="text-slate-800 font-semibold">{{ $prospecto->telefono ?: 'No registrado' }}</span>
                    </div>

                    <div>
                        <span class="text-slate-400 block font-medium">Correo:</span>
                        <span class="text-slate-800 font-semibold">{{ $prospecto->correo ?: 'No registrado' }}</span>
                    </div>

                    <div class="pt-2 border-t border-slate-100">
                        <span class="text-slate-400 block font-medium">Canal de Adquisición:</span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-slate-100 text-slate-700 mt-1">
                            {{ $prospecto->canal_adquisicion }}
                        </span>
                    </div>

                    @if($prospecto->tallerReferente)
                        <div>
                            <span class="text-slate-400 block font-medium">Taller Aliado Referente:</span>
                            <div class="mt-1 p-2 rounded-lg bg-rose-50 border border-rose-100 text-rose-900 font-medium">
                                <i class="fa-solid fa-wrench mr-1 text-rose-500"></i>
                                {{ $prospecto->tallerReferente->nombre_taller }}
                                <div class="text-[10px] text-rose-600">{{ $prospecto->tallerReferente->propietario_contacto }} ({{ $prospecto->tallerReferente->telefono }})</div>
                            </div>
                        </div>
                    @endif

                    <div class="pt-2 border-t border-slate-100">
                        <span class="text-slate-400 block font-medium">Vendedor Asignado:</span>
                        <span class="text-slate-800 font-semibold">
                            {{ $prospecto->vendedorAsignado?->nombre_completo ?: 'Sin asignar' }}
                        </span>
                    </div>

                    <div>
                        <span class="text-slate-400 block font-medium">Consentimiento Boletín Técnico:</span>
                        @if($prospecto->acepta_boletin_tecnico)
                            <span class="text-emerald-700 font-semibold flex items-center mt-0.5">
                                <i class="fa-solid fa-circle-check mr-1 text-emerald-500"></i> Acepta fichas y novedades técnicas
                            </span>
                        @else
                            <span class="text-slate-500 italic">No ha dado consentimiento</span>
                        @endif
                    </div>

                    @if($prospecto->notas)
                        <div class="pt-2 border-t border-slate-100">
                            <span class="text-slate-400 block font-medium">Notas / Material de interés:</span>
                            <div class="mt-1 p-2.5 rounded-lg bg-slate-50 text-slate-700 border border-slate-200 whitespace-pre-line leading-relaxed">
                                {{ $prospecto->notas }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Si ya fue convertido a cliente ERP -->
            @if($prospecto->estado === 'CONVERTIDO' && $prospecto->clienteConvertido)
                <div class="bg-emerald-50 p-5 rounded-xl border border-emerald-200 shadow-sm space-y-3">
                    <div class="flex items-center space-x-2 text-emerald-900 font-bold text-xs uppercase tracking-wider">
                        <i class="fa-solid fa-building-circle-check text-emerald-600 text-base"></i>
                        <span>Cliente Formal en ERP</span>
                    </div>
                    <div class="text-xs space-y-1.5 text-emerald-950">
                        <div>Código ERP: <strong class="font-mono text-emerald-800 font-bold text-sm">{{ $prospecto->clienteConvertido->codigo }}</strong></div>
                        <div>Nombre Fiscal: <strong>{{ $prospecto->clienteConvertido->nombre }}</strong></div>
                        <div>NRC: <strong>{{ $prospecto->clienteConvertido->nrc ?: 'N/A' }}</strong> | NIT: <strong>{{ $prospecto->clienteConvertido->nit ?: 'N/A' }}</strong></div>
                        <div>Tipo: <strong>{{ $prospecto->clienteConvertido->tipo_cliente }}</strong></div>
                    </div>
                </div>
            @endif

            <!-- Tareas de Seguimiento SLA del Prospecto -->
            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-3">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 flex items-center">
                        <i class="fa-solid fa-clock-rotate-left text-amber-500 mr-1.5"></i> Seguimientos SLA
                    </h2>
                    <a href="{{ route('tareas.index') }}" class="text-[11px] font-semibold text-brand-600 hover:underline">Ver bandeja</a>
                </div>

                <div class="space-y-2.5 text-xs">
                    @forelse($prospecto->tareas as $t)
                        <div class="p-3 rounded-lg border {{ $t->estado === 'PENDIENTE' ? 'bg-amber-50/70 border-amber-200' : 'bg-slate-50 border-slate-200' }}">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-800">
                                    {{ \Carbon\Carbon::parse($t->fecha_programada)->format('d/m/Y') }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $t->estado === 'PENDIENTE' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                    {{ $t->estado }}
                                </span>
                            </div>
                            @if($t->notas)
                                <p class="text-[11px] text-slate-600 mt-1 leading-relaxed">{{ $t->notas }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="text-slate-400 italic text-center py-2">Sin tareas de seguimiento activas.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Columna Derecha: 1) Cálculos / Pre-Cotizaciones Guardadas  2) Bitácora de Contactos -->
        <div class="lg:col-span-2 space-y-6">

            <!-- SECCIÓN 1: CÁLCULOS Y PRE-COTIZACIONES GUARDADAS EN EL CRM -->
            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center">
                            <i class="fa-solid fa-calculator text-amber-500 mr-2"></i> Cálculos y Pre-Cotizaciones Guardadas
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Flujo comercial: <strong>1. Cálculo CRM</strong> ➔ <strong>2. Seguimiento</strong> ➔ <strong>3. Convertir a Cliente</strong> ➔ <strong>4. Cotización Formal OD</strong>.
                        </p>
                    </div>
                    <button type="button" @click="calculadoraNuevaAbierta = true; window.scrollTo({ top: 0, behavior: 'smooth' })"
                        class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold bg-amber-500 hover:bg-amber-600 text-slate-950 shadow-sm transition">
                        <i class="fa-solid fa-plus mr-1"></i> Nuevo Cálculo
                    </button>
                </div>

                @forelse($prospecto->calculos as $calc)
                    <div class="rounded-xl border-2 {{ $calc->id_orden_despacho ? 'border-emerald-200 bg-emerald-50/20' : 'border-slate-200 bg-slate-50/40' }} overflow-hidden">
                        <!-- Cabecera del cálculo -->
                        <div class="px-4 py-3 bg-white border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono font-extrabold text-sm text-slate-900">{{ $calc->codigo }}</span>

                                @if($calc->id_orden_despacho && $calc->ordenDespacho)
                                    <a href="{{ route('cotizaciones.show', $calc->id_orden_despacho) }}"
                                       class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300 hover:bg-emerald-200 transition">
                                        <i class="fa-solid fa-file-circle-check mr-1"></i> Cotización {{ $calc->ordenDespacho->numero_orden }}
                                    </a>
                                @elseif($calc->estado === 'EN_SEGUIMIENTO')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                        <i class="fa-solid fa-clock mr-1"></i> EN SEGUIMIENTO
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                        GUARDADO
                                    </span>
                                @endif

                                <span class="text-[11px] text-slate-400 font-mono">
                                    {{ $calc->created_at?->format('d/m/Y h:i A') }}
                                </span>
                            </div>

                            <div class="text-right font-mono">
                                <span class="text-[11px] text-slate-500">S/IVA: ${{ number_format((float) $calc->subtotal_sin_iva, 2) }} | IVA: ${{ number_format((float) $calc->iva, 2) }}</span>
                                <span class="ml-2 text-sm font-extrabold text-brand-700">Total: ${{ number_format((float) $calc->total_con_iva, 2) }}</span>
                            </div>
                        </div>

                        <!-- Tabla responsive de materiales del cálculo -->
                        <div class="hidden sm:block overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-100 text-slate-600 text-[10px] uppercase font-bold">
                                    <tr>
                                        <th class="px-3 py-2 text-left">Material / Medida</th>
                                        <th class="px-3 py-2 text-center">Cortes</th>
                                        <th class="px-3 py-2 text-right">Metros (+Tol.)</th>
                                        <th class="px-3 py-2 text-right">Peso lb (c/Tol.)</th>
                                        <th class="px-3 py-2 text-right">Precio/lb</th>
                                        <th class="px-3 py-2 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200/80 bg-white">
                                    @foreach($calc->detalles as $det)
                                        <tr>
                                            <td class="px-3 py-2.5">
                                                <div class="font-bold text-slate-900">
                                                    <span class="text-brand-700">[{{ $det->nombre_familia }}]</span> {{ $det->descripcion_producto }}
                                                </div>
                                                @if($det->medida_solicitada)
                                                    <div class="text-[11px] text-amber-700">Solicitado: {{ $det->medida_solicitada }}</div>
                                                @endif
                                            </td>
                                            <td class="px-3 py-2.5 text-center font-mono">
                                                <strong>{{ $det->cantidad_cortes }}</strong> × {{ number_format((float) $det->medida_unitaria, 4) }}m
                                            </td>
                                            <td class="px-3 py-2.5 text-right font-mono">
                                                {{ number_format((float) $det->cantidad_metros, 4) }}m
                                                <span class="text-[10px] text-amber-600 block">+{{ number_format((float) $det->merma_metros, 4) }}m</span>
                                            </td>
                                            <td class="px-3 py-2.5 text-right font-mono">
                                                {{ number_format((float) $det->cantidad_libras + (float) $det->merma_libras, 2) }} lb
                                            </td>
                                            <td class="px-3 py-2.5 text-right font-mono text-slate-600">
                                                ${{ number_format((float) $det->precio_venta_sin_iva, 2) }}
                                            </td>
                                            <td class="px-3 py-2.5 text-right font-mono font-bold text-slate-900">
                                                ${{ number_format((float) $det->subtotal, 2) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Tarjetas móviles (< sm) para los detalles del cálculo -->
                        <div class="sm:hidden p-3 space-y-2 bg-white">
                            @foreach($calc->detalles as $det)
                                <div class="p-2.5 rounded-lg border border-slate-200 bg-slate-50 text-xs space-y-1">
                                    <div class="font-bold text-slate-900">
                                        <span class="text-brand-700">[{{ $det->nombre_familia }}]</span> {{ $det->descripcion_producto }}
                                    </div>
                                    @if($det->medida_solicitada)
                                        <div class="text-[11px] text-amber-700">Solicitado: {{ $det->medida_solicitada }}</div>
                                    @endif
                                    <div class="flex justify-between font-mono text-[11px] text-slate-600 pt-1">
                                        <span>{{ $det->cantidad_cortes }} × {{ number_format((float) $det->medida_unitaria, 4) }}m (+{{ number_format((float) $det->merma_metros, 4) }}m)</span>
                                        <strong class="text-slate-900">${{ number_format((float) $det->subtotal, 2) }}</strong>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @if($calc->observaciones)
                            <div class="px-4 py-2 bg-amber-50/60 border-t border-slate-200 text-xs text-slate-700">
                                <strong>Observaciones:</strong> {{ $calc->observaciones }}
                            </div>
                        @endif

                        <!-- Barra inferior de acciones del cálculo (Seguimiento -> Cliente -> Cotización Formal) -->
                        <div class="px-4 py-3 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2">
                            <span class="text-[11px] text-slate-500">
                                Calculó: <strong>{{ $calc->vendedor?->nombre_completo ?: 'Ventas' }}</strong>
                            </span>

                            <div class="flex flex-wrap items-center gap-2">
                                @if(!$calc->id_orden_despacho)
                                    <!-- Acción: Crear seguimiento -->
                                    <button type="button" @click="abrirModalSeguimientoCalculo({{ $calc->id }}, '{{ $calc->codigo }}')"
                                        class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 transition">
                                        <i class="fa-solid fa-bell mr-1.5 text-amber-500"></i> Programar Seguimiento
                                    </button>

                                    @if($prospecto->estado !== 'CONVERTIDO' || !$prospecto->id_cliente_convertido)
                                        <!-- Paso previo requerido: Convertir a Cliente -->
                                        <button type="button" @click="modalConvertir = true"
                                            class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-700 hover:bg-emerald-800 text-white shadow-sm transition"
                                            title="Convierta primero el prospecto a Cliente ERP para emitir la cotización formal">
                                            <i class="fa-solid fa-user-check mr-1.5"></i> 1º Convertir a Cliente para Cotizar
                                        </button>
                                    @else
                                        <!-- Paso final: Leer detalles guardados y generar Cotización Formal OD-XXXXXX -->
                                        <button type="button" @click="abrirModalCotizacionFormal({{ $calc->id }}, '{{ $calc->codigo }}')"
                                            class="inline-flex items-center px-3.5 py-1.5 rounded-lg text-xs font-bold bg-brand-600 hover:bg-brand-700 text-white shadow-sm transition">
                                            <i class="fa-solid fa-file-invoice-dollar mr-1.5"></i> Generar Cotización Formal (OD)
                                        </button>
                                    @endif
                                @else
                                    <a href="{{ route('cotizaciones.show', $calc->id_orden_despacho) }}"
                                       class="inline-flex items-center px-3.5 py-1.5 rounded-lg text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm transition">
                                        <i class="fa-solid fa-arrow-up-right-from-square mr-1.5"></i> Abrir Cotización Formal {{ $calc->ordenDespacho?->numero_orden }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-7 rounded-xl border-2 border-dashed border-slate-200 text-xs text-slate-500">
                        <i class="fa-solid fa-calculator text-2xl text-slate-300 mb-2 block"></i>
                        <p>Aún no hay cálculos guardados para este prospecto.</p>
                        <button type="button" @click="calculadoraNuevaAbierta = true; window.scrollTo({ top: 0, behavior: 'smooth' })"
                            class="mt-2 text-brand-600 font-bold hover:underline">
                            + Abrir Mini-Calculadora y cotizar materiales
                        </button>
                    </div>
                @endforelse
            </div>

            <!-- SECCIÓN 2: HISTORIAL DE WHATSAPP -->
            @include('whatsapp.partials.historial_card', [
                'mensajes' => $mensajesWhatsapp,
                'titulo' => 'Historial de WhatsApp',
                'telefonoLink' => $prospecto->whatsapp ?: $prospecto->telefono,
            ])

            <!-- SECCIÓN 3: BITÁCORA DE CONTACTOS E INTERACCIONES -->
            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3 mb-4">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center">
                            <i class="fa-solid fa-timeline text-brand-600 mr-2"></i> Bitácora de Contactos e Interacciones
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Historial completo de llamadas, WhatsApp, cálculos y visitas realizadas a este contacto.
                        </p>
                    </div>
                    <button type="button" @click="modalInteraccion = true"
                        class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold bg-brand-600 hover:bg-brand-700 text-white shadow-sm transition">
                        <i class="fa-solid fa-plus mr-1"></i> Registrar Actividad
                    </button>
                </div>

                <!-- Lista Cronológica / Timeline -->
                <div class="space-y-4">
                    @forelse($prospecto->interacciones as $interaccion)
                        <div class="relative pl-6 pb-4 border-l-2 border-slate-200 last:border-l-0 last:pb-0">
                            <div class="absolute -left-[17px] top-0 w-8 h-8 rounded-full border-2 border-white shadow-sm flex items-center justify-center text-xs
                                @if($interaccion->canal === 'WHATSAPP') bg-emerald-500 text-white
                                @elseif($interaccion->canal === 'LLAMADA_ENTRANTE') bg-sky-500 text-white
                                @elseif($interaccion->canal === 'LLAMADA_SALIENTE') bg-blue-600 text-white
                                @elseif($interaccion->canal === 'VISITA_CALLE') bg-amber-500 text-white
                                @else bg-slate-600 text-white @endif">
                                @if($interaccion->canal === 'WHATSAPP') <i class="fa-brands fa-whatsapp"></i>
                                @elseif($interaccion->canal === 'VISITA_CALLE') <i class="fa-solid fa-person-walking"></i>
                                @else <i class="fa-solid fa-phone"></i> @endif
                            </div>

                            <div class="bg-slate-50 rounded-xl p-4 border border-slate-200">
                                <div class="flex flex-wrap items-center justify-between gap-1 text-xs mb-1">
                                    <div class="font-bold text-slate-900 text-sm">
                                        {{ $interaccion->asunto }}
                                    </div>
                                    <div class="text-[11px] text-slate-400 font-mono">
                                        {{ $interaccion->fecha_interaccion->format('d/m/Y h:i A') }}
                                        <span class="text-slate-300">({{ $interaccion->fecha_interaccion->diffForHumans() }})</span>
                                    </div>
                                </div>

                                <p class="text-xs text-slate-700 whitespace-pre-line leading-relaxed mb-3">{{ $interaccion->detalle }}</p>

                                <div class="pt-2 border-t border-slate-200/80 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                                    <div class="flex flex-wrap items-center gap-3">
                                        <span>
                                            <i class="fa-solid fa-user-tag text-slate-400 mr-1"></i> Cartera:
                                            <strong class="text-slate-700">{{ $interaccion->vendedorCartera?->nombre_completo ?: $interaccion->vendedorCartera?->username }}</strong>
                                        </span>
                                        <span>
                                            <i class="fa-solid fa-keyboard text-slate-400 mr-1"></i> Digitó:
                                            <strong class="text-slate-700">{{ $interaccion->usuarioRegistro?->nombre_completo ?: $interaccion->usuarioRegistro?->username }}</strong>
                                        </span>
                                    </div>

                                    @if($interaccion->requiere_seguimiento)
                                        <span class="inline-flex items-center text-amber-700 font-semibold">
                                            <i class="fa-solid fa-bell text-amber-500 mr-1"></i> Tarea de seguimiento creada
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-8 text-slate-500 text-xs">
                            <i class="fa-solid fa-comment-slash text-2xl text-slate-300 mb-2"></i>
                            <p>No hay interacciones registradas aún para este prospecto.</p>
                            <button type="button" @click="modalInteraccion = true" class="mt-2 text-brand-600 font-semibold hover:underline">
                                + Registrar primera llamada o visita
                            </button>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL 1: PROGRAMAR SEGUIMIENTO SLA DESDE UN CÁLCULO GUARDADO -->
    <div x-show="modalSeguimientoCalc" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4" @click.outside="modalSeguimientoCalc = false">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900 flex items-center">
                    <i class="fa-solid fa-bell text-amber-500 mr-2"></i>
                    <span>Seguimiento a <span class="font-mono text-brand-700" x-text="calcSeguimientoCodigo"></span></span>
                </h3>
                <button type="button" @click="modalSeguimientoCalc = false" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form method="POST" :action="`${urlSeguimientoCalcBase}/${calcSeguimientoId}/seguimiento`" class="space-y-4 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Medio de Contacto</label>
                        <select name="medio_contacto" class="w-full py-2 px-3 rounded-lg border border-slate-300">
                            <option value="WHATSAPP">WhatsApp</option>
                            <option value="LLAMADA">Llamada Telefónica</option>
                            <option value="VISITA">Visita</option>
                            <option value="CORREO">Correo</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">En días hábiles (SLA)</label>
                        <select name="dias_habiles" class="w-full py-2 px-3 rounded-lg border border-slate-300">
                            <option value="1">1 día hábil</option>
                            <option value="2">2 días hábiles</option>
                            <option value="3" selected>3 días hábiles</option>
                            <option value="5">5 días hábiles</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nota para el seguimiento</label>
                    <textarea name="notas" rows="2" placeholder="Ej: Confirmar si aprobó las medidas calculadas..."
                        class="w-full py-2 px-3 rounded-lg border border-slate-300"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalSeguimientoCalc = false" class="px-4 py-2 font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">
                        Cancelar
                    </button>
                    <button type="submit" class="px-5 py-2 font-bold bg-brand-600 hover:bg-brand-700 text-white rounded-lg shadow">
                        Programar Tarea
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: GENERAR COTIZACIÓN FORMAL (OD-XXXXXX) LEYENDO LOS DETALLES GUARDADOS -->
    <div x-show="modalCotizacionFormal" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-3xl w-full p-5 sm:p-6 shadow-2xl border border-slate-200 space-y-4 max-h-[92vh] overflow-y-auto"
             @click.outside="modalCotizacionFormal = false">
            <div class="flex items-start justify-between border-b border-slate-100 pb-3 gap-2">
                <div>
                    <h3 class="text-base font-bold text-slate-900 flex items-center gap-2">
                        <i class="fa-solid fa-file-invoice-dollar text-brand-600"></i>
                        <span>Generar Cotización Formal OD desde <span class="font-mono text-brand-700" x-text="odCalcCodigo"></span></span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Lee los materiales guardados del cálculo y los registra en <code class="font-mono bg-slate-100 px-1 rounded">ordenes_despacho</code> en estado <strong>COTIZACION</strong> (sin descontar inventario).
                    </p>
                </div>
                <button type="button" @click="modalCotizacionFormal = false" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Estado cargando disponibilidad -->
            <div x-show="cargandoDisponibilidadOd" class="py-8 text-center text-xs text-slate-500">
                <i class="fa-solid fa-spinner fa-spin text-xl text-brand-600 mb-2 block"></i>
                Consultando lotes y piezas disponibles en el ERP para los materiales guardados...
            </div>

            <form x-show="!cargandoDisponibilidadOd" method="POST" :action="`${urlGenerarOdBase}/${odCalcId}/generar-cotizacion`" class="space-y-4">
                @csrf

                <div class="space-y-3">
                    <template x-for="(lin, idx) in odLineas" :key="lin.id_detalle_calculo">
                        <div class="p-3.5 rounded-xl border text-xs space-y-3"
                             :class="lin.tiene_stock_suficiente ? 'border-slate-200 bg-slate-50/70' : 'border-rose-300 bg-rose-50/60'">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <div class="font-bold text-slate-900">
                                        <span class="text-brand-700" x-text="'[' + lin.nombre_familia + ']'"></span>
                                        <span x-text="lin.descripcion_producto"></span>
                                    </div>
                                    <div x-show="lin.medida_solicitada" class="text-[11px] text-amber-700" x-text="'Solicitado: ' + lin.medida_solicitada"></div>
                                    <div class="text-[11px] text-slate-500 font-mono mt-0.5"
                                         x-text="lin.cantidad_cortes + ' corte(s) × ' + lin.medida_unitaria.toFixed(4) + 'm (+' + lin.tolerancia_unitaria_mts.toFixed(4) + 'm tol.) = ' + lin.cantidad_metros.toFixed(4) + 'm netos'"></div>
                                </div>
                                <div class="text-right font-mono">
                                    <div class="font-bold text-slate-900 text-sm" x-text="'$' + lin.subtotal.toFixed(2)"></div>
                                    <span x-show="lin.tiene_stock_suficiente" class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                        <i class="fa-solid fa-check mr-1"></i> Stock disponible
                                    </span>
                                    <span x-show="!lin.tiene_stock_suficiente" class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">
                                        <i class="fa-solid fa-triangle-exclamation mr-1"></i> Sin stock suficiente
                                    </span>
                                </div>
                            </div>

                            <!-- Selección opcional de Lote y Pieza (por defecto Auto-asignación como en el ERP) -->
                            <div x-show="lin.lotes.length > 0" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-2 border-t border-slate-200/80">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Lote en Bodega</label>
                                    <select :name="`asignaciones[${lin.id_detalle_calculo}][id_lote]`" x-model="lin.loteSeleccionado" @change="lin.piezaSeleccionada = ''"
                                        class="w-full py-1.5 px-2.5 text-xs rounded-lg border border-slate-300 bg-white">
                                        <option value="">Automático (Mejor lote disponible)</option>
                                        <template x-for="lt in lin.lotes" :key="lt.id_lote">
                                            <option :value="String(lt.id_lote)" x-text="lt.codigo + ' — ' + lt.metros_disponibles.toFixed(2) + ' m'"></option>
                                        </template>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Pieza (Opcional)</label>
                                    <select :name="`asignaciones[${lin.id_detalle_calculo}][id_pieza]`" x-model="lin.piezaSeleccionada"
                                        class="w-full py-1.5 px-2.5 text-xs rounded-lg border border-slate-300 bg-white">
                                        <option value="">Automático (Extraer de piezas del lote)</option>
                                        <template x-for="pz in obtenerPiezasDeLinea(lin)" :key="pz.id_pieza">
                                            <option :value="String(pz.id_pieza)" x-text="pz.codigo + ' — ' + pz.metros.toFixed(2) + ' m'"></option>
                                        </template>
                                    </select>
                                </div>
                            </div>

                            <div x-show="lin.lotes.length === 0" class="pt-2 border-t border-rose-200 flex flex-wrap items-center justify-between gap-2 text-[11px] text-rose-800">
                                <span>No existen lotes con inventario activo para esta medida en el ERP.</span>
                                <a href="{{ route('demanda.create') }}" class="font-bold underline hover:text-rose-950">
                                    Reportar Demanda Sin Stock →
                                </a>
                            </div>
                        </div>
                    </template>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Observaciones para la Cotización Formal OD</label>
                    <textarea name="observaciones" rows="2" placeholder="Observaciones comerciales o condiciones de corte..."
                        class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300"></textarea>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-200">
                    <div class="text-xs font-mono">
                        Subtotal S/IVA: <strong x-text="'$' + odTotales.subtotal.toFixed(2)"></strong> |
                        Total c/IVA: <strong class="text-brand-700 text-sm" x-text="'$' + odTotales.total.toFixed(2)"></strong>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" @click="modalCotizacionFormal = false"
                            class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">
                            Cancelar
                        </button>
                        <button type="submit" :disabled="odTieneFaltaStock"
                            class="px-5 py-2 text-xs font-bold rounded-lg shadow transition text-white"
                            :class="odTieneFaltaStock ? 'bg-slate-400 cursor-not-allowed' : 'bg-brand-600 hover:bg-brand-700'">
                            <i class="fa-solid fa-check mr-1.5"></i> Emitir Cotización Formal OD
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 3: REGISTRAR CONTACTO / INTERACCIÓN -->
    <div x-show="modalInteraccion" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 space-y-4" @click.outside="modalInteraccion = false">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900 flex items-center">
                    <i class="fa-solid fa-phone-volume text-brand-600 mr-2"></i> Registrar Interacción en Bitácora
                </h3>
                <button type="button" @click="modalInteraccion = false" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('interacciones.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="tipo_entidad" value="PROSPECTO">
                <input type="hidden" name="id_entidad" value="{{ $prospecto->id }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Canal de Contacto</label>
                        <select name="canal" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                            <option value="LLAMADA_SALIENTE">Llamada Saliente</option>
                            <option value="LLAMADA_ENTRANTE">Llamada Entrante</option>
                            <option value="WHATSAPP">WhatsApp</option>
                            <option value="VISITA_CALLE">Visita de Calle</option>
                            <option value="CORREO">Correo Electrónico</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Fecha / Hora</label>
                        <input type="datetime-local" name="fecha_interaccion" value="{{ now()->format('Y-m-d\TH:i') }}"
                            class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Vendedor en Cartera</label>
                        <select name="id_usuario_cartera" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                            @foreach($vendedores as $v)
                                <option value="{{ $v->id_usuario }}" {{ $prospecto->id_usuario_asignado == $v->id_usuario ? 'selected' : '' }}>
                                    {{ $v->nombre_completo ?: $v->username }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">¿Quién Digita?</label>
                        <select name="id_usuario_registro" class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                            @foreach($vendedores as $v)
                                <option value="{{ $v->id_usuario }}" {{ auth()->id() == $v->id_usuario ? 'selected' : '' }}>
                                    {{ $v->nombre_completo ?: $v->username }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Asunto / Motivo del Contacto</label>
                    <input type="text" name="asunto" required placeholder="Ej: Seguimiento a cotización de barra 4140"
                        class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Detalle de la Conversación</label>
                    <textarea name="detalle" rows="3" required placeholder="Escriba lo conversado, acuerdos, dudas o materiales cotizados..."
                        class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 focus:ring-2 focus:ring-brand-600"></textarea>
                </div>

                <div class="p-3 bg-slate-50 rounded-lg border border-slate-200" x-data="{ seguimiento: false }">
                    <label class="flex items-center space-x-2 text-xs font-semibold text-slate-800 cursor-pointer">
                        <input type="checkbox" name="requiere_seguimiento" value="1" x-model="seguimiento" class="rounded text-brand-600">
                        <span>Requiere seguimiento posterior (Crear tarea automática de SLA)</span>
                    </label>

                    <div x-show="seguimiento" class="mt-2.5 pt-2 border-t border-slate-200 text-xs" x-cloak>
                        <label class="block text-slate-600 mb-1">Días hábiles para volver a contactar:</label>
                        <select name="dias_habiles_seguimiento" class="py-1 px-2 text-xs rounded border border-slate-300">
                            <option value="2">2 días hábiles</option>
                            <option value="3" selected>3 días hábiles (Estándar)</option>
                            <option value="5">5 días hábiles (1 semana)</option>
                        </select>
                        <span class="text-[10px] text-slate-400 block mt-1">El sistema omitirá automáticamente fines de semana y días de asueto salvadoreños.</span>
                    </div>
                </div>

                <div class="flex justify-end space-x-2 pt-2">
                    <button type="button" @click="modalInteraccion = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">
                        Cancelar
                    </button>
                    <button type="submit" class="px-5 py-2 text-xs font-bold bg-brand-600 hover:bg-brand-700 text-white rounded-lg shadow">
                        Guardar en Bitácora
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 4: CONVERTIR A CLIENTE FORMAL EN ERP (ACEROSAL) -->
    <div x-show="modalConvertir" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4" x-cloak>
        <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl border border-slate-200 space-y-4 max-h-[92vh] overflow-y-auto" @click.outside="modalConvertir = false">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900 flex items-center">
                        <i class="fa-solid fa-building-circle-check text-emerald-600 mr-2"></i> Promover a Cliente Formal del ERP
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Insertará el cliente en <code class="font-mono bg-slate-100 px-1 py-0.5 rounded text-slate-800">clientes</code> de acerosal y vinculará automáticamente sus cálculos guardados para emitir cotización formal OD.
                    </p>
                </div>
                <button type="button" @click="modalConvertir = false" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('prospectos.convertir', $prospecto->id) }}" class="space-y-4" x-data="{ tipo: 'JURIDICO' }">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tipo de Persona / Cliente <span class="text-rose-500">*</span></label>
                        <select name="tipo_cliente" x-model="tipo" class="w-full py-2 px-3 rounded-lg border border-slate-300 font-semibold focus:ring-2 focus:ring-emerald-600">
                            <option value="JURIDICO">JURÍDICO (Empresa / Sociedad)</option>
                            <option value="NATURAL">NATURAL (Persona Natural)</option>
                        </select>
                        <span class="text-[10px] text-slate-400 mt-0.5 block">Generará código correlativo automático <span class="font-mono" x-text="tipo === 'JURIDICO' ? 'CLI-J00X' : 'CLI-N00X'"></span>.</span>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">¿Quién autoriza / digita? <span class="text-rose-500">*</span></label>
                        <select name="id_usuario_registro" class="w-full py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-emerald-600">
                            @foreach($vendedores as $v)
                                <option value="{{ $v->id_usuario }}" {{ auth()->id() == $v->id_usuario ? 'selected' : '' }}>
                                    {{ $v->nombre_completo ?: $v->username }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-slate-700 mb-1">Nombre Fiscal / Razón Social <span class="text-rose-500">*</span></label>
                        <input type="text" name="nombre_fiscal" required value="{{ old('nombre_fiscal', $prospecto->empresa ?: $prospecto->nombre) }}"
                            class="w-full py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-emerald-600 uppercase">
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Nombre Comercial</label>
                        <input type="text" name="nombre_comercial" value="{{ old('nombre_comercial', $prospecto->empresa) }}"
                            class="w-full py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-emerald-600 uppercase">
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">NRC (Registro Contribuyente)</label>
                        <input type="text" name="nrc" placeholder="Ej: 123456-7"
                            class="w-full py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-emerald-600">
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">NIT</label>
                        <input type="text" name="nit" placeholder="Ej: 0614-010190-101-1"
                            class="w-full py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-emerald-600">
                    </div>

                    <div x-show="tipo === 'NATURAL'">
                        <label class="block font-semibold text-slate-700 mb-1">DUI (Para personas naturales)</label>
                        <input type="text" name="dui" placeholder="Ej: 01234567-8"
                            class="w-full py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-emerald-600">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-slate-700 mb-1">Giro de Negocio (Catálogo MH)</label>
                        <select name="id_giro" class="w-full py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-emerald-600">
                            <option value="">Seleccione giro...</option>
                            @foreach($giros as $giro)
                                <option value="{{ $giro->id }}">{{ $giro->codigo }} - {{ $giro->descripcion }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-slate-700 mb-1">Dirección Fiscal</label>
                        <input type="text" name="direccion" placeholder="Calle, número, colonia o zona industrial..."
                            class="w-full py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-emerald-600">
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Departamento</label>
                        <select name="departamento" class="w-full py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-emerald-600">
                            @foreach($departamentos as $depto)
                                <option value="{{ $depto->depto_nombre }}" {{ $depto->depto_nombre === 'SAN SALVADOR' ? 'selected' : '' }}>
                                    {{ $depto->depto_nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Ciudad / Municipio</label>
                        <input type="text" name="ciudad" value="SAN SALVADOR"
                            class="w-full py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-emerald-600">
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Límite de Crédito ($)</label>
                        <input type="number" step="0.01" name="limite_credito" value="0.00"
                            class="w-full py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-emerald-600">
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Días de Crédito</label>
                        <input type="number" name="dias_credito" value="0"
                            class="w-full py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-emerald-600">
                    </div>
                </div>

                <div class="flex justify-end space-x-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="modalConvertir = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">
                        Cancelar
                    </button>
                    <button type="submit" class="px-5 py-2 text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg shadow">
                        <i class="fa-solid fa-check mr-1.5"></i> Confirmar y Convertir a Cliente
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('fichaProspectoCrm', (cfg) => ({
        modalInteraccion: false,
        modalConvertir: false,
        calculadoraNuevaAbierta: false,

        modalSeguimientoCalc: false,
        calcSeguimientoId: null,
        calcSeguimientoCodigo: '',
        urlSeguimientoCalcBase: cfg.urlSeguimientoCalcBase,

        modalCotizacionFormal: false,
        cargandoDisponibilidadOd: false,
        odCalcId: null,
        odCalcCodigo: '',
        odLineas: [],
        odTotales: { subtotal: 0, iva: 0, total: 0 },
        urlDisponibilidadBase: cfg.urlDisponibilidadBase,
        urlGenerarOdBase: cfg.urlGenerarOdBase,

        get odTieneFaltaStock() {
            return this.odLineas.some(l => !l.tiene_stock_suficiente);
        },

        abrirModalSeguimientoCalculo(id, codigo) {
            this.calcSeguimientoId = id;
            this.calcSeguimientoCodigo = codigo;
            this.modalSeguimientoCalc = true;
        },

        abrirModalCotizacionFormal(id, codigo) {
            this.odCalcId = id;
            this.odCalcCodigo = codigo;
            this.odLineas = [];
            this.cargandoDisponibilidadOd = true;
            this.modalCotizacionFormal = true;

            fetch(`${this.urlDisponibilidadBase}/${id}/disponibilidad-od`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(res => {
                if (res.status === 'success') {
                    this.odTotales = {
                        subtotal: parseFloat(res.subtotal_sin_iva) || 0,
                        iva: parseFloat(res.iva) || 0,
                        total: parseFloat(res.total_con_iva) || 0,
                    };
                    this.odLineas = (res.lineas || []).map(l => ({
                        ...l,
                        loteSeleccionado: '',
                        piezaSeleccionada: ''
                    }));
                } else {
                    alert(res.message || 'No se pudo consultar la disponibilidad de lotes.');
                    this.modalCotizacionFormal = false;
                }
            })
            .catch(() => {
                alert('Error al consultar disponibilidad en el ERP.');
                this.modalCotizacionFormal = false;
            })
            .finally(() => {
                this.cargandoDisponibilidadOd = false;
            });
        },

        obtenerPiezasDeLinea(lin) {
            if (!lin.loteSeleccionado) {
                return lin.lotes.flatMap(lt => lt.piezas || []);
            }
            const lote = lin.lotes.find(lt => String(lt.id_lote) === String(lin.loteSeleccionado));
            return lote ? (lote.piezas || []) : [];
        }
    }));
});
</script>
@endpush
@endsection
