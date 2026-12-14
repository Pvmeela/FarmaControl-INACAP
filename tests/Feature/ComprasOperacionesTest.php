<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\User;
use App\Models\Caja;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComprasOperacionesTest extends TestCase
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


    private function crearOrden(): int
    {
        $this->preparar(false);

        $proveedor = $this->insertar('proveedores', [
            'rut' => '12345678-5',
            'razon_social' => 'Proveedor QA SpA',
            'tipo' => 'distribuidor',
            'activo' => true,
        ]);

        $this->post('/ordenes-compra', [
            'proveedor_id' => $proveedor,
            'fecha_entrega_estimada' => now()->addDays(3)->toDateString(),
            'detalles' => [[
                'medicamento_id' => $this->medicamento,
                'cantidad' => 100,
                'precio_unitario' => 500,
            ]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        return DB::table('ordenes_compra')->value('id');
    }

    private function emitir(int $orden): void
    {
        $this->patch("/ordenes-compra/{$orden}/emitir")
            ->assertRedirect()
            ->assertSessionHasNoErrors();
    }

    private function recepcion(int $cantidad): array
    {
        return [
            'detalle_orden_compra_id' =>
                DB::table('detalle_ordenes_compra')->value('id'),
            'cantidad' => $cantidad,
            'numero_lote' => 'COMPRA-QA-001',
            'fecha_vencimiento' => now()->addYear()->toDateString(),
            'fecha_recepcion' => now()->toDateString(),
            'numero_documento' => 'DOC-QA-001',
        ];
    }

    public function test_crear_orden_compra(): void
    {
        $orden = $this->crearOrden();

        $this->assertDatabaseHas('ordenes_compra', [
            'id' => $orden,
            'estado' => 'borrador',
        ]);

        $this->assertDatabaseHas('detalle_ordenes_compra', [
            'medicamento_id' => $this->medicamento,
            'cantidad_solicitada' => 100,
            'cantidad_recibida' => 0,
        ]);
    }

    public function test_emitir_orden(): void
    {
        $orden = $this->crearOrden();
        $this->emitir($orden);

        $this->assertDatabaseHas('ordenes_compra', [
            'id' => $orden,
            'estado' => 'emitida',
        ]);
    }

    public function test_recepcion_parcial(): void
    {
        $orden = $this->crearOrden();
        $this->emitir($orden);

        $this->post(
            "/ordenes-compra/{$orden}/recepcionar",
            $this->recepcion(40)
        )->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ordenes_compra', [
            'id' => $orden,
            'estado' => 'recepcion_parcial',
        ]);

        $this->assertDatabaseHas('lotes', [
            'numero_lote' => 'COMPRA-QA-001',
            'cantidad_disponible' => 40,
        ]);
    }

    public function test_recepcion_completa_actualiza_inventario(): void
    {
        $orden = $this->crearOrden();
        $this->emitir($orden);

        foreach ([40, 60] as $cantidad) {
            $this->post(
                "/ordenes-compra/{$orden}/recepcionar",
                $this->recepcion($cantidad)
            )->assertSessionHasNoErrors();
        }

        $this->assertDatabaseHas('ordenes_compra', [
            'id' => $orden,
            'estado' => 'recepcion_completa',
        ]);

        $this->assertDatabaseHas('detalle_ordenes_compra', [
            'cantidad_solicitada' => 100,
            'cantidad_recibida' => 100,
        ]);

        $lote = DB::table('lotes')
            ->where('numero_lote', 'COMPRA-QA-001')
            ->first();

        $this->assertEquals(100, $lote->cantidad_disponible);

        $this->assertDatabaseHas('stock_ubicaciones', [
            'lote_id' => $lote->id,
            'ubicacion_id' => DB::table('ubicaciones')
                ->where('codigo', 'PRI-BOD-001')->value('id'),
            'cantidad' => 100,
        ]);

        $this->assertDatabaseCount('recepciones_compra', 2);
    }

    public function test_rechaza_recepcion_excesiva(): void
    {
        $orden = $this->crearOrden();
        $this->emitir($orden);

        $this->post(
            "/ordenes-compra/{$orden}/recepcionar",
            $this->recepcion(101)
        )->assertSessionHasErrors('cantidad');

        $this->assertDatabaseCount('recepciones_compra', 0);

        $this->assertDatabaseMissing('lotes', [
            'numero_lote' => 'COMPRA-QA-001',
        ]);
    }

    public function test_cancelar_orden_impide_recepcion(): void
    {
        $orden = $this->crearOrden();

        $this->patch("/ordenes-compra/{$orden}/cancelar")
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ordenes_compra', [
            'id' => $orden,
            'estado' => 'cancelada',
        ]);

        $this->post(
            "/ordenes-compra/{$orden}/recepcionar",
            $this->recepcion(100)
        )->assertSessionHasErrors('estado');

        $this->assertDatabaseCount('recepciones_compra', 0);
    }
}
