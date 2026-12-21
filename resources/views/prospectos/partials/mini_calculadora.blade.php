@php
    $empresasUnicas = collect($familias ?? [])->pluck('id_empresa')->filter()->unique()->count();
    $familiasCatalogo = collect($familias ?? [])->map(function ($f) use ($empresasUnicas) {
        return [
            'id_familia' => (int) $f->id_familia,
            'id_empresa' => (int) ($f->id_empresa ?? 1),
            'empresa_nombre' => $empresasUnicas > 1 ? (string) ($f->empresa_nombre ?? '') : '',
            'codigo' => (string) ($f->codigo ?? ''),
            'nombre' => (string) $f->nombre,
            'descripcion' => (string) ($f->descripcion ?? ''),
            'detalle_color' => (string) ($f->detalle_color ?? ''),
            'ubicacion' => (string) ($f->ubicacion ?? ''),
            'precio_lista' => (float) ($f->precio_lista ?? 0),
            'precio_especial' => (float) ($f->precio_especial ?? 0),
            'precio_autorizado' => strtoupper(trim((string) ($f->precio_autorizado ?? 'N'))),
        ];
    })->values();
@endphp

<div x-data="crmMiniCalculadora({
        familias: @js($familiasCatalogo),
        endpointProductosBase: '{{ url('calculadora/productos-por-familia') }}',
        oldItemsJson: @js(old('calculo_items', '[]'))
    })"
    class="bg-white rounded-2xl border-2 border-brand-200 shadow-md overflow-visible">

    <!-- Cabecera de la Mini-Calculadora -->
    <div class="bg-gradient-to-r from-steel-900 via-steel-800 to-brand-900 px-4 sm:px-6 py-4 text-white rounded-t-[14px] flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 rounded-xl bg-amber-500/20 border border-amber-400/40 flex items-center justify-center text-amber-300 shadow-sm shrink-0">
                <i class="fa-solid fa-calculator text-lg"></i>
            </div>
            <div>
                <h2 class="text-sm sm:text-base font-bold tracking-tight flex items-center gap-2">
                    <span>Mini-Cotizador / Calculadora CRM</span>
                    <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                        Precios, Peso lb y Tolerancia ERP
                    </span>
                </h2>
                <p class="text-[11px] text-slate-300">
                    Toma precios oficiales por calidad, factor lb/mt y tolerancia de corte en vivo desde <span class="font-mono text-amber-300">acerosal</span>.
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 text-xs">
            <span class="px-2.5 py-1 rounded-lg bg-white/10 border border-white/15 font-mono font-bold text-amber-300"
                  x-text="items.length + ' material(es)'"></span>
        </div>
    </div>

    <!-- Alerta interna de validación -->
    <div x-show="alertaMensaje" x-cloak class="mx-4 sm:mx-6 mt-4 rounded-xl border p-3 text-xs flex items-start justify-between gap-2"
         :class="alertaTipo === 'error' ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-amber-50 border-amber-200 text-amber-900'">
        <div class="flex items-start gap-2">
            <i class="fa-solid mt-0.5" :class="alertaTipo === 'error' ? 'fa-circle-exclamation text-rose-500' : 'fa-triangle-exclamation text-amber-500'"></i>
            <span class="font-medium" x-text="alertaMensaje"></span>
        </div>
        <button type="button" @click="alertaMensaje = ''" class="text-slate-400 hover:text-slate-600">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <div class="p-4 sm:p-6 space-y-6">

        <!-- PASO 1: Selección de Calidad, Tipo de Precio y Producto/Medida -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">

            <!-- Columna 1: Buscador Interactivo de Calidad / Familia y Precio ERP -->
            <div class="lg:col-span-5 space-y-3 bg-slate-50 p-4 rounded-xl border border-slate-200">
                <div class="relative" @click.outside="cerrarDropdownFamilia()">
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-bold text-slate-700">
                            1. Calidad / Familia <span class="text-rose-500">*</span>
                        </label>
                        <span class="text-[11px] text-slate-400 font-mono"
                              x-text="familiasFiltradas.length + ' calidad(es)'"></span>
                    </div>

                    <!-- Caja de Búsqueda / Combobox Desplegable de Calidad -->
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400 pointer-events-none">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>

                        <input x-ref="inputBuscarFamilia"
                            type="text"
                            x-model="busquedaFamiliaTexto"
                            @focus="abrirDropdownFamilia()"
                            @click="abrirDropdownFamilia()"
                            @input="onInputBusquedaFamilia()"
                            @keydown.arrow-down.prevent="moverIndiceFamilia(1)"
                            @keydown.arrow-up.prevent="moverIndiceFamilia(-1)"
                            @keydown.enter.prevent="seleccionarFamiliaResaltada()"
                            @keydown.escape.prevent="cerrarDropdownFamilia()"
                            autocomplete="off"
                            placeholder="Buscar calidad (ej. K-500, 4140, 1045, Inox)..."
                            class="w-full pl-8 pr-14 py-2.5 text-sm rounded-lg border bg-white font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-600 transition"
                            :class="familiaActual ? 'border-brand-400 bg-brand-50/30' : 'border-slate-300'">

                        <div class="absolute inset-y-0 right-0 flex items-center pr-2 gap-1">
                            <button type="button"
                                x-show="busquedaFamiliaTexto !== '' || idFamilia !== ''"
                                @click.stop="limpiarFamilia()"
                                class="p-1 text-slate-400 hover:text-rose-500 rounded transition"
                                title="Limpiar búsqueda">
                                <i class="fa-solid fa-circle-xmark text-xs"></i>
                            </button>
                            <button type="button"
                                @click.stop="dropdownFamiliaAbierto ? cerrarDropdownFamilia() : abrirDropdownFamilia(true)"
                                class="p-1 text-slate-400 hover:text-slate-700 rounded transition">
                                <i class="fa-solid fa-chevron-down text-xs transition-transform"
                                   :class="dropdownFamiliaAbierto ? 'rotate-180 text-brand-600' : ''"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Etiqueta de calidad seleccionada actualmente -->
                    <div x-show="familiaActual && !dropdownFamiliaAbierto" x-cloak
                         class="mt-1.5 flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg bg-brand-50 border border-brand-200 text-xs">
                        <div class="flex items-center gap-2 min-w-0">
                            <span x-show="familiaActual?.detalle_color"
                                  class="w-3 h-3 rounded-full border border-slate-300 shrink-0"
                                  :style="'background-color:' + (familiaActual?.detalle_color || '#0284c7')"></span>
                            <span class="font-bold text-brand-900 truncate" x-text="familiaActual?.nombre"></span>
                            <span x-show="familiaActual?.codigo && familiaActual?.codigo !== familiaActual?.nombre"
                                  class="font-mono text-[10px] px-1.5 py-0.5 rounded bg-white text-slate-600 border border-slate-200"
                                  x-text="familiaActual?.codigo"></span>
                        </div>
                        <span class="font-mono font-bold text-emerald-700 shrink-0"
                              x-text="familiaActual?.precio_lista > 0 ? '$' + familiaActual.precio_lista.toFixed(2) + '/lb' : 'Sin precio'"></span>
                    </div>

                    <!-- Lista desplegable flotante con resultados en vivo -->
                    <div x-show="dropdownFamiliaAbierto" x-cloak x-transition.opacity.duration.100ms
                         class="absolute left-0 right-0 mt-1.5 bg-white border border-slate-200 rounded-xl shadow-2xl z-40 max-h-64 overflow-y-auto divide-y divide-slate-100">

                        <template x-if="familiasFiltradas.length === 0">
                            <div class="p-4 text-center text-xs text-slate-500">
                                <i class="fa-solid fa-magnifying-glass-minus text-slate-300 text-lg mb-1 block"></i>
                                No se encontró ninguna calidad con "<span class="font-bold text-slate-700" x-text="busquedaFamiliaTexto"></span>".
                            </div>
                        </template>

                        <template x-for="(f, idx) in familiasFiltradas" :key="f.id_familia">
                            <button type="button"
                                @click="elegirFamilia(f)"
                                @mouseenter="indiceFamiliaResaltado = idx"
                                class="w-full text-left px-3.5 py-2.5 text-xs flex items-center justify-between gap-2 transition"
                                :class="{
                                    'bg-brand-600 text-white': indiceFamiliaResaltado === idx,
                                    'bg-brand-50/70 text-slate-900': indiceFamiliaResaltado !== idx && String(idFamilia) === String(f.id_familia),
                                    'hover:bg-slate-50 text-slate-800': indiceFamiliaResaltado !== idx && String(idFamilia) !== String(f.id_familia)
                                }">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span x-show="f.detalle_color"
                                              class="w-2.5 h-2.5 rounded-full border border-white/60 shrink-0"
                                              :style="'background-color:' + (f.detalle_color || '#0284c7')"></span>
                                        <span class="font-bold truncate" x-text="f.nombre"></span>
                                        <span x-show="f.codigo && f.codigo !== f.nombre"
                                              class="font-mono text-[10px] px-1.5 py-0.5 rounded"
                                              :class="indiceFamiliaResaltado === idx ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'"
                                              x-text="f.codigo"></span>
                                        <span x-show="f.empresa_nombre"
                                              class="text-[10px] px-1.5 py-0.5 rounded"
                                              :class="indiceFamiliaResaltado === idx ? 'bg-amber-400/30 text-amber-100' : 'bg-amber-50 text-amber-800 border border-amber-200'"
                                              x-text="f.empresa_nombre"></span>
                                    </div>
                                    <div x-show="f.descripcion"
                                         class="text-[11px] truncate mt-0.5"
                                         :class="indiceFamiliaResaltado === idx ? 'text-brand-100' : 'text-slate-500'"
                                         x-text="f.descripcion"></div>
                                </div>

                                <div class="shrink-0 text-right font-mono">
                                    <span x-show="f.precio_lista > 0"
                                          class="px-2 py-0.5 rounded-full text-[11px] font-bold"
                                          :class="indiceFamiliaResaltado === idx ? 'bg-white text-brand-700' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'"
                                          x-text="'$' + f.precio_lista.toFixed(2) + '/lb'"></span>
                                    <span x-show="f.precio_lista <= 0"
                                          class="px-2 py-0.5 rounded-full text-[10px] font-semibold"
                                          :class="indiceFamiliaResaltado === idx ? 'bg-rose-500 text-white' : 'bg-slate-100 text-slate-400'">
                                        S/Precio
                                    </span>
                                </div>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tipo de Precio ERP</label>
                        <select x-model="tipoPrecio" @change="actualizarPrecioDesdeFamilia()"
                            class="w-full py-2 px-2.5 text-xs rounded-lg border border-slate-300 bg-white font-semibold focus:outline-none focus:ring-2 focus:ring-brand-600">
                            <option value="lista">Precio de Lista</option>
                            <option value="especial">Precio Especial</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Precio S/IVA ($ / lb)</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400 text-xs font-bold">$</span>
                            <input type="text" :value="precioVentaSinIva > 0 ? precioVentaSinIva.toFixed(2) : '0.00'" readonly
                                class="w-full pl-6 pr-2.5 py-2 text-xs font-mono font-bold rounded-lg border border-slate-200 bg-slate-100 text-slate-900">
                        </div>
                    </div>
                </div>

                <div x-show="tipoPrecio === 'especial'" x-cloak class="pt-1">
                    <label class="block text-xs font-bold text-amber-800 mb-1">Justificación de Precio Especial <span class="text-rose-500">*</span></label>
                    <select x-model="motivoPrecio"
                        class="w-full py-2 px-2.5 text-xs rounded-lg border border-amber-300 bg-amber-50 text-amber-950 font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                        <option value="1">Precio autorizado por gerencia</option>
                        <option value="2">Precio igual competencia</option>
                    </select>
                </div>
            </div>

            <!-- Columna 2: Buscador Interactivo de Medidas y Producto -->
            <div class="lg:col-span-7 space-y-3 bg-slate-50 p-4 rounded-xl border border-slate-200">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="block text-xs font-bold text-slate-700">
                        2. Medida / Producto del Catálogo <span class="text-rose-500">*</span>
                    </label>
                    <span x-show="cargandoProductos" x-cloak class="text-[11px] font-semibold text-brand-600 flex items-center gap-1">
                        <i class="fa-solid fa-spinner fa-spin"></i> Cargando catálogo...
                    </span>
                    <span x-show="!cargandoProductos && idFamilia" x-cloak class="text-[11px] text-slate-500 font-mono"
                          x-text="productosFiltrados.length + ' medida(s) disponibles'"></span>
                </div>

                <!-- Filtros rápidos de dimensión (mm / plg) + Buscador desplegable unificado -->
                <div class="grid grid-cols-2 gap-2">
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-2.5 text-[10px] font-bold text-emerald-600 pointer-events-none">MM</span>
                        <input type="text" x-model="buscarMm" :disabled="!idFamilia || cargandoProductos"
                            @input="abrirDropdownProducto()"
                            @focus="if(idFamilia) abrirDropdownProducto()"
                            @keydown.enter.prevent="seleccionarProductoResaltado()"
                            placeholder="Filtrar mm (ej. 25, 50)"
                            class="w-full pl-9 pr-2.5 py-1.5 text-xs rounded-lg border border-emerald-300 bg-white disabled:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-2.5 text-[10px] font-bold text-amber-600 pointer-events-none">PLG</span>
                        <input type="text" x-model="buscarPlg" :disabled="!idFamilia || cargandoProductos"
                            @input="abrirDropdownProducto()"
                            @focus="if(idFamilia) abrirDropdownProducto()"
                            @keydown.enter.prevent="seleccionarProductoResaltado()"
                            placeholder="Filtrar plg (ej. 1, 1 1/2, 2)"
                            class="w-full pl-10 pr-2.5 py-1.5 text-xs rounded-lg border border-amber-300 bg-white disabled:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>
                </div>

                <!-- Combobox Desplegable de Producto -->
                <div class="relative" @click.outside="cerrarDropdownProducto()">
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400 pointer-events-none">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>

                        <input x-ref="inputBuscarProducto"
                            type="text"
                            x-model="buscarCodigo"
                            :disabled="!idFamilia || cargandoProductos"
                            @focus="abrirDropdownProducto()"
                            @click="abrirDropdownProducto()"
                            @input="onInputBusquedaProducto()"
                            @keydown.arrow-down.prevent="moverIndiceProducto(1)"
                            @keydown.arrow-up.prevent="moverIndiceProducto(-1)"
                            @keydown.enter.prevent="seleccionarProductoResaltado()"
                            @keydown.escape.prevent="cerrarDropdownProducto()"
                            autocomplete="off"
                            :placeholder="!idFamilia ? '-- Primero seleccione Calidad --' : 'Buscar y seleccionar medida, código o descripción...'"
                            class="w-full pl-8 pr-14 py-2.5 text-sm rounded-lg border bg-white disabled:bg-slate-100 font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-600 transition"
                            :class="productoSeleccionado ? 'border-brand-400 bg-brand-50/30 font-semibold' : 'border-slate-300'">

                        <div class="absolute inset-y-0 right-0 flex items-center pr-2 gap-1" x-show="idFamilia && !cargandoProductos">
                            <button type="button"
                                x-show="buscarCodigo !== '' || idProducto !== '' || buscarMm !== '' || buscarPlg !== ''"
                                @click.stop="limpiarProducto()"
                                class="p-1 text-slate-400 hover:text-rose-500 rounded transition"
                                title="Limpiar medida">
                                <i class="fa-solid fa-circle-xmark text-xs"></i>
                            </button>
                            <button type="button"
                                @click.stop="dropdownProductoAbierto ? cerrarDropdownProducto() : abrirDropdownProducto(true)"
                                class="p-1 text-slate-400 hover:text-slate-700 rounded transition">
                                <i class="fa-solid fa-chevron-down text-xs transition-transform"
                                   :class="dropdownProductoAbierto ? 'rotate-180 text-brand-600' : ''"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Lista desplegable flotante de Productos / Medidas con badges de stock -->
                    <div x-show="dropdownProductoAbierto && idFamilia && !cargandoProductos" x-cloak x-transition.opacity.duration.100ms
                         class="absolute left-0 right-0 mt-1.5 bg-white border border-slate-200 rounded-xl shadow-2xl z-40 max-h-64 overflow-y-auto divide-y divide-slate-100">

                        <template x-if="productosFiltrados.length === 0">
                            <div class="p-4 text-center text-xs text-slate-500">
                                <i class="fa-solid fa-box-open text-slate-300 text-lg mb-1 block"></i>
                                No se encontraron medidas con los filtros actuales.
                            </div>
                        </template>

                        <template x-for="(item, idx) in productosFiltrados" :key="item.p.id_producto">
                            <button type="button"
                                @click="elegirProducto(item)"
                                @mouseenter="indiceProductoResaltado = idx"
                                class="w-full text-left px-3.5 py-2.5 text-xs flex items-center justify-between gap-2 transition"
                                :class="{
                                    'bg-brand-600 text-white': indiceProductoResaltado === idx,
                                    'bg-brand-50/70 text-slate-900': indiceProductoResaltado !== idx && String(idProducto) === String(item.p.id_producto),
                                    'hover:bg-slate-50 text-slate-800': indiceProductoResaltado !== idx && String(idProducto) !== String(item.p.id_producto)
                                }">
                                <div class="min-w-0 flex-1">
                                    <div class="font-bold truncate" x-text="item.textoMostrar"></div>
                                    <div class="text-[11px] truncate flex items-center gap-2 mt-0.5"
                                         :class="indiceProductoResaltado === idx ? 'text-brand-100' : 'text-slate-500'">
                                        <span x-show="item.p.codigo" class="font-mono" x-text="'Cód: ' + item.p.codigo"></span>
                                        <span x-show="item.p.descripcion" x-text="item.p.descripcion"></span>
                                        <span x-show="item.p.nombre_ubicacion" x-text="'· ' + item.p.nombre_ubicacion"></span>
                                    </div>
                                </div>

                                <div class="shrink-0">
                                    <span x-show="item.tieneStock"
                                          class="px-2 py-0.5 rounded-full text-[10px] font-bold font-mono"
                                          :class="indiceProductoResaltado === idx ? 'bg-emerald-400 text-slate-950' : 'bg-emerald-100 text-emerald-800 border border-emerald-200'"
                                          x-text="'Stock: ' + item.metrosReales.toFixed(2) + ' m'"></span>
                                    <span x-show="!item.tieneStock"
                                          class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                          :class="indiceProductoResaltado === idx ? 'bg-rose-500 text-white' : 'bg-rose-100 text-rose-700 border border-rose-200'">
                                        SIN INVENTARIO
                                    </span>
                                </div>
                            </button>
                        </template>
                    </div>
                </div>

                <!-- Ficha rápida de stock y ubicación del producto seleccionado -->
                <div x-show="productoSeleccionado" x-cloak class="flex flex-wrap items-center justify-between gap-2 pt-1 text-xs">
                    <div class="flex flex-wrap items-center gap-2">
                        <span x-show="productoSeleccionado?.tieneStock"
                              class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                            <i class="fa-solid fa-boxes-stacked mr-1 text-emerald-600"></i>
                            Stock: <span class="font-mono ml-1" x-text="(productoSeleccionado?.metrosReales || 0).toFixed(2) + ' m'"></span>
                        </span>
                        <span x-show="productoSeleccionado && !productoSeleccionado.tieneStock"
                              class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                            <i class="fa-solid fa-triangle-exclamation mr-1 text-rose-600"></i> SIN INVENTARIO EN BODEGA (Permite pre-cotizar)
                        </span>
                        <span x-show="productoSeleccionado?.p?.nombre_ubicacion"
                              class="inline-flex items-center px-2 py-0.5 rounded text-[11px] bg-slate-200/70 text-slate-700 font-medium">
                            <i class="fa-solid fa-location-dot mr-1 text-slate-500"></i>
                            <span x-text="productoSeleccionado?.p?.nombre_ubicacion"></span>
                        </span>
                    </div>
                    <span class="text-[11px] font-mono text-slate-500"
                          x-text="productoSeleccionado?.p?.codigo ? 'Cód: ' + productoSeleccionado.p.codigo : ''"></span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Detalle / Medida solicitada por el cliente (Opcional)
                    </label>
                    <input type="text" x-model="medidaSolicitada" maxlength="200" @keydown.enter.prevent="agregarLinea()"
                        placeholder="Ej: Barra redonda cortada para eje, lámina a medida..."
                        class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-brand-600">
                </div>
            </div>
        </div>

        <!-- PASO 2: Cortes, Conversor de Unidades, Tolerancia, Peso Libra y Botón Agregar -->
        <div class="bg-slate-900 text-white rounded-xl p-4 sm:p-5 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">

                <!-- Nº Cortes -->
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-300 mb-1">
                        Nº Cortes
                    </label>
                    <input type="number" min="1" step="1" x-model.number="cantidadCortes" @keydown.enter.prevent="agregarLinea()"
                        class="w-full py-2 px-3 text-sm font-mono font-bold text-center rounded-lg bg-slate-800 border border-slate-600 text-amber-300 focus:outline-none focus:ring-2 focus:ring-amber-400">
                </div>

                <!-- Cantidad y Unidad (Conversor ERP) -->
                <div class="sm:col-span-2 lg:col-span-4">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-300 mb-1">
                        Largo por corte (Conversor) <span class="text-rose-400">*</span>
                    </label>
                    <div class="flex items-center gap-2">
                        <input x-ref="inputValorEntrada" type="number" min="0" step="any" x-model="valorEntrada" @keydown.enter.prevent="agregarLinea()"
                            placeholder="Ej: 1.50"
                            class="w-full py-2 px-3 text-sm font-mono font-bold rounded-lg bg-slate-800 border border-brand-500 text-emerald-300 focus:outline-none focus:ring-2 focus:ring-brand-400">

                        <select x-model="unidadEntrada"
                            class="py-2 px-2.5 text-xs font-bold rounded-lg bg-slate-800 border border-slate-600 text-white focus:outline-none focus:ring-2 focus:ring-brand-400">
                            <option value="mts">Metros</option>
                            <option value="plg">Pulgadas</option>
                            <option value="ft">Pies</option>
                            <option value="cm">Cm</option>
                            <option value="mm">Mm</option>
                        </select>
                    </div>
                </div>

                <!-- Equivalencia en Metros por corte -->
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">
                        Mts / Corte
                    </label>
                    <div class="py-2 px-3 rounded-lg bg-slate-800/80 border border-slate-700 font-mono text-sm font-bold text-center text-white">
                        <span x-text="medidaUnitariaMts.toFixed(4)"></span> <span class="text-[11px] text-emerald-400">m</span>
                    </div>
                </div>

                <!-- Resumen instantáneo de línea -->
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-amber-300 mb-1">
                        Subtotal Línea S/IVA
                    </label>
                    <div class="py-2 px-3 rounded-lg bg-amber-500/15 border border-amber-400/40 font-mono text-sm font-extrabold text-center text-amber-300">
                        $<span x-text="calculoActual.subtotal.toFixed(2)"></span>
                    </div>
                </div>

                <!-- Botón Agregar Material -->
                <div class="sm:col-span-2 lg:col-span-2">
                    <button type="button" @click="agregarLinea()"
                        class="w-full py-2.5 px-4 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs sm:text-sm shadow-md transition flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-plus"></i>
                        <span>Agregar</span>
                    </button>
                </div>
            </div>

            <!-- Indicadores en vivo de Peso Libra y Tolerancia del ERP -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2 pt-2 border-t border-slate-800 text-[11px]">
                <div class="bg-slate-800/70 rounded-lg px-2.5 py-1.5 border border-slate-700/80">
                    <span class="text-slate-400 block">Factor Peso ERP</span>
                    <span class="font-mono font-bold text-slate-100" x-text="calculoActual.factorLbMts.toFixed(2) + ' lb/m'"></span>
                </div>
                <div class="bg-slate-800/70 rounded-lg px-2.5 py-1.5 border border-slate-700/80">
                    <span class="text-slate-400 block">Tolerancia / Corte</span>
                    <span class="font-mono font-bold text-amber-300" x-text="'+' + calculoActual.tolUnitMts.toFixed(4) + ' m'"></span>
                </div>
                <div class="bg-slate-800/70 rounded-lg px-2.5 py-1.5 border border-slate-700/80">
                    <span class="text-slate-400 block">Tol. en Libras</span>
                    <span class="font-mono font-bold text-amber-300" x-text="'+' + calculoActual.mermaTotalLbs.toFixed(2) + ' lb'"></span>
                </div>
                <div class="bg-slate-800/70 rounded-lg px-2.5 py-1.5 border border-slate-700/80">
                    <span class="text-slate-400 block">Peso Neto</span>
                    <span class="font-mono font-bold text-slate-100" x-text="calculoActual.pesoNetoLbs.toFixed(2) + ' lb'"></span>
                </div>
                <div class="bg-slate-800/70 rounded-lg px-2.5 py-1.5 border border-slate-700/80">
                    <span class="text-slate-400 block">Peso Total c/Tol.</span>
                    <span class="font-mono font-bold text-emerald-300" x-text="calculoActual.pesoTotalLbs.toFixed(2) + ' lb'"></span>
                </div>
                <div class="bg-slate-800/70 rounded-lg px-2.5 py-1.5 border border-slate-700/80">
                    <span class="text-slate-400 block">Precio / Corte S/IVA</span>
                    <span class="font-mono font-bold text-white" x-text="'$' + calculoActual.precioUnitarioCorte.toFixed(2)"></span>
                </div>
            </div>
        </div>

        <!-- PASO 3: Listado de Materiales estilo Cotización Valorizada (Responsive: Tarjetas en móvil, Tabla en escritorio) -->
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-2">
                    <i class="fa-solid fa-file-invoice-dollar text-brand-600"></i>
                    <span>Detalle de Materiales Cotizados</span>
                </h3>

                <div x-show="items.length > 0" x-cloak class="flex items-center gap-2">
                    <button type="button" @click="copiarResumenWhatsapp()"
                        class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition">
                        <i class="fa-brands fa-whatsapp mr-1.5 text-emerald-600"></i>
                        <span x-text="copiadoWhatsapp ? '¡Resumen copiado!' : 'Copiar para WhatsApp'"></span>
                    </button>
                    <button type="button" @click="if(confirm('¿Vaciar todas las líneas calculadas?')) items = []"
                        class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-semibold text-rose-600 hover:bg-rose-50 transition">
                        <i class="fa-solid fa-trash-can mr-1"></i> Limpiar
                    </button>
                </div>
            </div>

            <!-- Estado vacío -->
            <div x-show="items.length === 0" class="rounded-xl border-2 border-dashed border-slate-200 p-6 text-center text-xs text-slate-400">
                <i class="fa-solid fa-layer-group text-2xl text-slate-300 mb-2 block"></i>
                Busque Calidad, seleccione Medida e ingrese Largo arriba y presione <strong>Agregar</strong> para armar la pre-cotización.
            </div>

            <!-- VISTA ESCRITORIO (md:block): Tabla idéntica a Cotización del ERP -->
            <div x-show="items.length > 0" x-cloak class="hidden md:block overflow-x-auto rounded-xl border border-slate-200 shadow-sm">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-steel-900 text-white uppercase text-[11px] font-bold">
                        <tr>
                            <th class="px-3 py-2.5 text-center w-9">#</th>
                            <th class="px-3 py-2.5 text-left">Calidad / Descripción y Medida</th>
                            <th class="px-3 py-2.5 text-center">Cant. / Cortes</th>
                            <th class="px-3 py-2.5 text-right">Metros (+Tol.)</th>
                            <th class="px-3 py-2.5 text-right">Peso lb (c/Tol.)</th>
                            <th class="px-3 py-2.5 text-right">Precio/lb</th>
                            <th class="px-3 py-2.5 text-right">Precio Unit.</th>
                            <th class="px-3 py-2.5 text-right">Subtotal ($)</th>
                            <th class="px-3 py-2.5 text-center w-12"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        <template x-for="(it, idx) in items" :key="idx">
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-3 py-3 text-center font-mono font-bold text-slate-500" x-text="idx + 1"></td>
                                <td class="px-3 py-3">
                                    <div class="font-bold text-slate-900 flex items-center flex-wrap gap-1.5">
                                        <span class="px-1.5 py-0.5 rounded bg-brand-50 text-brand-700 border border-brand-200 font-mono text-[10px]" x-text="it.nombre_familia"></span>
                                        <span x-text="it.descripcion_producto"></span>
                                        <span x-show="!it.tenia_stock" class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[9px] font-bold">SIN STOCK</span>
                                    </div>
                                    <div x-show="it.medida_solicitada" class="text-[11px] text-amber-700 font-medium mt-0.5"
                                         x-text="'Solicitado: ' + it.medida_solicitada"></div>
                                </td>
                                <td class="px-3 py-3 text-center">
                                    <span class="inline-block px-2 py-0.5 rounded font-bold text-[11px]"
                                          :class="it.cantidad_cortes > 1 ? 'bg-rose-600 text-white' : 'bg-slate-100 text-slate-800'"
                                          x-text="it.cantidad_cortes + (it.cantidad_cortes > 1 ? ' cortes' : ' corte')"></span>
                                    <div class="text-[10px] text-slate-500 font-mono mt-0.5"
                                         x-text="it.medida_unitaria.toFixed(4) + ' m c/u'"></div>
                                </td>
                                <td class="px-3 py-3 text-right font-mono">
                                    <div class="font-bold text-slate-800" x-text="it.cantidad_metros.toFixed(4) + ' m'"></div>
                                    <div class="text-[10px] text-amber-600" x-text="'+' + it.merma_metros.toFixed(4) + ' m tol.'"></div>
                                </td>
                                <td class="px-3 py-3 text-right font-mono">
                                    <div class="font-bold text-slate-800" x-text="(it.cantidad_libras + it.merma_libras).toFixed(2) + ' lb'"></div>
                                    <div class="text-[10px] text-slate-400" x-text="'Neto: ' + it.cantidad_libras.toFixed(2) + ' + ' + it.merma_libras.toFixed(2) + ' tol.'"></div>
                                </td>
                                <td class="px-3 py-3 text-right font-mono text-slate-600">
                                    $<span x-text="it.precio_venta_sin_iva.toFixed(2)"></span>
                                    <div x-show="it.tipo_precio === 'especial'" class="text-[9px] text-amber-700 font-bold uppercase">Especial</div>
                                </td>
                                <td class="px-3 py-3 text-right font-mono text-slate-800 font-semibold">
                                    $<span x-text="it.precio_unitario_corte.toFixed(2)"></span>
                                </td>
                                <td class="px-3 py-3 text-right font-mono font-extrabold text-slate-900 text-sm">
                                    $<span x-text="it.subtotal.toFixed(2)"></span>
                                </td>
                                <td class="px-3 py-3 text-center">
                                    <button type="button" @click="eliminarLinea(idx)" class="p-1.5 text-rose-500 hover:bg-rose-50 rounded-lg transition" title="Quitar línea">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- VISTA MÓVIL (md:hidden): Tarjetas apiladas 100% responsive -->
            <div x-show="items.length > 0" x-cloak class="md:hidden space-y-3">
                <template x-for="(it, idx) in items" :key="'mob-' + idx">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-2.5 shadow-sm">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="flex items-center flex-wrap gap-1.5">
                                    <span class="px-2 py-0.5 rounded bg-brand-600 text-white font-mono text-[10px] font-bold" x-text="'#' + (idx + 1) + ' · ' + it.nombre_familia"></span>
                                    <span x-show="!it.tenia_stock" class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold">SIN STOCK</span>
                                </div>
                                <div class="font-bold text-slate-900 text-xs mt-1" x-text="it.descripcion_producto"></div>
                                <div x-show="it.medida_solicitada" class="text-[11px] text-amber-700 font-medium" x-text="'Solicitado: ' + it.medida_solicitada"></div>
                            </div>
                            <button type="button" @click="eliminarLinea(idx)" class="p-1.5 text-rose-500 hover:bg-rose-100 rounded-lg">
                                <i class="fa-solid fa-trash-can text-xs"></i>
                            </button>
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-[11px] bg-white p-2.5 rounded-lg border border-slate-200 font-mono">
                            <div>
                                <span class="text-slate-400 font-sans block text-[10px]">Cortes / Largo</span>
                                <strong class="text-slate-800" x-text="it.cantidad_cortes + ' × ' + it.medida_unitaria.toFixed(4) + ' m'"></strong>
                            </div>
                            <div>
                                <span class="text-slate-400 font-sans block text-[10px]">Metros + Tol.</span>
                                <strong class="text-slate-800" x-text="it.cantidad_metros.toFixed(4) + ' (+' + it.merma_metros.toFixed(4) + 'm)'"></strong>
                            </div>
                            <div>
                                <span class="text-slate-400 font-sans block text-[10px]">Peso c/Tolerancia</span>
                                <strong class="text-slate-800" x-text="(it.cantidad_libras + it.merma_libras).toFixed(2) + ' lb'"></strong>
                            </div>
                            <div>
                                <span class="text-slate-400 font-sans block text-[10px]">Precio ($/lb · Unit.)</span>
                                <strong class="text-slate-800" x-text="'$' + it.precio_venta_sin_iva.toFixed(2) + '/lb · $' + it.precio_unitario_corte.toFixed(2)"></strong>
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-1">
                            <span class="text-[11px] font-semibold text-slate-500">Subtotal Sin IVA:</span>
                            <span class="text-sm font-mono font-extrabold text-slate-900" x-text="'$' + it.subtotal.toFixed(2)"></span>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Totales de Cotización + Observaciones y Programación de Seguimiento -->
            <div x-show="items.length > 0" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-4 pt-2">
                <div class="lg:col-span-7 space-y-3 bg-slate-50 p-4 rounded-xl border border-slate-200">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Observaciones del Cálculo / Condiciones habladas
                        </label>
                        <textarea name="calculo_observaciones" rows="2" x-model="observaciones"
                            placeholder="Ej: Cliente consultó disponibilidad inmediata, confirmará medidas exactas con su tornero..."
                            class="w-full py-2 px-3 text-xs rounded-lg border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-brand-600"></textarea>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-200">
                        <label class="flex items-center space-x-2 text-xs font-bold text-slate-800 cursor-pointer">
                            <input type="checkbox" name="crear_seguimiento_calculo" value="1" x-model="crearSeguimiento"
                                class="rounded text-brand-600 focus:ring-brand-600">
                            <span>Programar tarea de seguimiento SLA al guardar</span>
                        </label>

                        <div x-show="crearSeguimiento" class="flex items-center gap-2 text-xs">
                            <span class="text-slate-500">En:</span>
                            <select name="dias_seguimiento_calculo" x-model="diasSeguimiento"
                                class="py-1 px-2.5 text-xs font-semibold rounded-lg border border-slate-300 bg-white">
                                <option value="1">1 día hábil (Mañana)</option>
                                <option value="2">2 días hábiles</option>
                                <option value="3">3 días hábiles (SLA estándar)</option>
                                <option value="5">5 días hábiles</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Caja de Totales idéntica a la Cotización Formal -->
                <div class="lg:col-span-5 bg-white rounded-xl border-2 border-slate-200 p-4 space-y-2 shadow-sm">
                    <div class="flex justify-between text-xs text-slate-500 font-mono">
                        <span>Total Metros / Libras c/Tol.:</span>
                        <span x-text="totales.metros.toFixed(4) + ' m  |  ' + totales.libras.toFixed(2) + ' lb'"></span>
                    </div>
                    <div class="flex justify-between text-xs font-semibold text-slate-700 pt-1 border-t border-slate-100">
                        <span>Subtotal (Sin IVA):</span>
                        <span class="font-mono font-bold text-slate-900" x-text="'$' + totales.subtotal.toFixed(2)"></span>
                    </div>
                    <div class="flex justify-between text-xs font-semibold text-slate-700">
                        <span>IVA (13%):</span>
                        <span class="font-mono font-bold text-slate-900" x-text="'$' + totales.iva.toFixed(2)"></span>
                    </div>
                    <div class="flex justify-between items-center text-base font-extrabold text-brand-800 pt-2.5 border-t-2 border-brand-600">
                        <span>TOTAL COTIZADO:</span>
                        <span class="font-mono text-lg" x-text="'$' + totales.totalConIva.toFixed(2)"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Campos ocultos para envío al controlador -->
    <input type="hidden" name="calculo_items" :value="items.length > 0 ? JSON.stringify(items) : ''">
    <input type="hidden" name="calculo_motivo_precio" :value="motivoPrecio">
