<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('clientes_facturacion', function (Blueprint $table) {
            $table->id();
            $table->string('rut', 16)->unique();
            foreach (['razon_social','giro','direccion','comuna'] as $campo) $table->string($campo,150);
            $table->string('correo',254)->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('clientes_facturacion'); }
};
