<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cajas', function (Blueprint $table) {
            $table->string('responsable_nombre', 255)->nullable();
            $table->string('responsable_rut', 15)->nullable();
            $table->string('responsable_rol', 100)->nullable();

            $table->foreignId('cerrado_por')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('cierre_nombre', 255)->nullable();
            $table->string('cierre_rut', 15)->nullable();
            $table->string('cierre_rol', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cajas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cerrado_por');

            $table->dropColumn([
                'responsable_nombre',
                'responsable_rut',
                'responsable_rol',
                'cierre_nombre',
                'cierre_rut',
                'cierre_rol',
            ]);
        });
    }
};
