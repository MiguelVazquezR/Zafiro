<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Importa a la base local de pruebas los datos reales del sitio en producción
 * (dump `dtwcommx_ingenieriazafiro.sql`, phpMyAdmin / MySQL 5.7).
 *
 * Qué sí se importa: usuarios (3) y cotizaciones (1), conservando sus IDs
 * originales.
 *
 * Qué NO se importa a propósito:
 *  - `sessions`: son visitas de bots (SiteChecker, visionheight) sin valor.
 *  - `migrations`: la base local ya tiene su propio historial.
 *  - `media`, `messages`, `subdivisions`, `batches`, `works`: venían vacías
 *    en el dump.
 *  - El módulo "Cobros e IVA" (tablas `finance_services`, `finance_invoices`,
 *    `finance_entries`, `finance_payments`, `finance_expenses`) se eliminó de
 *    la aplicación: el panel financiero (`finance_panel_*`) es ahora la única
 *    fuente de datos financieros.
 *
 * Es idempotente: se puede ejecutar las veces que haga falta.
 *
 * Uso:  php artisan db:seed --class=ProduccionDataSeeder
 */
class ProduccionDataSeeder extends Seeder
{
    /**
     * Contraseña que se asigna a los usuarios importados.
     *
     * El hash de producción no se puede revertir, así que sin esto nadie
     * podría iniciar sesión en el entorno local. Se puede cambiar con la
     * variable de entorno LOCAL_USER_PASSWORD.
     */
    protected string $contrasenaLocal;

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException(
                'ProduccionDataSeeder es solo para entornos locales de prueba.'
            );
        }

        $this->contrasenaLocal = (string) env('LOCAL_USER_PASSWORD', '123123123');

        DB::transaction(function () {
            $this->importarUsuarios();
            $this->importarCotizaciones();
        });

        // Fuera de la transacción: en MySQL un ALTER TABLE provoca un commit
        // implícito y rompería la transacción abierta.
        $this->ajustarAutoIncrementos();

        $this->resumen();
    }

    /**
     * Usuarios originales del sitio (incluye a Eli y Miguel DTW).
     */
    protected function importarUsuarios(): void
    {
        $usuarios = [
            [
                'id' => 1,
                'name' => 'Admin',
                'email' => 'admin@ingenieriazafiro.com',
                'email_verified_at' => '2023-09-27 01:48:38',
                'created_at' => '2023-09-27 01:48:38',
                'updated_at' => '2023-09-27 01:48:38',
            ],
            [
                'id' => 2,
                'name' => 'Miguel DTW',
                'email' => 'miguel@test.com',
                'email_verified_at' => '2023-09-27 01:48:38',
                'created_at' => '2023-09-27 01:48:38',
                'updated_at' => '2026-05-08 01:33:36',
            ],
            [
                'id' => 3,
                'name' => 'Eli',
                'email' => 'eli@ingenieriazafiro.com',
                'email_verified_at' => '2023-09-27 01:48:38',
                'created_at' => '2023-09-27 01:48:38',
                'updated_at' => '2023-09-27 01:48:38',
            ],
        ];

        // Producción guarda `two_factor_confirmed_at`, pero en local la
        // confirmación de 2FA está desactivada (config/fortify.php), así que
        // solo se envían las columnas que realmente existen en esta base.
        $columnas = Schema::getColumnListing('users');

        foreach ($usuarios as $usuario) {
            $fila = $usuario + [
                'password' => bcrypt($this->contrasenaLocal),
                // El token de "recordarme" de producción no se copia:
                // sería una credencial válida dentro de la base local.
                'remember_token' => null,
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
                'current_team_id' => null,
                'profile_photo_path' => null,
            ];

            DB::table('users')->updateOrInsert(
                ['id' => $usuario['id']],
                array_intersect_key($fila, array_flip($columnas))
            );
        }
    }

    /**
     * Cotización autorizada de Yolanda Aguilar (2024).
     */
    protected function importarCotizaciones(): void
    {
        DB::table('quotes')->updateOrInsert(['id' => 1], [
            'id' => 1,
            'name' => 'Deslinde de area de balastro',
            'client' => 'Yolanda Aguilar Rodriguez',
            'description' => 'Delimitación de area invadida por el vecino de la parcela 343.',
            'status' => 'Autorizada',
            'price' => 3500,
            'payment_conditions' => 'Pago a una sola exhibición',
            'created_at' => '2024-06-04 17:46:02',
            'updated_at' => '2026-05-13 01:26:15',
        ]);
    }

    /**
     * Mantiene los AUTO_INCREMENT tal como estaban en producción, para que
     * los nuevos registros no reutilicen IDs históricos.
     */
    protected function ajustarAutoIncrementos(): void
    {
        // Dentro de una transacción (por ejemplo en pruebas con
        // DatabaseTransactions) un ALTER TABLE haría commit implícito y
        // rompería la transacción, así que simplemente se omite.
        if (DB::transactionLevel() > 0) {
            return;
        }

        $tablas = [
            'users' => 4,
            'quotes' => 2,
        ];

        foreach ($tablas as $tabla => $siguiente) {
            if (DB::getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE `{$tabla}` AUTO_INCREMENT = {$siguiente}");
            }
        }
    }

    protected function resumen(): void
    {
        if (! isset($this->command)) {
            return;
        }

        $this->command->table(
            ['Tabla', 'Registros totales'],
            [
                ['users', DB::table('users')->count()],
                ['quotes', DB::table('quotes')->count()],
            ]
        );

        $this->command->info(
            'Datos de producción importados. Contraseña local de Admin/Eli/Miguel: '.$this->contrasenaLocal
        );
    }
}
