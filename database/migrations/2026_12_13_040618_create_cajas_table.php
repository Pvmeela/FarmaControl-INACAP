<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cajas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->dateTime('fecha_apertura');
            $table->dateTime('fecha_cierre')->nullable();

            $table->decimal('monto_apertura', 14, 2)->default(0);
            $table->decimal('total_ventas', 14, 2)->default(0);
            $table->decimal('total_efectivo', 14, 2)->default(0);
            $table->decimal('total_debito', 14, 2)->default(0);
            $table->decimal('total_credito', 14, 2)->default(0);
            $table->decimal('total_transferencia', 14, 2)->default(0);

            $table->decimal('efectivo_esperado', 14, 2)->nullable();
            $table->decimal('efectivo_declarado', 14, 2)->nullable();
            $table->decimal('diferencia', 14, 2)->nullable();

            $table->string('estado', 20)->default('abierta');
            $table->text('observaciones_apertura')->nullable();
            $table->text('observaciones_cierre')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'estado']);
            $table->index('fecha_apertura');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cajas');
    }
};
