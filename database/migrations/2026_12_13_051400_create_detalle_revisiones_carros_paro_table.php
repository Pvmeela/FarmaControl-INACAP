<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalle_revisiones_carros_paro', function (Blueprint $table) {
            $table->id();

            $table->foreignId('revision_carro_paro_id')
                ->constrained('revisiones_carros_paro')
                ->restrictOnDelete();

            $table->foreignId('medicamento_id')
                ->constrained('medicamentos')
                ->restrictOnDelete();

            $table->unsignedInteger('stock_sistema');
            $table->unsignedInteger('stock_fisico');
            $table->bigInteger('diferencia');

            $table->unsignedInteger('stock_util');
            $table->unsignedInteger('stock_vencido');
            $table->unsignedInteger('stock_proximo_vencer');

            $table->unsignedInteger('cantidad_minima');
            $table->unsignedInteger('cantidad_objetivo');

            $table->text('observaciones')->nullable();

            $table->timestamps();

            $table->unique([
                'revision_carro_paro_id',
                'medicamento_id',
            ], 'revision_carro_medicamento_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_revisiones_carros_paro');
    }
};
