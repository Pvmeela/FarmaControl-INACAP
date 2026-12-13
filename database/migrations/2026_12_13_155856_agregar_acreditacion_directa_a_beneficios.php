<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('convenios', function (Blueprint $table) {
            $table->string('modalidad_acreditacion', 20)
                ->default('afiliacion');

            $table->string('documento_acreditacion', 50)
                ->nullable();
        });

        Schema::table('ventas', function (Blueprint $table) {
            $table->string('beneficio_modalidad', 20)
                ->nullable();

            $table->string('beneficio_documento', 50)
                ->nullable();

            $table->boolean('beneficio_acreditado')
                ->default(false);

            $table->foreignId('beneficio_verificado_por')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('beneficio_fecha_verificacion')
                ->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->dropConstrainedForeignId(
                'beneficio_verificado_por'
            );

            $table->dropColumn([
                'beneficio_modalidad',
                'beneficio_documento',
                'beneficio_acreditado',
                'beneficio_fecha_verificacion',
            ]);
        });

        Schema::table('convenios', function (Blueprint $table) {
            $table->dropColumn([
                'modalidad_acreditacion',
                'documento_acreditacion',
            ]);
        });
    }
};