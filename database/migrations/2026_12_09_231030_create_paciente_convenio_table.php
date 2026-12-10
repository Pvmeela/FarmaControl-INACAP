<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paciente_convenio', function (Blueprint $table) {
            $table->id();

            $table->foreignId('paciente_id')
                ->constrained('pacientes')
                ->restrictOnDelete();

            $table->foreignId('convenio_id')
                ->constrained('convenios')
                ->restrictOnDelete();

            $table->string('numero_afiliacion', 100)
                ->nullable();

            $table->date('fecha_inicio');
            $table->date('fecha_termino')->nullable();

            $table->boolean('activo')->default(true);

            $table->timestamps();

            $table->unique([
                'paciente_id',
                'convenio_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paciente_convenio');
    }
};
