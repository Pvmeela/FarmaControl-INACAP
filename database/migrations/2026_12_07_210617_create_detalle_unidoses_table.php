<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalle_unidosis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('preparacion_unidosis_id')->constrained('preparaciones_unidosis')->restrictOnDelete();
            $table->foreignId('medicamento_id')->constrained('medicamentos')->restrictOnDelete();
            $table->foreignId('lote_id')->constrained('lotes')->restrictOnDelete();
            $table->unsignedInteger('cantidad');
            $table->dateTime('horario');
            $table->text('observaciones')->nullable();
            $table->index(['medicamento_id', 'lote_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_unidosis');
    }
};
