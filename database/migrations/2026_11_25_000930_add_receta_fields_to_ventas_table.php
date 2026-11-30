<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $table) {

            $table->foreignId('paciente_id')
                ->nullable()
                ->constrained('pacientes')
                ->restrictOnDelete();

            $table->foreignId('receta_id')
                ->nullable()
                ->constrained('recetas')
                ->restrictOnDelete();

            $table->foreignId('autorizado_por')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('fecha_autorizacion')
                ->nullable();

            $table->index(
                ['receta_id', 'fecha_venta'],
                'ventas_receta_fecha_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table) {

            $table->dropIndex('ventas_receta_fecha_idx');

            $table->dropConstrainedForeignId('paciente_id');

            $table->dropConstrainedForeignId('receta_id');

            $table->dropConstrainedForeignId('autorizado_por');

            $table->dropColumn('fecha_autorizacion');
        });
    }
};