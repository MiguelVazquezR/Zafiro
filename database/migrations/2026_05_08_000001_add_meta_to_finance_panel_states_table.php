<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * El documento del panel ya vive en tablas normalizadas; la tabla
 * `finance_panel_states` se queda como cabecera del módulo:
 *
 * - `meta`: empresa, moneda, bandera de demostración y fechas del documento.
 * - `payload`: respaldo del último documento recibido (sirve de “último estado
 *   conocido” y para importar documentos de la versión anterior en JSON).
 * - `updated_by`: quién hizo el último cambio.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('finance_panel_states', function (Blueprint $table) {
            $table->json('meta')->nullable()->after('payload');
        });
    }

    public function down(): void
    {
        Schema::table('finance_panel_states', function (Blueprint $table) {
            $table->dropColumn('meta');
        });
    }
};
