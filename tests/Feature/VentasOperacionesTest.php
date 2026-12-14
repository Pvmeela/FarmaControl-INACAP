<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\User;
use App\Models\Caja;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VentasOperacionesTest extends TestCase
{
    use RefreshDatabase;

    private int $medicamento;
    private int $lote;

    private function insertar(string $tabla, array $datos): int
    {
        return DB::table($tabla)->insertGetId(array_merge(
            $datos,
            ['created_at' => now(), 'updated_at' => now()]
        ));
    }

    private function preparar(bool $abrirCaja = true): void
    {
        $rol = Rol::firstOrCreate(
            ['nombre' => 'Administrador'],
            ['descripcion' => 'Administrador QA']
        );

        $usuario = User::factory()->create([
            'rol_id' => $rol->id,
            'activo' => true,
        ]);

        $this->actingAs($usuario)
            ->withSession(['entorno' => 'privada']);

        if ($abrirCaja) {
            $this->post('/caja/abrir', [
                'monto_apertura' => 20000,
            ])->assertSessionHasNoErrors();
        }

        $this->medicamento = $this->insertar('medicamentos', [
            'nombre' => 'Paracetamol QA',
            'principio_activo' => 'Paracetamol',
            'concentracion' => '500 mg',
            'forma_farmaceutica' => 'Comprimido',
            'presentacion' => 'Caja',
            'codigo' => 'MED-QA-001',
            'activo' => true,
            'stock_minimo' => 5,
            'precio_venta' => 1190,
            'requiere_receta' => false,
            'es_controlado' => false,
        ]);

        $this->lote = $this->insertar('lotes', [
            'medicamento_id' => $this->medicamento,
            'numero_lote' => 'LOTE-QA-001',
            'fecha_recepcion' => now()->toDateString(),
            'fecha_vencimiento' => now()->addYear()->toDateString(),
            'cantidad_inicial' => 20,
            'cantidad_disponible' => 20,
            'entorno' => 'privada',
        ]);

        $ubicacion = DB::table('ubicaciones')
            ->where('codigo', 'PRI-VIT-001')
            ->value('id');

        $this->insertar('stock_ubicaciones', [
            'lote_id' => $this->lote,
            'ubicacion_id' => $ubicacion,
            'cantidad' => 20,
        ]);
    }

    private function datos(
        int $cantidad = 2,
        string $tipo = 'boleta',
        string $medio = 'efectivo'
    ): array {
        return [
            'tipo_comprobante' => $tipo,
            'medio_pago' => $medio,
            'items' => [
                [
                    'medicamento_id' => $this->medicamento,
                    'cantidad' => $cantidad,
                ],
            ],
        ];
    }

    private function verificarStock(int $cantidad): void
    {
        $this->assertDatabaseHas('lotes', [
            'id' => $this->lote,
            'cantidad_disponible' => $cantidad,
        ]);

        $this->assertDatabaseHas('stock_ubicaciones', [
            'lote_id' => $this->lote,
            'cantidad' => $cantidad,
        ]);
    }

    public function test_venta_descuenta_stock(): void
    {
        $this->preparar();

        $this->post('/ventas', $this->datos())
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('ventas', 1);
        $this->verificarStock(18);

        $this->assertDatabaseHas('ventas', [
            'total' => 2380,
            'tipo_comprobante' => 'boleta',
        ]);
    }

    public function test_rechaza_stock_insuficiente(): void
    {
        $this->preparar();

        $this->post('/ventas', $this->datos(21))
            ->assertSessionHasErrors();

        $this->assertDatabaseCount('ventas', 0);
        $this->verificarStock(20);
    }

    public function test_rechaza_venta_sin_caja(): void
    {
        $this->preparar(false);

        $this->post('/ventas', $this->datos())
            ->assertSessionHasErrors();

        $this->assertDatabaseCount('ventas', 0);
        $this->verificarStock(20);
    }

    public function test_factura_registra_receptor_y_pdf(): void
    {
        $this->preparar();

        $datos = $this->datos(2, 'factura');

        $datos['receptor'] = [
            'rut' => '12.345.678-5',
            'razon_social' => 'Empresa QA SpA',
            'giro' => 'Comercializacion',
            'direccion' => 'Calle Simulacion 123',
            'comuna' => 'Temuco',
            'correo' => 'qa@example.com',
        ];

        $this->post('/ventas', $datos)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $venta = Venta::firstOrFail();

        $this->assertSame('factura', $venta->tipo_comprobante);
        $this->assertSame(
            '12345678-5',
            $venta->receptor['rut']
        );

        $this->assertSame(
            'Empresa QA SpA',
            $venta->receptor['razon_social']
        );

        $this->verificarStock(18);

        $respuesta = $this->get("/ventas/{$venta->id}/pdf");

        $respuesta->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_venta_efectivo_cuadra_caja(): void
    {
        $this->preparar();

        $this->post('/ventas', $this->datos())
            ->assertSessionHasNoErrors();

        $caja = Caja::firstOrFail();

        $this->post("/caja/{$caja->id}/cerrar", [
            'efectivo_declarado' => 22380,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('cajas', [
            'id' => $caja->id,
            'estado' => 'cerrada',
            'efectivo_esperado' => 22380,
            'diferencia' => 0,
        ]);
    }

    public function test_venta_debito_no_aumenta_efectivo(): void
    {
        $this->preparar();

        $this->post('/ventas', $this->datos(2, 'boleta', 'debito'))
            ->assertSessionHasNoErrors();

        $caja = Caja::firstOrFail();

        $this->post("/caja/{$caja->id}/cerrar", [
            'efectivo_declarado' => 20000,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('cajas', [
            'id' => $caja->id,
            'estado' => 'cerrada',
            'efectivo_esperado' => 20000,
            'diferencia' => 0,
        ]);
    }
}
