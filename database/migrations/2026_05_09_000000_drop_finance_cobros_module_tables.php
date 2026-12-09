<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Elimina el módulo "Cobros e IVA" (trámites, abonos, gastos, servicios y
 * facturación). El panel financiero (`finance_panel_*`) es ahora la única
 * fuente de información financiera de la aplicación.
 *
 * El `down()` vuelve a crear las tablas con la misma estructura original
 * (quedan vacías), de modo que `migrate:rollback` restaura el esquema.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Primero las tablas hijas para no romper las llaves foráneas.
        Schema::dropIfExists('finance_payments');
        Schema::dropIfExists('finance_entries');
        Schema::dropIfExists('finance_invoices');
        Schema::dropIfExists('finance_services');
        Schema::dropIfExists('finance_expenses');
    }

    public function down(): void
    {
        if (! Schema::hasTable('finance_services')) {
            Schema::create('finance_services', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('finance_invoices')) {
            Schema::create('finance_invoices', function (Blueprint $table) {
                $table->id();
                $table->date('date');
                $table->string('invoice_folio')->nullable();
                $table->decimal('total_fees', 12, 2)->default(0);
                $table->decimal('total_iva', 12, 2)->default(0);
                $table->decimal('grand_total', 12, 2)->default(0);
                $table->decimal('sat_payment', 12, 2)->default(0);
                $table->decimal('released_balance', 12, 2)->default(0);
                $table->integer('liquidated_records_count')->default(0);
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('finance_entries')) {
            Schema::create('finance_entries', function (Blueprint $table) {
                $table->id();
                $table->date('date');
                $table->string('client_name');
                $table->string('phone')->nullable();
                $table->string('service_type');
                $table->string('location')->nullable();
                $table->decimal('original_amount', 12, 2)->default(0);
                $table->enum('iva_mode', ['con_iva', 'sin_iva'])->default('sin_iva');
                $table->decimal('fees', 12, 2)->default(0);
                $table->decimal('iva', 12, 2)->default(0);
                $table->decimal('total_with_iva', 12, 2)->default(0);
                $table->decimal('advance_payment', 12, 2)->default(0);
                $table->decimal('balance', 12, 2)->default(0);
                $table->string('status')->default('En Proceso');
                $table->boolean('is_declared')->default(false);
                $table->string('receipt_number')->nullable();
                $table->foreignId('finance_invoice_id')->nullable()->constrained('finance_invoices')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('finance_payments')) {
            Schema::create('finance_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('finance_entry_id')->constrained('finance_entries')->cascadeOnDelete();
                $table->date('date');
                $table->decimal('amount', 12, 2);
                $table->string('receipt_number')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('finance_expenses')) {
            Schema::create('finance_expenses', function (Blueprint $table) {
                $table->id();
                $table->date('date');
                $table->string('concept');
                $table->decimal('amount', 12, 2);
                $table->boolean('is_invoiced')->default(false);
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }
};
