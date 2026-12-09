<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Primero se importan los datos reales de producción (solo en local) y
     * después se completan las cuentas de desarrollo que falten. Todo es
     * idempotente, así que se puede correr varias veces sin duplicar nada.
     */
    public function run(): void
    {
        if (! app()->environment('production')) {
            $this->call(ProduccionDataSeeder::class);
        }

        $cuentas = [
            ['name' => 'Admin', 'email' => 'admin@ingenieriazafiro.com', 'password' => '123123123'],
            ['name' => 'Angel', 'email' => 'angel@gmail.com', 'password' => '321321321'],
        ];

        foreach ($cuentas as $cuenta) {
            User::firstOrCreate(
                ['email' => $cuenta['email']],
                [
                    'name' => $cuenta['name'],
                    'password' => bcrypt($cuenta['password']),
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}

