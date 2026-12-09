<?php

namespace App\Services;

use App\Models\FinancePanelAccount;
use App\Models\FinancePanelCategory;
use App\Models\FinancePanelClient;
use App\Models\FinancePanelProject;
use App\Models\FinancePanelRecurringExpense;
use App\Models\FinancePanelState;
use App\Models\FinancePanelTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Puente entre el documento del Panel financiero (la estructura que manipula
 * el motor del panel en el navegador) y las tablas normalizadas de MySQL.
 *
 * - `document()` reconstruye el documento desde las tablas (fuente de verdad).
 * - `store()` recibe el documento completo, lo normaliza y lo sincroniza:
 *   altas y cambios por `panel_id` y borrado de lo que ya no viene.
 *
 * Si la base todavía tiene un documento de la versión anterior (JSON en
 * `finance_panel_states.payload`) y las tablas están vacías, se importa
 * automáticamente la primera vez que se abre el módulo.
 */
class FinancePanelRepository
{
    public const VERSION_ESQUEMA = 1;

    private const TIPOS_MOVIMIENTO = ['ingreso', 'egreso', 'transferencia'];

    private const TIPOS_CUENTA = ['banco', 'efectivo', 'caja', 'tarjeta_credito'];

    private const ESTADOS_PROYECTO = ['cotizacion', 'en_curso', 'pausado', 'cerrado'];

    /**
     * Documento vigente del panel o null si nunca se ha guardado nada.
     */
    public function document(): ?array
    {
        $estado = FinancePanelState::current();

        if (! $this->hayDatos()) {
            $respaldo = is_array($estado->payload) ? $estado->payload : null;

            if (! $respaldo) {
                return null;
            }

            $estado = $this->store($respaldo, $estado->updated_by);
        }

        return $this->construirDocumento($estado);
    }

    /**
     * Guarda el documento completo del panel en las tablas normalizadas.
     */
    public function store(array $payload, ?int $userId = null): FinancePanelState
    {
        $documento = $this->normalizarDocumento($payload);

        return DB::transaction(function () use ($documento, $userId) {
            $clientes = $this->sincronizarClientes($documento['clientes']);
            $cuentas = $this->sincronizarCuentas($documento['cuentas']);
            $categorias = $this->sincronizarCategorias(
                $documento['categoriasIngreso'],
                $documento['categoriasEgreso']
            );
            $proyectos = $this->sincronizarProyectos($documento['proyectos'], $clientes);
            $recurrentes = $this->sincronizarGastosRecurrentes(
                $documento['gastosRecurrentes'],
                $cuentas,
                $categorias
            );
            $movimientos = $this->sincronizarMovimientos($documento['movimientos'], [
                'cuentas' => $cuentas,
                'cuentasDestino' => $cuentas,
                'categorias' => $categorias,
                'proyectos' => $proyectos,
                'clientes' => $clientes,
                'recurrentes' => $recurrentes,
            ]);

            // Lo que el documento ya no trae se elimina (respeta el orden de las FK).
            $this->depurar(FinancePanelTransaction::class, $movimientos);
            $this->depurar(FinancePanelRecurringExpense::class, $recurrentes);
            $this->depurar(FinancePanelProject::class, $proyectos);
            $this->depurar(FinancePanelCategory::class, $categorias);
            $this->depurar(FinancePanelClient::class, $clientes);
            $this->depurar(FinancePanelAccount::class, $cuentas);

            $estado = FinancePanelState::current();
            $estado->forceFill([
                'meta' => $documento['meta'],
                // Respaldo íntegro del último documento recibido (auditoría y
                // punto de restauración); la fuente de verdad son las tablas.
                'payload' => $documento,
                'updated_by' => $userId ?? $estado->updated_by,
            ])->save();

            return $estado->refresh();
        });
    }

