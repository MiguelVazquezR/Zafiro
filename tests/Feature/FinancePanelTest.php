<?php

namespace Tests\Feature;

use App\Models\FinancePanelAccount;
use App\Models\FinancePanelCategory;
use App\Models\FinancePanelClient;
use App\Models\FinancePanelProject;
use App\Models\FinancePanelRecurringExpense;
use App\Models\FinancePanelState;
use App\Models\FinancePanelTransaction;
use App\Models\User;
use App\Services\FinancePanelRepository;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FinancePanelTest extends TestCase
{
    use DatabaseTransactions;

    private function usuarioVerificado(): User
    {
        $user = User::query()->first() ?? User::factory()->create();

        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return $user;
    }

    /**
     * Documento de prueba con todas las entidades y una pareja de traspaso
     * entre ámbitos (empresa → personal).
     */
    private function documento(): array
    {
        return [
            'version' => 1,
            'meta' => ['empresa' => 'Ingeniería Zafiro', 'moneda' => 'MXN', 'demostracion' => true],
            'clientes' => [[
                'id' => 'cli_prueba',
                'nombre' => 'Constructora del Norte',
                'rfc' => 'CNO850214AB1',
                'contacto' => 'Ing. Laura Méndez',
                'telefono' => '81 5555 1200',
                'notas' => 'Cliente de prueba',
            ]],
            'proyectos' => [[
                'id' => 'pro_prueba',
                'nombre' => 'Edificio Norte',
                'clienteId' => 'cli_prueba',
                'estado' => 'en_curso',
                'presupuesto' => 480000,
                'fechaInicio' => '2026-01-15',
                'notas' => 'Memorias y supervisión',
                'anticipoInicial' => 120000,
                'fechaAceptacion' => '2026-01-10',
            ]],
            'cuentas' => [
                [
                    'id' => 'cta_banco',
                    'nombre' => 'BBVA empresarial',
                    'tipo' => 'banco',
                    'banco' => 'BBVA',
                    'clabe' => '012580001234567890',
                    'saldoInicial' => 180000,
                    'limiteCredito' => 0,
                    'ambito' => 'empresa',
                    'esPrincipal' => true,
                ],
                [
                    'id' => 'cta_personal',
                    'nombre' => 'Cuenta personal',
                    'tipo' => 'efectivo',
                    'banco' => '',
                    'clabe' => '',
                    'saldoInicial' => 5000,
                    'limiteCredito' => 0,
                    'ambito' => 'personal',
                    'esPrincipal' => false,
                ],
            ],
            'categoriasIngreso' => [
                ['id' => 'cat_anticipo', 'nombre' => 'Anticipo de proyecto', 'ambito' => 'ambos'],
            ],
            'categoriasEgreso' => [
                ['id' => 'cat_nomina', 'nombre' => 'Nómina y honorarios', 'ambito' => 'empresa'],
            ],
            'gastosRecurrentes' => [[
                'id' => 'rec_renta',
                'nombre' => 'Renta oficina',
                'importe' => 12000,
                'cuentaId' => 'cta_banco',
                'categoriaId' => 'cat_nomina',
            ]],
            'movimientos' => [
                [
                    'id' => 'mov_ingreso',
                    'tipo' => 'ingreso',
                    'fecha' => '2026-01-20',
                    'importe' => 139200,
                    'iva' => 19200,
                    'cuentaId' => 'cta_banco',
                    'categoriaId' => 'cat_anticipo',
                    'proyectoId' => 'pro_prueba',
                    'clienteId' => 'cli_prueba',
                    'referencia' => 'FAC-1001',
                    'descripcion' => 'Anticipo 25% Edificio Norte',
                    'requiereFactura' => true,
                    'facturado' => true,
                ],
                [
                    'id' => 'mov_traspaso_salida',
                    'tipo' => 'transferencia',
                    'fecha' => '2026-02-10',
                    'importe' => 90000,
                    'cuentaId' => 'cta_banco',
                    'cuentaDestinoId' => 'cta_personal',
                    'descripcion' => 'Retiro de socio',
                    'grupoTransferenciaId' => 'grp_prueba',
                    'conceptoTraspaso' => 'retiro',
                    'esRetiroSocio' => true,
                    'excluirResultados' => true,
                ],
                [
                    'id' => 'mov_renta',
                    'tipo' => 'egreso',
                    'fecha' => '2026-02-28',
                    'importe' => 12000,
                    'cuentaId' => 'cta_banco',
                    'categoriaId' => 'cat_nomina',
                    'recurrenteId' => 'rec_renta',
                    'descripcion' => 'Renta oficina',
                ],
            ],
        ];
    }

    private function guardarDocumento(array $payload, ?User $user = null): void
    {
        $this->actingAs($user ?? $this->usuarioVerificado())
            ->putJson(route('finanzas.panel.state.update'), ['payload' => $payload])
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    private function vaciarPanel(): void
    {
        FinancePanelTransaction::query()->delete();
        FinancePanelRecurringExpense::query()->delete();
        FinancePanelProject::query()->delete();
        FinancePanelCategory::query()->delete();
        FinancePanelClient::query()->delete();
        FinancePanelAccount::query()->delete();
    }

    public function test_el_panel_requiere_autenticacion(): void
    {
        $this->get(route('finanzas.panel'))->assertRedirect(route('login'));
    }

    public function test_el_panel_se_renderiza_con_el_estado_del_servidor(): void
    {
        $this->actingAs($this->usuarioVerificado())
            ->get(route('finanzas.panel'))
            ->assertOk()
            ->assertSee('Finanzas', false)
            ->assertSee('__FINANZAS_ESTADO__', false)
            ->assertSee('__FINANZAS_URL_ESTADO__', false);
    }

    public function test_el_documento_se_guarda_en_tablas_normalizadas(): void
    {
        $user = $this->usuarioVerificado();
        $this->guardarDocumento($this->documento(), $user);

        $cliente = FinancePanelClient::query()->where('panel_id', 'cli_prueba')->firstOrFail();
        $this->assertSame('Constructora del Norte', $cliente->name);
        $this->assertSame('CNO850214AB1', $cliente->rfc);

        $this->assertDatabaseHas('finance_panel_projects', [
            'panel_id' => 'pro_prueba',
            'client_id' => $cliente->id,
            'budget' => 480000,
            'status' => 'en_curso',
        ]);

        $this->assertDatabaseHas('finance_panel_accounts', [
            'panel_id' => 'cta_banco',
            'scope' => 'empresa',
            'is_primary' => true,
        ]);

        $this->assertDatabaseHas('finance_panel_categories', [
            'panel_id' => 'cat_nomina',
            'type' => 'egreso',
            'scope' => 'empresa',
        ]);

        $this->assertDatabaseHas('finance_panel_recurring_expenses', [
            'panel_id' => 'rec_renta',
            'amount' => 12000,
        ]);

        // El movimiento queda ligado por llaves foráneas a proyecto y cliente.
        $ingreso = FinancePanelTransaction::query()->where('panel_id', 'mov_ingreso')->firstOrFail();
        $this->assertSame('ingreso', $ingreso->type);
        $this->assertNotNull($ingreso->project_id);
        $this->assertSame($cliente->id, $ingreso->client_id);
        $this->assertTrue($ingreso->requires_invoice);
        $this->assertTrue($ingreso->invoiced);

        // El traspaso entre ámbitos conserva la cuenta destino y sus banderas.
        $traspaso = FinancePanelTransaction::query()->where('panel_id', 'mov_traspaso_salida')->firstOrFail();
        $this->assertSame('transferencia', $traspaso->type);
        $this->assertNotNull($traspaso->destination_account_id);
        $this->assertSame('grp_prueba', $traspaso->transfer_group_id);
        $this->assertSame('retiro', $traspaso->transfer_concept);
        $this->assertTrue($traspaso->is_partner_withdrawal);
        $this->assertTrue($traspaso->exclude_from_results);

        // El egreso queda vinculado a su gasto recurrente.
        $renta = FinancePanelTransaction::query()->where('panel_id', 'mov_renta')->firstOrFail();
        $this->assertNotNull($renta->recurring_expense_id);

        // La cabecera guarda el meta y quién hizo el cambio.
        $estado = FinancePanelState::current();
        $this->assertSame('MXN', $estado->meta['moneda']);
        $this->assertEquals($user->id, $estado->updated_by);
    }

    public function test_el_documento_se_reconstruye_desde_las_tablas(): void
    {
        $this->guardarDocumento($this->documento());

        $documento = app(FinancePanelRepository::class)->document();

        $this->assertSame('cli_prueba', $documento['clientes'][0]['id']);
        $this->assertSame('cli_prueba', $documento['proyectos'][0]['clienteId']);
        $this->assertSame(480000.0, (float) $documento['proyectos'][0]['presupuesto']);
        $this->assertSame('2026-01-15', $documento['proyectos'][0]['fechaInicio']);
        $this->assertSame('2026-01-10', $documento['proyectos'][0]['fechaAceptacion']);
        $this->assertSame('cat_anticipo', $documento['categoriasIngreso'][0]['id']);
        $this->assertSame('empresa', $documento['categoriasEgreso'][0]['ambito']);
        $this->assertSame('rec_renta', $documento['gastosRecurrentes'][0]['id']);
        $this->assertTrue($documento['cuentas'][0]['esPrincipal']);

        $movimientos = collect($documento['movimientos'])->keyBy('id');
        $this->assertSame('pro_prueba', $movimientos['mov_ingreso']['proyectoId']);
        $this->assertSame('cli_prueba', $movimientos['mov_ingreso']['clienteId']);
        $this->assertSame('cta_banco', $movimientos['mov_ingreso']['cuentaId']);
        $this->assertSame('', $movimientos['mov_ingreso']['cuentaDestinoId']);
        $this->assertSame(19200.0, (float) $movimientos['mov_ingreso']['iva']);
        $this->assertTrue($movimientos['mov_ingreso']['requiereFactura']);
        $this->assertSame('cta_personal', $movimientos['mov_traspaso_salida']['cuentaDestinoId']);
        $this->assertSame('grp_prueba', $movimientos['mov_traspaso_salida']['grupoTransferenciaId']);
        $this->assertTrue($movimientos['mov_traspaso_salida']['excluirResultados']);
        $this->assertSame('rec_renta', $movimientos['mov_renta']['recurrenteId']);

        // La ruta JSON que consume el panel entrega el mismo documento.
        $this->actingAs($this->usuarioVerificado())
            ->getJson(route('finanzas.panel.state'))
            ->assertOk()
            ->assertJsonPath('payload.clientes.0.id', 'cli_prueba')
            ->assertJsonPath('resumen.movimientos', 3)
            ->assertJsonPath('resumen.cuentas', 2);
    }

    public function test_las_bajas_del_documento_se_aplican_en_la_base(): void
    {
        $this->guardarDocumento($this->documento());
        $this->assertDatabaseHas('finance_panel_transactions', ['panel_id' => 'mov_ingreso']);

        $documento = $this->documento();
        $documento['movimientos'] = array_values(array_filter(
            $documento['movimientos'],
            fn (array $movimiento) => $movimiento['id'] !== 'mov_ingreso'
        ));

        $this->guardarDocumento($documento);

        $this->assertDatabaseMissing('finance_panel_transactions', ['panel_id' => 'mov_ingreso']);
        $this->assertSame(2, FinancePanelTransaction::query()->count());
    }

    public function test_el_documento_heredado_en_json_se_importa_a_las_tablas(): void
    {
        $this->vaciarPanel();

        // Documento de la versión anterior: JSON en finance_panel_states.payload
        // y tablas vacías. Se importa al abrir el módulo.
        FinancePanelState::current()
            ->forceFill(['payload' => $this->documento(), 'meta' => null])
            ->save();

        $documento = app(FinancePanelRepository::class)->document();

        $this->assertSame('cli_prueba', $documento['clientes'][0]['id']);
        $this->assertSame('MXN', $documento['meta']['moneda']);
        $this->assertDatabaseHas('finance_panel_clients', ['panel_id' => 'cli_prueba']);
        $this->assertDatabaseHas('finance_panel_transactions', ['panel_id' => 'mov_ingreso']);
    }

    public function test_el_estado_del_panel_exige_un_documento_valido(): void
    {
        $this->actingAs($this->usuarioVerificado())
            ->putJson(route('finanzas.panel.state.update'), ['payload' => 'no-es-un-documento'])
            ->assertStatus(422);
    }
}
