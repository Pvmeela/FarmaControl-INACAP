<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->foreignId('convenio_id')
                ->nullable()
                ->constrained('convenios')
                ->restrictOnDelete();

            $table->string('beneficio_tipo', 30)
                ->nullable();

            $table->string('beneficio_institucion', 150)
                ->nullable();

            $table->decimal('beneficio_porcentaje', 5, 2)
                ->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('convenio_id');

            $table->dropColumn([
                'beneficio_tipo',
                'beneficio_institucion',
                'beneficio_porcentaje',
            ]);
        });
    }
};
