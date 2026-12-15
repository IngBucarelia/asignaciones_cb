<?php

namespace Database\Seeders;

use App\Models\RegistroCosecha;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Datos de PRUEBA para ver cómo se ve la vista del admin agrupada por carro:
 * 10 órdenes de HOY para un solo vehículo (placa PRU123), cada una con
 * 3 cédulas de cortadores y mezcla de tipo malla / timbos.
 *
 * Es idempotente (mismos batch_uuid): correrlo dos veces actualiza las
 * mismas 10 filas en vez de duplicarlas.
 *
 * Ejecutar manualmente con:
 *   php artisan db:seed --class=RegistrosPruebaVistaSeeder
 */
class RegistrosPruebaVistaSeeder extends Seeder
{
    public function run(): void
    {
        $supervisor = User::firstOrCreate(
            ['email' => 'supervisor@cosecha.test'],
            ['name' => 'Supervisor de Campo', 'role' => User::ROLE_SUPERVISOR, 'password' => 'password']
        );

        $conductor = User::firstOrCreate(
            ['email' => 'conductor@cosecha.test'],
            ['name' => 'Conductor de Campo', 'role' => User::ROLE_CONDUCTOR, 'placa' => 'PRU123', 'password' => 'password']
        );

        $placa = 'PRU123';
        $inicio = now()->startOfDay()->addHours(6);

        // lote, cuadrilla, tipo, racimos, timbos (peso se calcula por orden)
        $ordenes = [
            ['15',  '12', 'malla', 120, 0],
            ['23',  '12', 'timbo', 45,  18],
            ['100', '10', 'malla', 98,  0],
            ['10',  '15', 'timbo', 60,  22],
            ['200', '12', 'malla', 150, 0],
            ['45',  '11', 'timbo', 38,  12],
            ['67',  '13', 'malla', 110, 0],
            ['89',  '12', 'timbo', 52,  20],
            ['120', '14', 'malla', 135, 0],
            ['150', '15', 'timbo', 70,  25],
        ];

        foreach ($ordenes as $i => [$lote, $cuadrilla, $tipo, $racimos, $timbos]) {
            $cedulas = [];
            for ($j = 0; $j < 3; $j++) {
                $cedulas[] = (string) (1098760001 + $i * 10 + $j);
            }

            RegistroCosecha::updateOrCreate(
                ['batch_uuid' => sprintf('00000000-0000-4000-8000-%012d', $i + 1)],
                [
                    'supervisor_id' => $supervisor->id,
                    'numero_lote' => $lote,
                    'numero_cuadrilla' => $cuadrilla,
                    'fecha_hora_supervisor' => $inicio->copy()->addMinutes($i * 37),
                    'cedulas_cortadores' => $cedulas,
                    'conductor_id' => $conductor->id,
                    'tipo' => $tipo,
                    'numero_racimos' => $racimos,
                    'numero_timbos' => $timbos,
                    'peso' => round($racimos * 38.5 + $timbos * 12.25, 2),
                    'placa' => $placa,
                    'fecha_hora_conductor' => $inicio->copy()->addMinutes($i * 37 + 18),
                ]
            );
        }
    }
}
