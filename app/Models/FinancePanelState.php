<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Cabecera del Panel financiero (tabla finance_panel_states).
 *
 * Los datos del panel (clientes, cuentas, categorías, proyectos, gastos
 * recurrentes y movimientos) viven en sus propias tablas y se sincronizan con
 * App\Services\FinancePanelRepository. Esta fila guarda:
 *
 * - `meta`: empresa, moneda, bandera de demostración y fechas del documento.
 * - `payload`: respaldo del último documento recibido (auditoría/restauración).
 * - `updated_by`: usuario que hizo el último cambio.
 */
class FinancePanelState extends Model
{
    protected $fillable = [
        'payload',
        'meta',
        'updated_by',
    ];

    protected $casts = [
        'payload' => 'array',
        'meta' => 'array',
    ];

    /**
     * Usuario que realizó el último cambio en el panel.
     */
    public function editor()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * El panel financiero trabaja sobre una única cabecera compartida
     * por la empresa (no por usuario).
     */
    public static function current(): self
    {
        return static::query()->orderBy('id')->first()
            ?? static::query()->create(['payload' => null]);
    }
}

