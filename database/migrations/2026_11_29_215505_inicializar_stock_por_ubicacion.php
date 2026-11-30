<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {

            $fecha = now();

            DB::table('ubicaciones')->insert([
                [
                    'codigo' => 'PRI-BOD-001',
                    'nombre' => 'Bodega principal',
                    'tipo' => 'bodega',
                    'entorno' => 'privada',
                    'descripcion' => 'Bodega de farmacia privada.',
                    'activo' => true,
                    'created_at' => $fecha,
                    'updated_at' => $fecha,
                ],
                [
                    'codigo' => 'PRI-VIT-001',
                    'nombre' => 'Vitrina principal',
                    'tipo' => 'vitrina',
                    'entorno' => 'privada',
                    'descripcion' => 'Medicamentos disponibles para venta.',
                    'activo' => true,
                    'created_at' => $fecha,
                    'updated_at' => $fecha,
                ],
                [
                    'codigo' => 'CES-BOD-001',
                    'nombre' => 'Bodega asistencial',
                    'tipo' => 'bodega',
                    'entorno' => 'cesfam',
                    'descripcion' => 'Almacenamiento de farmacia asistencial.',
                    'activo' => true,
                    'created_at' => $fecha,
                    'updated_at' => $fecha,
                ],
                [
                    'codigo' => 'CES-DIS-001',
                    'nombre' => 'Área de dispensación',
                    'tipo' => 'dispensacion',
                    'entorno' => 'cesfam',
                    'descripcion' => 'Medicamentos destinados a dispensación.',
                    'activo' => true,
                    'created_at' => $fecha,
                    'updated_at' => $fecha,
                ],
            ]);
        });
    }

    public function down(): void
    {
        DB::table('ubicaciones')
            ->whereIn('codigo', [
                'PRI-BOD-001',
                'PRI-VIT-001',
                'CES-BOD-001',
                'CES-DIS-001',
            ])
            ->delete();
    }
};