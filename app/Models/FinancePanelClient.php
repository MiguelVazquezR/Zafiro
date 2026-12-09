<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Cliente del Panel financiero (tabla finance_panel_clients).
 *
 * `panel_id` es el id que usa el motor del panel en el navegador (cli_xxx);
 * las llaves numéricas son las que relacionan las tablas entre sí.
 */
class FinancePanelClient extends Model
{
    protected $fillable = [
        'panel_id',
        'name',
        'rfc',
        'contact',
        'phone',
        'notes',
    ];

    public function projects(): HasMany
    {
        return $this->hasMany(FinancePanelProject::class, 'client_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(FinancePanelTransaction::class, 'client_id');
    }
}
