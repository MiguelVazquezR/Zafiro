<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Movimiento del Panel financiero (tabla finance_panel_transactions):
 * ingreso, egreso o transferencia entre cuentas.
 *
 * Los traspasos entre ámbitos (empresa ⇄ personal) se guardan como dos filas
 * unidas por `transfer_group_id`, y se excluyen de resultados con
 * `exclude_from_results` cuando son aportaciones, reembolsos o retiros.
 */
class FinancePanelTransaction extends Model
{
    protected $fillable = [
        'panel_id',
        'type',
        'date',
        'amount',
        'tax',
        'account_id',
        'destination_account_id',
        'category_id',
        'project_id',
        'client_id',
        'recurring_expense_id',
        'reference',
        'description',
        'requires_invoice',
        'invoiced',
        'transfer_group_id',
        'transfer_concept',
        'is_capital_contribution',
        'is_reimbursement',
        'is_partner_withdrawal',
        'exclude_from_results',
    ];

    protected $casts = [
        'date' => 'date',
        'amount' => 'decimal:2',
        'tax' => 'decimal:2',
        'requires_invoice' => 'boolean',
        'invoiced' => 'boolean',
        'is_capital_contribution' => 'boolean',
        'is_reimbursement' => 'boolean',
        'is_partner_withdrawal' => 'boolean',
        'exclude_from_results' => 'boolean',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(FinancePanelAccount::class, 'account_id');
    }

    public function destinationAccount(): BelongsTo
    {
        return $this->belongsTo(FinancePanelAccount::class, 'destination_account_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FinancePanelCategory::class, 'category_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(FinancePanelProject::class, 'project_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(FinancePanelClient::class, 'client_id');
    }

    public function recurringExpense(): BelongsTo
    {
        return $this->belongsTo(FinancePanelRecurringExpense::class, 'recurring_expense_id');
    }
}
