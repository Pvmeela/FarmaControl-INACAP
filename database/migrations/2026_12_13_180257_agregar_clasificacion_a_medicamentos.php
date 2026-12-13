<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicamentos', function (Blueprint $table) {
            $table->string('grupo_terapeutico', 100)
                ->nullable()
                ->after('principio_activo');

            $table->string('laboratorio', 150)
                ->nullable()
                ->after('grupo_terapeutico');

            $table->string('tipo_producto', 20)
                ->nullable()
                ->after('laboratorio');

            $table->index(
                ['grupo_terapeutico', 'principio_activo'],
                'medicamentos_clasificacion_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('medicamentos', function (Blueprint $table) {
            $table->dropIndex(
                'medicamentos_clasificacion_index'
            );

            $table->dropColumn([
                'grupo_terapeutico',
                'laboratorio',
                'tipo_producto',
            ]);
        });
    }
};
