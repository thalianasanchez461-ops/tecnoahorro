<?php

namespace Tests\Feature;

use App\Models\Deuda;
use App\Models\MetaAhorro;
use App\Models\Presupuesto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TecnoAhorroModulosTest extends TestCase
{
    use DatabaseTransactions;

    private function crearUsuario(int $idRol): Usuario
    {
        return Usuario::create([
            'id_rol'     => $idRol,
            'nombre'     => 'Test',
            'apellido'   => 'Usuario',
            'correo'     => 'test_' . uniqid() . '@tecnoahorro.com',
            'contrasena' => Hash::make('Clave123$'),
            'estado'     => true,
        ]);
    }

    public function test_cliente_puede_crear_y_abonar_meta_de_ahorro(): void
    {
        $cliente = $this->crearUsuario(2);

        $this->actingAs($cliente)
            ->post(route('cliente.metas.store'), [
                'nombre'         => 'Fondo Emergencia Test',
                'descripcion'    => 'Prueba automatizada',
                'monto_objetivo' => 1000000,
                'monto_actual'   => 200000,
                'fecha_inicio'   => '2026-11-01',
                'fecha_objetivo' => '2027-05-01',
            ])
            ->assertRedirect(route('cliente.metas'));

        $meta = MetaAhorro::where('id_usuario', $cliente->id_usuario)->firstOrFail();
        $this->assertEquals('Activa', $meta->estado);

        // Abonar el saldo restante para completar la meta
        $this->actingAs($cliente)
            ->post(route('cliente.metas.abonar', $meta->id_meta), [
                'monto_abono' => 800000,
            ])
            ->assertRedirect(route('cliente.metas'));

        $meta->refresh();
        $this->assertEquals(1000000, (float) $meta->monto_actual);
        $this->assertEquals('Completada', $meta->estado);
    }

    public function test_cliente_puede_gestionar_presupuestos_y_deudas(): void
    {
        $cliente = $this->crearUsuario(2);

        // Crear presupuesto
        $this->actingAs($cliente)
            ->post(route('cliente.presupuestos.store'), [
                'nombre'       => 'Presupuesto Test',
                'monto_total'  => 500000,
                'periodo'      => 'Mensual',
                'fecha_inicio' => '2026-11-01',
                'fecha_fin'    => '2026-11-30',
            ])
            ->assertRedirect(route('cliente.presupuestos'));

        $this->assertDatabaseHas('presupuestos', [
            'id_usuario' => $cliente->id_usuario,
            'nombre'     => 'Presupuesto Test',
        ]);

        // Registrar deuda y abonarla por completo
        $this->actingAs($cliente)
            ->post(route('cliente.deudas.store'), [
                'descripcion'       => 'Crédito Test',
                'entidad'           => 'Banco Prueba',
                'monto_original'    => 300000,
                'saldo_pendiente'   => 300000,
                'tasa_interes'      => 12.5,
                'cuota'             => 100000,
                'fecha_inicio'      => '2026-11-01',
                'fecha_vencimiento' => '2027-02-01',
            ])
            ->assertRedirect(route('cliente.deudas'));

        $deuda = Deuda::where('id_usuario', $cliente->id_usuario)->firstOrFail();

        $this->actingAs($cliente)
            ->post(route('cliente.deudas.abonar', $deuda->id_deuda), [
                'monto_pago' => 300000,
            ])
            ->assertRedirect(route('cliente.deudas'));

        $deuda->refresh();
        $this->assertEquals(0, (float) $deuda->saldo_pendiente);
        $this->assertEquals('Pagada', $deuda->estado);
    }

    public function test_cliente_puede_generar_diagnostico_de_bienestar(): void
    {
        $cliente = $this->crearUsuario(2);

        $this->actingAs($cliente)
            ->post(route('cliente.bienestar.diagnosticar'))
            ->assertRedirect(route('cliente.bienestar'));

        $this->actingAs($cliente)
            ->get(route('cliente.bienestar'))
            ->assertStatus(200);
    }

    public function test_administrador_publica_consejo_y_registra_auditoria(): void
    {
        $admin = $this->crearUsuario(1);

        $this->actingAs($admin)
            ->post(route('admin.consejos.store'), [
                'titulo'    => 'Regla 50/30/20 Test',
                'categoria' => 'Ahorro',
                'contenido' => 'Divide tus ingresos en necesidades, gustos y ahorro.',
            ])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseHas('consejos_financieros', [
            'id_administrador' => $admin->id_usuario,
            'titulo'           => 'Regla 50/30/20 Test',
        ]);

        $this->assertDatabaseHas('registros_auditoria', [
            'id_administrador' => $admin->id_usuario,
            'accion'           => 'Publicar consejo',
            'tabla_afectada'   => 'consejos_financieros',
        ]);
    }

    public function test_cliente_no_puede_acceder_al_panel_administrador(): void
    {
        $cliente = $this->crearUsuario(2);

        $this->actingAs($cliente)
            ->get(route('admin.dashboard'))
            ->assertStatus(403);
    }
}