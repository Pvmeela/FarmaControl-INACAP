<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transferencia_inventarios', function (Blueprint $table) {
            $table->id();

            $table->foreignId('lote_id')
                ->constrained('lotes')
                ->restrictOnDelete();

            $table->foreignId('ubicacion_origen_id')
                ->constrained('ubicaciones')
                ->restrictOnDelete();

            $table->foreignId('ubicacion_destino_id')
                ->constrained('ubicaciones')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('entorno', 20);

            $table->unsignedInteger('cantidad');

            $table->unsignedInteger('stock_origen_anterior');
            $table->unsignedInteger('stock_origen_posterior');

            $table->unsignedInteger('stock_destino_anterior');
            $table->unsignedInteger('stock_destino_posterior');

            $table->string('motivo', 255);

            $table->timestamps();

            $table->index(['entorno', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transferencia_inventarios');
    }
};
