<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Registro consolidado de cosecha (Etapa 3 - Báscula).
     * batch_uuid es único para garantizar idempotencia extremo a extremo.
     */
    public function up(): void
    {
        Schema::create('registros_cosechas', function (Blueprint $table) {
            $table->id();
            $table->uuid('batch_uuid')->unique();

            $table->foreignId('supervisor_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('numero_cuadrilla', 50);
            $table->string('numero_lote', 50);
            $table->dateTime('fecha_hora_supervisor');
            $table->json('cedulas_cortadores');

            $table->foreignId('conductor_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->unsignedInteger('numero_racimos')->nullable();
            $table->decimal('peso', 10, 2)->nullable();
            $table->dateTime('fecha_hora_conductor')->nullable();

            $table->timestamps();

            $table->index(['numero_lote', 'fecha_hora_supervisor'], 'cosecha_lote_fecha_idx');
            $table->index(['numero_cuadrilla', 'fecha_hora_supervisor'], 'cosecha_cuadrilla_fecha_idx');
            $table->index('fecha_hora_conductor');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registros_cosechas');
    }
};
