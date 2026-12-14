<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\User;
use App\Models\Caja;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportesOperacionesTest extends TestCase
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


    public function test_pdf_privada(): void
    {
        $this->preparar(false);

        $respuesta = $this->get(
            '/reportes/exportar/pdf?tipo=inventario'
        );

        $respuesta->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith(
            '%PDF-',
            $respuesta->getContent()
        );
    }

    public function test_excel_privada(): void
    {
        $this->preparar(false);

        $this->get('/reportes/exportar/xlsx?tipo=inventario')
            ->assertOk()
            ->assertHeader(
                'Content-Type',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            );
    }

    public function test_pdf_cesfam(): void
    {
        $this->preparar(false);

        $this->withSession(['entorno' => 'cesfam'])
            ->get('/reportes/exportar/pdf?tipo=inventario')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_excel_cesfam(): void
    {
        $this->preparar(false);

        $this->withSession(['entorno' => 'cesfam'])
            ->get('/reportes/exportar/xlsx?tipo=inventario')
            ->assertOk()
            ->assertHeader(
                'Content-Type',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            );
    }

    public function test_rechaza_formato_invalido(): void
    {
        $this->preparar(false);

        $this->get('/reportes/exportar/zip?tipo=inventario')
            ->assertNotFound();
    }

    public function test_rechaza_tipo_reporte_invalido(): void
    {
        $this->preparar(false);

        $this->get('/reportes/exportar/pdf?tipo=inexistente')
            ->assertForbidden();
    }

    public function test_rechaza_rango_fechas_invalido(): void
    {
        $this->preparar(false);

        $this->get(
            '/reportes/exportar/pdf?tipo=ventas'
            .'&desde=2026-12-31&hasta=2026-12-01'
        )->assertStatus(422);
    }

    public function test_vendedor_no_puede_exportar(): void
    {
        $this->preparar(false);

        $rol = Rol::firstOrCreate(
            ['nombre' => 'Vendedor'],
            ['descripcion' => 'Vendedor QA']
        );

        $usuario = User::factory()->create([
            'rol_id' => $rol->id,
            'activo' => true,
        ]);

        $this->actingAs($usuario)
            ->withSession(['entorno' => 'privada'])
            ->get('/reportes/exportar/pdf?tipo=inventario')
            ->assertForbidden();
    }
}
