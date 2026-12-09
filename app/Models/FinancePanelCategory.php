<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Categoría de ingreso o egreso del Panel financiero
 * (tabla finance_panel_categories). `type` = ingreso | egreso.
 */
class FinancePanelCategory extends Model
{
    protected $fillable = [
        'panel_id',
        'type',
        'name',
        'scope',
    ];

    public function transactions(): HasMany
    {
        return $this->hasMany(FinancePanelTransaction::class, 'category_id');
    }

    public function recurringExpenses(): HasMany
    {
        return $this->hasMany(FinancePanelRecurringExpense::class, 'category_id');
    }
}
