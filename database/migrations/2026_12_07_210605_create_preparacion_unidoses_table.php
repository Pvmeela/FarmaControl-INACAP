<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('preparaciones_unidosis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carro_unidosis_id')->constrained('carros_unidosis')->restrictOnDelete();
            $table->foreignId('paciente_id')->constrained('pacientes')->restrictOnDelete();
            $table->foreignId('receta_id')->constrained('recetas')->restrictOnDelete();
            $table->foreignId('dispensacion_id')->nullable()->unique()->constrained('dispensaciones')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('validado_por')->nullable()->constrained('users')->restrictOnDelete();
            $table->date('fecha_programada');
            $table->timestamp('fecha_validacion')->nullable();
            $table->enum('estado', ['borrador', 'preparada', 'validada', 'entregada', 'cancelada'])->default('borrador');
            $table->text('observaciones')->nullable();
            $table->index(['receta_id', 'estado']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preparaciones_unidosis');
    }
};
