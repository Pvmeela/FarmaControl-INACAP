<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\User;
use App\Models\Caja;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnidosisOperacionesTest extends TestCase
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

        $this->post('/carros-unidosis', [
            'nombre' => 'Carro unidosis QA',
            'servicio' => 'Enfermeria',
        ])->assertRedirect()->assertSessionHasNoErrors();

        return DB::table('carros_unidosis')->value('id');
    }

    public function test_crear_carro_unidosis(): void
    {
        $carro = $this->crearCarro();

        $this->assertDatabaseHas('carros_unidosis', [
            'id' => $carro,
            'servicio' => 'Enfermeria',
            'estado' => 'activo',
        ]);

        $ubicacion = DB::table('carros_unidosis')
            ->where('id', $carro)->value('ubicacion_id');

        $this->assertDatabaseHas('ubicaciones', [
            'id' => $ubicacion,
            'entorno' => 'cesfam',
            'tipo' => 'carro_unidosis',
        ]);
    }

    public function test_rechaza_carro_sin_nombre(): void
    {
        $this->preparar(false);

        $this->post('/carros-unidosis', [
            'servicio' => 'Enfermeria',
        ])->assertSessionHasErrors('nombre');

        $this->assertDatabaseCount('carros_unidosis', 0);
    }

    public function test_rechaza_carro_sin_servicio(): void
    {
        $this->preparar(false);

        $this->post('/carros-unidosis', [
            'nombre' => 'Carro QA',
        ])->assertSessionHasErrors('servicio');

        $this->assertDatabaseCount('carros_unidosis', 0);
    }

    public function test_rechaza_preparacion_sin_horario(): void
    {
        $carro = $this->crearCarro();

        $this->post('/carros-unidosis/preparaciones', [
            'carro_id' => $carro,
            'medicamento_id' => $this->medicamento,
            'cantidad' => 2,
        ])->assertSessionHasErrors('horario');

        $this->assertDatabaseCount('preparaciones_unidosis', 0);
    }

    public function test_rechaza_preparacion_sin_receta(): void
    {
        $carro = $this->crearCarro();

        $this->post('/carros-unidosis/preparaciones', [
            'carro_id' => $carro,
            'medicamento_id' => $this->medicamento,
            'cantidad' => 2,
            'horario' => now('America/Santiago')
                ->addHour()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('receta_id');

        $this->assertDatabaseCount('preparaciones_unidosis', 0);
    }

    public function test_privada_no_puede_crear_unidosis(): void
    {
        $this->preparar(false);

        $this->withSession(['entorno' => 'privada'])
            ->post('/carros-unidosis', [
                'nombre' => 'Carro QA',
                'servicio' => 'Enfermeria',
            ])->assertForbidden();

        $this->assertDatabaseCount('carros_unidosis', 0);
    }

    public function test_tecnico_no_puede_validar_unidosis(): void
    {
        $this->crearCarro();

        $rol = Rol::firstOrCreate(
            ['nombre' => 'Tecnico en Farmacia'],
            ['descripcion' => 'Tecnico QA']
        );

        $usuario = User::factory()->create([
            'rol_id' => $rol->id,
            'activo' => true,
        ]);

        $this->actingAs($usuario)
            ->withSession(['entorno' => 'cesfam'])
            ->post('/carros-unidosis/1/validar', [
                'alergias_revisadas' => true,
            ])->assertForbidden();
    }
}
