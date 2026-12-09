<?php

namespace App\Http\Controllers;

use App\Services\FinancePanelRepository;
use Illuminate\Http\Request;

class FinancePanelController extends Controller
{
    public function __construct(private readonly FinancePanelRepository $panel)
    {
    }

    /**
     * Panel financiero (cuentas, proyectos, clientes, movimientos y reportes).
     * La vista recibe el documento reconstruido desde las tablas para que el
     * frontend arranque sin una petición extra.
     */
    public function show(Request $request)
    {
        return view('finanzas.panel', [
            'usuario' => $request->user(),
            'estadoInicial' => $this->panel->document(),
        ]);
    }

    /**
     * Documento vigente del panel (respaldo / recarga desde el navegador).
     */
    public function state()
    {
        return response()->json([
            'payload' => $this->panel->document(),
            'resumen' => $this->panel->resumen(),
        ]);
    }

    /**
     * Sincroniza el documento completo del panel con las tablas normalizadas.
     * El frontend envía el estado íntegro, tal como lo hace la exportación JSON
     * del módulo; el repositorio calcula altas, cambios y bajas.
     */
    public function update(Request $request)
    {
        $datos = $request->validate([
            'payload' => ['required', 'array'],
        ]);

        $estado = $this->panel->store($datos['payload'], $request->user()?->id);

        return response()->json([
            'success' => true,
            'actualizadoEn' => optional($estado->updated_at)->toIso8601String(),
            'registrado_por' => $request->user()->name ?? 'Sistema',
            'resumen' => $this->panel->resumen(),
        ]);
    }
}

