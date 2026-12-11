<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Crea los usuarios base del sistema.
     *
     * Contraseña inicial para todos: "password"
     * (cámbiela después del primer ingreso en producción).
     *
     * Ejecutar manualmente con:
     *   php artisan migrate --seed
     */
    public function run(): void
    {
        $usuarios = [
            [
                'name' => 'Administrador',
                'email' => 'admin@cosecha.test',
                'role' => User::ROLE_ADMIN,
            ],
            [
                'name' => 'Supervisor de Campo',
                'email' => 'supervisor@cosecha.test',
                'role' => User::ROLE_SUPERVISOR,
            ],
            [
                'name' => 'Conductor de Campo',
                'email' => 'conductor@cosecha.test',
                'role' => User::ROLE_CONDUCTOR,
            ],
            [
                'name' => 'Operador de Báscula',
                'email' => 'bascula@cosecha.test',
                'role' => User::ROLE_BASCULA,
            ],
        ];

        foreach ($usuarios as $datos) {
            User::updateOrCreate(
                ['email' => $datos['email']],
                $datos + ['password' => 'password']
            );
        }
    }
}
