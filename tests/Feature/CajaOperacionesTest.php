<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\User;
use App\Models\Caja;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CajaOperacionesTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(): User
    {
        $rol = Rol::firstOrCreate(
            ['nombre' => 'Administrador'],
            ['descripcion' => 'Administrador QA']
        );

        return User::factory()->create([
            'rol_id' => $rol->id,
            'activo' => true,
        ]);
    }

    private function abrirCaja(): Caja
    {
        $usuario = $this->usuario();

        $this->actingAs($usuario)
            ->withSession(['entorno' => 'privada'])
            ->post('/caja/abrir', [
                'monto_apertura' => 20000,
            ])
            ->assertRedirect('/caja')
            ->assertSessionHasNoErrors();

        return Caja::where('user_id', $usuario->id)
            ->firstOrFail();
    }

    public function test_apertura_correcta(): void
    {
        $caja = $this->abrirCaja();

        $this->assertDatabaseHas('cajas', [
            'id' => $caja->id,
            'estado' => 'abierta',
            'monto_apertura' => 20000,
        ]);
    }

    public function test_impide_apertura_duplicada(): void
    {
        $this->abrirCaja();

        $this->post('/caja/abrir', [
            'monto_apertura' => 10000,
        ])->assertSessionHasErrors('caja');

        $this->assertDatabaseCount('cajas', 1);
    }

    public function test_rechaza_monto_negativo(): void
    {
        $this->actingAs($this->usuario())
            ->withSession(['entorno' => 'privada'])
            ->post('/caja/abrir', [
                'monto_apertura' => -1000,
            ])
            ->assertSessionHasErrors('monto_apertura');

        $this->assertDatabaseCount('cajas', 0);
    }

    public function test_cierre_con_cuadratura_correcta(): void
    {
        $caja = $this->abrirCaja();

        $this->post("/caja/{$caja->id}/cerrar", [
            'efectivo_declarado' => 20000,
        ])
            ->assertRedirect('/caja')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('cajas', [
            'id' => $caja->id,
            'estado' => 'cerrada',
            'efectivo_esperado' => 20000,
            'efectivo_declarado' => 20000,
            'diferencia' => 0,
        ]);
    }

    public function test_diferencia_sin_justificacion(): void
    {
        $caja = $this->abrirCaja();

        $this->post("/caja/{$caja->id}/cerrar", [
            'efectivo_declarado' => 19000,
        ])->assertSessionHasErrors('observaciones');

        $this->assertSame(
            'abierta',
            $caja->fresh()->estado
        );
    }

    public function test_diferencia_con_justificacion(): void
    {
        $caja = $this->abrirCaja();

        $this->post("/caja/{$caja->id}/cerrar", [
            'efectivo_declarado' => 19000,
            'observaciones' => 'Diferencia simulada QA',
        ])
            ->assertRedirect('/caja')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('cajas', [
            'id' => $caja->id,
            'estado' => 'cerrada',
            'diferencia' => -1000,
        ]);
    }

    public function test_no_permite_cerrar_caja_ajena(): void
    {
        $caja = $this->abrirCaja();

        $this->actingAs($this->usuario())
            ->withSession(['entorno' => 'privada'])
            ->post("/caja/{$caja->id}/cerrar", [
                'efectivo_declarado' => 20000,
            ])
            ->assertNotFound();

        $this->assertSame(
            'abierta',
            $caja->fresh()->estado
        );
    }

    public function test_cesfam_no_puede_abrir_caja(): void
    {
        $this->actingAs($this->usuario())
            ->withSession(['entorno' => 'cesfam'])
            ->post('/caja/abrir', [
                'monto_apertura' => 20000,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('cajas', 0);
    }
}
