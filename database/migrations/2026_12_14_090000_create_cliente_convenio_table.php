<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cliente_convenio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')
                ->constrained('clientes')
                ->restrictOnDelete();

            $table->foreignId('convenio_id')
                ->constrained('convenios')
                ->restrictOnDelete();

            $table->date('fecha_inicio');
            $table->date('fecha_termino')->nullable();
            $table->string('numero_afiliacion', 100)->nullable();
            $table->string('documento_acreditacion', 150)->nullable();
            $table->boolean('acreditado')->default(false);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['cliente_id', 'convenio_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cliente_convenio');
    }
};
