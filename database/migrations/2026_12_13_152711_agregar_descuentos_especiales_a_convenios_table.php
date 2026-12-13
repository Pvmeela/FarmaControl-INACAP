<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('convenios', function (Blueprint $table) {
            $table->enum('tipo', [
                'comercial',
                'isapre',
                'seguro_complementario',
                'descuento_especial',
            ])->change();
        });
    }

    public function down(): void
    {
        if (DB::table('convenios')
            ->where('tipo', 'descuento_especial')
            ->exists()) {
            throw new RuntimeException(
                'No se puede revertir mientras existan descuentos especiales.'
            );
        }

        Schema::table('convenios', function (Blueprint $table) {
            $table->enum('tipo', [
                'comercial',
                'isapre',
                'seguro_complementario',
            ])->change();
        });
    }
};
