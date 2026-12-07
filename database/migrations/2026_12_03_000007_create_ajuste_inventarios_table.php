<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ajustes_inventario', function (Blueprint $table) {
            $table->id();

            $table->foreignId('lote_id')
                ->constrained('lotes')
                ->restrictOnDelete();

            $table->foreignId('ubicacion_id')
                ->constrained('ubicaciones')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('autorizado_por')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->enum('entorno', [
                'privada',
                'cesfam',
            ]);

            $table->unsignedInteger('stock_sistema');
            $table->unsignedInteger('stock_fisico');
            $table->bigInteger('diferencia');

            $table->string('motivo', 255);
            $table->text('observaciones')->nullable();

            $table->enum('estado', [
                'pendiente',
                'aprobado',
                'rechazado',
            ])->default('pendiente');

            $table->text('motivo_resolucion')->nullable();

            $table->timestamp('fecha_resolucion')->nullable();

            $table->timestamps();

            $table->index(['entorno', 'estado']);
            $table->index(['lote_id', 'ubicacion_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ajustes_inventario');
    }
};
