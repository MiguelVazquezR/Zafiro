<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Cuenta del Panel financiero: banco, efectivo, caja o tarjeta de crédito
 * (tabla finance_panel_accounts). El saldo no se guarda: se calcula a partir
 * del saldo inicial más los movimientos, igual que en el panel.
 */
class FinancePanelAccount extends Model
{
    protected $fillable = [
        'panel_id',
        'name',
        'type',
        'bank',
        'clabe',
        'initial_balance',
        'credit_limit',
        'scope',
        'is_primary',
    ];

    protected $casts = [
        'initial_balance' => 'decimal:2',
        'credit_limit' => 'decimal:2',
        'is_primary' => 'boolean',
    ];

    public function transactions(): HasMany
    {
        return $this->hasMany(FinancePanelTransaction::class, 'account_id');
    }

    public function recurringExpenses(): HasMany
    {
        return $this->hasMany(FinancePanelRecurringExpense::class, 'account_id');
    }
}
