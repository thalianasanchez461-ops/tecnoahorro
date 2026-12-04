<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use App\Models\Usuario;

class FlujoFinancieroTest extends TestCase
{
    // Usa transacciones para no borrar tus tablas existentes en MySQL
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // Asegura que existan los roles 1 y 2 antes de crear usuarios de prueba
        DB::table('roles')->insertOrIgnore([
            ['id_rol' => 1, 'nombre' => 'Administrador', 'descripcion' => 'Administrador del sistema'],
            ['id_rol' => 2, 'nombre' => 'Cliente', 'descripcion' => 'Usuario cliente de TecnoAhorro'],
        ]);
    }

    public function test_aislamiento_de_datos_financieros()
    {
        // 1. Crear dos usuarios con las columnas reales de tu tabla
        $cliente1 = Usuario::create([
            'id_rol' => 2,
            'nombre' => 'Cliente',
            'apellido' => 'Uno',
            'correo' => 'cliente1_test@tecnoahorro.com',
            'contrasena' => Hash::make('12345678'),
            'estado' => true,
        ]);

        $cliente2 = Usuario::create([
            'id_rol' => 2,
            'nombre' => 'Cliente',
            'apellido' => 'Dos',
            'correo' => 'cliente2_test@tecnoahorro.com',
            'contrasena' => Hash::make('12345678'),
            'estado' => true,
        ]);

        // 2. Cliente 1 registra un gasto
        $this->actingAs($cliente1)->post('/panel/gastos', [
            'descripcion' => 'Gasto de Cliente 1',
            'monto' => 10000,
            'categoria' => 'Comida',
            'fecha_gasto' => '2026-10-01',
            'es_gasto_hormiga' => false,
            'es_necesario' => true,
        ]);

        // 3. Verificamos que el gasto le pertenece a Cliente 1
        $this->assertDatabaseHas('gastos', [
            'id_usuario' => $cliente1->id_usuario,
            'descripcion' => 'Gasto de Cliente 1',
        ]);

        // 4. Comprobar aislamiento: Cliente 2 no debe ver el gasto de Cliente 1
        $gastosCliente2 = $cliente2->gastos()->get();
        $this->assertTrue($gastosCliente2->isEmpty());
    }

    public function test_restriccion_creacion_administradores()
    {
        $cliente = Usuario::create([
            'id_rol' => 2,
            'nombre' => 'Cliente',
            'apellido' => 'Prueba',
            'correo' => 'cliente_permiso@tecnoahorro.com',
            'contrasena' => Hash::make('12345678'),
            'estado' => true,
        ]);

        $admin = Usuario::create([
            'id_rol' => 1,
            'nombre' => 'Admin',
            'apellido' => 'Prueba',
            'correo' => 'admin_permiso@tecnoahorro.com',
            'contrasena' => Hash::make('12345678'),
            'estado' => true,
        ]);

        // Un cliente no puede crear otro admin (debe devolver 403 Forbidden)
        $responseCliente = $this->actingAs($cliente)->post('/admin/crear-admin', [
            'nombre' => 'Nuevo',
            'apellido' => 'Admin',
            'correo' => 'admin2_test@tecnoahorro.com',
            'contrasena' => 'password123',
        ]);
        $responseCliente->assertStatus(403);

        // Un admin sí puede
        $responseAdmin = $this->actingAs($admin)->post('/admin/crear-admin', [
            'nombre' => 'Nuevo',
            'apellido' => 'Admin',
            'correo' => 'admin2_test@tecnoahorro.com',
            'contrasena' => 'password123',
        ]);
        $responseAdmin->assertRedirect();
        $this->assertDatabaseHas('usuarios', [
            'correo' => 'admin2_test@tecnoahorro.com',
            'id_rol' => 1,
        ]);
    }
}