<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\User;
use App\Models\Caja;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarroParoOperacionesTest extends TestCase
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
            ->withSession(['entorno' => 'cesfam']);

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
            'entorno' => 'cesfam',
        ]);

        $ubicacion = DB::table('ubicaciones')
            ->where('codigo', 'CES-BOD-001')
            ->value('id');

        $this->insertar('stock_ubicaciones', [
            'lote_id' => $this->lote,
            'ubicacion_id' => $ubicacion,
            'cantidad' => 20,
        ]);
    }


    private function crearCarro(): int
    {
        $this->preparar(false);

        $this->post('/carros-paro', [
            'nombre' => 'Carro de paro QA',
            'servicio' => 'Sala de procedimientos',
            'observaciones' => 'Simulacion academica',
        ])->assertRedirect()->assertSessionHasNoErrors();

        return DB::table('carros_paro')->value('id');
    }

    private function configurar(int $carro): void
    {
        $this->post("/carros-paro/{$carro}/medicamentos", [
            'medicamento_id' => $this->medicamento,
            'cantidad_minima' => 5,
            'cantidad_objetivo' => 10,
        ])->assertSessionHasNoErrors();
    }

    private function reponer(int $carro, int $cantidad)
    {
        return $this->post("/carros-paro/{$carro}/reponer", [
            'medicamento_id' => $this->medicamento,
            'cantidad' => $cantidad,
        ]);
    }

    public function test_crear_carro_paro(): void
    {
        $carro = $this->crearCarro();

        $this->assertDatabaseHas('carros_paro', [
            'id' => $carro,
            'servicio' => 'Sala de procedimientos',
        ]);

        $ubicacion = DB::table('carros_paro')
            ->where('id', $carro)->value('ubicacion_id');

        $this->assertDatabaseHas('ubicaciones', [
            'id' => $ubicacion,
            'entorno' => 'cesfam',
            'tipo' => 'carro_paro',
        ]);
    }

    public function test_configurar_medicamento(): void
    {
        $carro = $this->crearCarro();
        $this->configurar($carro);

        $this->assertDatabaseHas(
            (new \App\Models\DetalleCarroParo)->getTable(),
            [
                'carro_paro_id' => $carro,
                'medicamento_id' => $this->medicamento,
                'cantidad_minima' => 5,
                'cantidad_objetivo' => 10,
            ]
        );
    }

    public function test_rechaza_objetivo_inferior_al_minimo(): void
    {
        $carro = $this->crearCarro();

        $this->post("/carros-paro/{$carro}/medicamentos", [
            'medicamento_id' => $this->medicamento,
            'cantidad_minima' => 10,
            'cantidad_objetivo' => 5,
        ])->assertSessionHasErrors('cantidad_objetivo');
    }

    public function test_rechaza_medicamento_controlado(): void
    {
        $carro = $this->crearCarro();

        DB::table('medicamentos')
            ->where('id', $this->medicamento)
            ->update(['es_controlado' => true]);

        $this->post("/carros-paro/{$carro}/medicamentos", [
            'medicamento_id' => $this->medicamento,
            'cantidad_minima' => 5,
            'cantidad_objetivo' => 10,
        ])->assertSessionHasErrors('medicamento_id');
    }

    public function test_reposicion_conserva_existencias(): void
    {
        $carro = $this->crearCarro();
        $this->configurar($carro);

        $this->reponer($carro, 10)
            ->assertSessionHasNoErrors();

        $ubicacion = DB::table('carros_paro')
            ->where('id', $carro)->value('ubicacion_id');

        $bodega = DB::table('ubicaciones')
            ->where('codigo', 'CES-BOD-001')->value('id');

        $this->assertDatabaseHas('stock_ubicaciones', [
            'lote_id' => $this->lote,
            'ubicacion_id' => $ubicacion,
            'cantidad' => 10,
        ]);

        $this->assertDatabaseHas('stock_ubicaciones', [
            'lote_id' => $this->lote,
            'ubicacion_id' => $bodega,
            'cantidad' => 10,
        ]);

        $this->assertDatabaseHas('lotes', [
            'id' => $this->lote,
            'cantidad_disponible' => 20,
        ]);
    }

    public function test_rechaza_reposicion_sin_existencias(): void
    {
        $carro = $this->crearCarro();
        $this->configurar($carro);

        $this->reponer($carro, 21)
            ->assertSessionHasErrors();

        $this->assertDatabaseHas('lotes', [
            'id' => $this->lote,
            'cantidad_disponible' => 20,
        ]);

        $this->assertDatabaseCount('transferencia_inventarios', 0);
    }

    public function test_privada_no_puede_crear_carro(): void
    {
        $this->preparar(false);

        $this->withSession(['entorno' => 'privada'])
            ->post('/carros-paro', [
                'nombre' => 'Carro no autorizado',
                'servicio' => 'Urgencia',
            ])->assertForbidden();

        $this->assertDatabaseCount('carros_paro', 0);
    }
}
