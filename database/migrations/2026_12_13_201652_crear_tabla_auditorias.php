<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auditorias', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('usuario', 150)->nullable();
            $table->string('rol', 100)->nullable();

            $table->string('entorno', 30)->nullable();
            $table->string('modulo', 100);
            $table->string('accion', 100);
            $table->string('metodo', 10);
            $table->string('ruta', 255);
            $table->unsignedSmallInteger('codigo_respuesta');

            $table->string('resultado', 30);
            $table->boolean('sensible')->default(false);

            $table->timestamp('created_at')->useCurrent();

            $table->index(['entorno', 'created_at']);
            $table->index(['user_id', 'created_at']);
            $table->index(['modulo', 'accion']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditorias');
    }
};
