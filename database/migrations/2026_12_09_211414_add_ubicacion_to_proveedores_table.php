<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proveedores', function (Blueprint $table) {
            $table->string('numero_direccion', 20)
                ->nullable()
                ->after('direccion');

            $table->string('complemento_direccion', 100)
                ->nullable()
                ->after('numero_direccion');
        });
    }

    public function down(): void
    {
        Schema::table('proveedores', function (Blueprint $table) {
            $table->dropColumn([
                'numero_direccion',
                'complemento_direccion',
            ]);
        });
    }
};
