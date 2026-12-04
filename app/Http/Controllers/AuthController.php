<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'correo'     => 'required|email',
            'contrasena' => 'required|string',
        ]);

        // Laravel espera la clave 'password' para compararla con getAuthPassword() ($this->contrasena)
        if (Auth::attempt([
            'correo'   => $credentials['correo'],
            'password' => $credentials['contrasena'],
            'estado'   => true,
        ])) {
            $request->session()->regenerate();

            if (Auth::user()->esAdmin()) {
                return redirect()->route('admin.dashboard');
            }

            return redirect()->route('cliente.dashboard');
        }

        return back()->withErrors([
            'correo' => 'Las credenciales no coinciden con nuestros registros o la cuenta está inactiva.',
        ])->onlyInput('correo');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'nombre'     => 'required|string|max:50',
            'apellido'   => 'required|string|max:50',
            'correo'     => 'required|email|max:100|unique:usuarios,correo',
            'contrasena' => 'required|string|min:6',
            'telefono'   => 'nullable|string|max:15',
        ]);

        // Siempre se registra con id_rol = 2 (Cliente)
        $usuario = Usuario::create([
            'id_rol'     => 2,
            'nombre'     => $validated['nombre'],
            'apellido'   => $validated['apellido'],
            'correo'     => $validated['correo'],
            'contrasena' => Hash::make($validated['contrasena']),
            'telefono'   => $validated['telefono'] ?? null,
            'estado'     => true,
        ]);

        Auth::login($usuario);

        return redirect()->route('cliente.dashboard');
    }

    public function createAdmin(Request $request)
    {
        $validated = $request->validate([
            'nombre'     => 'required|string|max:50',
            'apellido'   => 'required|string|max:50',
            'correo'     => 'required|email|max:100|unique:usuarios,correo',
            'contrasena' => 'required|string|min:6',
            'telefono'   => 'nullable|string|max:15',
        ]);

        Usuario::create([
            'id_rol'     => 1,
            'nombre'     => $validated['nombre'],
            'apellido'   => $validated['apellido'],
            'correo'     => $validated['correo'],
            'contrasena' => Hash::make($validated['contrasena']),
            'telefono'   => $validated['telefono'] ?? null,
            'estado'     => true,
        ]);

        return redirect()->back()->with('success', 'Administrador creado correctamente.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}