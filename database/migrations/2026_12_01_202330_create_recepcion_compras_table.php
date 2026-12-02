<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recepciones_compra', function (Blueprint $table) {
            $table->id();

            $table->foreignId('detalle_orden_compra_id')
                ->constrained('detalle_ordenes_compra')
                ->restrictOnDelete();

            $table->foreignId('lote_id')
                ->constrained('lotes')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->unsignedInteger('cantidad_recibida');

            $table->date('fecha_recepcion');

            $table->string('numero_documento', 100)->nullable();

            $table->text('observaciones')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recepciones_compra');
    }
};