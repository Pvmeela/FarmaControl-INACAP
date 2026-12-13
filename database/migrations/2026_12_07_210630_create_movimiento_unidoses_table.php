<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos_unidosis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('detalle_unidosis_id')->constrained('detalle_unidosis')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->enum('tipo', ['preparacion', 'validacion', 'entrega', 'devolucion', 'cancelacion']);
            $table->unsignedInteger('cantidad');
            $table->string('motivo', 255);
            $table->dateTime('fecha_movimiento');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_unidosis');
    }
};
