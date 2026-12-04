<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // Consumir la vista SQL para el Dashboard
        $analisis = DB::table('vw_analisis_financiero')
            ->where('id_usuario', $user->id_usuario)
            ->first();

        // Extraer los últimos 5 gastos del usuario
        $gastosRecientes = $user->gastos()
            ->orderBy('fecha_gasto', 'desc')
            ->take(5)
            ->get();

        return view('cliente.dashboard', compact('analisis', 'gastosRecientes'));
    }
}