<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GastoController;
use App\Http\Controllers\IngresoController;
use App\Http\Controllers\TransaccionController;
use App\Http\Controllers\MetaAhorroController;
use App\Http\Controllers\PresupuestoController;
use App\Http\Controllers\DeudaController;
use App\Http\Controllers\BienestarController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\PerfilController;

// Redirige la página inicial al login
Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/registro', [AuthController::class, 'register'])->name('register');

Route::middleware(['auth'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Perfil de Usuario (Cliente y Admin)
    Route::get('/perfil', [PerfilController::class, 'edit'])->name('perfil.edit');
    Route::put('/perfil', [PerfilController::class, 'update'])->name('perfil.update');
    Route::put('/perfil/password', [PerfilController::class, 'updatePassword'])->name('perfil.password');

    // Módulo Cliente
    Route::middleware(['role:cliente'])->prefix('panel')->name('cliente.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/transacciones', [TransaccionController::class, 'index'])->name('transacciones');

        // Gastos e Ingresos
        Route::resource('gastos', GastoController::class);
        Route::post('/ingresos', [IngresoController::class, 'store'])->name('ingresos.store');
        Route::put('/ingresos/{ingreso}', [IngresoController::class, 'update'])->name('ingresos.update');
        Route::delete('/ingresos/{ingreso}', [IngresoController::class, 'destroy'])->name('ingresos.destroy');

        // Metas de Ahorro
        Route::get('/metas', [MetaAhorroController::class, 'index'])->name('metas');
        Route::post('/metas', [MetaAhorroController::class, 'store'])->name('metas.store');
        Route::put('/metas/{meta}', [MetaAhorroController::class, 'update'])->name('metas.update');
        Route::post('/metas/{meta}/abonar', [MetaAhorroController::class, 'abonar'])->name('metas.abonar');
        Route::delete('/metas/{meta}', [MetaAhorroController::class, 'destroy'])->name('metas.destroy');

        // Presupuestos
        Route::get('/presupuestos', [PresupuestoController::class, 'index'])->name('presupuestos');
        Route::post('/presupuestos', [PresupuestoController::class, 'store'])->name('presupuestos.store');
        Route::put('/presupuestos/{presupuesto}', [PresupuestoController::class, 'update'])->name('presupuestos.update');
        Route::patch('/presupuestos/{presupuesto}/toggle', [PresupuestoController::class, 'toggle'])->name('presupuestos.toggle');
        Route::delete('/presupuestos/{presupuesto}', [PresupuestoController::class, 'destroy'])->name('presupuestos.destroy');

        // Deudas
        Route::get('/deudas', [DeudaController::class, 'index'])->name('deudas');
        Route::post('/deudas', [DeudaController::class, 'store'])->name('deudas.store');
        Route::put('/deudas/{deuda}', [DeudaController::class, 'update'])->name('deudas.update');
        Route::post('/deudas/{deuda}/abonar', [DeudaController::class, 'abonar'])->name('deudas.abonar');
        Route::delete('/deudas/{deuda}', [DeudaController::class, 'destroy'])->name('deudas.destroy');

        // Bienestar, Alertas y Comparativas
        Route::get('/bienestar', [BienestarController::class, 'index'])->name('bienestar');
        Route::post('/bienestar/diagnosticar', [BienestarController::class, 'diagnosticar'])->name('bienestar.diagnosticar');
        Route::patch('/alertas/{alerta}/leer', [BienestarController::class, 'leerAlerta'])->name('alertas.leer');

        // Notificaciones
        Route::get('/notificaciones', [BienestarController::class, 'notificaciones'])->name('notificaciones');
        Route::patch('/notificaciones/leer-todas', [BienestarController::class, 'leerTodasNotificaciones'])->name('notificaciones.leer-todas');
        Route::patch('/notificaciones/{notificacion}/leer', [BienestarController::class, 'leerNotificacion'])->name('notificaciones.leer');
    });

    // Módulo Administrador
    Route::middleware(['role:admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');
        Route::post('/crear-admin', [AuthController::class, 'createAdmin'])->name('crear_admin');
        Route::patch('/usuarios/{usuario}/toggle', [AdminController::class, 'toggleUsuario'])->name('usuarios.toggle');
        Route::post('/consejos', [AdminController::class, 'storeConsejo'])->name('consejos.store');
        Route::delete('/consejos/{consejo}', [AdminController::class, 'destroyConsejo'])->name('consejos.destroy');
        Route::post('/contenidos', [AdminController::class, 'storeContenido'])->name('contenidos.store');
        Route::delete('/contenidos/{contenido}', [AdminController::class, 'destroyContenido'])->name('contenidos.destroy');
        Route::get('/reportes/csv', [AdminController::class, 'exportarReporteCsv'])->name('reportes.csv');
        Route::get('/reportes/ejecutivo', [AdminController::class, 'reporteEjecutivo'])->name('reportes.ejecutivo');
    });
});