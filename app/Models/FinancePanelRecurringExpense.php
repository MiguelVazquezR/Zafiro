<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Gasto recurrente del Panel financiero (tabla finance_panel_recurring_expenses):
 * plantilla que prellena el egreso mensual de nómina, renta, servicios, etc.
 */
class FinancePanelRecurringExpense extends Model
{
    protected $fillable = [
        'panel_id',
        'name',
        'amount',
        'account_id',
        'category_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(FinancePanelAccount::class, 'account_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FinancePanelCategory::class, 'category_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(FinancePanelTransaction::class, 'recurring_expense_id');
    }
}
