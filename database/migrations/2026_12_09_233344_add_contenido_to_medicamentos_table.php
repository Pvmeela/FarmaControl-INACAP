<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicamentos', function (Blueprint $table) {
            $table->decimal('cantidad_contenido', 12, 4)
                ->nullable()
                ->after('presentacion');

            $table->string('unidad_contenido', 30)
                ->nullable()
                ->after('cantidad_contenido');
        });
    }

    public function down(): void
    {
        Schema::table('medicamentos', function (Blueprint $table) {
            $table->dropColumn([
                'cantidad_contenido',
                'unidad_contenido',
            ]);
        });
    }
};
