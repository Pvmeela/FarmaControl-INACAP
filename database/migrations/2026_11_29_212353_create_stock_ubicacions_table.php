<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_ubicaciones', function (Blueprint $table) {
            $table->id();

            $table->foreignId('lote_id')
                ->constrained('lotes')
                ->restrictOnDelete();

            $table->foreignId('ubicacion_id')
                ->constrained('ubicaciones')
                ->restrictOnDelete();

            $table->unsignedInteger('cantidad')->default(0);

            $table->timestamps();

            $table->unique([
                'lote_id',
                'ubicacion_id'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_ubicaciones');
    }
};