<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Los catálogos de lotes y cortadores no se eliminan físicamente:
     * se desactivan para conservar la trazabilidad de los registros.
     */
    public function up(): void
    {
        Schema::table('lotes', function (Blueprint $table) {
            $table->boolean('activo')->default(true);
        });

        Schema::table('cortadores', function (Blueprint $table) {
            $table->boolean('activo')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('lotes', function (Blueprint $table) {
            $table->dropColumn('activo');
        });

        Schema::table('cortadores', function (Blueprint $table) {
            $table->dropColumn('activo');
        });
    }
};
