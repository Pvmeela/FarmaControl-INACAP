<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\User;
use App\Models\Caja;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransferenciasOperacionesTest extends TestCase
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


    private function transferencia(int $cantidad = 5): array
    {
        return [
            'lote_id' => $this->lote,
            'ubicacion_origen_id' => DB::table('ubicaciones')
                ->where('codigo', 'PRI-VIT-001')->value('id'),
            'ubicacion_destino_id' => DB::table('ubicaciones')
                ->where('codigo', 'PRI-BOD-001')->value('id'),
            'cantidad' => $cantidad,
            'motivo' => 'Transferencia simulada QA',
        ];
    }

    public function test_transferencia_conserva_stock_total(): void
    {
        $this->preparar(false);
        $datos = $this->transferencia();

        $this->post('/transferencias', $datos)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('stock_ubicaciones', [
            'lote_id' => $this->lote,
            'ubicacion_id' => $datos['ubicacion_origen_id'],
            'cantidad' => 15,
        ]);

        $this->assertDatabaseHas('stock_ubicaciones', [
            'lote_id' => $this->lote,
            'ubicacion_id' => $datos['ubicacion_destino_id'],
            'cantidad' => 5,
        ]);

        $this->assertDatabaseHas('lotes', [
            'id' => $this->lote,
            'cantidad_disponible' => 20,
        ]);

        $this->assertDatabaseCount('transferencia_inventarios', 1);
    }

    public function test_rechaza_transferencia_sin_stock(): void
    {
        $this->preparar(false);

        $this->post('/transferencias', $this->transferencia(21))
            ->assertSessionHasErrors('cantidad');

        $this->assertDatabaseCount('transferencia_inventarios', 0);

        $this->assertDatabaseHas('lotes', [
            'id' => $this->lote,
            'cantidad_disponible' => 20,
        ]);
    }

    public function test_rechaza_mismo_origen_y_destino(): void
    {
        $this->preparar(false);
        $datos = $this->transferencia();

        $datos['ubicacion_destino_id'] = $datos['ubicacion_origen_id'];

        $this->post('/transferencias', $datos)
            ->assertSessionHasErrors('ubicacion_destino_id');

        $this->assertDatabaseCount('transferencia_inventarios', 0);
    }

    public function test_rechaza_transferencia_de_lote_vencido(): void
    {
        $this->preparar(false);

        DB::table('lotes')->where('id', $this->lote)->update([
            'fecha_vencimiento' => now()->subDay()->toDateString(),
        ]);

        $this->post('/transferencias', $this->transferencia())
            ->assertSessionHasErrors('lote_id');

        $this->assertDatabaseCount('transferencia_inventarios', 0);
    }

    public function test_rechaza_transferencia_entre_entornos(): void
    {
        $this->preparar(false);
        $datos = $this->transferencia();

        $datos['ubicacion_destino_id'] = DB::table('ubicaciones')
            ->where('codigo', 'CES-BOD-001')->value('id');

        $this->post('/transferencias', $datos)
            ->assertSessionHasErrors();

        $this->assertDatabaseCount('transferencia_inventarios', 0);
    }
}
