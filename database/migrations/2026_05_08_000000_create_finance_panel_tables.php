<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas normalizadas del Panel financiero (/finanzas/panel).
 *
 * Cada tabla conserva la columna `panel_id`, que es el identificador que usa el
 * motor del panel en el navegador (por ejemplo `cta_5f1c…`). Así las filas se
 * pueden editar por SQL o Excel sin romper referencias, y el frontend sigue
 * trabajando con sus propios ids.
 *
 * Los valores de estado se guardan con los mismos códigos que usa el panel
 * (`ingreso`, `egreso`, `transferencia`, `en_curso`, `tarjeta_credito`, …)
 * para que el round-trip documento ⇄ tablas sea exacto.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Catálogo comercial: clientes del panel.
        Schema::create('finance_panel_clients', function (Blueprint $table) {
            $table->id();
            $table->string('panel_id', 64)->unique();
            $table->string('name');
            $table->string('rfc', 20)->nullable();
            $table->string('contact')->nullable();
            $table->string('phone', 40)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index('name');
        });

        // Cuentas propias: bancos, efectivo, caja y tarjetas de crédito.
        Schema::create('finance_panel_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('panel_id', 64)->unique();
            $table->string('name');
            $table->string('type', 24)->default('banco'); // banco | efectivo | caja | tarjeta_credito
            $table->string('bank')->nullable();
            $table->string('clabe', 40)->nullable();
            $table->decimal('initial_balance', 14, 2)->default(0);
            $table->decimal('credit_limit', 14, 2)->default(0);
            $table->string('scope', 16)->default('empresa'); // empresa | personal
            $table->boolean('is_primary')->default(false); // cuenta principal de la empresa
            $table->timestamps();
            $table->index(['scope', 'type']);
        });

        // Catálogo único de categorías: el tipo distingue ingreso / egreso.
        Schema::create('finance_panel_categories', function (Blueprint $table) {
            $table->id();
            $table->string('panel_id', 64)->unique();
            $table->string('type', 16); // ingreso | egreso
            $table->string('name');
            $table->string('scope', 16)->default('ambos'); // empresa | personal | ambos
            $table->timestamps();
            $table->index(['type', 'scope']);
        });
        // Proyectos: presupuesto aceptado contra ejecución real.
        Schema::create('finance_panel_projects', function (Blueprint $table) {
            $table->id();
            $table->string('panel_id', 64)->unique();
            $table->foreignId('client_id')->nullable()->constrained('finance_panel_clients')->nullOnDelete();
            $table->string('name');
            $table->string('status', 24)->default('en_curso'); // cotizacion | en_curso | pausado | cerrado
            $table->decimal('budget', 14, 2)->default(0); // total aceptado
            $table->decimal('initial_advance', 14, 2)->default(0); // anticipo inicial
            $table->date('start_date')->nullable();
            $table->date('accepted_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index('status');
        });

        // Gastos recurrentes: plantillas de egreso mensual.
        Schema::create('finance_panel_recurring_expenses', function (Blueprint $table) {
            $table->id();
            $table->string('panel_id', 64)->unique();
            $table->string('name');
            $table->decimal('amount', 14, 2)->default(0);
            $table->foreignId('account_id')->nullable()->constrained('finance_panel_accounts')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('finance_panel_categories')->nullOnDelete();
            $table->timestamps();
            $table->index('name');
        });

        // Movimientos: ingresos, egresos y transferencias (incluye traspasos
        // entre ámbitos empresa ⇄ personal, ligados por `transfer_group_id`).
        Schema::create('finance_panel_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('panel_id', 64)->unique();
            $table->string('type', 16); // ingreso | egreso | transferencia
            $table->date('date');
            $table->decimal('amount', 14, 2)->default(0);
            $table->decimal('tax', 14, 2)->default(0); // IVA del movimiento
            $table->foreignId('account_id')->nullable()->constrained('finance_panel_accounts')->nullOnDelete();
            $table->foreignId('destination_account_id')->nullable()->constrained('finance_panel_accounts')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('finance_panel_categories')->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('finance_panel_projects')->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('finance_panel_clients')->nullOnDelete();
            $table->foreignId('recurring_expense_id')->nullable()->constrained('finance_panel_recurring_expenses')->nullOnDelete();
            $table->string('reference')->nullable();
            $table->text('description')->nullable();
            $table->boolean('requires_invoice')->default(false);
            $table->boolean('invoiced')->default(false);
            $table->string('transfer_group_id', 64)->nullable();
            $table->string('transfer_concept', 32)->nullable(); // nomina | retiro | aportacion | reembolso
            $table->boolean('is_capital_contribution')->default(false);
            $table->boolean('is_reimbursement')->default(false);
            $table->boolean('is_partner_withdrawal')->default(false);
            $table->boolean('exclude_from_results')->default(false);
            $table->timestamps();
            $table->index('date');
            $table->index(['type', 'date']);
            $table->index('transfer_group_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_panel_transactions');
        Schema::dropIfExists('finance_panel_recurring_expenses');
        Schema::dropIfExists('finance_panel_projects');
        Schema::dropIfExists('finance_panel_categories');
        Schema::dropIfExists('finance_panel_accounts');
        Schema::dropIfExists('finance_panel_clients');
    }
};
