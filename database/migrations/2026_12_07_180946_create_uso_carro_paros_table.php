<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usos_carros_paro', function (Blueprint $table) {
            $table->id();

            $table->foreignId('carro_paro_id')
                ->constrained('carros_paro')
                ->restrictOnDelete();

            $table->foreignId('lote_id')
                ->constrained('lotes')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->unsignedInteger('cantidad');

            $table->string('motivo', 255);

            $table->string('referencia_evento', 100)
                ->nullable();

            $table->text('observaciones')->nullable();

            $table->timestamp('fecha_utilizacion');

            $table->timestamps();

            $table->index([
                'carro_paro_id',
                'fecha_utilizacion',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usos_carros_paro');
    }
};
