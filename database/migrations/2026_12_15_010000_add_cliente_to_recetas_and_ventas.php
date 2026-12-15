<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['recetas', 'ventas'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->foreignId('cliente_id')
                    ->nullable()
                    ->constrained('clientes')
                    ->restrictOnDelete();
            });
        }

        Schema::table('recetas', function (Blueprint $table) {
            $table->unsignedBigInteger('paciente_id')
                ->nullable()->change();

            $table->string('titular_rut', 16)->nullable();
            $table->string('titular_nombres', 150)->nullable();
            $table->string('titular_apellidos', 150)->nullable();
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('recetas')
            ->whereNull('paciente_id')->exists()) {
            throw new \RuntimeException(
                'Existen recetas comerciales. No se puede revertir sin preservar sus datos.'
            );
        }

        Schema::table('recetas', function (Blueprint $table) {
            $table->unsignedBigInteger('paciente_id')
                ->nullable(false)->change();

            $table->dropColumn([
                'titular_rut',
                'titular_nombres',
                'titular_apellidos',
            ]);
        });

        foreach (['recetas', 'ventas'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->dropConstrainedForeignId('cliente_id');
            });
        }
    }
};
