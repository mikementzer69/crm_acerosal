@extends('layouts.app')

@section('title', 'Nuevo Prospecto')

@section('content')
<div class="max-w-5xl mx-auto space-y-6"
     x-data="{
        nombre: @js(old('nombre', request('nombre', ''))),
        whatsapp: @js(old('whatsapp', request('whatsapp', ''))),
        telefono: @js(old('telefono', request('telefono', ''))),
        calculadoraAbierta: @js(!empty(old('calculo_items'))),
        avisoContactoRequerido: false,
        accionGuardado: 'completo',
        get contactoMinimoListo() {
            return this.nombre.trim().length >= 2 && (this.whatsapp.trim().length >= 4 || this.telefono.trim().length >= 4);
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
                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Nombre del Contacto <span class="text-rose-500">*</span>
                    </label>
                    <input x-ref="inputNombre" type="text" name="nombre" x-model="nombre" @input="if(contactoMinimoListo) avisoContactoRequerido = false"
                        required placeholder="Ej: Ing. Mauricio Rivas"
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                </div>

                <div class="sm:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Empresa / Taller / Negocio
                    </label>
                    <input type="text" name="empresa" value="{{ old('empresa') }}" placeholder="Ej: Industrias Metálicas Rivas"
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
                        <input x-ref="inputWhatsapp" type="text" name="whatsapp" x-model="whatsapp" @input="if(contactoMinimoListo) avisoContactoRequerido = false"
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
                        <input type="text" name="telefono" x-model="telefono" @input="if(contactoMinimoListo) avisoContactoRequerido = false"
                            placeholder="2200-0000"
                            class="w-full pl-8 pr-3 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Correo Electrónico
                    </label>
                    <input type="email" name="correo" value="{{ old('correo') }}" placeholder="contacto@empresa.com"
                        class="w-full py-2 px-3 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600">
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
                <i class="fa-solid fa-floppy-disk mr-2"></i> Guardar Prospecto
            </button>
        </div>
    </form>
</div>
@endsection
