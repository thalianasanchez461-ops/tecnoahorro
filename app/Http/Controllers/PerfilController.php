<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class PerfilController extends Controller
{
    public function edit()
    {
        $usuario = Auth::user();
        return view('perfil', compact('usuario'));
    }

    public function update(Request $request)
    {
        $usuario = Auth::user();

        $validated = $request->validate([
            'nombre'   => 'required|string|max:50',
            'apellido' => 'required|string|max:50',
            'correo'   => 'required|email|max:100|unique:usuarios,correo,' . $usuario->id_usuario . ',id_usuario',
        ]);

        $usuario->nombre = $validated['nombre'];
        $usuario->apellido = $validated['apellido'];
        $usuario->correo = $validated['correo'];
        $usuario->save();

        return redirect()->route('perfil.edit')->with('success', 'Información personal actualizada correctamente.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'contrasena_actual' => 'required|string',
            'nueva_contrasena'  => 'required|string|min:6|confirmed',
        ]);

        $usuario = Auth::user();

        if (!Hash::check($request->contrasena_actual, $usuario->contrasena)) {
            return back()->withErrors(['contrasena_actual' => 'La contraseña actual ingresada no es correcta.']);
        }

        $usuario->contrasena = Hash::make($request->nueva_contrasena);
        $usuario->save();

        return redirect()->route('perfil.edit')->with('success', 'Contraseña actualizada correctamente.');
    }
}