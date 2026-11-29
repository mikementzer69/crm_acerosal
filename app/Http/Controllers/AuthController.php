<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\Erp\UsuarioErp;

class AuthController extends Controller
{
    /**
     * Muestra la pantalla de inicio de sesión.
     */
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        // Obtener lista de vendedores activos para ayuda visual / demo
        $usuariosDemo = UsuarioErp::where('inactivo', 0)
            ->orderBy('nombre')
            ->take(5)
            ->get();

        return view('auth.login', compact('usuariosDemo'));
    }

    /**
     * Procesa el inicio de sesión aceptando Username o Correo.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ]);

        $loginInput = trim($credentials['login']);
        $password = $credentials['password'];

        // Buscar por nombre de usuario (ej. JALFARO, admin) o por correo
        $usuario = UsuarioErp::where('username', $loginInput)
            ->orWhere('email', $loginInput)
            ->first();

        if (!$usuario) {
            return back()->withInput($request->only('login'))
                ->withErrors(['login' => 'No encontramos ningún usuario con ese nombre o correo electrónico.']);
        }

        // Validar si el usuario está inactivo
        if ($usuario->inactivo) {
            return back()->withInput($request->only('login'))
                ->withErrors(['login' => 'Este usuario se encuentra desactivado en el ERP.']);
        }

        // Validar contraseña con Hash
        if (!Hash::check($password, $usuario->password)) {
            return back()->withInput($request->only('login'))
                ->withErrors(['password' => 'La contraseña ingresada es incorrecta.']);
        }

        // Iniciar sesión en el guard de Laravel
        Auth::login($usuario, $request->has('remember'));
        $request->session()->regenerate();

        $nombre = $usuario->nombre_completo ?: $usuario->username;
        return redirect()->intended(route('dashboard'))
            ->with('success', "¡Bienvenido de nuevo, {$nombre}!");
    }

    /**
     * Cerrar sesión.
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Has cerrado tu sesión de forma segura.');
    }
}
