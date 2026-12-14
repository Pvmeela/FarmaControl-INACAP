<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\User;
use App\Models\Caja;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AjustesOperacionesTest extends TestCase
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


    private function ubicacion(string $codigo = 'PRI-VIT-001'): int
    {
        return DB::table('ubicaciones')
            ->where('codigo', $codigo)->value('id');
    }

    private function conteo(int $cantidad = 15): int
    {
        $this->post('/reposicion-stock/conteos', [
            'lote_id' => $this->lote,
            'ubicacion_id' => $this->ubicacion(),
            'stock_fisico' => $cantidad,
            'motivo' => 'Conteo fisico QA',
        ])->assertSessionHasNoErrors();

        return DB::table('ajustes_inventario')->value('id');
    }

    private function resolver(int $ajuste, bool $aprobar)
    {
        return $this->patch(
            "/reposicion-stock/ajustes/{$ajuste}/resolver",
            [
                'aprobar' => $aprobar,
                'motivo_resolucion' => 'Resolucion simulada QA',
            ]
        );
    }

    private function comprobarStock(int $cantidad): void
    {
        $this->assertDatabaseHas('lotes', [
            'id' => $this->lote,
            'cantidad_disponible' => $cantidad,
        ]);

        $this->assertDatabaseHas('stock_ubicaciones', [
            'lote_id' => $this->lote,
            'ubicacion_id' => $this->ubicacion(),
            'cantidad' => $cantidad,
        ]);
    }

    public function test_conteo_genera_ajuste_pendiente(): void
    {
        $this->preparar(false);
        $ajuste = $this->conteo(15);

        $this->assertDatabaseHas('ajustes_inventario', [
            'id' => $ajuste,
            'stock_sistema' => 20,
            'stock_fisico' => 15,
            'diferencia' => -5,
            'estado' => 'pendiente',
        ]);

        $this->comprobarStock(20);
    }

    public function test_aprobar_ajuste_negativo(): void
    {
        $this->preparar(false);
        $ajuste = $this->conteo(15);

        $this->resolver($ajuste, true)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ajustes_inventario', [
            'id' => $ajuste,
            'estado' => 'aprobado',
        ]);

        $this->comprobarStock(15);
    }

    public function test_aprobar_ajuste_positivo(): void
    {
        $this->preparar(false);
        $ajuste = $this->conteo(25);

        $this->resolver($ajuste, true)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ajustes_inventario', [
            'id' => $ajuste,
            'estado' => 'aprobado',
            'diferencia' => 5,
        ]);

        $this->comprobarStock(25);
    }

    public function test_rechazar_ajuste_conserva_stock(): void
    {
        $this->preparar(false);
        $ajuste = $this->conteo(15);

        $this->resolver($ajuste, false)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ajustes_inventario', [
            'id' => $ajuste,
            'estado' => 'rechazado',
        ]);

        $this->comprobarStock(20);
    }

    public function test_impide_aprobar_dos_veces(): void
    {
        $this->preparar(false);
        $ajuste = $this->conteo(15);

        $this->resolver($ajuste, true)
            ->assertSessionHasNoErrors();

        $this->resolver($ajuste, true)
            ->assertSessionHasErrors();

        $this->comprobarStock(15);
    }

    public function test_rechaza_conteo_negativo(): void
    {
        $this->preparar(false);

        $this->post('/reposicion-stock/conteos', [
            'lote_id' => $this->lote,
            'ubicacion_id' => $this->ubicacion(),
            'stock_fisico' => -1,
            'motivo' => 'Prueba QA',
        ])->assertSessionHasErrors('stock_fisico');

        $this->assertDatabaseCount('ajustes_inventario', 0);
        $this->comprobarStock(20);
    }

    public function test_reposicion_desde_bodega(): void
    {
        $this->preparar(false);

        DB::table('stock_ubicaciones')
            ->where('lote_id', $this->lote)
            ->update([
                'ubicacion_id' => $this->ubicacion('PRI-BOD-001'),
            ]);

        $this->post('/reposicion-stock/reponer', [
            'medicamento_id' => $this->medicamento,
            'cantidad' => 5,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('stock_ubicaciones', [
            'lote_id' => $this->lote,
            'ubicacion_id' => $this->ubicacion('PRI-BOD-001'),
            'cantidad' => 15,
        ]);

        $this->assertDatabaseHas('stock_ubicaciones', [
            'lote_id' => $this->lote,
            'ubicacion_id' => $this->ubicacion(),
            'cantidad' => 5,
        ]);

        $this->assertDatabaseHas('lotes', [
            'id' => $this->lote,
            'cantidad_disponible' => 20,
        ]);
    }

    public function test_reposicion_sin_stock_bodega(): void
    {
        $this->preparar(false);

        $this->post('/reposicion-stock/reponer', [
            'medicamento_id' => $this->medicamento,
            'cantidad' => 5,
        ])->assertSessionHasErrors();

        $this->comprobarStock(20);
        $this->assertDatabaseCount('transferencia_inventarios', 0);
    }
}
