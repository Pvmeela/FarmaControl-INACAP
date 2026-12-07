<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalle_ordenes_compra', function (Blueprint $table) {
            $table->id();

            $table->foreignId('orden_compra_id')
                ->constrained('ordenes_compra')
                ->restrictOnDelete();

            $table->foreignId('medicamento_id')
                ->constrained('medicamentos')
                ->restrictOnDelete();

            $table->unsignedInteger('cantidad_solicitada');
            $table->unsignedInteger('cantidad_recibida')->default(0);

            $table->decimal('precio_unitario', 14, 2);
            $table->decimal('subtotal', 14, 2);

            $table->text('observaciones')->nullable();

            $table->timestamps();

            $table->unique([
                'orden_compra_id',
                'medicamento_id'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_ordenes_compra');
    }
};