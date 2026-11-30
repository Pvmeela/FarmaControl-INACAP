<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lotes', function (Blueprint $table) {
            $table->string('entorno', 20)
                ->nullable()
                ->after('medicamento_id');

            $table->index('entorno');

            $table->unique([
                'medicamento_id',
                'numero_lote',
                'entorno',
            ]);
        });

        Schema::table('lotes', function (Blueprint $table) {
            $table->dropUnique([
                'medicamento_id',
                'numero_lote',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('lotes', function (Blueprint $table) {
            $table->unique([
                'medicamento_id',
                'numero_lote',
            ]);
        });

        Schema::table('lotes', function (Blueprint $table) {
            $table->dropUnique([
                'medicamento_id',
                'numero_lote',
                'entorno',
            ]);

            $table->dropIndex(['entorno']);
            $table->dropColumn('entorno');
        });
    }
};