<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tipo de registro de campo: por malla (racimos) o por timbos.
     * numero_timbos solo aplica cuando tipo = timbo.
     */
    public function up(): void
    {
        Schema::table('registros_cosechas', function (Blueprint $table) {
            $table->string('tipo', 20)->nullable()->after('peso');
            $table->unsignedInteger('numero_timbos')->nullable()->after('tipo');
        });
    }

    public function down(): void
    {
        Schema::table('registros_cosechas', function (Blueprint $table) {
            $table->dropColumn(['tipo', 'numero_timbos']);
        });
    }
};
