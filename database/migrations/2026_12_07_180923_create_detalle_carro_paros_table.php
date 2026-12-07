<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalle_carros_paro', function (Blueprint $table) {
            $table->id();

            $table->foreignId('carro_paro_id')
                ->constrained('carros_paro')
                ->restrictOnDelete();

            $table->foreignId('medicamento_id')
                ->constrained('medicamentos')
                ->restrictOnDelete();

            $table->unsignedInteger('cantidad_minima');

            $table->unsignedInteger('cantidad_objetivo');

            $table->boolean('activo')->default(true);

            $table->text('observaciones')->nullable();

            $table->timestamps();

            $table->unique([
                'carro_paro_id',
                'medicamento_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_carros_paro');
    }
};
