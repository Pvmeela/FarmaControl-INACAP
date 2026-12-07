<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ordenes_compra', function (Blueprint $table) {
            $table->id();

            $table->string('numero_orden', 50)->unique();

            $table->foreignId('proveedor_id')
                ->constrained('proveedores')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->enum('entorno', ['privada', 'cesfam']);

            $table->date('fecha_emision');
            $table->date('fecha_entrega_estimada')->nullable();

            $table->enum('estado', [
                'borrador',
                'emitida',
                'recepcion_parcial',
                'recepcion_completa',
                'cancelada'
            ])->default('borrador');

            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('impuesto', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);

            $table->text('observaciones')->nullable();

            $table->timestamps();

            $table->index(['entorno', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ordenes_compra');
    }
};