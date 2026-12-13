<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revisiones_carros_paro', function (Blueprint $table) {
            $table->id();

            $table->foreignId('carro_paro_id')
                ->constrained('carros_paro')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('responsable_nombre');
            $table->string('responsable_rut', 20)->nullable();
            $table->string('responsable_rol', 100);

            $table->timestamp('fecha_revision');

            $table->string('sello_anterior', 100)->nullable();
            $table->string('sello_nuevo', 100)->nullable();

            $table->boolean('sello_integro');
            $table->boolean('limpieza_conforme');
            $table->boolean('orden_conforme');
            $table->boolean('envases_conformes');
            $table->boolean('vencimientos_conformes');
            $table->boolean('stock_conforme');

            $table->enum('resultado', [
                'conforme',
                'con_observaciones',
                'no_conforme',
            ]);

            $table->text('observaciones')->nullable();

            $table->timestamps();

            $table->index([
                'carro_paro_id',
                'fecha_revision',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revisiones_carros_paro');
    }
};
