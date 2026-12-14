<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('programas_salud', function (Blueprint $table) {
            $table->unsignedInteger('codigo_ges')->nullable()->unique();
            $table->string('fuente', 255)->nullable();
        });
    }
    public function down(): void {
        Schema::table('programas_salud', function (Blueprint $table) {
            $table->dropUnique(['codigo_ges']);
            $table->dropColumn(['codigo_ges','fuente']);
        });
    }
};