    /**
     * Conteo de registros por tabla (útil para diagnósticos y pruebas).
     */
    public function resumen(): array
    {
        return [
            'clientes' => FinancePanelClient::query()->count(),
            'cuentas' => FinancePanelAccount::query()->count(),
            'categorias' => FinancePanelCategory::query()->count(),
            'proyectos' => FinancePanelProject::query()->count(),
            'gastos_recurrentes' => FinancePanelRecurringExpense::query()->count(),
            'movimientos' => FinancePanelTransaction::query()->count(),
        ];
    }

    private function hayDatos(): bool
    {
        $modelos = [
            FinancePanelClient::class,
            FinancePanelAccount::class,
            FinancePanelCategory::class,
            FinancePanelProject::class,
            FinancePanelRecurringExpense::class,
            FinancePanelTransaction::class,
        ];

        foreach ($modelos as $modelo) {
            if ($modelo::query()->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Alta/actualización masiva por `panel_id`; devuelve el mapa panel_id ⇒ id
     * únicamente de las filas del documento (así la depuración sabe qué sobra).
     */
    private function guardarFilas(string $modelo, array $filas, array $columnas): array
    {
        if ($filas === []) {
            return [];
        }

        $modelo::query()->upsert($filas, ['panel_id'], array_merge($columnas, ['updated_at']));

        $ids = array_column($filas, 'panel_id');

        return $modelo::query()->whereIn('panel_id', $ids)->pluck('id', 'panel_id')->all();
    }

    private function sincronizarClientes(array $filas): array
    {
        $ahora = now();
        $registros = [];

        foreach ($filas as $fila) {
            $registros[] = [
                'panel_id' => $this->panelId($fila, 'cli'),
                'name' => $this->texto($fila['nombre'] ?? null) ?? 'Cliente sin nombre',
                'rfc' => $this->texto($fila['rfc'] ?? null),
                'contact' => $this->texto($fila['contacto'] ?? null),
                'phone' => $this->texto($fila['telefono'] ?? null),
                'notes' => $this->texto($fila['notas'] ?? null),
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ];
        }

        return $this->guardarFilas(
            FinancePanelClient::class,
            $this->sinDuplicados($registros),
            ['name', 'rfc', 'contact', 'phone', 'notes']
        );
    }

    private function sincronizarCuentas(array $filas): array
    {
        $ahora = now();
        $registros = [];

        foreach ($filas as $fila) {
            $tipo = in_array($fila['tipo'] ?? '', self::TIPOS_CUENTA, true) ? $fila['tipo'] : 'banco';
            $ambito = ($fila['ambito'] ?? 'empresa') === 'personal' ? 'personal' : 'empresa';

            $registros[] = [
                'panel_id' => $this->panelId($fila, 'cta'),
                'name' => $this->texto($fila['nombre'] ?? null) ?? 'Cuenta sin nombre',
                'type' => $tipo,
                'bank' => $this->texto($fila['banco'] ?? null),
                'clabe' => $this->texto($fila['clabe'] ?? null),
                'initial_balance' => $this->numero($fila['saldoInicial'] ?? 0),
                'credit_limit' => $tipo === 'tarjeta_credito' ? $this->numero($fila['limiteCredito'] ?? 0) : 0,
                'scope' => $ambito,
                'is_primary' => $ambito === 'empresa' && $this->booleano($fila['esPrincipal'] ?? false),
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ];
        }

        return $this->guardarFilas(FinancePanelAccount::class, $this->sinDuplicados($registros), [
            'name', 'type', 'bank', 'clabe', 'initial_balance', 'credit_limit', 'scope', 'is_primary',
        ]);
    }

    /**
     * El panel maneja dos listas (ingresos y egresos); en la base es un solo
     * catálogo y el tipo distingue la lista.
     */
    private function sincronizarCategorias(array $ingresos, array $egresos): array
    {
        $ahora = now();
        $registros = [];

        $agregar = function (array $filas, string $tipo) use (&$registros, $ahora) {
            foreach ($filas as $fila) {
                $ambito = in_array($fila['ambito'] ?? 'ambos', ['empresa', 'personal', 'ambos'], true)
                    ? $fila['ambito']
                    : 'ambos';

                $registros[] = [
                    'panel_id' => $this->panelId($fila, 'cat'),
                    'type' => $tipo,
                    'name' => $this->texto($fila['nombre'] ?? null) ?? 'Categoría sin nombre',
                    'scope' => $ambito,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ];
            }
        };

        $agregar($ingresos, 'ingreso');
        $agregar($egresos, 'egreso');

        return $this->guardarFilas(
            FinancePanelCategory::class,
            $this->sinDuplicados($registros),
            ['type', 'name', 'scope']
        );
    }

    private function sincronizarProyectos(array $filas, array $clientes): array
    {
        $ahora = now();
        $registros = [];

        foreach ($filas as $fila) {
            $estado = in_array($fila['estado'] ?? '', self::ESTADOS_PROYECTO, true) ? $fila['estado'] : 'en_curso';

            $registros[] = [
                'panel_id' => $this->panelId($fila, 'pro'),
                'client_id' => $clientes[$fila['clienteId'] ?? ''] ?? null,
                'name' => $this->texto($fila['nombre'] ?? null) ?? 'Proyecto sin nombre',
                'status' => $estado,
                'budget' => $this->numero($fila['presupuesto'] ?? 0),
                'initial_advance' => $this->numero($fila['anticipoInicial'] ?? 0),
                'start_date' => $this->fecha($fila['fechaInicio'] ?? null),
                'accepted_at' => $this->fecha($fila['fechaAceptacion'] ?? null),
                'notes' => $this->texto($fila['notas'] ?? null),
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ];
        }

        return $this->guardarFilas(FinancePanelProject::class, $this->sinDuplicados($registros), [
            'client_id', 'name', 'status', 'budget', 'initial_advance', 'start_date', 'accepted_at', 'notes',
        ]);
    }

    private function sincronizarGastosRecurrentes(array $filas, array $cuentas, array $categorias): array
    {
        $ahora = now();
        $registros = [];

        foreach ($filas as $fila) {
            $registros[] = [
                'panel_id' => $this->panelId($fila, 'rec'),
                'name' => $this->texto($fila['nombre'] ?? null) ?? 'Gasto recurrente',
                'amount' => $this->numero($fila['importe'] ?? 0),
                'account_id' => $cuentas[$fila['cuentaId'] ?? ''] ?? null,
                'category_id' => $categorias[$fila['categoriaId'] ?? ''] ?? null,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ];
        }

        return $this->guardarFilas(FinancePanelRecurringExpense::class, $this->sinDuplicados($registros), [
            'name', 'amount', 'account_id', 'category_id',
        ]);
    }

    private function sincronizarMovimientos(array $filas, array $mapas): array
    {
        $ahora = now();
        $registros = [];

        foreach ($filas as $fila) {
            $tipo = in_array($fila['tipo'] ?? '', self::TIPOS_MOVIMIENTO, true) ? $fila['tipo'] : 'egreso';
            $esTraspaso = $tipo === 'transferencia';
            $creado = $this->fechaHora($fila['creadoEn'] ?? null) ?? $ahora;

            $registros[] = [
                'panel_id' => $this->panelId($fila, 'mov'),
                'type' => $tipo,
                'date' => $this->fecha($fila['fecha'] ?? null) ?? $ahora->toDateString(),
                'amount' => $this->numero($fila['importe'] ?? 0),
                'tax' => $esTraspaso ? 0 : $this->numero($fila['iva'] ?? 0),
                'account_id' => $mapas['cuentas'][$fila['cuentaId'] ?? ''] ?? null,
                'destination_account_id' => $esTraspaso
                    ? ($mapas['cuentasDestino'][$fila['cuentaDestinoId'] ?? ''] ?? null)
                    : null,
                'category_id' => $esTraspaso ? null : ($mapas['categorias'][$fila['categoriaId'] ?? ''] ?? null),
                'project_id' => $esTraspaso ? null : ($mapas['proyectos'][$fila['proyectoId'] ?? ''] ?? null),
                'client_id' => $esTraspaso ? null : ($mapas['clientes'][$fila['clienteId'] ?? ''] ?? null),
                'recurring_expense_id' => $tipo === 'egreso'
                    ? ($mapas['recurrentes'][$fila['recurrenteId'] ?? ''] ?? null)
                    : null,
                'reference' => $this->texto($fila['referencia'] ?? null),
                'description' => $this->texto($fila['descripcion'] ?? null),
                'requires_invoice' => ! $esTraspaso && $this->booleano($fila['requiereFactura'] ?? false),
                'invoiced' => ! $esTraspaso && $this->booleano($fila['facturado'] ?? false),
                'transfer_group_id' => $this->texto($fila['grupoTransferenciaId'] ?? null),
                'transfer_concept' => $this->texto($fila['conceptoTraspaso'] ?? null),
                'is_capital_contribution' => $this->booleano($fila['esAportacionCapital'] ?? false),
                'is_reimbursement' => $this->booleano($fila['esReembolso'] ?? false),
                'is_partner_withdrawal' => $this->booleano($fila['esRetiroSocio'] ?? false),
                'exclude_from_results' => $this->booleano($fila['excluirResultados'] ?? false),
                'created_at' => $creado,
                'updated_at' => $ahora,
            ];
        }

        return $this->guardarFilas(FinancePanelTransaction::class, $this->sinDuplicados($registros), [
            'type', 'date', 'amount', 'tax', 'account_id', 'destination_account_id', 'category_id',
            'project_id', 'client_id', 'recurring_expense_id', 'reference', 'description',
            'requires_invoice', 'invoiced', 'transfer_group_id', 'transfer_concept',
            'is_capital_contribution', 'is_reimbursement', 'is_partner_withdrawal', 'exclude_from_results',
        ]);
    }

    /**
     * Elimina las filas cuyo `panel_id` ya no existe en el documento.
     */
    private function depurar(string $modelo, array $mapa): void
    {
        $ids = array_keys($mapa);
        $consulta = $modelo::query();

        if ($ids !== []) {
            $consulta->whereNotIn('panel_id', $ids);
        }

        $consulta->delete();
    }

    /**
     * Reconstruye el documento del panel a partir de las tablas.
     */
    private function construirDocumento(FinancePanelState $estado): array
    {
        $clientes = FinancePanelClient::query()->orderBy('id')->get();
        $cuentas = FinancePanelAccount::query()->orderBy('id')->get();
        $categorias = FinancePanelCategory::query()->orderBy('id')->get();
        $proyectos = FinancePanelProject::query()->orderBy('id')->get();
        $recurrentes = FinancePanelRecurringExpense::query()->orderBy('id')->get();
        $movimientos = FinancePanelTransaction::query()->orderBy('id')->get();

        // Mapas llave numérica ⇒ panel_id para devolver las referencias que
        // espera el panel ("" cuando la relación no existe).
        $idCliente = $clientes->pluck('panel_id', 'id')->all();
        $idCuenta = $cuentas->pluck('panel_id', 'id')->all();
        $idCategoria = $categorias->pluck('panel_id', 'id')->all();
        $idProyecto = $proyectos->pluck('panel_id', 'id')->all();
        $idRecurrente = $recurrentes->pluck('panel_id', 'id')->all();

        $meta = is_array($estado->meta) ? $estado->meta : [];
        $categoria = fn (FinancePanelCategory $c) => [
            'id' => $c->panel_id,
            'nombre' => (string) $c->name,
            'ambito' => (string) $c->scope,
        ];

        return [
            'version' => self::VERSION_ESQUEMA,
            'meta' => [
                'empresa' => (string) ($meta['empresa'] ?? 'Ingeniería Zafiro'),
                'moneda' => (string) ($meta['moneda'] ?? 'MXN'),
                'demostracion' => (bool) ($meta['demostracion'] ?? false),
                'creadoEn' => (string) ($meta['creadoEn'] ?? $estado->created_at?->toIso8601String() ?? ''),
                'actualizadoEn' => (string) ($estado->updated_at?->toIso8601String() ?? ''),
            ],
            'clientes' => $clientes->map(fn (FinancePanelClient $c) => [
                'id' => $c->panel_id,
                'nombre' => (string) $c->name,
                'rfc' => (string) $c->rfc,
                'contacto' => (string) $c->contact,
                'telefono' => (string) $c->phone,
                'notas' => (string) $c->notes,
            ])->all(),
            'proyectos' => $proyectos->map(fn (FinancePanelProject $p) => [
                'id' => $p->panel_id,
                'nombre' => (string) $p->name,
                'clienteId' => $idCliente[$p->client_id] ?? '',
                'estado' => (string) $p->status,
                'presupuesto' => (float) $p->budget,
                'fechaInicio' => $this->fechaTexto($p->start_date),
                'notas' => (string) $p->notes,
                'anticipoInicial' => (float) $p->initial_advance,
                'fechaAceptacion' => $this->fechaTexto($p->accepted_at),
            ])->all(),
            'cuentas' => $cuentas->map(fn (FinancePanelAccount $c) => [
                'id' => $c->panel_id,
                'nombre' => (string) $c->name,
                'tipo' => (string) $c->type,
                'banco' => (string) $c->bank,
                'clabe' => (string) $c->clabe,
                'saldoInicial' => (float) $c->initial_balance,
                'limiteCredito' => (float) $c->credit_limit,
                'ambito' => (string) $c->scope,
                'esPrincipal' => (bool) $c->is_primary,
            ])->all(),
            'categoriasIngreso' => $categorias->where('type', 'ingreso')->map($categoria)->values()->all(),
            'categoriasEgreso' => $categorias->where('type', 'egreso')->map($categoria)->values()->all(),
            'gastosRecurrentes' => $recurrentes->map(fn (FinancePanelRecurringExpense $g) => [
                'id' => $g->panel_id,
                'nombre' => (string) $g->name,
                'importe' => (float) $g->amount,
                'cuentaId' => $idCuenta[$g->account_id] ?? '',
                'categoriaId' => $idCategoria[$g->category_id] ?? '',
            ])->all(),
            'movimientos' => $movimientos->map(fn (FinancePanelTransaction $m) => [
                'id' => $m->panel_id,
                'tipo' => (string) $m->type,
                'fecha' => $this->fechaTexto($m->date),
                'importe' => (float) $m->amount,
                'iva' => (float) $m->tax,
                'cuentaId' => $idCuenta[$m->account_id] ?? '',
                'cuentaDestinoId' => $idCuenta[$m->destination_account_id] ?? '',
                'categoriaId' => $idCategoria[$m->category_id] ?? '',
                'proyectoId' => $idProyecto[$m->project_id] ?? '',
                'clienteId' => $idCliente[$m->client_id] ?? '',
                'recurrenteId' => $idRecurrente[$m->recurring_expense_id] ?? '',
                'referencia' => (string) $m->reference,
                'descripcion' => (string) $m->description,
                'requiereFactura' => (bool) $m->requires_invoice,
                'facturado' => (bool) $m->invoiced,
                'grupoTransferenciaId' => (string) $m->transfer_group_id,
                'conceptoTraspaso' => (string) $m->transfer_concept,
                'esAportacionCapital' => (bool) $m->is_capital_contribution,
                'esReembolso' => (bool) $m->is_reimbursement,
                'esRetiroSocio' => (bool) $m->is_partner_withdrawal,
                'excluirResultados' => (bool) $m->exclude_from_results,
                'creadoEn' => (string) ($m->created_at?->toIso8601String() ?? ''),
                'actualizadoEn' => (string) ($m->updated_at?->toIso8601String() ?? ''),
            ])->all(),
        ];
    }

    /**
     * Deja el documento recibido con la forma y los tipos que espera el panel.
     */
    private function normalizarDocumento(array $payload): array
    {
        $meta = is_array($payload['meta'] ?? null) ? $payload['meta'] : [];

        return [
            'version' => self::VERSION_ESQUEMA,
            'meta' => [
                'empresa' => $this->texto($meta['empresa'] ?? null) ?? 'Ingeniería Zafiro',
                'moneda' => $this->texto($meta['moneda'] ?? null) ?? 'MXN',
                'demostracion' => $this->booleano($meta['demostracion'] ?? false),
                'creadoEn' => $this->fechaHoraTexto($meta['creadoEn'] ?? null),
                'actualizadoEn' => now()->toIso8601String(),
            ],
            'clientes' => $this->filas($payload['clientes'] ?? null),
            'proyectos' => $this->filas($payload['proyectos'] ?? null),
            'cuentas' => $this->filas($payload['cuentas'] ?? null),
            'categoriasIngreso' => $this->filas($payload['categoriasIngreso'] ?? null),
            'categoriasEgreso' => $this->filas($payload['categoriasEgreso'] ?? null),
            'gastosRecurrentes' => $this->filas($payload['gastosRecurrentes'] ?? null),
            'movimientos' => $this->filas($payload['movimientos'] ?? null),
        ];
    }

    private function filas($valor): array
    {
        if (! is_array($valor)) {
            return [];
        }

        return array_values(array_filter($valor, 'is_array'));
    }

    /**
     * Id del panel para una fila; si el cliente no lo envía se genera uno con
     * el mismo formato (`prefijo_uuid`) que usa el motor del panel.
     */
    private function panelId(array $fila, string $prefijo): string
    {
        $id = isset($fila['id']) && is_scalar($fila['id']) ? trim((string) $fila['id']) : '';

        if ($id === '') {
            $id = $prefijo.'_'.Str::uuid();
        }

        return mb_substr($id, 0, 64);
    }

    /**
     * El panel puede repetir una fila por cambios rápidos; el upsert necesita
     * una sola entrada por `panel_id`.
     */
    private function sinDuplicados(array $filas): array
    {
        $mapa = [];

        foreach ($filas as $fila) {
            $mapa[$fila['panel_id']] = $fila;
        }

        return array_values($mapa);
    }

    private function numero($valor): float
    {
        return is_numeric($valor) ? round((float) $valor, 2) : 0.0;
    }

    private function texto($valor): ?string
    {
        if (! is_scalar($valor)) {
            return null;
        }

        $texto = trim((string) $valor);

        return $texto === '' ? null : $texto;
    }

    private function booleano($valor): bool
    {
        return $valor === true
            || $valor === 1
            || $valor === '1'
            || $valor === 'on'
            || $valor === 'true';
    }

    /**
     * Fecha en formato Y-m-d (o null si no es una fecha válida).
     */
    private function fecha($valor): ?string
    {
        if (! is_string($valor)) {
            return null;
        }

        $texto = substr(trim($valor), 0, 10);

        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $texto, $partes)) {
            return null;
        }

        return checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1]) ? $texto : null;
    }

    private function fechaHora($valor): ?Carbon
    {
        if (! is_string($valor) || trim($valor) === '') {
            return null;
        }

        try {
            return Carbon::parse($valor);
        } catch (\Throwable) {
            return null;
        }
    }

    private function fechaHoraTexto($valor): string
    {
        $fecha = $this->fechaHora($valor);

        return $fecha ? $fecha->toIso8601String() : now()->toIso8601String();
    }

    private function fechaTexto(?Carbon $fecha): string
    {
        return $fecha ? $fecha->toDateString() : '';
    }
}
