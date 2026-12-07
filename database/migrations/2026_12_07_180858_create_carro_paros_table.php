<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carros_paro', function (Blueprint $table) {
            $table->id();

            $table->foreignId('ubicacion_id')
                ->unique()
                ->constrained('ubicaciones')
                ->restrictOnDelete();

            $table->string('servicio', 150);

            $table->enum('estado', [
                'operativo',
                'revision',
                'inactivo',
            ])->default('revision');

            $table->text('observaciones')->nullable();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamps();

            $table->index('estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carros_paro');
    }
};