</div>

@once
@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    const normalizarTexto = (str) => String(str || '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim();

    const compactarCodigo = (str) => normalizarTexto(str).replace(/[\s\-_./]+/g, '');

    Alpine.data('crmMiniCalculadora', (config) => ({
        familias: config.familias || [],
        endpointProductosBase: config.endpointProductosBase,

        // Buscador desplegable de Calidad / Familia
        busquedaFamiliaTexto: '',
        dropdownFamiliaAbierto: false,
        indiceFamiliaResaltado: 0,
        editandoBusquedaFamilia: false,
        idFamilia: '',

        tipoPrecio: 'lista',
        motivoPrecio: '1',
        precioVentaSinIva: 0,

        // Buscador desplegable de Productos / Medidas
        productosRaw: [],
        cargandoProductos: false,
        buscarCodigo: '',
        buscarMm: '',
        buscarPlg: '',
        dropdownProductoAbierto: false,
        indiceProductoResaltado: 0,
        editandoBusquedaProducto: false,
        idProducto: '',
        medidaSolicitada: '',

        cantidadCortes: 1,
        valorEntrada: '',
        unidadEntrada: 'mts',

        items: [],
        observaciones: '',
        crearSeguimiento: true,
        diasSeguimiento: '3',

        alertaMensaje: '',
        alertaTipo: 'warning',
        copiadoWhatsapp: false,

        factoresUnidad: { mts: 1, plg: 0.0254, ft: 0.3048, cm: 0.01, mm: 0.001 },

        init() {
            if (config.oldItemsJson) {
                try {
                    const parsed = JSON.parse(config.oldItemsJson);
                    if (Array.isArray(parsed) && parsed.length > 0) {
                        this.items = parsed;
                    }
                } catch (e) {}
            }
        },

        get familiaActual() {
            if (!this.idFamilia) return null;
            return this.familias.find(f => String(f.id_familia) === String(this.idFamilia)) || null;
        },

        get familiasFiltradas() {
            // Si ya hay una familia seleccionada y el usuario solo abrió el desplegable sin escribir algo nuevo, mostrar todas
            const qRaw = this.editandoBusquedaFamilia ? this.busquedaFamiliaTexto : '';
            const q = normalizarTexto(qRaw);
            if (!q) return this.familias;

            const qCompacto = compactarCodigo(qRaw);
            const tokensTodos = q.split(/\s+/).filter(Boolean);
            const palabrasGenericas = ['acero', 'aceros', 'barra', 'barras', 'calidad', 'material', 'especial'];
            const tokensEspecificos = tokensTodos.filter(t => !palabrasGenericas.includes(t));
            const tokensBusqueda = tokensEspecificos.length > 0 ? tokensEspecificos : tokensTodos;

            const resultados = [];
            for (const f of this.familias) {
                const textoCompleto = normalizarTexto(`${f.nombre} ${f.codigo} ${f.descripcion}`);
                const textoCompacto = compactarCodigo(`${f.nombre} ${f.codigo} ${f.descripcion}`);
                const nombreNorm = normalizarTexto(f.nombre);
                const nombreCompacto = compactarCodigo(f.nombre);

                let puntaje = 0;

                if (nombreNorm === q || nombreCompacto === qCompacto) {
                    puntaje = 100;
                } else if (nombreNorm.startsWith(q) || (qCompacto.length >= 2 && nombreCompacto.startsWith(qCompacto))) {
                    puntaje = 85;
                } else if (textoCompleto.includes(q) || (qCompacto.length >= 2 && textoCompacto.includes(qCompacto))) {
                    puntaje = 70;
                } else {
                    // Verificar coincidencia por tokens (ej. "ACERO K-500" encuentra "K-500", "K500" o "BOHLER K-500")
                    const coincideTokens = tokensBusqueda.every(tok => {
                        const tokComp = compactarCodigo(tok);
                        return textoCompleto.includes(tok) || (tokComp.length >= 2 && textoCompacto.includes(tokComp));
                    });
                    if (coincideTokens) {
                        puntaje = 55;
                    }
                }

                if (puntaje > 0) {
                    resultados.push({ f, puntaje });
                }
            }

            resultados.sort((a, b) => b.puntaje - a.puntaje || a.f.nombre.localeCompare(b.f.nombre, 'es'));
            return resultados.map(r => r.f);
        },

        abrirDropdownFamilia(forzarMostrarTodas = false) {
            if (forzarMostrarTodas) {
                this.editandoBusquedaFamilia = false;
            }
            this.dropdownFamiliaAbierto = true;
            this.indiceFamiliaResaltado = 0;
        },

        cerrarDropdownFamilia() {
            this.dropdownFamiliaAbierto = false;
            this.editandoBusquedaFamilia = false;
            if (this.familiaActual) {
                this.busquedaFamiliaTexto = this.familiaActual.nombre;
            }
        },

        onInputBusquedaFamilia() {
            this.editandoBusquedaFamilia = true;
            this.dropdownFamiliaAbierto = true;
            this.indiceFamiliaResaltado = 0;
            if (this.busquedaFamiliaTexto.trim() === '') {
                this.idFamilia = '';
                this.productosRaw = [];
                this.idProducto = '';
                this.buscarCodigo = '';
                this.actualizarPrecioDesdeFamilia();
            }
        },

        moverIndiceFamilia(delta) {
            if (!this.dropdownFamiliaAbierto) {
                this.abrirDropdownFamilia();
                return;
            }
            const total = this.familiasFiltradas.length;
            if (total === 0) return;
            this.indiceFamiliaResaltado = (this.indiceFamiliaResaltado + delta + total) % total;
        },

        seleccionarFamiliaResaltada() {
            if (!this.dropdownFamiliaAbierto) {
                this.abrirDropdownFamilia();
                return;
            }
            const lista = this.familiasFiltradas;
            if (lista.length > 0) {
                const idx = Math.min(this.indiceFamiliaResaltado, lista.length - 1);
                this.elegirFamilia(lista[idx]);
            }
        },

        elegirFamilia(fam) {
            this.idFamilia = String(fam.id_familia);
            this.busquedaFamiliaTexto = fam.nombre;
            this.editandoBusquedaFamilia = false;
            this.dropdownFamiliaAbierto = false;
            this.onCambioFamilia();
        },

        limpiarFamilia() {
            this.idFamilia = '';
            this.busquedaFamiliaTexto = '';
            this.editandoBusquedaFamilia = true;
            this.productosRaw = [];
            this.limpiarProducto(false);
            this.actualizarPrecioDesdeFamilia();
            this.dropdownFamiliaAbierto = true;
            this.$nextTick(() => this.$refs.inputBuscarFamilia?.focus());
        },

        // --- BUSCADOR INTERACTIVO DE PRODUCTOS / MEDIDAS ---
        get productosFiltrados() {
            const valMM = normalizarTexto(this.buscarMm);
            const valPLG = normalizarTexto(this.buscarPlg);
            const valCodRaw = this.editandoBusquedaProducto ? this.buscarCodigo : '';
            const valCod = normalizarTexto(valCodRaw);
            const valCodComp = compactarCodigo(valCodRaw);

            const cleanMM = valMM.replace(/\s*mm/gi, '').trim();
            const cleanPLG = valPLG.replace(/\s*(plg|pulg|")/gi, '').trim();

            const filtrados = this.productosRaw.filter(p => {
                const strMM = normalizarTexto(p.milimetros);
                const matchMM = valMM === '' || strMM.includes(valMM) || (cleanMM !== '' && strMM.includes(cleanMM));

                const strPLG = normalizarTexto(p.pulgadas);
                const matchPLG = valPLG === '' || strPLG.includes(valPLG) || (cleanPLG !== '' && strPLG.includes(cleanPLG));

                const textoProd = normalizarTexto(`${p.codigo || ''} ${p.descripcion || ''} ${p.milimetros || ''} ${p.pulgadas || ''}`);
                const textoProdComp = compactarCodigo(`${p.codigo || ''} ${p.descripcion || ''} ${p.milimetros || ''} ${p.pulgadas || ''}`);
                const matchCod = valCod === '' || textoProd.includes(valCod) || (valCodComp.length >= 2 && textoProdComp.includes(valCodComp));

                return matchMM && matchPLG && matchCod;
            });

            const formateados = filtrados.map(p => {
                let mm = '';
                if (p.milimetros && String(p.milimetros) !== '0') {
                    const s = String(p.milimetros).trim();
                    mm = /mm/i.test(s) ? s : (s + ' mm');
                }
                let plg = '';
                if (p.pulgadas && String(p.pulgadas) !== '-') {
                    const s = String(p.pulgadas).trim();
                    plg = /plg|pulg/i.test(s) ? s : (s + ' plg');
                }
                const peso = p.peso_lb_mts && parseFloat(p.peso_lb_mts) > 0 ? Number(p.peso_lb_mts) + ' lb/mts' : '';
                const partes = [mm, plg, peso].filter(Boolean);
                const textoMostrar = partes.length > 0 ? partes.join(' | ') : (p.descripcion || p.codigo || ('Producto #' + p.id_producto));

                const metrosLotes = parseFloat(p.metros_disponibles) || 0;
                const stockMetros = parseFloat(p.stock_metros) || 0;
                const stockActual = parseInt(p.stock_actual) || 0;
                const metrosReales = metrosLotes > 0 ? metrosLotes : stockMetros;
                const tieneStock = (metrosLotes > 0 || stockMetros > 0 || stockActual > 0);

                return { p, textoMostrar, metrosReales, tieneStock };
            });

            formateados.sort((a, b) =>
                a.textoMostrar.localeCompare(b.textoMostrar, 'es', { numeric: true, sensitivity: 'base' })
            );

            return formateados;
        },

        get productoSeleccionado() {
            if (!this.idProducto) return null;
            const enFiltrados = this.productosFiltrados.find(x => String(x.p.id_producto) === String(this.idProducto));
            if (enFiltrados) return enFiltrados;

            const raw = this.productosRaw.find(p => String(p.id_producto) === String(this.idProducto));
            if (!raw) return null;

            let mm = (raw.milimetros && String(raw.milimetros) !== '0')
                ? (/mm/i.test(String(raw.milimetros)) ? String(raw.milimetros).trim() : String(raw.milimetros).trim() + ' mm')
                : '';
            let plg = (raw.pulgadas && String(raw.pulgadas) !== '-')
                ? (/plg|pulg/i.test(String(raw.pulgadas)) ? String(raw.pulgadas).trim() : String(raw.pulgadas).trim() + ' plg')
                : '';
            const peso = raw.peso_lb_mts && parseFloat(raw.peso_lb_mts) > 0 ? Number(raw.peso_lb_mts) + ' lb/mts' : '';
            const partes = [mm, plg, peso].filter(Boolean);
            const metrosLotes = parseFloat(raw.metros_disponibles) || 0;
            const stockMetros = parseFloat(raw.stock_metros) || 0;
            return {
                p: raw,
                textoMostrar: partes.length > 0 ? partes.join(' | ') : (raw.descripcion || raw.codigo || ''),
                metrosReales: metrosLotes > 0 ? metrosLotes : stockMetros,
                tieneStock: (metrosLotes > 0 || stockMetros > 0 || (parseInt(raw.stock_actual) || 0) > 0)
            };
        },

        abrirDropdownProducto(forzarMostrarTodos = false) {
            if (!this.idFamilia || this.cargandoProductos) return;
            if (forzarMostrarTodos) {
                this.editandoBusquedaProducto = false;
            }
            this.dropdownProductoAbierto = true;
            this.indiceProductoResaltado = 0;
        },

        cerrarDropdownProducto() {
            this.dropdownProductoAbierto = false;
            this.editandoBusquedaProducto = false;
            if (this.productoSeleccionado) {
                this.buscarCodigo = this.productoSeleccionado.textoMostrar;
            }
        },

        onInputBusquedaProducto() {
            this.editandoBusquedaProducto = true;
            this.dropdownProductoAbierto = true;
            this.indiceProductoResaltado = 0;
            if (this.buscarCodigo.trim() === '') {
                this.idProducto = '';
            }
        },

        moverIndiceProducto(delta) {
            if (!this.dropdownProductoAbierto) {
                this.abrirDropdownProducto();
                return;
            }
            const total = this.productosFiltrados.length;
            if (total === 0) return;
            this.indiceProductoResaltado = (this.indiceProductoResaltado + delta + total) % total;
        },

        seleccionarProductoResaltado() {
            if (!this.dropdownProductoAbierto) {
                this.abrirDropdownProducto();
                return;
            }
            const lista = this.productosFiltrados;
            if (lista.length > 0) {
                const idx = Math.min(this.indiceProductoResaltado, lista.length - 1);
                this.elegirProducto(lista[idx]);
            }
        },

        elegirProducto(item) {
            this.idProducto = String(item.p.id_producto);
            this.buscarCodigo = item.textoMostrar;
            this.editandoBusquedaProducto = false;
            this.dropdownProductoAbierto = false;
            this.onCambioProducto();
            this.$nextTick(() => this.$refs.inputValorEntrada?.focus());
        },

        limpiarProducto(enfocar = true) {
            this.idProducto = '';
            this.buscarCodigo = '';
            this.buscarMm = '';
            this.buscarPlg = '';
            this.editandoBusquedaProducto = true;
            if (enfocar && this.idFamilia) {
                this.dropdownProductoAbierto = true;
                this.$nextTick(() => this.$refs.inputBuscarProducto?.focus());
            } else {
                this.dropdownProductoAbierto = false;
            }
        },

        get medidaUnitariaMts() {
            const val = parseFloat(this.valorEntrada) || 0;
            const factor = this.factoresUnidad[this.unidadEntrada] || 1;
            return Math.round(val * factor * 10000) / 10000;
        },

        get calculoActual() {
            const prod = this.productoSeleccionado?.p;
            const cortes = Math.max(1, parseInt(this.cantidadCortes) || 1);
            const largoUnit = this.medidaUnitariaMts;
            const factorLbMts = prod ? (parseFloat(prod.peso_lb_mts) || 0) : 0;
            const tolUnitMts = prod && largoUnit > 0 ? (parseFloat(prod.tolerancia) || 0) : 0;
            const precioLb = this.precioVentaSinIva || 0;

            const metrosNetos = Math.round(largoUnit * cortes * 10000) / 10000;
            const mermaTotalMts = Math.round(tolUnitMts * cortes * 10000) / 10000;
            const pesoNetoLbs = Math.round(metrosNetos * factorLbMts * 10000) / 10000;
            const mermaTotalLbs = Math.round(mermaTotalMts * factorLbMts * 10000) / 10000;
            const pesoTotalLbs = pesoNetoLbs + mermaTotalLbs;

            let precioUnitarioCorte = 0;
            let subtotal = 0;

            if (largoUnit > 0 && precioLb > 0) {
                const largoConMerma = largoUnit + tolUnitMts;
                if (factorLbMts > 0) {
                    const lbsPorCorte = factorLbMts * largoConMerma;
                    precioUnitarioCorte = Math.round(lbsPorCorte * precioLb * 100) / 100;
                    subtotal = Math.round(lbsPorCorte * precioLb * cortes * 100) / 100;
                } else {
                    precioUnitarioCorte = Math.round(largoConMerma * precioLb * 100) / 100;
                    subtotal = Math.round(largoConMerma * precioLb * cortes * 100) / 100;
                }
            }

            return {
                factorLbMts,
                tolUnitMts,
                metrosNetos,
                mermaTotalMts,
                pesoNetoLbs,
                mermaTotalLbs,
                pesoTotalLbs,
                precioUnitarioCorte,
                subtotal
            };
        },

        get totales() {
            const metros = this.items.reduce((acc, i) => acc + (parseFloat(i.cantidad_metros) || 0), 0);
            const libras = this.items.reduce((acc, i) => acc + (parseFloat(i.cantidad_libras) || 0) + (parseFloat(i.merma_libras) || 0), 0);
            const subtotal = Math.round(this.items.reduce((acc, i) => acc + (parseFloat(i.subtotal) || 0), 0) * 100) / 100;
            const iva = Math.round(subtotal * 0.13 * 100) / 100;
            const totalConIva = Math.round((subtotal + iva) * 100) / 100;
            return { metros, libras, subtotal, iva, totalConIva };
        },

        mostrarAlerta(msg, tipo = 'warning') {
            this.alertaMensaje = msg;
            this.alertaTipo = tipo;
        },

        actualizarPrecioDesdeFamilia() {
            this.alertaMensaje = '';
            const fam = this.familiaActual;
            if (!fam) {
                this.precioVentaSinIva = 0;
                this.tipoPrecio = 'lista';
                return;
            }

            const pLista = parseFloat(fam.precio_lista) || 0;
            const pEspecial = parseFloat(fam.precio_especial) || 0;
            const autorizado = fam.precio_autorizado === 'S';

            if (this.tipoPrecio === 'especial') {
                if (pEspecial <= 0) {
                    this.precioVentaSinIva = pLista;
                    this.tipoPrecio = 'lista';
                    this.mostrarAlerta(`La calidad '${fam.nombre}' no tiene Precio Especial configurado. Se aplicó Precio de Lista ($${pLista.toFixed(2)}).`);
                } else if (!autorizado) {
                    this.precioVentaSinIva = pLista;
                    this.tipoPrecio = 'lista';
                    this.mostrarAlerta(`El Precio Especial de '${fam.nombre}' no está autorizado actualmente en el ERP. Se aplicó Precio de Lista ($${pLista.toFixed(2)}).`);
                } else {
                    this.precioVentaSinIva = pEspecial;
                }
            } else {
                this.precioVentaSinIva = pLista;
                if (pLista <= 0) {
                    this.mostrarAlerta(`La calidad '${fam.nombre}' no tiene Precio de Lista configurado en el ERP.`, 'error');
                }
            }
        },

        onCambioFamilia() {
            this.buscarCodigo = '';
            this.buscarMm = '';
            this.buscarPlg = '';
            this.idProducto = '';
            this.productosRaw = [];
            this.dropdownProductoAbierto = false;

            this.actualizarPrecioDesdeFamilia();

            if (!this.idFamilia) return;

            this.cargandoProductos = true;
            fetch(`${this.endpointProductosBase}/${this.idFamilia}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(data => {
                if (Array.isArray(data)) {
                    this.productosRaw = data;
                    // Abrir automáticamente el buscador de medidas al cargar la calidad
                    this.$nextTick(() => {
                        this.abrirDropdownProducto(true);
                        this.$refs.inputBuscarProducto?.focus();
                    });
                } else {
                    this.mostrarAlerta(data.error || 'No se pudieron cargar los productos de esta calidad.', 'error');
                }
            })
            .catch(() => {
                this.mostrarAlerta('Error de conexión al consultar los productos del ERP.', 'error');
            })
            .finally(() => {
                this.cargandoProductos = false;
            });
        },

        onCambioProducto() {
            this.alertaMensaje = '';
        },

        agregarLinea() {
            this.alertaMensaje = '';
            const fam = this.familiaActual;
            const sel = this.productoSeleccionado;
            const cortes = Math.max(1, parseInt(this.cantidadCortes) || 1);
            const largoUnit = this.medidaUnitariaMts;

            if (!fam) {
                this.mostrarAlerta('Seleccione primero la Calidad del material en el buscador.', 'error');
                this.$refs.inputBuscarFamilia?.focus();
                return;
            }
            if (!sel) {
                this.mostrarAlerta('Seleccione el Producto / Medida del catálogo.', 'error');
                this.$refs.inputBuscarProducto?.focus();
                return;
            }
            if (largoUnit <= 0) {
                this.mostrarAlerta('Ingrese una medida / cantidad mayor a cero.', 'error');
                this.$refs.inputValorEntrada?.focus();
                return;
            }
            if (this.precioVentaSinIva <= 0) {
                this.mostrarAlerta(`La calidad '${fam.nombre}' no tiene precio configurado en el ERP.`, 'error');
                return;
            }

            const calc = this.calculoActual;

            this.items.push({
                id_familia: fam.id_familia,
                nombre_familia: fam.nombre,
                id_producto: sel.p.id_producto,
                descripcion_producto: sel.textoMostrar,
                medida_solicitada: this.medidaSolicitada.trim(),
                cantidad_cortes: cortes,
                medida_unitaria: largoUnit,
                unidad_entrada: this.unidadEntrada,
                valor_entrada: parseFloat(this.valorEntrada) || largoUnit,
                cantidad_metros: calc.metrosNetos,
                peso_lb_mts: calc.factorLbMts,
                tolerancia_unitaria_mts: calc.tolUnitMts,
                merma_metros: calc.mermaTotalMts,
                cantidad_libras: calc.pesoNetoLbs,
                merma_libras: calc.mermaTotalLbs,
                tipo_precio: this.tipoPrecio,
                precio_venta_sin_iva: this.precioVentaSinIva,
                precio_unitario_corte: calc.precioUnitarioCorte,
                subtotal: calc.subtotal,
                tenia_stock: sel.tieneStock
            });

            this.valorEntrada = '';
            this.cantidadCortes = 1;
            this.medidaSolicitada = '';
        },

        eliminarLinea(idx) {
            this.items.splice(idx, 1);
        },

        copiarResumenWhatsapp() {
            if (this.items.length === 0) return;
            let lineas = ['*PRE-COTIZACIÓN ACEROS DE EL SALVADOR*', ''];
            this.items.forEach((it, i) => {
                const descCorte = it.cantidad_cortes > 1
                    ? `${it.cantidad_cortes} cortes de ${it.medida_unitaria.toFixed(4)}m`
                    : `1 corte de ${it.medida_unitaria.toFixed(4)}m`;
                lineas.push(`${i + 1}. *${it.nombre_familia}* — ${it.descripcion_producto}`);
                if (it.medida_solicitada) {
                    lineas.push(`   Solicitado: ${it.medida_solicitada}`);
                }
                lineas.push(`   Cantidad: ${descCorte} — *$${it.subtotal.toFixed(2)}* S/IVA`);
            });
            lineas.push('');
            lineas.push(`Subtotal S/IVA: *$${this.totales.subtotal.toFixed(2)}*`);
            lineas.push(`IVA (13%): *$${this.totales.iva.toFixed(2)}*`);
            lineas.push(`*TOTAL CON IVA: $${this.totales.totalConIva.toFixed(2)}*`);
            lineas.push('_Precios sujetos a disponibilidad al confirmar orden._');

            navigator.clipboard.writeText(lineas.join('\n')).then(() => {
                this.copiadoWhatsapp = true;
                setTimeout(() => { this.copiadoWhatsapp = false; }, 2500);
            });
        }
    }));
});
</script>
@endpush
@endonce
