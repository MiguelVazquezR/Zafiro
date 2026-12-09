<?php

namespace Tests\Feature;

use Database\Seeders\ProduccionDataSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Verifica que los datos reales de producción se importen completos,
 * con sus IDs originales y sin duplicarse al correr el seeder varias veces.
 */
class ProduccionDataSeederTest extends TestCase
{
    use DatabaseTransactions;

    private function sembrar(): void
    {
        $this->seed(ProduccionDataSeeder::class);
    }

    public function test_importa_los_usuarios_reales_de_produccion(): void
    {
        $this->sembrar();

        $usuarios = DB::table('users')->whereIn('id', [1, 2, 3])->orderBy('id')->get();

        $this->assertCount(3, $usuarios);
        $this->assertSame('admin@ingenieriazafiro.com', $usuarios[0]->email);
        $this->assertSame('miguel@test.com', $usuarios[1]->email);
        $this->assertSame('eli@ingenieriazafiro.com', $usuarios[2]->email);
        $this->assertSame('Miguel DTW', $usuarios[1]->name);

        foreach ($usuarios as $usuario) {
            $this->assertNotNull($usuario->email_verified_at);
            // El hash de producción no es reversible: el seeder asigna una
            // contraseña local conocida para poder iniciar sesión.
            $this->assertTrue(Hash::check(env('LOCAL_USER_PASSWORD', '123123123'), $usuario->password));
        }
    }

    public function test_importa_la_cotizacion_autorizada_de_produccion(): void
    {
        $this->sembrar();

        $cotizacion = DB::table('quotes')->where('id', 1)->first();
        $this->assertNotNull($cotizacion);
        $this->assertSame('Yolanda Aguilar Rodriguez', $cotizacion->client);
        $this->assertSame('Autorizada', $cotizacion->status);
        $this->assertEquals(3500, $cotizacion->price);
    }

    public function test_no_duplica_registros_al_sembrar_varias_veces(): void
    {
        $this->sembrar();
        $this->sembrar();

        $this->assertSame(3, DB::table('users')->whereIn('id', [1, 2, 3])->count());
        $this->assertSame(1, DB::table('quotes')->where('id', 1)->count());
    }

    public function test_el_modulo_cobros_e_iva_ya_no_existe_en_la_base(): void
    {
        foreach ([
            'finance_services',
            'finance_invoices',
            'finance_entries',
            'finance_payments',
            'finance_expenses',
        ] as $tabla) {
            $this->assertFalse(Schema::hasTable($tabla), "La tabla {$tabla} debió eliminarse.");
        }

        // El panel financiero sigue siendo la única fuente de datos.
        $this->assertTrue(Schema::hasTable('finance_panel_states'));
        $this->assertTrue(Schema::hasTable('finance_panel_transactions'));
    }

    public function test_el_database_seeder_crea_la_cuenta_de_desarrollo_sin_duplicar(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(1, DB::table('users')->where('email', 'admin@ingenieriazafiro.com')->count());
        $this->assertSame(1, DB::table('users')->where('email', 'angel@gmail.com')->count());
    }

    public function test_no_importa_sesiones_ni_toca_el_historial_de_migraciones(): void
    {
        $sesionesAntes = DB::table('sessions')->count();
        $migracionesAntes = DB::table('migrations')->count();

        $this->sembrar();

        // Las sesiones del dump son visitas de bots, no se copian.
        $this->assertSame($sesionesAntes, DB::table('sessions')->count());
        // El historial de migraciones es el local, no el de producción.
        $this->assertSame($migracionesAntes, DB::table('migrations')->count());
    }
}
