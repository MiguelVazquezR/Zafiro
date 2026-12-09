<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_panel_states', function (Blueprint $table) {
            $table->id();

            // Documento completo del panel financiero (cuentas, clientes,
            // proyectos, catálogos, gastos recurrentes y movimientos).
            // Se guarda como JSON para respetar el "contrato de datos" del panel.
            $table->longText('payload')->nullable();

            // Usuario que hizo el último cambio (trazabilidad del módulo).
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_panel_states');
    }
};
