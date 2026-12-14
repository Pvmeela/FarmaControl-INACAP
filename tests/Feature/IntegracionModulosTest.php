<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class IntegracionModulosTest extends TestCase
{
    use RefreshDatabase;

    private function administrador(): User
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

    public static function modulos(): array
    {
        $comunes = [
            '/dashboard',
            '/medicamentos',
            '/lotes',
            '/reposicion-stock',
            '/movimientos',
            '/transferencias',
            '/proveedores',
            '/ordenes-compra',
            '/recetas',
            '/medicamentos-controlados',
            '/reportes',
            '/auditoria',
            '/usuarios',
        ];

        $casos = [];

        foreach (['privada', 'cesfam'] as $entorno) {
            foreach ($comunes as $ruta) {
                $casos[$entorno . $ruta] = [$entorno, $ruta];
            }
        }

        foreach (['/caja', '/ventas', '/convenios'] as $ruta) {
            $casos['privada' . $ruta] = ['privada', $ruta];
        }

        foreach ([
            '/pacientes',
            '/dispensaciones',
            '/programas-salud',
            '/carros-paro',
            '/carros-unidosis',
        ] as $ruta) {
            $casos['cesfam' . $ruta] = ['cesfam', $ruta];
        }

        return $casos;
    }

    #[DataProvider('modulos')]
    public function test_modulo_disponible(
        string $entorno,
        string $ruta
    ): void {
        $this->actingAs($this->administrador())
            ->withSession(['entorno' => $entorno])
            ->get($ruta)
            ->assertOk();
    }

    public function test_factura_requiere_receptor(): void
    {
        $this->actingAs($this->administrador())
            ->withSession(['entorno' => 'privada'])
            ->from('/ventas')
            ->post('/ventas', [
                'tipo_comprobante' => 'factura',
                'medio_pago' => 'efectivo',
            ])
            ->assertSessionHasErrors('receptor');

        $this->assertDatabaseCount('ventas', 0);
    }

    public function test_boleta_no_requiere_receptor(): void
    {
        $this->actingAs($this->administrador())
            ->withSession(['entorno' => 'privada'])
            ->from('/ventas')
            ->post('/ventas', [
                'tipo_comprobante' => 'boleta',
                'medio_pago' => 'efectivo',
            ])
            ->assertSessionDoesntHaveErrors('receptor');

        $this->assertDatabaseCount('ventas', 0);
    }

    public function test_factura_incompleta_es_rechazada(): void
    {
        $this->actingAs($this->administrador())
            ->withSession(['entorno' => 'privada'])
            ->from('/ventas')
            ->post('/ventas', [
                'tipo_comprobante' => 'factura',
                'medio_pago' => 'efectivo',
                'receptor' => [
                    'rut' => '12345678-5',
                ],
            ])
            ->assertSessionHasErrors([
                'receptor.razon_social',
                'receptor.giro',
                'receptor.direccion',
                'receptor.comuna',
            ]);

        $this->assertDatabaseCount('ventas', 0);
    }
}
