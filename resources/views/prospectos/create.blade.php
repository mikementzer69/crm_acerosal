@extends('layouts.app')

@section('title', 'Nuevo Prospecto')

@section('content')
@php
    $dupBloqueado = session('duplicado_bloqueado');
@endphp
<div class="max-w-5xl mx-auto space-y-6"
     x-data="{
        nombre: @js(old('nombre', request('nombre', ''))),
        empresa: @js(old('empresa', '')),
        whatsapp: @js(old('whatsapp', request('whatsapp', ''))),
        telefono: @js(old('telefono', request('telefono', ''))),
        correo: @js(old('correo', '')),
        calculadoraAbierta: @js(!empty(old('calculo_items'))),
        avisoContactoRequerido: false,
        accionGuardado: 'completo',
        idClienteErpExistente: @js(old('id_cliente_erp_existente', '')),
        idProspectoExistente: @js(old('id_prospecto_existente', '')),
        etiquetaVinculoActivo: '',
        forzarDuplicado: false,
        buscandoDuplicados: false,
        clientesEncontrados: [],
        prospectosEncontrados: [],
        _timerBusqueda: null,
        _abortCtrl: null,
        get tieneVinculoExistente() {
            return Boolean(this.idClienteErpExistente || this.idProspectoExistente);
        },
        get contactoMinimoListo() {
            return this.tieneVinculoExistente || (this.nombre.trim().length >= 2 && (this.whatsapp.trim().length >= 4 || this.telefono.trim().length >= 4));
        },
        programarBusquedaDuplicados() {
            if (this.contactoMinimoListo) {
                this.avisoContactoRequerido = false;
            }
            if (this.tieneVinculoExistente) {
                return;
            }
            clearTimeout(this._timerBusqueda);
            this._timerBusqueda = setTimeout(() => this.ejecutarBusquedaDuplicados(), 350);
        },
        async ejecutarBusquedaDuplicados() {
            const nom = this.nombre.trim();
            const emp = this.empresa.trim();
            const wa = this.whatsapp.replace(/\D/g, '');
            const tel = this.telefono.replace(/\D/g, '');
            const mail = this.correo.trim();

            if (nom.length < 3 && emp.length < 3 && wa.length < 6 && tel.length < 6 && mail.length < 5) {
                this.clientesEncontrados = [];
                this.prospectosEncontrados = [];
                return;
            }

            if (this._abortCtrl) {
                this._abortCtrl.abort();
            }
            this._abortCtrl = new AbortController();
            this.buscandoDuplicados = true;

            try {
                const params = new URLSearchParams({
                    nombre: nom,
                    empresa: emp,
                    whatsapp: this.whatsapp.trim(),
                    telefono: this.telefono.trim(),
                    correo: mail
                });
                const res = await fetch(`{{ route('prospectos.verificar-duplicados') }}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: this._abortCtrl.signal
                });
                if (res.ok) {
                    const data = await res.json();
                    this.clientesEncontrados = Array.isArray(data.clientes) ? data.clientes : [];
                    this.prospectosEncontrados = Array.isArray(data.prospectos) ? data.prospectos : [];
                }
            } catch (e) {
                if (e.name !== 'AbortError') {
                    console.error(e);
                }
            } finally {
                this.buscandoDuplicados = false;
            }
        },
        seleccionarClienteErp(cli) {
            if (cli.id_prospecto_vinculado) {
                this.idProspectoExistente = cli.id_prospecto_vinculado;
                this.idClienteErpExistente = '';
            } else {
                this.idClienteErpExistente = cli.id_cliente;
                this.idProspectoExistente = '';
            }
            this.etiquetaVinculoActivo = `Cliente ERP [${cli.codigo}] ${cli.nombre}`;
            if (!this.nombre.trim() || this.nombre.trim().length < 4) {
                this.nombre = cli.contacto_principal || cli.nombre || '';
            }
            this.empresa = cli.nombre_comercial || cli.nombre || this.empresa;
            if (!this.whatsapp.trim() && cli.telefono) {
                this.whatsapp = cli.telefono;
            }
            if (!this.telefono.trim() && cli.telefono) {
                this.telefono = cli.telefono;
            }
            if (!this.correo.trim() && cli.correo) {
                this.correo = cli.correo;
            }
            this.clientesEncontrados = [];
            this.prospectosEncontrados = [];
            this.avisoContactoRequerido = false;
        },
        seleccionarProspectoExistente(p) {
            this.idProspectoExistente = p.id;
            this.idClienteErpExistente = '';
            this.etiquetaVinculoActivo = `Expediente CRM: ${p.nombre}` + (p.codigo_cliente ? ` [${p.codigo_cliente}]` : '');
            this.nombre = p.nombre || this.nombre;
            if (p.empresa) this.empresa = p.empresa;
            if (p.whatsapp) this.whatsapp = p.whatsapp;
            if (p.telefono) this.telefono = p.telefono;
            if (p.correo) this.correo = p.correo;
            this.clientesEncontrados = [];
            this.prospectosEncontrados = [];
            this.avisoContactoRequerido = false;
        },
        desvincularExistente() {
            this.idClienteErpExistente = '';
            this.idProspectoExistente = '';
            this.etiquetaVinculoActivo = '';
            this.programarBusquedaDuplicados();
        },
        vincularDesdeBloqueo(tipo, id, titulo) {
            if (tipo === 'CLIENTE') {
                this.idClienteErpExistente = id;
                this.idProspectoExistente = '';
            } else {
                this.idProspectoExistente = id;
                this.idClienteErpExistente = '';
            }
            this.etiquetaVinculoActivo = titulo;
            this.$nextTick(() => this.$refs.formProspecto.submit());
        },
        intentarAbrirCalculadora() {
            if (!this.contactoMinimoListo) {
                this.avisoContactoRequerido = true;
                if (this.nombre.trim().length < 2) {
                    this.$refs.inputNombre.focus();
                } else {
                    this.$refs.inputWhatsapp.focus();
                }
                return;
            }
            this.avisoContactoRequerido = false;
            this.calculadoraAbierta = !this.calculadoraAbierta;
        },
        guardarContactoRapido() {
            if (!this.contactoMinimoListo) {
                this.avisoContactoRequerido = true;
                if (this.nombre.trim().length < 2) {
                    this.$refs.inputNombre.focus();
                } else {
                    this.$refs.inputWhatsapp.focus();
                }
                return;
            }
            this.accionGuardado = 'contacto_rapido';
            this.$nextTick(() => this.$refs.formProspecto.submit());
        }
     }">

    <!-- Encabezado con migas de pan -->
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <nav class="flex items-center space-x-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('prospectos.index') }}" class="hover:text-slate-800">Prospectos</a>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-300"></i>
                <span class="text-slate-800 font-medium">Nuevo Prospecto Ligero</span>
            </nav>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Registro Rápido de Prospecto</h1>
            <p class="text-xs text-slate-500 mt-1">
                Crea el contacto solo con nombre y teléfono. Una vez capturado, puedes guardar para seguimiento rápido o desplegar el mini-cotizador.
            </p>
        </div>
        <a href="{{ route('prospectos.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
            <i class="fa-solid fa-arrow-left mr-1"></i> Cancelar
        </a>
    </div>

    <form x-ref="formProspecto" method="POST" action="{{ route('prospectos.store') }}" class="space-y-6">
        @csrf
        <input type="hidden" name="accion_guardado" :value="accionGuardado">
        <input type="hidden" name="id_cliente_erp_existente" :value="idClienteErpExistente">
        <input type="hidden" name="id_prospecto_existente" :value="idProspectoExistente">

        @if($dupBloqueado)
            <!-- Candado Backend: Teléfono duplicado detectado al intentar guardar -->
            <div class="rounded-2xl bg-amber-50 border-2 border-amber-400 p-5 shadow-md space-y-3">
                <div class="flex items-start gap-3">
                    <span class="w-9 h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0 text-base">
                        <i class="fa-solid fa-shield-halved"></i>
                    </span>
                    <div class="space-y-1 text-xs">
                        <h3 class="text-sm font-extrabold text-amber-950">
                            ¡Contacto existente detectado! Evitemos duplicar el registro
                        </h3>
                        <p class="text-amber-900 leading-relaxed">
                            El número de teléfono ingresado ya está registrado en
                            <strong>{{ $dupBloqueado['tipo'] === 'CLIENTE' ? 'Clientes del ERP' : 'Prospectos del CRM' }}</strong> como:
                            <strong class="underline">{{ $dupBloqueado['titulo'] }}</strong>
                            @if(!empty($dupBloqueado['telefono'])) (Tel: {{ $dupBloqueado['telefono'] }}) @endif.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pl-0 sm:pl-12">
                    <button type="button"
                            @click="vincularDesdeBloqueo(@js($dupBloqueado['tipo']), @js($dupBloqueado['id']), @js($dupBloqueado['titulo']))"
                            class="inline-flex items-center px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                        <i class="fa-solid fa-link mr-1.5"></i>
                        Vincular gestión a {{ $dupBloqueado['titulo'] }} y guardar sin duplicar
                    </button>

                    @if(!empty($dupBloqueado['url']))
                        <a href="{{ $dupBloqueado['url'] }}"
                           class="inline-flex items-center px-3.5 py-2 rounded-xl bg-white hover:bg-amber-100 text-amber-900 border border-amber-300 text-xs font-bold transition">
                            <i class="fa-solid fa-arrow-up-right-from-square mr-1.5"></i> Abrir expediente existente
                        </a>
                    @endif
                </div>

                <div class="pl-0 sm:pl-12 pt-2 border-t border-amber-200/80">
                    <label class="inline-flex items-center space-x-2 text-xs text-amber-900 cursor-pointer">
                        <input type="checkbox" name="forzar_creacion_duplicado" value="1" x-model="forzarDuplicado"
                               class="rounded border-amber-400 text-amber-600 focus:ring-amber-500">
                        <span>Confirmar que es otra persona distinta (ej. otro comprador con el mismo PBX fijo de empresa) y crear contacto separado.</span>
                    </label>
                </div>
            </div>
        @endif

        <!-- Tarjeta 1: Datos Básicos del Contacto + Acciones Inmediatas (Guardar Rápido / Abrir Calculadora) -->
        <div class="bg-white p-5 sm:p-6 rounded-xl border border-slate-200 shadow-sm space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center">
                    <i class="fa-solid fa-address-card text-brand-600 mr-2"></i> 1. Información Básica del Contacto
                </h2>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold transition"
                      :class="contactoMinimoListo ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200'">
                    <i class="fa-solid mr-1.5" :class="contactoMinimoListo ? 'fa-circle-check text-emerald-600' : 'fa-lock text-amber-600'"></i>
                    <span x-text="contactoMinimoListo ? 'Contacto listo para cotizar o guardar' : 'Requerido: Nombre + Teléfono/WhatsApp'"></span>
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Banner cuando ya se vinculó a un Cliente ERP o Prospecto existente -->
                <div x-show="tieneVinculoExistente" x-cloak
                     class="sm:col-span-2 rounded-xl bg-emerald-50 border border-emerald-300 p-3.5 flex flex-wrap items-center justify-between gap-2 text-xs text-emerald-950">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-building-circle-check"></i>
                        </span>
                        <div>
                            <div class="font-extrabold text-emerald-900">
                                Vinculado a: <span x-text="etiquetaVinculoActivo || 'Contacto existente'"></span>
                            </div>
                            <p class="text-[11px] text-emerald-700">
                                No se creará ningún contacto duplicado. Tu cálculo o nota de seguimiento quedará enlazada directamente a este registro.
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="desvincularExistente()"
                            class="px-2.5 py-1 rounded-lg bg-white hover:bg-emerald-100 text-emerald-800 border border-emerald-300 font-bold text-[11px] transition">
                        Cambiar / Crear nuevo
                    </button>
                </div>

                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Nombre del Contacto <span class="text-rose-500">*</span>
                    </label>
                    <input x-ref="inputNombre" type="text" name="nombre" x-model="nombre" @input="programarBusquedaDuplicados()"
                        required placeholder="Ej: Ing. Mauricio Rivas"
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                </div>

                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Empresa / Taller / Negocio
                    </label>
                    <input type="text" name="empresa" x-model="empresa" @input="programarBusquedaDuplicados()" placeholder="Ej: Industrias Metálicas Rivas"
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                </div>

                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        WhatsApp (Directo para mensajes) <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400 text-xs">
                            <i class="fa-brands fa-whatsapp text-emerald-500"></i>
                        </span>
                        <input x-ref="inputWhatsapp" type="text" name="whatsapp" x-model="whatsapp" @input="programarBusquedaDuplicados()"
                            placeholder="7000-0000"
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
                        <input type="text" name="telefono" x-model="telefono" @input="programarBusquedaDuplicados()"
                            placeholder="2200-0000"
                            class="w-full pl-8 pr-3 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Correo Electrónico
                    </label>
                    <input type="email" name="correo" x-model="correo" @input="programarBusquedaDuplicados()" placeholder="contacto@empresa.com"
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                </div>

                <!-- Detector en Vivo de Coincidencias en Clientes ERP y Prospectos CRM -->
                <div x-show="!tieneVinculoExistente && (clientesEncontrados.length > 0 || prospectosEncontrados.length > 0)" x-cloak
                     class="sm:col-span-2 rounded-xl bg-amber-50/90 border border-amber-300 p-4 space-y-3 shadow-sm">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-extrabold text-amber-900 flex items-center">
                            <i class="fa-solid fa-magnifying-glass-chart text-amber-600 mr-1.5"></i>
                            Coincidencias encontradas — ¿Es alguno de estos clientes o prospectos existentes?
                        </span>
                        <span x-show="buscandoDuplicados" class="text-[11px] text-amber-700">
                            <i class="fa-solid fa-spinner fa-spin mr-1"></i> Buscando...
                        </span>
                    </div>

                    <!-- Coincidencias en Clientes Formales del ERP -->
                    <div x-show="clientesEncontrados.length > 0" class="space-y-2">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-800">
                            <i class="fa-solid fa-building mr-1"></i> Clientes registrados en el ERP (`clientes`)
                        </div>
                        <template x-for="cli in clientesEncontrados" :key="'cli-' + cli.id_cliente">
                            <div class="p-3 rounded-lg bg-white border border-emerald-200 flex flex-wrap items-center justify-between gap-2 text-xs shadow-sm">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 font-mono font-bold text-[10px]"
                                              x-text="cli.codigo"></span>
                                        <span class="font-bold text-slate-900" x-text="cli.nombre"></span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-0.5">
                                        <span x-show="cli.telefono"><i class="fa-solid fa-phone text-[9px] mr-1"></i><span x-text="cli.telefono"></span></span>
                                        <span x-show="cli.nrc">NRC: <strong x-text="cli.nrc"></strong></span>
                                        <span x-show="cli.contacto_principal">Contacto: <span x-text="cli.contacto_principal"></span></span>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <button type="button" @click="seleccionarClienteErp(cli)"
                                            class="inline-flex items-center px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition">
                                        <i class="fa-solid fa-check mr-1.5"></i> Usar este Cliente ERP
                                    </button>
                                    <template x-if="cli.url_expediente">
                                        <a :href="cli.url_expediente"
                                           class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition">
                                            Ver ficha &rarr;
                                        </a>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Coincidencias en Prospectos del CRM -->
                    <div x-show="prospectosEncontrados.length > 0" class="space-y-2">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-amber-800">
                            <i class="fa-solid fa-users mr-1"></i> Prospectos ya registrados en el CRM
                        </div>
                        <template x-for="pros in prospectosEncontrados" :key="'pros-' + pros.id">
                            <div class="p-3 rounded-lg bg-white border border-amber-200 flex flex-wrap items-center justify-between gap-2 text-xs shadow-sm">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-bold text-slate-900" x-text="pros.nombre"></span>
                                        <span x-show="pros.empresa" class="text-slate-500" x-text="'• ' + pros.empresa"></span>
                                        <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px]" x-text="pros.estado"></span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-0.5 flex flex-wrap items-center gap-x-3">
                                        <span x-show="pros.whatsapp || pros.telefono">
                                            <i class="fa-brands fa-whatsapp text-emerald-500 mr-1"></i>
                                            <span x-text="pros.whatsapp || pros.telefono"></span>
                                        </span>
                                        <span>Cartera: <strong x-text="pros.vendedor"></strong></span>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <button type="button" @click="seleccionarProspectoExistente(pros)"
                                            class="inline-flex items-center px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs shadow-sm transition">
                                        <i class="fa-solid fa-link mr-1.5"></i> Cotizar / Registrar aquí
                                    </button>
                                    <a :href="pros.url_show"
                                       class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition">
                                        Abrir ficha &rarr;
                                    </a>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Aviso si intentan abrir calculadora o guardar sin nombre/teléfono -->
            <div x-show="avisoContactoRequerido" x-cloak
                 class="rounded-xl bg-amber-50 border border-amber-300 p-3 text-xs text-amber-900 flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation text-amber-600 text-sm"></i>
                <span>Para usar la calculadora o el guardado rápido, ingrese primero al menos el <strong>Nombre del Contacto</strong> y su <strong>WhatsApp o Teléfono</strong>.</span>
            </div>

            <!-- Barra de Acciones Inmediatas al tener el Contacto (Tal como en tus observaciones) -->
            <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-slate-50/80 -mx-5 sm:-mx-6 -mb-5 sm:-mb-6 px-5 sm:px-6 py-4 rounded-b-xl">
                <div class="text-xs text-slate-600">
                    <span class="font-bold text-slate-800 block sm:inline">¿El cliente está en línea preguntando precios?</span>
                    <span class="text-slate-500">Guarda el contacto rápido o despliega la calculadora aquí mismo.</span>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 shrink-0">
                    <!-- Botón 1: Guardar datos básicos ya y crear seguimiento -->
                    <button type="button" @click="guardarContactoRapido()"
                        class="inline-flex items-center justify-center px-3.5 py-2.5 rounded-xl text-xs font-bold border transition shadow-sm"
                        :class="contactoMinimoListo ? 'bg-white hover:bg-emerald-50 text-emerald-700 border-emerald-300' : 'bg-slate-100 text-slate-400 border-slate-200'">
                        <i class="fa-solid fa-bolt mr-1.5 text-emerald-600"></i>
                        Guardar Contacto y Seguimiento
                    </button>

                    <!-- Botón 2: Desplegar Mini-Calculadora / Cotizador -->
                    <button type="button" @click="intentarAbrirCalculadora()"
                        class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl text-xs font-bold transition shadow-md"
                        :class="calculadoraAbierta
                            ? 'bg-steel-900 text-amber-300 hover:bg-steel-800'
                            : (contactoMinimoListo ? 'bg-amber-500 hover:bg-amber-600 text-slate-950' : 'bg-slate-200 text-slate-500')">
                        <i class="fa-solid fa-calculator mr-1.5"></i>
                        <span x-text="calculadoraAbierta ? 'Ocultar Mini-Calculadora' : 'Abrir Calculadora de Materiales'"></span>
                    </button>
                </div>
            </div>
        </div>

        <!-- SECCIÓN DESPLEGABLE: MINI-CALCULADORA / COTIZADOR RESPONSIVE DEL CRM -->
        <div x-show="calculadoraAbierta" x-cloak x-transition class="space-y-3">
            @include('prospectos.partials.mini_calculadora', ['familias' => $familias])

            <div class="flex justify-end">
                <button type="submit" @click="accionGuardado = 'completo'"
                    class="w-full sm:w-auto inline-flex items-center justify-center px-6 py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold shadow-lg transition">
                    <i class="fa-solid fa-floppy-disk mr-2"></i> Guardar Prospecto, Cálculo y Seguimiento
                </button>
            </div>
        </div>

        <!-- Tarjeta 2: Atribución y Asignación -->
        <div class="bg-white p-5 sm:p-6 rounded-xl border border-slate-200 shadow-sm space-y-5" x-data="{ canal: '{{ old('canal_adquisicion', 'WHATSAPP') }}' }">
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
                        <option value="">Asignar a mi usuario actual</option>
                        @foreach($vendedores as $v)
                            <option value="{{ $v->id_usuario }}" {{ old('id_usuario_asignado', auth()->id()) == $v->id_usuario ? 'selected' : '' }}>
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

        <!-- Tarjeta 3: Registrar Primera Interacción Inmediatamente -->
        <div class="bg-white p-5 sm:p-6 rounded-xl border border-slate-200 shadow-sm space-y-4" x-data="{ registrarContacto: false }">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center">
                    <i class="fa-solid fa-phone-volume text-brand-600 mr-2"></i> 3. Nota Adicional de Primer Contacto (Opcional)
                </h2>
                <label class="flex items-center space-x-2 text-xs font-semibold cursor-pointer">
                    <input type="checkbox" x-model="registrarContacto" class="rounded text-brand-600">
                    <span class="text-slate-700">Agregar nota manual en bitácora</span>
                </label>
            </div>

            <p x-show="!registrarContacto" class="text-xs text-slate-500">
                Si usas la <strong>Mini-Calculadora</strong> o el botón de <strong>Guardar Contacto y Seguimiento</strong>, la interacción en bitácora se registra automáticamente.
            </p>

            <div x-show="registrarContacto" class="space-y-4 pt-1" x-cloak>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            ¿Quién atendió o digitó la llamada? (Digitador)
                        </label>
                        <select name="primer_contacto_digitador" class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                            @foreach($vendedores as $v)
                                <option value="{{ $v->id_usuario }}" {{ old('primer_contacto_digitador', auth()->id()) == $v->id_usuario ? 'selected' : '' }}>
                                    {{ $v->nombre_completo ?: $v->username }}
                                </option>
                            @endforeach
                        </select>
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

        <!-- Botones de Acción Final -->
        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 pt-2">
            <a href="{{ route('prospectos.index') }}" class="px-5 py-2.5 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition text-center">
                Cancelar
            </a>
            <button type="submit" @click="accionGuardado = 'completo'"
                class="px-6 py-2.5 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold shadow-md transition">
                <i class="fa-solid fa-floppy-disk mr-2"></i>
                <span x-text="tieneVinculoExistente ? 'Guardar Gestión en Contacto Existente' : 'Guardar Prospecto'"></span>
            </button>
        </div>
    </form>
</div>
@endsection
