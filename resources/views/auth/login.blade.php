<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-900">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - CRM Aceros</title>
    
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
                            600: '#0284c7',
                            700: '#0369a1',
                            800: '#075985',
                            900: '#0c4a6e',
                        },
                        steel: {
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
</head>
<body class="h-full flex items-center justify-center p-4 font-sans text-slate-800 antialiased bg-gradient-to-br from-slate-950 via-slate-900 to-steel-900"
      x-data="{ 
          loginInput: '{{ old('login', 'JALFARO') }}', 
          passInput: '123456',
          setCreds(u, p) {
              this.loginInput = u;
              this.passInput = p;
          }
      }">

    <div class="max-w-md w-full space-y-6">

        <!-- Logo y Título -->
        <div class="text-center space-y-2">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-brand-600 text-white shadow-lg shadow-brand-500/30 text-2xl mb-1">
                <i class="fa-solid fa-layer-group"></i>
            </div>
            <h1 class="text-2xl font-black text-white tracking-tight">CRM Comercial</h1>
            <p class="text-xs text-slate-400">
                Aceros de El Salvador &bull; Gestión de Cartera y Cotizaciones
            </p>
            <div class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-emerald-950 text-emerald-400 border border-emerald-800">
                <i class="fa-solid fa-database mr-1.5 text-[9px] animate-pulse"></i> Base ERP: acerosal
            </div>
        </div>

        <!-- Tarjeta de Login -->
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-100 p-8 space-y-6">

            <!-- Alertas Flash -->
            @if(session('success'))
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3 text-xs text-emerald-800 flex items-center space-x-2">
                    <i class="fa-solid fa-circle-check text-emerald-500"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-xl bg-rose-50 border border-rose-200 p-3 text-xs text-rose-800 space-y-1">
                    @foreach($errors->all() as $err)
                        <div class="flex items-center space-x-2">
                            <i class="fa-solid fa-triangle-exclamation text-rose-500"></i>
                            <span>{{ $err }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
                @csrf

                <!-- Campo Usuario / Correo -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Usuario o Correo Electrónico
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 text-sm">
                            <i class="fa-solid fa-user"></i>
                        </span>
                        <input type="text" name="login" x-model="loginInput" required autofocus
                            placeholder="Ej: JALFARO o admin@acerosal.com"
                            class="w-full pl-10 pr-3.5 py-2.5 text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600 focus:border-transparent transition">
                    </div>
                </div>

                <!-- Campo Contraseña -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                            Contraseña
                        </label>
                    </div>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 text-sm">
                            <i class="fa-solid fa-lock"></i>
                        </span>
                        <input type="password" name="password" x-model="passInput" required
                            placeholder="••••••••"
                            class="w-full pl-10 pr-3.5 py-2.5 text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-brand-600 focus:border-transparent transition font-mono">
                    </div>
                </div>

                <!-- Recordar sesión -->
                <div class="flex items-center justify-between text-xs pt-1">
                    <label class="flex items-center space-x-2 text-slate-600 cursor-pointer">
                        <input type="checkbox" name="remember" value="1" checked class="rounded text-brand-600 focus:ring-brand-600">
                        <span>Mantener sesión iniciada</span>
                    </label>
                </div>

                <!-- Botón de Envío -->
                <button type="submit" class="w-full py-3 px-4 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm shadow-lg shadow-brand-600/30 transition duration-150 flex items-center justify-center space-x-2">
                    <span>Acceder al CRM</span>
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                </button>
            </form>

            <!-- Acceso Rápido / Cuentas del Equipo -->
            <div class="pt-4 border-t border-slate-100 space-y-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block text-center">
                    Cuentas de demostración (Click para autocompletar):
                </span>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <button type="button" @click="setCreds('JALFARO', '123456')" 
                            class="p-2 rounded-lg bg-slate-50 hover:bg-brand-50 border border-slate-200 hover:border-brand-300 text-left transition">
                        <div class="font-bold text-slate-800">Julio Alfaro</div>
                        <div class="text-[10px] text-slate-400">Vendedor (Calle)</div>
                    </button>

                    <button type="button" @click="setCreds('KMARTINEZ', '123456')" 
                            class="p-2 rounded-lg bg-slate-50 hover:bg-brand-50 border border-slate-200 hover:border-brand-300 text-left transition">
                        <div class="font-bold text-slate-800">Karina Martínez</div>
                        <div class="text-[10px] text-slate-400">Vendedora (Oficina)</div>
                    </button>

                    <button type="button" @click="setCreds('RHERNANDEZ', '123456')" 
                            class="p-2 rounded-lg bg-slate-50 hover:bg-brand-50 border border-slate-200 hover:border-brand-300 text-left transition">
                        <div class="font-bold text-slate-800">Rosmery Hernández</div>
                        <div class="text-[10px] text-slate-400">Vendedora (Oficina)</div>
                    </button>

                    <button type="button" @click="setCreds('admin', '123456')" 
                            class="p-2 rounded-lg bg-slate-50 hover:bg-brand-50 border border-slate-200 hover:border-brand-300 text-left transition">
                        <div class="font-bold text-slate-800">Administrador</div>
                        <div class="text-[10px] text-slate-400">Admin General</div>
                    </button>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="text-center text-xs text-slate-500">
            Sistema Comercial Integrado &bull; Aceros de El Salvador &copy; {{ date('Y') }}
        </div>
    </div>

</body>
</html>
