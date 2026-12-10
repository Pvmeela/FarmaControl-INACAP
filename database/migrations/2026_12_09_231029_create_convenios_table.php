<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('convenios', function (Blueprint $table) {
            $table->id();

            $table->string('nombre', 150);
            $table->string('institucion', 150);

            $table->enum('tipo', [
                'comercial',
                'isapre',
                'seguro_complementario',
            ]);

            $table->decimal('porcentaje', 5, 2);

            $table->date('fecha_inicio');
            $table->date('fecha_termino')->nullable();

            $table->text('descripcion')->nullable();

            $table->boolean('activo')->default(true);

            $table->timestamps();

            $table->index(['tipo', 'activo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('convenios');
    }
};
