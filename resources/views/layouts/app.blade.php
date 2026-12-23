<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'CRM Comercial') - Aceros de El Salvador</title>
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#f0f7ff',
                            100: '#e0effe',
                            200: '#bae0fd',
                            600: '#0284c7',
                            700: '#0369a1',
                            800: '#075985',
                            900: '#0c4a6e',
                        },
                        steel: {
                            500: '#64748b',
                            700: '#334155',
                            800: '#1e293b',
                            900: '#0f172a',
                        }
                    }
                }
            }
        }
    </script>

    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="h-full flex flex-col font-sans text-slate-800 antialiased" x-data="{ sidebarOpen: false }">

    <!-- Navbar Superior -->
    <header class="bg-steel-900 border-b border-steel-800 sticky top-0 z-40 text-white shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <button @click="sidebarOpen = !sidebarOpen" class="md:hidden text-slate-300 hover:text-white p-2">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
                <a href="{{ route('prospectos.index') }}" class="flex items-center space-x-2 text-white font-bold text-lg tracking-wide">
                    <span class="w-8 h-8 rounded bg-brand-600 flex items-center justify-center text-white shadow">
                        <i class="fa-solid fa-layer-group"></i>
                    </span>
                    <span>CRM <span class="text-brand-200 font-medium text-sm">Aceros</span></span>
                </a>
                <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-emerald-950 text-emerald-300 border border-emerald-800">
                    <i class="fa-solid fa-circle text-[8px] mr-1.5 text-emerald-400 animate-pulse"></i> Base ERP: acerosal
                </span>
            </div>

            <!-- Acciones rápidas y Perfil en cabecera -->
            <div class="flex items-center space-x-3">
                <a href="{{ route('interacciones.create') }}" class="hidden sm:inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-100 border border-slate-700 transition">
                    <i class="fa-solid fa-phone-volume mr-1.5 text-brand-400"></i> Registrar Contacto
                </a>
                <a href="{{ route('prospectos.create') }}" class="hidden sm:inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600 hover:bg-brand-700 text-white shadow-sm transition">
                    <i class="fa-solid fa-user-plus mr-1.5"></i> Nuevo Prospecto
                </a>

                <a href="{{ url('presentacion.html') }}" target="_blank" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-500/20 text-amber-300 border border-amber-500/30 hover:bg-amber-500/30 transition shadow-sm">
                    <i class="fa-solid fa-chalkboard-user mr-1.5 text-amber-400"></i> Presentación
                </a>

                @auth
                    <!-- Divisor -->
                    <div class="h-6 w-px bg-slate-700 hidden sm:block"></div>

                    <!-- Usuario conectado -->
                    <div class="flex items-center space-x-2.5">
                        <div class="w-8 h-8 rounded-full bg-slate-800 border border-slate-700 flex items-center justify-center text-xs font-bold text-brand-300">
                            {{ substr(auth()->user()->nombre ?: auth()->user()->username, 0, 1) }}
                        </div>
                        <div class="hidden md:block text-left">
                            <div class="text-xs font-bold text-white leading-tight">
                                {{ auth()->user()->nombre_completo }}
                            </div>
                            <div class="text-[10px] text-brand-300 font-mono">
                                {{ auth()->user()->rol?->name ?: 'Vendedor' }}
                            </div>
                        </div>

                        <!-- Botón Cerrar Sesión -->
                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-400 hover:bg-slate-800 rounded-lg transition" title="Cerrar Sesión">
                                <i class="fa-solid fa-right-from-bracket text-sm"></i>
                            </button>
                        </form>
                    </div>
                @endauth
            </div>
        </div>
    </header>

    <div class="flex-1 flex overflow-hidden">
        <!-- Sidebar lateral -->
        <aside class="w-64 bg-white border-r border-slate-200 hidden md:flex md:flex-col justify-between py-6 px-4">
            <nav class="space-y-1.5">
                <a href="{{ route('dashboard') }}" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition {{ request()->routeIs('dashboard') ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <i class="fa-solid fa-chart-pie w-5 mr-2 text-slate-400 {{ request()->routeIs('dashboard') ? 'text-brand-600' : '' }}"></i>
                    Dashboard Gerencial
                </a>

                <div class="pt-4 px-3 pb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                    Gestión Pre-Venta
                </div>
                <a href="{{ route('prospectos.index') }}" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition {{ request()->routeIs('prospectos.*') ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <i class="fa-solid fa-users w-5 mr-2 text-slate-400 {{ request()->routeIs('prospectos.*') ? 'text-brand-600' : '' }}"></i>
                    Prospectos (Leads)
                </a>
                <a href="{{ route('interacciones.index') }}" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition {{ request()->routeIs('interacciones.*') ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <i class="fa-solid fa-clipboard-list w-5 mr-2 text-slate-400 {{ request()->routeIs('interacciones.*') ? 'text-brand-600' : '' }}"></i>
                    Bitácora de Contactos
                </a>
                @php
                    $waNoLeidosNav = 0;
                    try {
                        if (\Illuminate\Support\Facades\Schema::hasTable('crm_whatsapp_mensajes')) {
                            $waNoLeidosNav = \App\Models\Crm\CrmWhatsappMensaje::where('leido', false)->count();
                        }
                    } catch (\Throwable $e) {
                        $waNoLeidosNav = 0;
                    }
                @endphp
                <a href="{{ route('whatsapp.index') }}" class="flex items-center justify-between px-3 py-2.5 text-sm font-medium rounded-lg transition {{ request()->routeIs('whatsapp.*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <span class="flex items-center">
                        <i class="fa-brands fa-whatsapp w-5 mr-2 text-emerald-500 text-base"></i>
                        WhatsApp Recibidos
                    </span>
                    @if($waNoLeidosNav > 0)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-600 text-white">
                            {{ $waNoLeidosNav > 99 ? '99+' : $waNoLeidosNav }}
                        </span>
                    @endif
                </a>
                <a href="{{ route('talleres.index') }}" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition {{ request()->routeIs('talleres.*') ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <i class="fa-solid fa-wrench w-5 mr-2 text-slate-400 {{ request()->routeIs('talleres.*') ? 'text-brand-600' : '' }}"></i>
                    Talleres Aliados
                </a>

                <div class="pt-6 px-3 pb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                    Ventas y Operaciones
                </div>
                <a href="{{ route('cotizaciones.index') }}" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition {{ request()->routeIs('cotizaciones.*') ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <i class="fa-solid fa-file-invoice-dollar w-5 mr-2 text-slate-400 {{ request()->routeIs('cotizaciones.*') ? 'text-brand-600' : '' }}"></i>
                    Cotizaciones OD
                </a>
                <a href="{{ route('tareas.index') }}" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition {{ request()->routeIs('tareas.*') ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <i class="fa-solid fa-clock-rotate-left w-5 mr-2 text-slate-400 {{ request()->routeIs('tareas.*') ? 'text-brand-600' : '' }}"></i>
                    Tareas & SLA
                </a>
                <a href="{{ route('demanda.index') }}" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition {{ request()->routeIs('demanda.*') ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <i class="fa-solid fa-boxes-packing w-5 mr-2 text-slate-400 {{ request()->routeIs('demanda.*') ? 'text-brand-600' : '' }}"></i>
                    Demanda Sin Stock
                </a>
                <a href="{{ route('metas.index') }}" class="flex items-center px-3 py-2.5 text-sm font-medium rounded-lg transition {{ request()->routeIs('metas.*') ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <i class="fa-solid fa-bullseye w-5 mr-2 text-slate-400 {{ request()->routeIs('metas.*') ? 'text-brand-600' : '' }}"></i>
                    Metas Comerciales
                </a>
            </nav>

            <!-- Resumen operativo -->
            <div class="bg-slate-50 rounded-xl p-3.5 border border-slate-200">
                <div class="flex items-center space-x-2 text-slate-700 text-xs font-semibold mb-1">
                    <i class="fa-solid fa-bullseye text-brand-600"></i>
                    <span>Meta Comercial Diaria</span>
                </div>
                <p class="text-[11px] text-slate-500 leading-relaxed">
                    Meta de <strong>30–50 contactos</strong> por vendedora para asegurar cobertura de cartera.
                </p>
            </div>
        </aside>

        <!-- Contenido principal -->
        <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8">
            <div class="max-w-7xl mx-auto">

                <!-- Alertas Flash -->
                @if(session('success'))
                    <div class="mb-5 rounded-lg bg-emerald-50 border border-emerald-200 p-4 text-emerald-800 flex items-start space-x-3 shadow-sm">
                        <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5 text-lg"></i>
                        <div class="text-sm font-medium">{{ session('success') }}</div>
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-5 rounded-lg bg-rose-50 border border-rose-200 p-4 text-rose-800 flex items-start space-x-3 shadow-sm">
                        <i class="fa-solid fa-triangle-exclamation text-rose-500 mt-0.5 text-lg"></i>
                        <div class="text-sm font-medium">{{ session('error') }}</div>
                    </div>
                @endif

                @if(isset($errors) && $errors->any())
                    <div class="mb-5 rounded-lg bg-amber-50 border border-amber-200 p-4 text-amber-800 shadow-sm">
                        <div class="flex items-center space-x-2 text-sm font-semibold mb-1">
                            <i class="fa-solid fa-circle-exclamation text-amber-500"></i>
                            <span>Por favor revisa los campos requeridos:</span>
                        </div>
                        <ul class="list-disc list-inside text-xs space-y-0.5">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>

    @stack('scripts')
</body>
</html>
