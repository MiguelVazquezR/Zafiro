<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Proyecto del Panel financiero (tabla finance_panel_projects):
 * presupuesto aceptado contra ejecución real de ingresos y egresos.
 */
class FinancePanelProject extends Model
{
    protected $fillable = [
        'panel_id',
        'client_id',
        'name',
        'status',
        'budget',
        'initial_advance',
        'start_date',
        'accepted_at',
        'notes',
    ];

    protected $casts = [
        'budget' => 'decimal:2',
        'initial_advance' => 'decimal:2',
        'start_date' => 'date',
        'accepted_at' => 'date',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(FinancePanelClient::class, 'client_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(FinancePanelTransaction::class, 'project_id');
    }
}
