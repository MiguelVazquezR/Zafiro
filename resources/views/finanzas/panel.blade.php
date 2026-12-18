<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Finanzas · ASTREA</title>
  <link rel="icon" href="/favicon.ico" sizes="any">
  <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
  <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
  <meta name="theme-color" content="#002756">
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <script>
    /* Estado que entrega Laravel (tabla finance_panel_states).
       null = el módulo nunca se ha guardado, se siembra el escenario inicial. */
    window.__FINANZAS_ESTADO__ = @json($estadoInicial);
    window.__FINANZAS_URL_ESTADO__ = @json(route('finanzas.panel.state', [], false));
    window.__FINANZAS_USUARIO__ = @json($usuario->name ?? 'Sistema');
  </script>
  <style>
    :root {
      /* Paleta ASTREA: azul marino + gris (antes azul + dorado) */
      --navy: #001b3a;
      --navy-2: #002756;
      --sapphire: #0b4e96;
      --sapphire-d: #002756;
      --gold: #555c63;      /* Gris ASTREA (antes dorado) */
      --gold-s: #cbd2db;    /* Gris claro ASTREA (antes dorado claro) */
      --bg: #eef2f6;
      --card: #ffffff;
      --ink: #1a2330;
      --muted: #5c6b7a;
      --line: #d5dee8;
      --ok: #1f7a4d;
      --ok-bg: #e6f5ec;
      --warn: #b45309;
      --warn-bg: #fff4e5;
      --bad: #b42318;
      --bad-bg: #fdecea;
      --in: #0f766e;
      --out: #b42318;
      --radius: 12px;
      --shadow: 0 8px 24px rgba(12, 30, 51, 0.08);
      --sidebar: 248px;
    }
    * { box-sizing: border-box; }
    html, body { margin: 0; height: 100%; }
    body {
      font-family: "Segoe UI", system-ui, -apple-system, sans-serif;
      background: var(--bg);
      color: var(--ink);
      display: flex;
      min-height: 100vh;
    }
    button, input, select, textarea { font: inherit; }
    button { cursor: pointer; }
    a { color: var(--sapphire); }

    .sidebar {
      width: var(--sidebar);
      background: linear-gradient(180deg, var(--navy) 0%, var(--navy-2) 100%);
      color: #e8eef5;
      display: flex;
      flex-direction: column;
      position: sticky;
      top: 0;
      height: 100vh;
      flex-shrink: 0;
    }
    .brand { padding: 22px 20px 18px; border-bottom: 1px solid rgba(255,255,255,.08); }
    .brand-kicker { font-size: 11px; letter-spacing: .18em; text-transform: uppercase; color: var(--gold-s); }
    .brand h1 { margin: 6px 0 0; font-size: 20px; font-weight: 650; letter-spacing: .02em; }
    .nav { padding: 12px 10px; display: flex; flex-direction: column; gap: 4px; flex: 1; }
    .nav button {
      appearance: none; border: 0; background: transparent; color: #c5d2e0;
      text-align: left; padding: 10px 12px; border-radius: 8px;
    }
    .nav button:hover { background: rgba(255,255,255,.06); color: #fff; }
    .nav button.active { background: rgba(11,78,150,.55); color: #fff; box-shadow: inset 3px 0 0 var(--gold-s); }
    .side-foot { padding: 14px 18px 18px; font-size: 12px; color: #8ea0b5; border-top: 1px solid rgba(255,255,255,.08); }

    .main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    header.appbar {
      background: var(--card); border-bottom: 1px solid var(--line);
      padding: 16px 24px; display: flex; align-items: center; justify-content: space-between; gap: 16px;
    }
    header.appbar h2 { margin: 0; font-size: 20px; font-weight: 650; }
    .appbar-meta { color: var(--muted); font-size: 13px; }
    .appbar-periodo {
      display: flex; flex-direction: column; gap: 4px; margin-left: auto; margin-right: 8px;
    }
    .appbar-periodo label { font-size: 11px; letter-spacing: .06em; text-transform: uppercase; color: var(--muted); }
    #selectorMesGlobal {
      border: 1px solid var(--line); border-radius: 8px; padding: 8px 12px; background: #fff;
      min-width: 180px; color: var(--ink); font-weight: 600;
    }
    .cxc-monto { color: var(--warn); font-variant-numeric: tabular-nums; }
    .content { padding: 22px 24px 40px; }

    .kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 18px; }
    .card {
      background: var(--card); border: 1px solid var(--line); border-radius: var(--radius);
      box-shadow: var(--shadow);
    }
    .kpi { padding: 16px 18px; }
    .kpi .label { font-size: 12px; color: var(--muted); text-transform: uppercase; letter-spacing: .06em; }
    .kpi .value { font-size: 24px; font-weight: 700; margin-top: 6px; font-variant-numeric: tabular-nums; }
    .kpi .hint { font-size: 12px; color: var(--muted); margin-top: 4px; }
    .kpi.pos .value { color: var(--ok); }
    .kpi.neg .value { color: var(--bad); }

    .toolbar { display: flex; flex-wrap: wrap; gap: 8px; align-items: end; margin-bottom: 14px; }
    .field { display: flex; flex-direction: column; gap: 4px; }
    .field label { font-size: 12px; color: var(--muted); }
    .field input, .field select, .field textarea {
      border: 1px solid var(--line); border-radius: 8px; padding: 8px 10px; background: #fff; min-width: 0;
    }
    .field textarea { min-height: 72px; resize: vertical; }
    .grow { flex: 1; min-width: 160px; }

    .btn {
      border: 0; border-radius: 8px; padding: 9px 14px; font-weight: 600;
      background: var(--sapphire); color: #fff;
    }
    .btn:hover { background: var(--sapphire-d); }
    .btn.ghost { background: #fff; color: var(--ink); border: 1px solid var(--line); }
    .btn.gold { background: var(--gold); color: #fff; }
    .btn.danger { background: var(--bad); }
    .btn.sm { padding: 6px 10px; font-size: 13px; font-weight: 600; }
    .btn-row { display: flex; gap: 6px; flex-wrap: wrap; }

    table.data { width: 100%; border-collapse: collapse; font-size: 14px; }
    table.data th {
      text-align: left; font-size: 11px; letter-spacing: .06em; text-transform: uppercase;
      color: var(--muted); padding: 10px 12px; border-bottom: 1px solid var(--line); background: #f7fafc;
    }
    table.data td { padding: 10px 12px; border-bottom: 1px solid var(--line); vertical-align: top; }
    table.data tr:hover td { background: #f4f8fc; }
    .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .tag {
      display: inline-block; font-size: 11px; font-weight: 650; padding: 2px 8px; border-radius: 999px;
    }
    .tag.in { background: #d1fae5; color: #065f46; }
    .tag.out { background: #fee2e2; color: #991b1b; }
    .tag.tr { background: #e0e7ff; color: #3730a3; }
    .tag.st { background: #e2e8f0; color: #334155; }
    .muted { color: var(--muted); }
    .empty { padding: 28px; text-align: center; color: var(--muted); }

    .grid-2 { display: grid; grid-template-columns: 1.4fr 1fr; gap: 14px; }
    .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }
    .pad { padding: 16px 18px; }
    .card h3 { margin: 0 0 12px; font-size: 15px; }
    .split { display: flex; justify-content: space-between; align-items: center; gap: 8px; }

    .chart { display: flex; align-items: flex-end; gap: 8px; height: 180px; padding: 8px 4px 0; }
    .bar-col { flex: 1; display: flex; flex-direction: column; align-items: center; gap: 6px; height: 100%; }
    .bar-pair { flex: 1; width: 100%; display: flex; align-items: flex-end; justify-content: center; gap: 3px; }
    .bar { width: 12px; border-radius: 4px 4px 0 0; min-height: 2px; }
    .bar.in { background: var(--in); }
    .bar.out { background: var(--out); }
    .bar-col span { font-size: 10px; color: var(--muted); }

    .legend { display: flex; gap: 14px; font-size: 12px; color: var(--muted); margin-bottom: 8px; }
    .dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; margin-right: 6px; }
    .dot.in { background: var(--in); }
    .dot.out { background: var(--out); }

    dialog.modal {
      border: 0; border-radius: 14px; padding: 0; width: min(720px, calc(100vw - 24px));
      box-shadow: 0 24px 60px rgba(12,30,51,.28);
    }
    dialog.modal::backdrop { background: rgba(12,30,51,.45); }
    #modalRapido { width: min(500px, calc(100vw - 24px)); z-index: 60; }
    button[data-quick-add] { flex: 0 0 auto; }
    .modal-h { padding: 16px 18px; border-bottom: 1px solid var(--line); display: flex; justify-content: space-between; align-items: center; }
    .modal-h h3 { margin: 0; }
    .modal-b { padding: 16px 18px 18px; }
    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .form-grid .full { grid-column: 1 / -1; }

    #toast {
      position: fixed; right: 20px; bottom: 20px; background: var(--navy); color: #fff;
      padding: 12px 16px; border-radius: 10px; display: none; z-index: 50; max-width: 360px;
    }
    #toast.show { display: block; }

    .banner {
      background: var(--warn-bg); color: #7c3d00; border: 1px solid #f3d19c;
      padding: 10px 14px; border-radius: 10px; margin-bottom: 14px; font-size: 13px;
    }
    .alert { padding: 10px 12px; border-radius: 8px; font-size: 13px; margin-bottom: 10px; }
    .alert.err { background: var(--bad-bg); color: #7f1d1d; }
    .alert.ok { background: var(--ok-bg); color: #14532d; }

    .pager { display: flex; justify-content: flex-end; gap: 8px; align-items: center; padding: 10px 12px; font-size: 13px; color: var(--muted); }
    .used-high { color: var(--bad); font-weight: 700; }
    .saldo-tc { display: flex; flex-direction: column; gap: 2px; text-align: right; font-variant-numeric: tabular-nums; }
    .alerta-factura td { background: var(--bad-bg); }
    table.data tr.alerta-factura:hover td { background: #f8d0cc; }
    .tag.fac-ok { background: var(--ok-bg); color: var(--ok); }
    .tag.fac-bad { background: #f5c2c0; color: var(--bad); }
    .tag.prin { background: var(--gold-s); color: var(--navy); }
    .er-card { border-top: 4px solid var(--sapphire); }
    .er-table td.concepto { padding-left: 22px; }
    .er-sec td { background: #f4f8fc; font-weight: 700; letter-spacing: .04em; font-size: 12px; }
    .er-total td { font-weight: 700; border-top: 2px solid var(--line); }
    .er-neto td { font-weight: 750; }
    .er-neto.pos td { background: var(--ok-bg); color: var(--ok); }
    .er-neto.neg td { background: var(--bad-bg); color: var(--bad); }
    .er-iva td { color: var(--muted); font-size: 13px; background: #f7fafc; }
    .er-scroll { overflow-x: auto; }
    .er-comp { min-width: 980px; font-size: 12px; }
    .er-comp th, .er-comp td { text-align: right; white-space: nowrap; }
    .er-comp th:first-child, .er-comp td:first-child { text-align: left; position: sticky; left: 0; background: #fff; }
    .er-comp .pos { color: var(--ok); font-weight: 700; }
    .er-comp .neg { color: var(--bad); font-weight: 700; }
    .check-row { flex-direction: row !important; align-items: center; gap: 18px; }
    .check { display: flex; align-items: center; gap: 8px; font-size: 14px; color: var(--ink); cursor: pointer; }

    @media (max-width: 1100px) {
      .kpis, .grid-2, .grid-3, .form-grid { grid-template-columns: 1fr 1fr; }
    }
    @media (max-width: 800px) {
      body { flex-direction: column; }
      .sidebar { width: 100%; height: auto; position: relative; }
      .nav { flex-direction: row; overflow-x: auto; }
      .kpis, .grid-2, .grid-3, .form-grid { grid-template-columns: 1fr; }
    }
    @media print {
      .sidebar, header.appbar .btn-row, header.appbar .appbar-periodo, .toolbar, .no-print { display: none !important; }
      body { display: block; background: #fff; }
      .main { display: block; }
      .content { padding: 0; }
      .card { box-shadow: none; break-inside: avoid; }
      .er-scroll { overflow: visible; }
      .er-comp { min-width: 0; font-size: 8px; }
      .er-comp th:first-child, .er-comp td:first-child { position: static; }
      .er-neto.pos td, .er-neto.neg td, .er-sec td, .er-iva td {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
      }
    }
  </style>
</head>
<body>
  <aside class="sidebar">
    <div class="brand">
      <div class="brand-kicker">ASTREA</div>
      <h1>Finanzas</h1>
    </div>
    <nav class="nav" id="nav">
      <button data-view="resumen" class="active">Resumen</button>
      <button data-view="movimientos">Movimientos</button>
      <button data-view="cuentas">Cuentas</button>
      <button data-view="proyectos">Proyectos</button>
      <button data-view="clientes">Clientes</button>
      <button data-view="catalogos">Catálogos</button>
      <button data-view="reportes">Reportes</button>
      <button data-view="datos">Datos y respaldo</button>
    </nav>
    <div class="side-foot">
      <div>Sesión: {{ $usuario->name ?? 'Sistema' }}</div>
      <div id="estadoGuardado" style="margin-top: 4px;">Conectando con el servidor…</div>
      <a href="{{ route('dashboard') }}" style="color: var(--gold-s); display: inline-block; margin-top: 10px;">← Volver al sistema</a>
    </div>
  </aside>

  <div class="main">
    <header class="appbar">
      <div>
        <h2 id="tituloVista">Resumen</h2>
        <div class="appbar-meta" id="metaVista">Salud financiera del periodo</div>
      </div>
      <div class="appbar-periodo">
        <label for="selectorAmbito">Ámbito</label>
        <select id="selectorAmbito" aria-label="Selector de ámbito">
          <option value="empresa">Empresa</option>
          <option value="personal">Personal</option>
          <option value="consolidado">Consolidado</option>
        </select>
      </div>
      <div class="appbar-periodo">
        <label for="selectorMesGlobal">Mes activo</label>
        <select id="selectorMesGlobal" aria-label="Selector de mes global"></select>
      </div>
      <div class="btn-row">
        <button class="btn gold" type="button" id="btnNuevoIngreso">+ Ingreso</button>
        <button class="btn danger" type="button" id="btnNuevoEgreso">+ Egreso</button>
        <button class="btn ghost" type="button" id="btnNuevaTransferencia">Transferencia</button>
      </div>
    </header>
    <main class="content" id="contenido"></main>
  </div>

  <dialog class="modal" id="modal"></dialog>
  <dialog class="modal" id="modalRapido" style="z-index: 60; max-width: 500px;"></dialog>
  <div id="toast"></div>

  <script>
(function () {
  "use strict";

  /* ========================================================================
     CAPA DE ALMACENAMIENTO (INTEGRADA A LARAVEL)
     El documento vive en la tabla finance_panel_states y se expone por
     /finanzas/panel/state. Se conserva una copia en memoria para que toda la
     lógica de negocio siga siendo síncrona; cada cambio se envía al servidor
     con un guardado diferido y se refleja en el pie del menú.
     ======================================================================== */
  var CLAVE_ALMACEN = "zafiro.finanzas.v1"; // solo se usa como nombre del respaldo
  var VERSION_ESQUEMA = 1;
  var URL_ESTADO = window.__FINANZAS_URL_ESTADO__ || "/finanzas/panel/state";
  var TOKEN_CSRF = (document.querySelector('meta[name="csrf-token"]') || {}).content || "";
  var cacheEstado = null;
  var temporizadorGuardado = null;
  var guardadoEnCurso = false;
  var guardadoDiferido = false;

  function estadoActual() {
    if (!cacheEstado) {
      var inicial = window.__FINANZAS_ESTADO__;
      cacheEstado = inicial && typeof inicial === "object" ? hidratar(inicial) : null;
    }
    return cacheEstado;
  }

  function avisarGuardado(texto, esError) {
    var el = document.getElementById("estadoGuardado");
    if (!el) return;
    el.textContent = texto;
    el.style.color = esError ? "#f5c2c0" : "#8ea0b5";
  }

  function programarGuardado() {
    avisarGuardado("Guardando cambios…");
    if (temporizadorGuardado) clearTimeout(temporizadorGuardado);
    temporizadorGuardado = setTimeout(enviarEstado, 400);
  }

  function enviarEstado() {
    temporizadorGuardado = null;
    if (!cacheEstado) return;
    if (guardadoEnCurso) { guardadoDiferido = true; return; }
    guardadoEnCurso = true;
    fetch(URL_ESTADO, {
      method: "PUT",
      headers: {
        "Content-Type": "application/json",
        "Accept": "application/json",
        "X-CSRF-TOKEN": TOKEN_CSRF,
        "X-Requested-With": "XMLHttpRequest"
      },
      body: JSON.stringify({ payload: cacheEstado })
    }).then(function (r) {
      if (!r.ok) throw new Error("HTTP " + r.status);
      return r.json();
    }).then(function (data) {
      guardadoEnCurso = false;
      if (guardadoDiferido) { guardadoDiferido = false; enviarEstado(); return; }
      if (data && data.actualizadoEn && cacheEstado) cacheEstado.meta.actualizadoEn = data.actualizadoEn;
      avisarGuardado("Guardado en el servidor · " + new Date().toLocaleTimeString("es-MX"));
    }).catch(function (err) {
      guardadoEnCurso = false;
      guardadoDiferido = false;
      avisarGuardado("No se pudo guardar. Revisa la conexión.", true);
      console.error("enviarEstado:", err);
    });
  }

  function clonar(obj) {
    return JSON.parse(JSON.stringify(obj));
  }

  function estadoVacio() {
    return {
      version: VERSION_ESQUEMA,
      meta: {
        empresa: "ASTREA",
        moneda: "MXN",
        demostracion: false,
        creadoEn: new Date().toISOString(),
        actualizadoEn: new Date().toISOString()
      },
      clientes: [],
      proyectos: [],
      cuentas: [],
      categoriasIngreso: [],
      categoriasEgreso: [],
      gastosRecurrentes: [],
      movimientos: []
    };
  }

  function hidratar(bruto) {
    var base = estadoVacio();
    if (!bruto || typeof bruto !== "object") return base;
    base.version = VERSION_ESQUEMA;
    base.meta = Object.assign(base.meta, bruto.meta || {});
    base.clientes = Array.isArray(bruto.clientes) ? bruto.clientes : [];
    base.proyectos = (Array.isArray(bruto.proyectos) ? bruto.proyectos : []).map(function (p) {
      p.anticipoInicial = redondear(toNum(p.anticipoInicial));
      p.fechaAceptacion = p.fechaAceptacion ? String(p.fechaAceptacion).slice(0, 10) : "";
      return p;
    });
    base.cuentas = (Array.isArray(bruto.cuentas) ? bruto.cuentas : []).map(function (c) {
      c.ambito = c.ambito === "personal" ? "personal" : "empresa";
      c.esPrincipal = !!c.esPrincipal && c.ambito === "empresa";
      return c;
    });
    base.categoriasIngreso = (Array.isArray(bruto.categoriasIngreso) ? bruto.categoriasIngreso : []).map(normalizarAmbitoCatalogo);
    base.categoriasEgreso = (Array.isArray(bruto.categoriasEgreso) ? bruto.categoriasEgreso : []).map(normalizarAmbitoCatalogo);
    base.gastosRecurrentes = Array.isArray(bruto.gastosRecurrentes) ? bruto.gastosRecurrentes : [];
    base.movimientos = (Array.isArray(bruto.movimientos) ? bruto.movimientos : []).map(function (m) {
      m.grupoTransferenciaId = m.grupoTransferenciaId || "";
      m.conceptoTraspaso = m.conceptoTraspaso || "";
      m.esAportacionCapital = !!m.esAportacionCapital;
      m.esReembolso = !!m.esReembolso;
      m.esRetiroSocio = !!m.esRetiroSocio;
      m.excluirResultados = !!m.excluirResultados;
      return m;
    });
    return base;
  }

  function normalizarAmbitoCatalogo(c) {
    if (c.ambito !== "empresa" && c.ambito !== "personal" && c.ambito !== "ambos") c.ambito = "ambos";
    return c;
  }

  function cargarDatos() {
    var est = estadoActual();
    return est ? clonar(est) : estadoVacio();
  }

  function guardarDatos(datos) {
    var limpio = hidratar(datos);
    limpio.meta.actualizadoEn = new Date().toISOString();
    cacheEstado = clonar(limpio);
    programarGuardado();
    return clonar(limpio);
  }

  function actualizarDatos(mutador) {
    var actual = cargarDatos();
    var siguiente;
    if (typeof mutador === "function") {
      siguiente = mutador(clonar(actual));
    } else if (mutador && typeof mutador === "object") {
      siguiente = Object.assign(clonar(actual), mutador);
    } else {
      throw new Error("actualizarDatos requiere una función o un objeto.");
    }
    return guardarDatos(siguiente);
  }

  function eliminarDatos() {
    cacheEstado = estadoVacio();
    programarGuardado();
    return estadoVacio();
  }

  function exportarDatos() {
    var datos = cargarDatos();
    var texto = JSON.stringify(datos, null, 2);
    var blob = new Blob([texto], { type: "application/json;charset=utf-8" });
    var url = URL.createObjectURL(blob);
    var a = document.createElement("a");
    var fecha = new Date().toISOString().slice(0, 10);
    a.href = url;
    a.download = "zafiro-finanzas-" + fecha + ".json";
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
    return texto;
  }

  function importarDatos(fuente) {
    var objeto;
    if (typeof fuente === "string") {
      objeto = JSON.parse(fuente);
    } else if (fuente && typeof fuente === "object") {
      objeto = fuente;
    } else {
      throw new Error("importarDatos espera un JSON o un objeto.");
    }
    if (!objeto.clientes && !objeto.movimientos && !objeto.cuentas) {
      throw new Error("El archivo no tiene la estructura de Finanzas ASTREA.");
    }
    objeto.meta = Object.assign({}, objeto.meta || {}, {
      demostracion: false,
      actualizadoEn: new Date().toISOString()
    });
    return guardarDatos(objeto);
  }

  /* ========================================================================
     LÓGICA DE NEGOCIO
     Opera sobre el modelo en memoria y persiste solo a través de la capa
     anterior. No llama a localStorage.
     ======================================================================== */
  var TITULOS = {
    resumen: ["Resumen", "Indicadores, liquidez y actividad reciente"],
    movimientos: ["Movimientos", "Ingresos, egresos y transferencias"],
    cuentas: ["Cuentas", "Bancos, caja y saldos calculados"],
    proyectos: ["Proyectos", "Presupuesto frente a ejecución real"],
    clientes: ["Clientes", "Relación comercial vinculada a proyectos"],
    catalogos: ["Catálogos", "Categorías de ingreso y egreso"],
    reportes: ["Reportes", "Resultados, IVA y rentabilidad por proyecto"],
    datos: ["Datos y respaldo", "Exportar, importar o reiniciar la información del módulo"]
  };

  function nuevoId(prefijo) {
    var aleatorio = (crypto.randomUUID && crypto.randomUUID()) ||
      (Date.now().toString(36) + Math.random().toString(36).slice(2, 10));
    return (prefijo || "id") + "_" + aleatorio;
  }

  function hoyISO() {
    var d = new Date();
    var m = String(d.getMonth() + 1).padStart(2, "0");
    var dia = String(d.getDate()).padStart(2, "0");
    return d.getFullYear() + "-" + m + "-" + dia;
  }

  function primerDiaMes(iso) {
    return (iso || hoyISO()).slice(0, 7) + "-01";
  }

  function ultimoDiaMes(iso) {
    var p = (iso || hoyISO()).split("-").map(Number);
    var dt = new Date(p[0], p[1], 0);
    return dt.getFullYear() + "-" + String(dt.getMonth() + 1).padStart(2, "0") + "-" + String(dt.getDate()).padStart(2, "0");
  }

  function money(n) {
    var v = Number(n) || 0;
    return new Intl.NumberFormat("es-MX", { style: "currency", currency: "MXN" }).format(v);
  }

  function esc(s) {
    return String(s == null ? "" : s)
      .replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;").replace(/'/g, "&#39;");
  }

  function porId(lista, id) {
    if (!id) return null;
    for (var i = 0; i < lista.length; i++) if (lista[i].id === id) return lista[i];
    return null;
  }

  function nombreDe(lista, id, vacio) {
    var x = porId(lista, id);
    return x ? x.nombre : (vacio || "—");
  }

  function toNum(v) {
    var n = parseFloat(String(v).replace(",", "."));
    return isFinite(n) ? n : 0;
  }

  function redondear(n) {
    return Math.round((Number(n) || 0) * 100) / 100;
  }

  function enPeriodo(fecha, desde, hasta) {
    if (desde && fecha < desde) return false;
    if (hasta && fecha > hasta) return false;
    return true;
  }

  function catalogosBase() {
    function cat(nombre) { return { id: nuevoId("cat"), nombre: nombre }; }
    return {
      categoriasIngreso: [
        cat("Honorarios profesionales"),
        cat("Anticipo de proyecto"),
        cat("Estimación / avance"),
        cat("Reembolso"),
        cat("Otro ingreso")
      ],
      categoriasEgreso: [
        cat("Nómina y honorarios"),
        cat("Materiales y campo"),
        cat("Software y licencias"),
        cat("Combustible y viáticos"),
        cat("Renta y servicios"),
        cat("Impuestos y derechos"),
        cat("Herramienta y equipo"),
        cat("Otro egreso")
      ]
    };
  }

  function datosDemostracion() {
    var cats = catalogosBase();
    var cHonor = cats.categoriasIngreso[0].id;
    var cAnt = cats.categoriasIngreso[1].id;
    var cEst = cats.categoriasIngreso[2].id;
    var cNom = cats.categoriasEgreso[0].id;
    var cMat = cats.categoriasEgreso[1].id;
    var cSoft = cats.categoriasEgreso[2].id;
    var cVia = cats.categoriasEgreso[3].id;
    var cImp = cats.categoriasEgreso[5].id;

    var cli1 = { id: nuevoId("cli"), nombre: "Constructora del Norte SA de CV", rfc: "CNO850214AB1", contacto: "Ing. Laura Méndez", telefono: "81 5555 1200", notas: "Cliente recurrente de estructural." };
    var cli2 = { id: nuevoId("cli"), nombre: "Municipio de San Pedro", rfc: "MSP850101XX9", contacto: "Dir. de Obras", telefono: "81 4444 3300", notas: "" };
    var cli3 = { id: nuevoId("cli"), nombre: "Planta Industrias Vega", rfc: "PIV920308CD2", contacto: "Arq. Héctor Vega", telefono: "81 2222 9090", notas: "" };

    var p1 = { id: nuevoId("pro"), nombre: "Diseño estructural Edificio Norte", clienteId: cli1.id, estado: "en_curso", presupuesto: 480000, fechaInicio: "2026-01-15", notas: "Memorias, planos y supervisión." };
    var p2 = { id: nuevoId("pro"), nombre: "Instalación eléctrica Planta Vega", clienteId: cli3.id, estado: "en_curso", presupuesto: 320000, fechaInicio: "2026-03-01", notas: "" };
    var p3 = { id: nuevoId("pro"), nombre: "Estudio de suelos San Pedro", clienteId: cli2.id, estado: "cerrado", presupuesto: 95000, fechaInicio: "2025-11-10", notas: "Entregado." };

    var ctaBan = { id: nuevoId("cta"), nombre: "BBVA empresarial", tipo: "banco", banco: "BBVA", clabe: "012580001234567890", saldoInicial: 180000, ambito: "empresa", esPrincipal: true };
    var ctaEfe = { id: nuevoId("cta"), nombre: "Caja general", tipo: "efectivo", banco: "", clabe: "", saldoInicial: 12000 };
    var ctaChica = { id: nuevoId("cta"), nombre: "Caja chica campo", tipo: "caja", banco: "", clabe: "", saldoInicial: 4000 };

    function mov(o) {
      return Object.assign({
        id: nuevoId("mov"),
        iva: 0,
        proyectoId: "",
        clienteId: "",
        categoriaId: "",
        cuentaDestinoId: "",
        referencia: "",
        descripcion: "",
        creadoEn: new Date().toISOString()
      }, o);
    }

    var movimientos = [
      mov({ tipo: "ingreso", fecha: "2026-01-20", importe: 139200, iva: 19200, cuentaId: ctaBan.id, categoriaId: cAnt, proyectoId: p1.id, clienteId: cli1.id, referencia: "FAC-1001", descripcion: "Anticipo 25% Edificio Norte" }),
      mov({ tipo: "ingreso", fecha: "2026-03-18", importe: 185600, iva: 25600, cuentaId: ctaBan.id, categoriaId: cEst, proyectoId: p1.id, clienteId: cli1.id, referencia: "FAC-1014", descripcion: "Estimación 2 Edificio Norte" }),
      mov({ tipo: "ingreso", fecha: "2026-04-02", importe: 110200, iva: 15200, cuentaId: ctaBan.id, categoriaId: cHonor, proyectoId: p2.id, clienteId: cli3.id, referencia: "FAC-1020", descripcion: "Ingeniería eléctrica — primer paquete" }),
      mov({ tipo: "ingreso", fecha: "2026-02-12", importe: 110200, iva: 15200, cuentaId: ctaBan.id, categoriaId: cHonor, proyectoId: p3.id, clienteId: cli2.id, referencia: "FAC-1008", descripcion: "Estudio de suelos cerrado" }),
      mov({ tipo: "egreso", fecha: "2026-02-28", importe: 87000, iva: 0, cuentaId: ctaBan.id, categoriaId: cNom, proyectoId: "", clienteId: "", referencia: "NOM-FEB", descripcion: "Nómina febrero" }),
      mov({ tipo: "egreso", fecha: "2026-03-28", importe: 87000, iva: 0, cuentaId: ctaBan.id, categoriaId: cNom, proyectoId: "", clienteId: "", referencia: "NOM-MAR", descripcion: "Nómina marzo" }),
      mov({ tipo: "egreso", fecha: "2026-04-28", importe: 87000, iva: 0, cuentaId: ctaBan.id, categoriaId: cNom, proyectoId: "", clienteId: "", referencia: "NOM-ABR", descripcion: "Nómina abril" }),
      mov({ tipo: "egreso", fecha: "2026-03-05", importe: 18560, iva: 2560, cuentaId: ctaBan.id, categoriaId: cMat, proyectoId: p1.id, clienteId: "", referencia: "OC-331", descripcion: "Impresiones y muestras de concreto" }),
      mov({ tipo: "egreso", fecha: "2026-04-10", importe: 12760, iva: 1760, cuentaId: ctaBan.id, categoriaId: cSoft, proyectoId: p2.id, clienteId: "", referencia: "SW-ETAP", descripcion: "Licencia de software eléctrico" }),
      mov({ tipo: "egreso", fecha: "2026-04-15", importe: 3480, iva: 480, cuentaId: ctaChica.id, categoriaId: cVia, proyectoId: p2.id, clienteId: "", referencia: "", descripcion: "Viáticos visita a planta" }),
      mov({ tipo: "egreso", fecha: "2026-05-10", importe: 23200, iva: 0, cuentaId: ctaBan.id, categoriaId: cImp, proyectoId: "", clienteId: "", referencia: "ISR-PROV", descripcion: "Provisión ISR" }),
      mov({ tipo: "ingreso", fecha: "2026-05-22", importe: 92800, iva: 12800, cuentaId: ctaBan.id, categoriaId: cEst, proyectoId: p2.id, clienteId: cli3.id, referencia: "FAC-1033", descripcion: "Segundo paquete eléctrico" }),
      mov({ tipo: "ingreso", fecha: "2026-06-08", importe: 69600, iva: 9600, cuentaId: ctaBan.id, categoriaId: cHonor, proyectoId: p1.id, clienteId: cli1.id, referencia: "FAC-1040", descripcion: "Supervisión de obra" }),
      mov({ tipo: "egreso", fecha: "2026-06-28", importe: 87000, iva: 0, cuentaId: ctaBan.id, categoriaId: cNom, proyectoId: "", clienteId: "", referencia: "NOM-JUN", descripcion: "Nómina junio" }),
      mov({ tipo: "egreso", fecha: "2026-07-04", importe: 5220, iva: 720, cuentaId: ctaEfe.id, categoriaId: cVia, proyectoId: p1.id, clienteId: "", referencia: "", descripcion: "Combustible supervisión" }),
      mov({ tipo: "egreso", fecha: "2026-07-28", importe: 90000, iva: 0, cuentaId: ctaBan.id, categoriaId: cNom, proyectoId: "", clienteId: "", referencia: "NOM-JUL", descripcion: "Nómina julio" }),
      mov({ tipo: "egreso", fecha: "2026-08-12", importe: 16240, iva: 2240, cuentaId: ctaBan.id, categoriaId: cMat, proyectoId: p2.id, clienteId: "", referencia: "OC-410", descripcion: "Tableros y material eléctrico de apoyo" }),
      mov({ tipo: "egreso", fecha: "2026-08-28", importe: 90000, iva: 0, cuentaId: ctaBan.id, categoriaId: cNom, proyectoId: "", clienteId: "", referencia: "NOM-AGO", descripcion: "Nómina agosto" }),
      mov({ tipo: "ingreso", fecha: "2026-08-20", importe: 162400, iva: 22400, cuentaId: ctaBan.id, categoriaId: cEst, proyectoId: p1.id, clienteId: cli1.id, referencia: "FAC-1055", descripcion: "Estimación 3 Edificio Norte" }),
      mov({ tipo: "transferencia", fecha: "2026-04-16", importe: 5000, iva: 0, cuentaId: ctaBan.id, cuentaDestinoId: ctaChica.id, categoriaId: "", proyectoId: "", clienteId: "", referencia: "TR-01", descripcion: "Reposición caja chica" }),
      mov({ tipo: "transferencia", fecha: "2026-07-05", importe: 8000, iva: 0, cuentaId: ctaBan.id, cuentaDestinoId: ctaEfe.id, categoriaId: "", proyectoId: "", clienteId: "", referencia: "TR-02", descripcion: "Fondo para gastos de campo" })
    ];

    var estado = estadoVacio();
    estado.meta.demostracion = true;
    estado.clientes = [cli1, cli2, cli3];
    estado.proyectos = [p1, p2, p3];
    estado.cuentas = [ctaBan, ctaEfe, ctaChica];
    estado.categoriasIngreso = cats.categoriasIngreso;
    estado.categoriasEgreso = cats.categoriasEgreso;
    estado.movimientos = movimientos;
    return estado;
  }

  function asegurarEstadoInicial() {
    var actual = cargarDatos();
    var vacio = !actual.cuentas.length && !actual.movimientos.length && !actual.clientes.length;
    if (vacio) {
      guardarDatos(datosDemostracion());
    }
  }

  function saldoCuenta(estado, cuentaId, hasta) {
    var cta = porId(estado.cuentas, cuentaId);
    if (!cta) return 0;
    var esTC = cta.tipo === "tarjeta_credito";
    var saldo = Number(cta.saldoInicial) || 0;
    estado.movimientos.forEach(function (m) {
      if (hasta && m.fecha > hasta) return;
      var imp = Number(m.importe) || 0;
      if (esTC) {
        if (m.tipo === "ingreso" && m.cuentaId === cuentaId) saldo -= imp;
        if (m.tipo === "egreso" && m.cuentaId === cuentaId) saldo += imp;
        if (m.tipo === "transferencia") {
          if (m.cuentaId === cuentaId) saldo += imp;
          if (m.cuentaDestinoId === cuentaId) saldo -= imp;
        }
      } else {
        if (m.tipo === "ingreso" && m.cuentaId === cuentaId) saldo += imp;
        if (m.tipo === "egreso" && m.cuentaId === cuentaId) saldo -= imp;
        if (m.tipo === "transferencia") {
          if (m.cuentaId === cuentaId) saldo -= imp;
          if (m.cuentaDestinoId === cuentaId) saldo += imp;
        }
      }
    });
    return redondear(saldo);
  }

  function liquidezTotal(estado, hasta) {
    return liquidezPorAmbito(estado, "consolidado", hasta);
  }

  function liquidezPorAmbito(estado, ambito, hasta) {
    return redondear(estado.cuentas.reduce(function (acc, c) {
      if (c.tipo === "tarjeta_credito") return acc;
      if (ambito !== "consolidado" && ambitoDeCuenta(c) !== ambito) return acc;
      return acc + saldoCuenta(estado, c.id, hasta);
    }, 0));
  }

  function ambitoDeCuenta(c) {
    return c && c.ambito === "personal" ? "personal" : "empresa";
  }

  function ambitoDeId(estado, cuentaId) {
    return ambitoDeCuenta(porId(estado.cuentas, cuentaId));
  }

  function visibleEnAmbito(estado, m) {
    if (ambitoActivo === "consolidado") return true;
    return ambitoDeId(estado, m.cuentaId) === ambitoActivo;
  }

  function operaEnResultados(m) {
    if (!m || m.tipo === "transferencia") return false;
    if (m.esAportacionCapital || m.esReembolso || m.esRetiroSocio || m.excluirResultados) return false;
    if (ambitoActivo === "consolidado" && m.grupoTransferenciaId) return false;
    return m.tipo === "ingreso" || m.tipo === "egreso";
  }

  function totalesPeriodo(estado, desde, hasta) {
    var ing = 0, egr = 0, ivaTras = 0, ivaAcr = 0;
    estado.movimientos.forEach(function (m) {
      if (!enPeriodo(m.fecha, desde, hasta) || !visibleEnAmbito(estado, m) || !operaEnResultados(m)) return;
      if (m.tipo === "ingreso") {
        ing += Number(m.importe) || 0;
        ivaTras += Number(m.iva) || 0;
      }
      if (m.tipo === "egreso") {
        egr += Number(m.importe) || 0;
        ivaAcr += Number(m.iva) || 0;
      }
    });
    return {
      ingresos: redondear(ing),
      egresos: redondear(egr),
      resultado: redondear(ing - egr),
      ivaTrasladado: redondear(ivaTras),
      ivaAcreditable: redondear(ivaAcr),
      ivaNeto: redondear(ivaTras - ivaAcr)
    };
  }

  function ejecucionProyecto(estado, proyectoId) {
    var ing = 0, egr = 0;
    estado.movimientos.forEach(function (m) {
      if (m.proyectoId !== proyectoId) return;
      if (m.tipo === "ingreso") ing += Number(m.importe) || 0;
      if (m.tipo === "egreso") egr += Number(m.importe) || 0;
    });
    var p = porId(estado.proyectos, proyectoId);
    var pres = p ? Number(p.presupuesto) || 0 : 0;
    return {
      ingresos: redondear(ing),
      egresos: redondear(egr),
      margen: redondear(ing - egr),
      presupuesto: pres,
      avanceIngreso: pres ? redondear((ing / pres) * 100) : 0
    };
  }

  function serieMensual(estado, meses, mesFin) {
    var out = [];
    var base = (mesFin || hoyISO()).slice(0, 7).split("-").map(Number);
    var d = new Date(base[0], base[1] - 1, 1);
    for (var i = meses - 1; i >= 0; i--) {
      var x = new Date(d.getFullYear(), d.getMonth() - i, 1);
      var y = x.getFullYear();
      var m = x.getMonth() + 1;
      var clave = y + "-" + String(m).padStart(2, "0");
      var desde = clave + "-01";
      var hasta = ultimoDiaMes(desde);
      var t = totalesPeriodo(estado, desde, hasta);
      out.push({ clave: clave, etiqueta: x.toLocaleDateString("es-MX", { month: "short" }), ingresos: t.ingresos, egresos: t.egresos });
    }
    return out;
  }

  function agrupadoPorCategoria(estado, tipo, desde, hasta) {
    var cats = tipo === "ingreso" ? estado.categoriasIngreso : estado.categoriasEgreso;
    var map = {};
    cats.forEach(function (c) { map[c.id] = { nombre: c.nombre, total: 0 }; });
    map[""] = { nombre: "Sin categoría", total: 0 };
    estado.movimientos.forEach(function (m) {
      if (m.tipo !== tipo || !enPeriodo(m.fecha, desde, hasta)) return;
      var k = m.categoriaId || "";
      if (!map[k]) map[k] = { nombre: "Categoría eliminada", total: 0 };
      map[k].total += Number(m.importe) || 0;
    });
    return Object.keys(map).map(function (k) {
      return { id: k, nombre: map[k].nombre, total: redondear(map[k].total) };
    }).filter(function (r) { return r.total !== 0; }).sort(function (a, b) { return b.total - a.total; });
  }

  function estadoResultados(estado, desde, hasta) {
    function acumular(tipo) {
      var cats = tipo === "ingreso" ? estado.categoriasIngreso : estado.categoriasEgreso;
      var map = {};
      cats.forEach(function (c) { map[c.id] = { nombre: c.nombre, subtotal: 0, total: 0 }; });
      var sub = 0, tot = 0, iva = 0;
      estado.movimientos.forEach(function (m) {
        if (m.tipo !== tipo || !enPeriodo(m.fecha, desde, hasta) || !visibleEnAmbito(estado, m) || !operaEnResultados(m)) return;
        var imp = Number(m.importe) || 0;
        var tax = Math.min(Math.max(Number(m.iva) || 0, 0), imp);
        var base = imp - tax;
        var k = m.categoriaId || "";
        if (!map[k]) map[k] = { nombre: k ? "Categoría eliminada" : "Sin categoría", subtotal: 0, total: 0 };
        map[k].subtotal += base;
        map[k].total += imp;
        sub += base;
        tot += imp;
        iva += tax;
      });
      return {
        lineas: Object.keys(map).map(function (k) {
          return { id: k, nombre: map[k].nombre, subtotal: redondear(map[k].subtotal), total: redondear(map[k].total) };
        }).filter(function (r) { return r.total !== 0; }).sort(function (a, b) { return b.total - a.total; }),
        subtotal: redondear(sub),
        total: redondear(tot),
        iva: redondear(iva)
      };
    }
    var ing = acumular("ingreso");
    var egr = acumular("egreso");
    var utilidad = redondear(ing.total - egr.total);
    return {
      ingresos: ing,
      egresos: egr,
      utilidadSub: redondear(ing.subtotal - egr.subtotal),
      utilidad: utilidad,
      margen: ing.total ? redondear((utilidad / ing.total) * 100) : null,
      ivaTrasladado: ing.iva,
      ivaAcreditable: egr.iva,
      ivaNeto: redondear(ing.iva - egr.iva)
    };
  }

  function comparativoAnual(estado, anio) {
    var nombres = ["Ene", "Feb", "Mar", "Abr", "May", "Jun", "Jul", "Ago", "Sep", "Oct", "Nov", "Dic"];
    var out = [];
    for (var m = 1; m <= 12; m++) {
      var clave = anio + "-" + String(m).padStart(2, "0");
      var desde = clave + "-01";
      var t = totalesPeriodo(estado, desde, ultimoDiaMes(desde));
      out.push({
        mes: nombres[m - 1],
        ingresos: t.ingresos,
        egresos: t.egresos,
        utilidad: t.resultado,
        margen: t.ingresos ? redondear((t.resultado / t.ingresos) * 100) : null
      });
    }
    return out;
  }

  function pctTxt(n) {
    if (n == null || !isFinite(n)) return "—";
    return new Intl.NumberFormat("es-MX", { minimumFractionDigits: 1, maximumFractionDigits: 1 }).format(n) + "%";
  }

  function validarMovimiento(estado, payload, idEdicion) {
    var e = [];
    if (!payload.tipo || ["ingreso", "egreso", "transferencia"].indexOf(payload.tipo) < 0) e.push("Tipo inválido.");
    if (!payload.fecha) e.push("La fecha es obligatoria.");
    if (!(toNum(payload.importe) > 0)) e.push("El importe debe ser mayor a cero.");
    if (!payload.cuentaId || !porId(estado.cuentas, payload.cuentaId)) e.push("Selecciona una cuenta válida.");
    if (payload.tipo === "transferencia") {
      if (!payload.cuentaDestinoId || !porId(estado.cuentas, payload.cuentaDestinoId)) e.push("Selecciona la cuenta destino.");
      if (payload.cuentaId === payload.cuentaDestinoId) e.push("Origen y destino deben ser distintos.");
    } else {
      var cats = payload.tipo === "ingreso" ? estado.categoriasIngreso : estado.categoriasEgreso;
      if (payload.categoriaId && !porId(cats, payload.categoriaId)) e.push("La categoría no corresponde al tipo de movimiento.");
      if (payload.proyectoId && !porId(estado.proyectos, payload.proyectoId)) e.push("Proyecto inexistente.");
      if (payload.clienteId && !porId(estado.clientes, payload.clienteId)) e.push("Cliente inexistente.");
      if (payload.proyectoId) {
        var pr = porId(estado.proyectos, payload.proyectoId);
        if (pr && payload.clienteId && pr.clienteId && pr.clienteId !== payload.clienteId) {
          e.push("El cliente no coincide con el cliente del proyecto.");
        }
      }
    }
    if (toNum(payload.iva) < 0) e.push("El IVA no puede ser negativo.");
    if (toNum(payload.iva) > toNum(payload.importe)) e.push("El IVA no puede superar el importe.");
    return e;
  }

  function leerBool(v) {
    return v === true || v === "on" || v === "true" || v === "1";
  }

  function normalizarMovimiento(payload, existente) {
    var tipo = payload.tipo;
    var proyecto = payload.proyectoId || "";
    var cliente = payload.clienteId || "";
    var requiere = tipo === "transferencia" ? false : leerBool(payload.requiereFactura);
    var facturado = tipo === "transferencia" ? false : (requiere && leerBool(payload.facturado));
    var mov = {
      id: existente ? existente.id : nuevoId("mov"),
      tipo: tipo,
      fecha: payload.fecha,
      importe: redondear(toNum(payload.importe)),
      iva: tipo === "transferencia" ? 0 : redondear(toNum(payload.iva)),
      cuentaId: payload.cuentaId,
      cuentaDestinoId: tipo === "transferencia" ? (payload.cuentaDestinoId || "") : "",
      categoriaId: tipo === "transferencia" ? "" : (payload.categoriaId || ""),
      proyectoId: tipo === "transferencia" ? "" : proyecto,
      clienteId: tipo === "transferencia" ? "" : cliente,
      referencia: String(payload.referencia || "").trim(),
      descripcion: String(payload.descripcion || "").trim(),
      requiereFactura: requiere,
      facturado: facturado,
      recurrenteId: tipo === "egreso" ? String(payload.recurrenteId || (existente && existente.recurrenteId) || "") : "",
      creadoEn: existente && existente.creadoEn ? existente.creadoEn : new Date().toISOString(),
      actualizadoEn: new Date().toISOString(),
      grupoTransferenciaId: String((existente && existente.grupoTransferenciaId) || payload.grupoTransferenciaId || ""),
      conceptoTraspaso: String((existente && existente.conceptoTraspaso) || payload.conceptoTraspaso || ""),
      esAportacionCapital: !!(existente && existente.esAportacionCapital),
      esReembolso: !!(existente && existente.esReembolso),
      esRetiroSocio: !!(existente && existente.esRetiroSocio),
      excluirResultados: !!(existente && existente.excluirResultados)
    };
    return mov;
  }

  function guardarMovimiento(payload, idEdicion) {
    var estado = cargarDatos();
    var existente = idEdicion ? porId(estado.movimientos, idEdicion) : null;
    var errores = validarMovimiento(estado, payload, idEdicion);
    if (errores.length) throw new Error(errores.join(" "));
    var mov = normalizarMovimiento(payload, existente);
    if (mov.proyectoId && !mov.clienteId) {
      var pr = porId(estado.proyectos, mov.proyectoId);
      if (pr) mov.clienteId = pr.clienteId || "";
    }
    actualizarDatos(function (est) {
      if (existente) {
        est.movimientos = est.movimientos.map(function (m) { return m.id === mov.id ? mov : m; });
      } else {
        est.movimientos.push(mov);
      }
      est.meta.demostracion = false;
      return est;
    });
    return mov;
  }

  function borrarMovimiento(id) {
    actualizarDatos(function (est) {
      var objetivo = porId(est.movimientos, id);
      var grupo = objetivo && objetivo.grupoTransferenciaId;
      est.movimientos = est.movimientos.filter(function (m) {
        if (m.id === id) return false;
        if (grupo && m.grupoTransferenciaId === grupo) return false;
        return true;
      });
      return est;
    });
  }

  var CONCEPTOS_TRASPASO = {
    nomina: "Pago de nómina / Honorarios propios",
    retiro: "Retiro / Préstamo a socio",
    aportacion: "Aportación de capital / Préstamo a la empresa",
    reembolso: "Reembolso de gastos"
  };

  function idCatPorNombre(lista, nombre) {
    var c = (lista || []).filter(function (x) { return x.nombre === nombre; })[0];
    return c ? c.id : "";
  }

  function movimientoLigero(base) {
    return {
      id: nuevoId("mov"),
      tipo: base.tipo,
      fecha: base.fecha,
      importe: base.importe,
      iva: 0,
      cuentaId: base.cuentaId,
      cuentaDestinoId: "",
      categoriaId: base.categoriaId || "",
      proyectoId: "",
      clienteId: "",
      referencia: base.referencia || "",
      descripcion: base.descripcion || "",
      requiereFactura: false,
      facturado: false,
      recurrenteId: "",
      grupoTransferenciaId: base.grupoTransferenciaId,
      conceptoTraspaso: base.conceptoTraspaso,
      esAportacionCapital: !!base.esAportacionCapital,
      esReembolso: !!base.esReembolso,
      esRetiroSocio: !!base.esRetiroSocio,
      excluirResultados: !!base.excluirResultados
    };
  }

  function guardarTraspasoInterambito(payload, idEdicion) {
    var concepto = payload.conceptoTraspaso;
    if (!CONCEPTOS_TRASPASO[concepto]) throw new Error("Elige el concepto del traspaso entre ámbitos.");
    actualizarDatos(function (est) {
      var origen = ambitoDeId(est, payload.cuentaId);
      var destino = ambitoDeId(est, payload.cuentaDestinoId);
      if (origen === destino) throw new Error("Las cuentas son del mismo ámbito.");
      var empPer = origen === "empresa" && destino === "personal";
      var perEmp = origen === "personal" && destino === "empresa";
      if (empPer && concepto !== "nomina" && concepto !== "retiro") throw new Error("Ese concepto no corresponde a un traspaso de empresa a personal.");
      if (perEmp && concepto !== "aportacion" && concepto !== "reembolso") throw new Error("Ese concepto no corresponde a un traspaso de personal a empresa.");
      var grupo = nuevoId("grp");
      var desc = String(payload.descripcion || "").trim() || CONCEPTOS_TRASPASO[concepto];
      var comun = { fecha: payload.fecha, importe: payload.importe, referencia: payload.referencia, descripcion: desc, grupoTransferenciaId: grupo, conceptoTraspaso: concepto };
      var salida, entrada;
      if (concepto === "nomina") {
        salida = movimientoLigero(Object.assign({}, comun, { tipo: "egreso", cuentaId: payload.cuentaId, categoriaId: idCatPorNombre(est.categoriasEgreso, "Nómina y honorarios") }));
        entrada = movimientoLigero(Object.assign({}, comun, { tipo: "ingreso", cuentaId: payload.cuentaDestinoId, categoriaId: idCatPorNombre(est.categoriasIngreso, "Pago de nómina propia") }));
      } else if (concepto === "retiro") {
        salida = movimientoLigero(Object.assign({}, comun, { tipo: "egreso", cuentaId: payload.cuentaId, esRetiroSocio: true, excluirResultados: true }));
        entrada = movimientoLigero(Object.assign({}, comun, { tipo: "ingreso", cuentaId: payload.cuentaDestinoId }));
      } else if (concepto === "aportacion") {
        salida = movimientoLigero(Object.assign({}, comun, { tipo: "egreso", cuentaId: payload.cuentaId, excluirResultados: true }));
        entrada = movimientoLigero(Object.assign({}, comun, { tipo: "ingreso", cuentaId: payload.cuentaDestinoId, esAportacionCapital: true, excluirResultados: true }));
      } else {
        salida = movimientoLigero(Object.assign({}, comun, { tipo: "egreso", cuentaId: payload.cuentaId, excluirResultados: true }));
        entrada = movimientoLigero(Object.assign({}, comun, { tipo: "ingreso", cuentaId: payload.cuentaDestinoId, esReembolso: true, excluirResultados: true }));
      }
      var previo = idEdicion ? porId(est.movimientos, idEdicion) : null;
      var grupoViejo = previo && previo.grupoTransferenciaId;
      est.movimientos = est.movimientos.filter(function (m) {
        if (idEdicion && m.id === idEdicion) return false;
        if (grupoViejo && m.grupoTransferenciaId === grupoViejo) return false;
        return true;
      });
      est.movimientos.push(salida, entrada);
      est.meta.demostracion = false;
      return est;
    });
  }

  function guardarMovimientoOTraspaso(payload, idEdicion) {
    if (payload.tipo === "transferencia") {
      var est = cargarDatos();
      if (ambitoDeId(est, payload.cuentaId) !== ambitoDeId(est, payload.cuentaDestinoId)) {
        var errores = validarMovimiento(est, payload, idEdicion);
        if (errores.length) throw new Error(errores.join(" "));
        return guardarTraspasoInterambito(payload, idEdicion);
      }
    }
    return guardarMovimiento(payload, idEdicion);
  }

  function marcarComoFacturado(id) {
    actualizarDatos(function (est) {
      est.movimientos.forEach(function (m) {
        if (m.id === id) {
          m.facturado = true;
          m.actualizadoEn = new Date().toISOString();
        }
      });
      return est;
    });
    toast("Facturado");
    render();
  }

  function guardarEntidad(coleccion, payload, campos) {
    var estado = cargarDatos();
    var lista = estado[coleccion];
    var existente = payload.id ? porId(lista, payload.id) : null;
    var rec = existente ? clonar(existente) : { id: nuevoId(coleccion.slice(0, 3)) };
    campos.forEach(function (c) {
      rec[c] = payload[c];
    });
    if (!String(rec.nombre || "").trim()) throw new Error("El nombre es obligatorio.");
    actualizarDatos(function (est) {
      if (existente) {
        est[coleccion] = est[coleccion].map(function (x) { return x.id === rec.id ? rec : x; });
      } else {
        est[coleccion].push(rec);
      }
      est.meta.demostracion = false;
      return est;
    });
    return rec;
  }

  function usosDe(estado, coleccion, id) {
    if (coleccion === "cuentas") {
      return estado.movimientos.filter(function (m) { return m.cuentaId === id || m.cuentaDestinoId === id; }).length;
    }
    if (coleccion === "clientes") {
      var nP = estado.proyectos.filter(function (p) { return p.clienteId === id; }).length;
      var nM = estado.movimientos.filter(function (m) { return m.clienteId === id; }).length;
      return nP + nM;
    }
    if (coleccion === "proyectos") {
      return estado.movimientos.filter(function (m) { return m.proyectoId === id; }).length;
    }
    if (coleccion === "categoriasIngreso" || coleccion === "categoriasEgreso") {
      return estado.movimientos.filter(function (m) { return m.categoriaId === id; }).length;
    }
    if (coleccion === "gastosRecurrentes") {
      return estado.movimientos.filter(function (m) { return m.recurrenteId === id; }).length;
    }
    return 0;
  }

  function borrarEntidad(coleccion, id) {
    var estado = cargarDatos();
    var n = usosDe(estado, coleccion, id);
    if (n > 0) {
      throw new Error("No se puede eliminar: hay " + n + " registro(s) relacionado(s). Reasigna o borra esos movimientos primero.");
    }
    actualizarDatos(function (est) {
      est[coleccion] = est[coleccion].filter(function (x) { return x.id !== id; });
      return est;
    });
  }

  function cargarCatalogosVaciosSiHaceFalta() {
    var est = cargarDatos();
    if (!est.categoriasIngreso.length || !est.categoriasEgreso.length) {
      var base = catalogosBase();
      actualizarDatos(function (e) {
        if (!e.categoriasIngreso.length) e.categoriasIngreso = base.categoriasIngreso;
        if (!e.categoriasEgreso.length) e.categoriasEgreso = base.categoriasEgreso;
        return e;
      });
    }
  }

  /* ========================================================================
     INTERFAZ
     ======================================================================== */
  var vista = "resumen";
  var paginaMov = 1;
  var mesActivo = primerDiaMes(hoyISO()).slice(0, 7);
  var ambitoActivo = "empresa";
  var filtroMov = { q: "", tipo: "", cuentaId: "", proyectoId: "", desde: "", hasta: "" };
  var filtroRep = { desde: primerDiaMes(hoyISO()), hasta: ultimoDiaMes(hoyISO()) };

  function rangoMes(ym) {
    var desde = primerDiaMes((ym || mesActivo) + "-01");
    return { desde: desde, hasta: ultimoDiaMes(desde) };
  }

  function aplicarRangoMesActivo() {
    var r = rangoMes(mesActivo);
    filtroMov.desde = r.desde;
    filtroMov.hasta = r.hasta;
    filtroRep.desde = r.desde;
    filtroRep.hasta = r.hasta;
  }

  function etiquetaMes(ym) {
    var p = String(ym).split("-");
    var d = new Date(Number(p[0]), Number(p[1]) - 1, 1);
    var t = d.toLocaleDateString("es-MX", { month: "long", year: "numeric" });
    return t ? t.charAt(0).toUpperCase() + t.slice(1) : ym;
  }

  function mesesDelSelector() {
    var est = cargarDatos();
    var set = {};
    var actual = primerDiaMes(hoyISO()).slice(0, 7);
    set[actual] = true;
    var nx = actual.split("-").map(Number);
    var sig = nx[1] === 12 ? (nx[0] + 1) + "-01" : nx[0] + "-" + String(nx[1] + 1).padStart(2, "0");
    set[sig] = true;
    set[mesActivo] = true;
    (est.movimientos || []).forEach(function (m) {
      if (m.fecha && m.fecha.length >= 7) set[m.fecha.slice(0, 7)] = true;
    });
    return Object.keys(set).sort().reverse();
  }

  function llenarSelectorMes() {
    var sel = document.getElementById("selectorMesGlobal");
    if (!sel) return;
    sel.innerHTML = mesesDelSelector().map(function (m) {
      return '<option value="' + esc(m) + '"' + (m === mesActivo ? " selected" : "") + ">" + esc(etiquetaMes(m)) + "</option>";
    }).join("");
  }

  function corteLiquidezMes(ym) {
    var fin = ultimoDiaMes((ym || mesActivo) + "-01");
    var hoy = hoyISO();
    return fin > hoy ? hoy : fin;
  }

  var modalEl = document.getElementById("modal");
  var modalRapido = document.getElementById("modalRapido");
  var pilaRapida = [];
  var contenido = document.getElementById("contenido");

  function toast(msg) {
    var t = document.getElementById("toast");
    t.textContent = msg;
    t.className = "show";
    clearTimeout(toast._id);
    toast._id = setTimeout(function () { t.className = ""; }, 2800);
  }

  function opts(lista, sel, extra) {
    var html = extra || '<option value="">—</option>';
    lista.forEach(function (x) {
      html += '<option value="' + esc(x.id) + '"' + (x.id === sel ? " selected" : "") + ">" + esc(x.nombre) + "</option>";
    });
    return html;
  }

  function etiquetaTipo(t) {
    if (t === "ingreso") return '<span class="tag in">Ingreso</span>';
    if (t === "egreso") return '<span class="tag out">Egreso</span>';
    return '<span class="tag tr">Transferencia</span>';
  }

  function etiquetaEstado(e) {
    var map = { en_curso: "En curso", cerrado: "Cerrado", pausado: "Pausado", cotizacion: "Cotización" };
    return '<span class="tag st">' + esc(map[e] || e || "—") + "</span>";
  }

  function abrirModal(html) {
    modalEl.innerHTML = html;
    if (typeof modalEl.showModal === "function") modalEl.showModal();
    else modalEl.setAttribute("open", "");
  }

  function cerrarModal() {
    pilaRapida = [];
    if (modalRapido.open) modalRapido.close();
    modalRapido.innerHTML = "";
    if (modalEl.open) modalEl.close();
    modalEl.innerHTML = "";
  }

  modalEl.addEventListener("cancel", function (ev) {
    ev.preventDefault();
  });
  modalRapido.addEventListener("cancel", function (ev) {
    ev.preventDefault();
  });

  function formShell(titulo, cuerpo, pie) {
    return '<div class="modal-h"><h3>' + esc(titulo) + '</h3><button class="btn ghost sm" type="button" data-act="cerrar">Cerrar</button></div>' +
      '<form class="modal-b" id="formModal">' + cuerpo +
      '<div class="btn-row" style="margin-top:14px;justify-content:flex-end">' + pie + "</div></form>";
  }

  function campo(id, label, inputHtml, full) {
    return '<div class="field' + (full ? " full" : "") + '"><label for="' + id + '">' + label + "</label>" + inputHtml + "</div>";
  }

  function campoConAltaRapida(id, label, tipoEntidad, selectHtml, extraAttrs) {
    var extra = extraAttrs || "";
    var full = extra.indexOf("data-full") >= 0;
    var htmlSel = selectHtml.replace("<select", '<select data-entidad="' + tipoEntidad + '" style="flex:1"');
    return '<div class="field' + (full ? " full" : "") + '"><label for="' + esc(id) + '">' + label + "</label>" +
      '<div style="display:flex;gap:6px;align-items:center">' + htmlSel +
      '<button type="button" class="btn ghost sm" data-quick-add="' + esc(tipoEntidad) + '" data-target-select="' + esc(id) + '"' + extra + ' title="Crear nuevo">+</button>' +
      "</div></div>";
  }

  function leerValoresFormulario(form) {
    var o = {};
    Array.prototype.forEach.call(form.elements, function (el) {
      if (!el.name || el.disabled) return;
      if (el.type === "checkbox") o[el.name] = el.checked ? "on" : "";
      else o[el.name] = el.value;
    });
    return o;
  }

  function capturarRapido() {
    var form = document.getElementById("formModalRapido");
    return {
      tipo: form.getAttribute("data-tipo"),
      target: form.getAttribute("data-target"),
      valores: leerValoresFormulario(form)
    };
  }

  function listaParaSelect(sel, est, idForzado) {
    var ent = sel.getAttribute("data-entidad");
    var lista = [];
    if (ent === "cuenta") lista = est.cuentas.slice();
    else if (ent === "cliente") lista = est.clientes.slice();
    else if (ent === "proyecto") lista = est.proyectos.slice();
    else if (ent === "categoria") lista = (est[sel.getAttribute("data-coleccion")] || []).slice();
    var amb = sel.getAttribute("data-ambito");
    if (ent === "cuenta" && amb && amb !== "todos" && amb !== "consolidado") {
      lista = lista.filter(function (c) { return c.id === idForzado || ambitoDeCuenta(c) === amb; });
    }
    if (ent === "categoria" && amb && amb !== "todos" && amb !== "consolidado") {
      lista = lista.filter(function (c) {
        var a = c.ambito || "ambos";
        return c.id === idForzado || a === "ambos" || a === amb;
      });
    }
    return lista;
  }

  function refrescarSelects(raiz, tipo, idNuevo, idObjetivo, extra) {
    if (!raiz) return;
    var est = cargarDatos();
    extra = extra || {};
    raiz.querySelectorAll("select[data-entidad]").forEach(function (sel) {
      var ent = sel.getAttribute("data-entidad");
      var forzar = null;
      if (ent === tipo && sel.id === idObjetivo) forzar = idNuevo;
      if (tipo === "proyecto" && ent === "cliente" && extra.clienteId) forzar = extra.clienteId;
      if (ent !== tipo && !forzar) return;
      if (ent === "categoria" && sel.getAttribute("data-coleccion") !== extra.coleccion) return;
      var mantener = forzar || sel.value;
      sel.innerHTML = opts(listaParaSelect(sel, est, forzar), mantener);
    });
  }

  function aplicarAltaEnModales(tipo, idNuevo, idObjetivo, extra) {
    refrescarSelects(modalRapido, tipo, idNuevo, idObjetivo, extra);
    refrescarSelects(modalEl, tipo, idNuevo, idObjetivo, extra);
    ["f_origen", "f_destino"].forEach(function (id) {
      var el = modalEl.querySelector("#" + id);
      if (el) el.dispatchEvent(new Event("change"));
    });
  }

  function cerrarSoloRapido() {
    pilaRapida = [];
    if (modalRapido.open) modalRapido.close();
    modalRapido.innerHTML = "";
  }

  function cancelarAltaRapida() {
    if (pilaRapida.length) {
      var prev = pilaRapida.pop();
      pintarRapido(prev.tipo, prev.target, prev.valores);
      return;
    }
    cerrarSoloRapido();
  }

  function sincronizarTarjetaRapida() {
    var tipo = document.getElementById("qr_tipo");
    if (!tipo || !modalRapido.contains(tipo)) return;
    var esTC = tipo.value === "tarjeta_credito";
    var wrap = document.getElementById("wrap_qr_limite");
    var inpLim = document.getElementById("qr_lim");
    var labSal = document.getElementById("lab_qr_sal");
    var hint = document.getElementById("hint_qr");
    wrap.style.display = esTC ? "" : "none";
    if (esTC) {
      inpLim.setAttribute("required", "required");
      inpLim.setAttribute("min", "0.01");
    } else {
      inpLim.removeAttribute("required");
      inpLim.removeAttribute("min");
    }
    labSal.textContent = esTC ? "Deuda inicial (Saldo utilizado)" : "Saldo inicial";
    hint.textContent = esTC
      ? "En tarjeta se calcula deuda (saldo utilizado): aumenta con egresos y transferencias salientes; disminuye con ingresos y transferencias entrantes (pago desde el banco)."
      : "El saldo actual se calcula: saldo inicial + ingresos − egresos ± transferencias.";
  }

  function sincronizarPrincipalRapida() {
    var amb = document.getElementById("qr_amb");
    if (!amb || !modalRapido.contains(amb)) return;
    var emp = amb.value === "empresa";
    var wrap = document.getElementById("wrap_qr_principal");
    var chk = document.getElementById("qr_prin");
    wrap.style.display = emp ? "" : "none";
    if (!emp) chk.checked = false;
  }

  function htmlAltaRapida(tipo, target, seed) {
    seed = seed || {};
    var cuerpo = "";
    var titulo = "Nuevo";
    if (tipo === "cliente") {
      titulo = "Nuevo cliente";
      cuerpo = '<div class="form-grid">' +
        campo("qr_nom", "Nombre o razón social", '<input id="qr_nom" name="nombre" required value="' + esc(seed.nombre || "") + '">') +
        campo("qr_rfc", "RFC", '<input id="qr_rfc" name="rfc" value="' + esc(seed.rfc || "") + '">') +
        campo("qr_con", "Contacto", '<input id="qr_con" name="contacto" value="' + esc(seed.contacto || "") + '">') +
        campo("qr_tel", "Teléfono", '<input id="qr_tel" name="telefono" value="' + esc(seed.telefono || "") + '">') +
        campo("qr_not", "Notas", '<textarea id="qr_not" name="notas">' + esc(seed.notas || "") + "</textarea>", true) +
        "</div>";
    } else if (tipo === "cuenta") {
      titulo = "Nueva cuenta";
      var tipos = ["banco", "efectivo", "caja", "tarjeta_credito"];
      var tipoCta = seed.tipo || "banco";
      var amb = seed.ambito === "personal" ? "personal" : "empresa";
      var esTC = tipoCta === "tarjeta_credito";
      cuerpo = '<div class="form-grid">' +
        campo("qr_nom", "Nombre", '<input id="qr_nom" name="nombre" required value="' + esc(seed.nombre || "") + '">') +
        campo("qr_amb", "Ámbito", '<select id="qr_amb" name="ambito">' +
          '<option value="empresa"' + (amb === "empresa" ? " selected" : "") + ">Empresa</option>" +
          '<option value="personal"' + (amb === "personal" ? " selected" : "") + ">Personal</option></select>") +
        campo("qr_tipo", "Tipo", '<select id="qr_tipo" name="tipo">' + tipos.map(function (t) {
          return '<option value="' + t + '"' + (tipoCta === t ? " selected" : "") + ">" + esc(etiquetaTipoCuenta(t)) + "</option>";
        }).join("") + "</select>") +
        campo("qr_ban", "Banco", '<input id="qr_ban" name="banco" value="' + esc(seed.banco || "") + '">') +
        campo("qr_clabe", "CLABE / cuenta", '<input id="qr_clabe" name="clabe" value="' + esc(seed.clabe || "") + '">') +
        '<div class="field" id="wrap_qr_limite"' + (esTC ? "" : ' style="display:none"') + '><label for="qr_lim">Límite de crédito</label>' +
        '<input id="qr_lim" name="limiteCredito" type="number" step="0.01" value="' + esc(seed.limiteCredito || "") + '"' + (esTC ? ' min="0.01" required' : "") + "></div>" +
        '<div class="field"><label id="lab_qr_sal" for="qr_sal">' + (esTC ? "Deuda inicial (Saldo utilizado)" : "Saldo inicial") + "</label>" +
        '<input id="qr_sal" name="saldoInicial" type="number" step="0.01" value="' + esc(seed.saldoInicial != null ? seed.saldoInicial : 0) + '"></div>' +
        '<div class="field check-row full" id="wrap_qr_principal"' + (amb === "empresa" ? "" : ' style="display:none"') + '>' +
        '<label class="check"><input type="checkbox" id="qr_prin" name="esPrincipal"' + (seed.esPrincipal === "on" ? " checked" : "") + "> Designar como cuenta principal de la empresa</label></div>" +
        '</div><p class="muted" id="hint_qr"></p>';
    } else if (tipo === "categoria") {
      titulo = "Nueva categoría";
      var col = seed.coleccion === "categoriasEgreso" ? "categoriasEgreso" : "categoriasIngreso";
      var ambCat = seed.ambito === "empresa" || seed.ambito === "personal" || seed.ambito === "ambos" ? seed.ambito : "ambos";
      cuerpo = '<div class="form-grid">' +
        campo("qr_nom", "Nombre", '<input id="qr_nom" name="nombre" required value="' + esc(seed.nombre || "") + '">') +
        campo("qr_col", "Tipo", '<select id="qr_col" name="coleccion">' +
          '<option value="categoriasIngreso"' + (col === "categoriasIngreso" ? " selected" : "") + ">Ingreso</option>" +
          '<option value="categoriasEgreso"' + (col === "categoriasEgreso" ? " selected" : "") + ">Egreso</option></select>") +
        campo("qr_amb", "Ámbito", '<select id="qr_ambc" name="ambito">' +
          '<option value="empresa"' + (ambCat === "empresa" ? " selected" : "") + ">Empresa</option>" +
          '<option value="personal"' + (ambCat === "personal" ? " selected" : "") + ">Personal</option>" +
          '<option value="ambos"' + (ambCat === "ambos" ? " selected" : "") + ">Ambos</option></select>") +
        "</div>";
    } else if (tipo === "proyecto") {
      titulo = "Nuevo proyecto";
      var est = cargarDatos();
      var clienteId = seed.clienteId || "";
      if (!clienteId) {
        var cliPrincipal = modalEl.querySelector('select[data-entidad="cliente"]');
        if (cliPrincipal && cliPrincipal.value) clienteId = cliPrincipal.value;
      }
      var estado = seed.estado || "en_curso";
      var estados = ["cotizacion", "en_curso", "pausado", "cerrado"];
      cuerpo = '<div class="form-grid">' +
        campo("qr_nom", "Nombre", '<input id="qr_nom" name="nombre" required value="' + esc(seed.nombre || "") + '">') +
        campoConAltaRapida("qr_cli", "Cliente", "cliente", '<select id="qr_cli" name="clienteId">' + opts(est.clientes, clienteId) + "</select>") +
        campo("qr_est", "Estado", '<select id="qr_est" name="estado">' + estados.map(function (e) {
          return '<option value="' + e + '"' + (estado === e ? " selected" : "") + ">" + ({ cotizacion: "Cotización", en_curso: "En curso", pausado: "Pausado", cerrado: "Cerrado" }[e]) + "</option>";
        }).join("") + "</select>") +
        campo("qr_pre", "Presupuesto / Total aceptado", '<input id="qr_pre" name="presupuesto" type="number" min="0" step="0.01" value="' + esc(seed.presupuesto != null ? seed.presupuesto : 0) + '">') +
        campo("qr_ini", "Fecha de inicio", '<input id="qr_ini" name="fechaInicio" type="date" value="' + esc(seed.fechaInicio || hoyISO()) + '">') +
        campo("qr_not", "Notas", '<textarea id="qr_not" name="notas">' + esc(seed.notas || "") + "</textarea>", true) +
        "</div>";
    }
    return '<div class="modal-h"><h3>' + esc(titulo) + '</h3><button class="btn ghost sm" type="button" data-act="cerrar-rapido">Cerrar</button></div>' +
      '<form class="modal-b" id="formModalRapido" data-tipo="' + esc(tipo) + '" data-target="' + esc(target || "") + '">' +
      '<div id="errFormRapido"></div>' + cuerpo +
      '<div class="btn-row" style="margin-top:14px;justify-content:flex-end">' +
      '<button class="btn ghost" type="button" data-act="cerrar-rapido">Cancelar</button>' +
      '<button class="btn" type="submit">Guardar</button></div></form>';
  }

  function pintarRapido(tipo, target, seed) {
    modalRapido.innerHTML = htmlAltaRapida(tipo, target, seed);
    if (tipo === "cuenta") {
      sincronizarTarjetaRapida();
      sincronizarPrincipalRapida();
    }
  }

  function abrirAltaRapida(boton) {
    var tipo = boton.getAttribute("data-quick-add");
    var target = boton.getAttribute("data-target-select");
    if (modalRapido.open && document.getElementById("formModalRapido")) pilaRapida.push(capturarRapido());
    var seed = {};
    if (tipo === "categoria") {
      seed.coleccion = boton.getAttribute("data-coleccion") || "";
      if (!seed.coleccion) {
        var origen = document.getElementById(target);
        seed.coleccion = origen ? origen.getAttribute("data-coleccion") : "";
      }
      if (seed.coleccion !== "categoriasEgreso") seed.coleccion = seed.coleccion === "categoriasIngreso" ? "categoriasIngreso" : "categoriasIngreso";
    }
    if (tipo === "proyecto") seed.estado = "en_curso";
    if (tipo === "cuenta") {
      seed.tipo = "banco";
      seed.ambito = "empresa";
      seed.saldoInicial = 0;
    }
    pintarRapido(tipo, target, seed);
    if (!modalRapido.open) {
      if (typeof modalRapido.showModal === "function") modalRapido.showModal();
      else modalRapido.setAttribute("open", "");
    }
  }

  function guardarAltaRapida(form) {
    var fd = new FormData(form);
    var tipo = form.getAttribute("data-tipo");
    var target = form.getAttribute("data-target");
    var rec;
    var extra = {};
    try {
      if (tipo === "cliente") {
        rec = guardarEntidad("clientes", {
          id: "", nombre: fd.get("nombre"), rfc: fd.get("rfc"),
          contacto: fd.get("contacto"), telefono: fd.get("telefono"), notas: fd.get("notas")
        }, ["nombre", "rfc", "contacto", "telefono", "notas"]);
      } else if (tipo === "cuenta") {
        var tipoCta = fd.get("tipo") || "banco";
        var ambito = fd.get("ambito") === "personal" ? "personal" : "empresa";
        var esPrincipal = ambito === "empresa" && !!fd.get("esPrincipal");
        if (tipoCta === "tarjeta_credito" && !(toNum(fd.get("limiteCredito")) > 0)) {
          throw new Error("El límite de crédito es obligatorio y debe ser mayor a cero.");
        }
        rec = guardarEntidad("cuentas", {
          id: "", nombre: fd.get("nombre"), tipo: tipoCta, banco: fd.get("banco"), clabe: fd.get("clabe"),
          saldoInicial: redondear(toNum(fd.get("saldoInicial"))),
          limiteCredito: tipoCta === "tarjeta_credito" ? redondear(toNum(fd.get("limiteCredito"))) : 0,
          ambito: ambito, esPrincipal: esPrincipal
        }, ["nombre", "tipo", "banco", "clabe", "saldoInicial", "limiteCredito", "ambito", "esPrincipal"]);
        if (esPrincipal) {
          actualizarDatos(function (est) {
            est.cuentas.forEach(function (cta) {
              if (cta.id !== rec.id && ambitoDeCuenta(cta) === "empresa") cta.esPrincipal = false;
            });
            return est;
          });
        }
      } else if (tipo === "categoria") {
        var col = fd.get("coleccion") === "categoriasEgreso" ? "categoriasEgreso" : "categoriasIngreso";
        var ambCat = fd.get("ambito");
        if (ambCat !== "empresa" && ambCat !== "personal") ambCat = "ambos";
        rec = guardarEntidad(col, { id: "", nombre: fd.get("nombre"), ambito: ambCat }, ["nombre", "ambito"]);
        extra.coleccion = col;
      } else if (tipo === "proyecto") {
        var estado = fd.get("estado") || "en_curso";
        rec = guardarEntidad("proyectos", {
          id: "", nombre: fd.get("nombre"), clienteId: fd.get("clienteId") || "",
          estado: estado, presupuesto: redondear(toNum(fd.get("presupuesto"))),
          fechaInicio: fd.get("fechaInicio") || hoyISO(), notas: fd.get("notas") || "",
          anticipoInicial: 0, fechaAceptacion: ""
        }, ["nombre", "clienteId", "estado", "presupuesto", "fechaInicio", "notas", "anticipoInicial", "fechaAceptacion"]);
        extra.clienteId = rec.clienteId || "";
      } else {
        throw new Error("No se reconoce la entidad.");
      }
    } catch (err) {
      var caja = document.getElementById("errFormRapido");
      if (caja) caja.innerHTML = '<div class="alert err">' + esc(err.message) + "</div>";
      return;
    }
    if (pilaRapida.length) {
      var prev = pilaRapida.pop();
      pintarRapido(prev.tipo, prev.target, prev.valores);
    } else {
      cerrarSoloRapido();
    }
    aplicarAltaEnModales(tipo, rec.id, target, extra);
    toast("Registro creado.");
  }

  modalRapido.addEventListener("submit", function (ev) {
    if (!ev.target || ev.target.id !== "formModalRapido") return;
    ev.preventDefault();
    guardarAltaRapida(ev.target);
  });
  modalRapido.addEventListener("change", function (ev) {
    if (ev.target && ev.target.id === "qr_tipo") sincronizarTarjetaRapida();
    if (ev.target && ev.target.id === "qr_amb") sincronizarPrincipalRapida();
  });

  function fechaEnMesActivo() {
    var r = rangoMes(mesActivo);
    var hoy = hoyISO();
    if (hoy >= r.desde && hoy <= r.hasta) return hoy;
    return r.desde;
  }

  /* ---- formularios ---- */
  function formMovimiento(tipo, id, prefill) {
    var est = cargarDatos();
    var m = id ? porId(est.movimientos, id) : null;
    var seed = m || prefill || {};
    tipo = (m && m.tipo) || tipo || "ingreso";
    var titulo = m ? "Editar movimiento" : (tipo === "ingreso" ? "Nuevo ingreso" : tipo === "egreso" ? "Nuevo egreso" : "Nueva transferencia");
    var cats = tipo === "egreso" ? est.categoriasEgreso : est.categoriasIngreso;
    function cuentasForma() {
      if (tipo === "transferencia" || ambitoActivo === "consolidado") return est.cuentas;
      return est.cuentas.filter(function (c) { return ambitoDeCuenta(c) === ambitoActivo; });
    }
    function catsForma(lista) {
      if (ambitoActivo === "consolidado") return lista;
      return lista.filter(function (c) {
        var a = c.ambito || "ambos";
        return a === "ambos" || a === ambitoActivo;
      });
    }
    var cuentaSel = seed.cuentaId || "";
    if (!m && tipo === "ingreso" && ambitoActivo === "empresa" && !cuentaSel) {
      var principal = est.cuentas.filter(function (c) { return c.esPrincipal && ambitoDeCuenta(c) === "empresa"; })[0];
      if (principal) cuentaSel = principal.id;
    }
    var ambCtas = (tipo === "transferencia" || ambitoActivo === "consolidado") ? "todos" : ambitoActivo;
    var colCat = tipo === "egreso" ? "categoriasEgreso" : "categoriasIngreso";
    var extra = "";
    if (tipo === "transferencia") {
      extra =
        campoConAltaRapida("f_origen", "Cuenta origen", "cuenta", '<select id="f_origen" name="cuentaId" required data-ambito="todos">' + opts(est.cuentas, seed.cuentaId) + "</select>") +
        campoConAltaRapida("f_destino", "Cuenta destino", "cuenta", '<select id="f_destino" name="cuentaDestinoId" required data-ambito="todos">' + opts(est.cuentas, seed.cuentaDestinoId) + "</select>") +
        '<div class="field full" id="wrap_traspaso" style="display:none"><label for="f_concepto">Concepto de traspaso entre ámbitos</label>' +
        '<select id="f_concepto" name="conceptoTraspaso"><option value="">—</option></select></div>';
    } else {
      extra =
        campoConAltaRapida("f_cuenta", "Cuenta", "cuenta", '<select id="f_cuenta" name="cuentaId" required data-ambito="' + ambCtas + '">' + opts(cuentasForma(), cuentaSel) + "</select>") +
        campoConAltaRapida("f_cat", "Categoría", "categoria", '<select id="f_cat" name="categoriaId" data-coleccion="' + colCat + '" data-ambito="' + ambCtas + '">' + opts(catsForma(cats), seed.categoriaId) + "</select>", ' data-coleccion="' + colCat + '"') +
        campoConAltaRapida("f_pro", "Proyecto", "proyecto", '<select id="f_pro" name="proyectoId">' + opts(est.proyectos, seed.proyectoId) + "</select>") +
        campoConAltaRapida("f_cli", "Cliente", "cliente", '<select id="f_cli" name="clienteId">' + opts(est.clientes, seed.clienteId) + "</select>") +
        campo("f_iva", "IVA desglosado (MXN)", '<input id="f_iva" name="iva" type="number" min="0" step="0.01" value="' + esc(seed.iva != null ? seed.iva : 0) + '">') +
        '<div class="field check-row full">' +
        '<label class="check"><input type="checkbox" id="f_reqfac" name="requiereFactura"' + (seed.requiereFactura ? " checked" : "") + "> Requiere factura</label>" +
        '<label class="check"><input type="checkbox" id="f_facturado" name="facturado"' + (seed.facturado ? " checked" : "") + "> Ya facturado</label>" +
        "</div>";
    }
    var cuerpo = '<input type="hidden" name="tipo" value="' + esc(tipo) + '">' +
      '<input type="hidden" name="id" value="' + esc(m ? m.id : "") + '">' +
      '<input type="hidden" name="recurrenteId" value="' + esc(seed.recurrenteId || "") + '">' +
      '<div id="errForm"></div>' +
      '<div class="form-grid">' +
      campo("f_fecha", "Fecha", '<input id="f_fecha" name="fecha" type="date" required value="' + esc(seed.fecha || fechaEnMesActivo()) + '">') +
      campo("f_imp", "Importe (afecta la cuenta)", '<input id="f_imp" name="importe" type="number" min="0.01" step="0.01" required value="' + esc(seed.importe != null && seed.importe !== "" ? seed.importe : "") + '">') +
      extra +
      campo("f_ref", "Referencia / folio", '<input id="f_ref" name="referencia" value="' + esc(seed.referencia || "") + '">') +
      campo("f_des", "Descripción", '<textarea id="f_des" name="descripcion">' + esc(seed.descripcion || "") + "</textarea>", true) +
      "</div>";
    var pie = '<button class="btn ghost" type="button" data-act="cerrar">Cancelar</button><button class="btn" type="submit">Guardar</button>';
    abrirModal(formShell(titulo, cuerpo, pie));
    var form = document.getElementById("formModal");
    var selPro = form.querySelector('[name="proyectoId"]');
    var selCli = form.querySelector('[name="clienteId"]');
    if (selPro && selCli) {
      selPro.addEventListener("change", function () {
        var p = porId(cargarDatos().proyectos, selPro.value);
        if (p && p.clienteId) selCli.value = p.clienteId;
      });
    }
    var chkReq = document.getElementById("f_reqfac");
    var chkFac = document.getElementById("f_facturado");
    function syncFactura() {
      if (!chkReq || !chkFac) return;
      chkFac.disabled = !chkReq.checked;
      if (!chkReq.checked) chkFac.checked = false;
    }
    if (chkReq) {
      chkReq.addEventListener("change", syncFactura);
      syncFactura();
    }
    function syncTraspaso() {
      var wrap = document.getElementById("wrap_traspaso");
      var sel = document.getElementById("f_concepto");
      var origen = document.getElementById("f_origen");
      var destino = document.getElementById("f_destino");
      if (!wrap || !sel || !origen || !destino) return;
      var datos = cargarDatos();
      var ao = ambitoDeId(datos, origen.value);
      var ad = ambitoDeId(datos, destino.value);
      if (!origen.value || !destino.value || ao === ad) {
        wrap.style.display = "none";
        sel.removeAttribute("required");
        sel.innerHTML = '<option value="">—</option>';
        return;
      }
      wrap.style.display = "";
      sel.setAttribute("required", "required");
      var prev = sel.value;
      var html = ao === "empresa"
        ? '<option value="nomina">Pago de nómina / Honorarios propios</option><option value="retiro">Retiro / Préstamo a socio</option>'
        : '<option value="aportacion">Aportación de capital / Préstamo a la empresa</option><option value="reembolso">Reembolso de gastos</option>';
      sel.innerHTML = '<option value="">—</option>' + html;
      if (prev) sel.value = prev;
    }
    var selOrigen = document.getElementById("f_origen");
    var selDestino = document.getElementById("f_destino");
    if (selOrigen && selDestino) {
      selOrigen.addEventListener("change", syncTraspaso);
      selDestino.addEventListener("change", syncTraspaso);
      syncTraspaso();
    }
    form.addEventListener("submit", function (ev) {
      ev.preventDefault();
      var fd = new FormData(form);
      var payload = {};
      fd.forEach(function (v, k) { payload[k] = v; });
      try {
        guardarMovimientoOTraspaso(payload, payload.id || null);
        cerrarModal();
        toast("Movimiento guardado.");
        render();
      } catch (err) {
        document.getElementById("errForm").innerHTML = '<div class="alert err">' + esc(err.message) + "</div>";
      }
    });
  }

  function etiquetaTipoCuenta(tipo) {
    return { banco: "Banco", efectivo: "Efectivo", caja: "Caja", tarjeta_credito: "Tarjeta de crédito" }[tipo] || tipo;
  }

  function sincronizarCamposTarjeta() {
    var tipo = document.getElementById("c_tipo").value;
    var esTC = tipo === "tarjeta_credito";
    var wrap = document.getElementById("wrap_limite");
    var inpLim = document.getElementById("c_lim");
    var labSal = document.getElementById("lab_sal");
    var hint = document.getElementById("hint_cta");
    wrap.style.display = esTC ? "" : "none";
    if (esTC) {
      inpLim.setAttribute("required", "required");
      inpLim.setAttribute("min", "0.01");
    } else {
      inpLim.removeAttribute("required");
      inpLim.removeAttribute("min");
    }
    labSal.textContent = esTC ? "Deuda inicial (Saldo utilizado)" : "Saldo inicial";
    hint.textContent = esTC
      ? "En tarjeta se calcula deuda (saldo utilizado): aumenta con egresos y transferencias salientes; disminuye con ingresos y transferencias entrantes (pago desde el banco)."
      : "El saldo actual se calcula: saldo inicial + ingresos − egresos ± transferencias.";
  }

  function formCuenta(id) {
    var est = cargarDatos();
    var c = id ? porId(est.cuentas, id) : null;
    var esTC = c && c.tipo === "tarjeta_credito";
    var amb = c && c.ambito === "personal" ? "personal" : "empresa";
    var tipos = ["banco", "efectivo", "caja", "tarjeta_credito"];
    var cuerpo = '<div id="errForm"></div><div class="form-grid">' +
      '<input type="hidden" name="id" value="' + esc(c ? c.id : "") + '">' +
      campo("c_nom", "Nombre", '<input id="c_nom" name="nombre" required value="' + esc(c ? c.nombre : "") + '">') +
      campo("c_tipo", "Tipo", '<select id="c_tipo" name="tipo">' +
        tipos.map(function (t) {
          return '<option value="' + t + '"' + (c && c.tipo === t ? " selected" : "") + ">" + esc(etiquetaTipoCuenta(t)) + "</option>";
        }).join("") + "</select>") +
      campo("c_amb", "Ámbito", '<select id="c_amb" name="ambito">' +
        '<option value="empresa"' + (amb === "empresa" ? " selected" : "") + ">Empresa</option>" +
        '<option value="personal"' + (amb === "personal" ? " selected" : "") + ">Personal</option></select>") +
      campo("c_ban", "Banco", '<input id="c_ban" name="banco" value="' + esc(c ? c.banco : "") + '">') +
      campo("c_clabe", "CLABE / cuenta", '<input id="c_clabe" name="clabe" value="' + esc(c ? c.clabe : "") + '">') +
      '<div class="field" id="wrap_limite"' + (esTC ? "" : ' style="display:none"') + '><label for="c_lim">Límite de crédito</label>' +
      '<input id="c_lim" name="limiteCredito" type="number" step="0.01" value="' + esc(c && c.limiteCredito != null ? c.limiteCredito : "") + '"' +
      (esTC ? ' min="0.01" required' : "") + "></div>" +
      '<div class="field"><label id="lab_sal" for="c_sal">' + (esTC ? "Deuda inicial (Saldo utilizado)" : "Saldo inicial") + "</label>" +
      '<input id="c_sal" name="saldoInicial" type="number" step="0.01" value="' + esc(c ? c.saldoInicial : 0) + '"></div>' +
      '<div class="field check-row full" id="wrap_principal"' + (amb === "empresa" ? "" : ' style="display:none"') + '>' +
      '<label class="check"><input type="checkbox" id="c_prin" name="esPrincipal"' + (c && c.esPrincipal ? " checked" : "") + "> Designar como cuenta principal de la empresa</label></div>" +
      '</div><p class="muted" id="hint_cta">' + (esTC
        ? "En tarjeta se calcula deuda (saldo utilizado): aumenta con egresos y transferencias salientes; disminuye con ingresos y transferencias entrantes (pago desde el banco)."
        : "El saldo actual se calcula: saldo inicial + ingresos − egresos ± transferencias.") + "</p>";
    abrirModal(formShell(c ? "Editar cuenta" : "Nueva cuenta", cuerpo,
      '<button class="btn ghost" type="button" data-act="cerrar">Cancelar</button><button class="btn" type="submit">Guardar</button>'));
    document.getElementById("c_tipo").addEventListener("change", sincronizarCamposTarjeta);
    sincronizarCamposTarjeta();
    function syncPrincipal() {
      var emp = document.getElementById("c_amb").value === "empresa";
      var wrap = document.getElementById("wrap_principal");
      var chk = document.getElementById("c_prin");
      wrap.style.display = emp ? "" : "none";
      if (!emp) chk.checked = false;
    }
    document.getElementById("c_amb").addEventListener("change", syncPrincipal);
    document.getElementById("formModal").addEventListener("submit", function (ev) {
      ev.preventDefault();
      var fd = new FormData(ev.target);
      var tipo = fd.get("tipo");
      var ambito = fd.get("ambito") === "personal" ? "personal" : "empresa";
      var esPrincipal = ambito === "empresa" && !!fd.get("esPrincipal");
      try {
        if (tipo === "tarjeta_credito" && !(toNum(fd.get("limiteCredito")) > 0)) {
          throw new Error("El límite de crédito es obligatorio y debe ser mayor a cero.");
        }
        var guardada = guardarEntidad("cuentas", {
          id: fd.get("id"),
          nombre: fd.get("nombre"),
          tipo: tipo,
          banco: fd.get("banco"),
          clabe: fd.get("clabe"),
          saldoInicial: redondear(toNum(fd.get("saldoInicial"))),
          limiteCredito: tipo === "tarjeta_credito" ? redondear(toNum(fd.get("limiteCredito"))) : 0,
          ambito: ambito,
          esPrincipal: esPrincipal
        }, ["nombre", "tipo", "banco", "clabe", "saldoInicial", "limiteCredito", "ambito", "esPrincipal"]);
        if (esPrincipal) {
          actualizarDatos(function (est) {
            est.cuentas.forEach(function (cta) {
              if (cta.id !== guardada.id && ambitoDeCuenta(cta) === "empresa") cta.esPrincipal = false;
            });
            return est;
          });
        }
        cerrarModal(); toast("Cuenta guardada."); render();
      } catch (err) {
        document.getElementById("errForm").innerHTML = '<div class="alert err">' + esc(err.message) + "</div>";
      }
    });
  }

  function formCliente(id) {
    var est = cargarDatos();
    var c = id ? porId(est.clientes, id) : null;
    var cuerpo = '<div id="errForm"></div><div class="form-grid">' +
      '<input type="hidden" name="id" value="' + esc(c ? c.id : "") + '">' +
      campo("cl_nom", "Nombre o razón social", '<input id="cl_nom" name="nombre" required value="' + esc(c ? c.nombre : "") + '">') +
      campo("cl_rfc", "RFC", '<input id="cl_rfc" name="rfc" value="' + esc(c ? c.rfc : "") + '">') +
      campo("cl_con", "Contacto", '<input id="cl_con" name="contacto" value="' + esc(c ? c.contacto : "") + '">') +
      campo("cl_tel", "Teléfono", '<input id="cl_tel" name="telefono" value="' + esc(c ? c.telefono : "") + '">') +
      campo("cl_not", "Notas", '<textarea id="cl_not" name="notas">' + esc(c ? c.notas : "") + "</textarea>", true) +
      "</div>";
    abrirModal(formShell(c ? "Editar cliente" : "Nuevo cliente", cuerpo,
      '<button class="btn ghost" type="button" data-act="cerrar">Cancelar</button><button class="btn" type="submit">Guardar</button>'));
    document.getElementById("formModal").addEventListener("submit", function (ev) {
      ev.preventDefault();
      var fd = new FormData(ev.target);
      try {
        guardarEntidad("clientes", {
          id: fd.get("id"), nombre: fd.get("nombre"), rfc: fd.get("rfc"),
          contacto: fd.get("contacto"), telefono: fd.get("telefono"), notas: fd.get("notas")
        }, ["nombre", "rfc", "contacto", "telefono", "notas"]);
        cerrarModal(); toast("Cliente guardado."); render();
      } catch (err) {
        document.getElementById("errForm").innerHTML = '<div class="alert err">' + esc(err.message) + "</div>";
      }
    });
  }

  function formProyecto(id) {
    var est = cargarDatos();
    var p = id ? porId(est.proyectos, id) : null;
    var estados = ["cotizacion", "en_curso", "pausado", "cerrado"];
    var cuerpo = '<div id="errForm"></div><div class="form-grid">' +
      '<input type="hidden" name="id" value="' + esc(p ? p.id : "") + '">' +
      campo("p_nom", "Nombre del proyecto", '<input id="p_nom" name="nombre" required value="' + esc(p ? p.nombre : "") + '">') +
      campoConAltaRapida("p_cli", "Cliente", "cliente", '<select id="p_cli" name="clienteId">' + opts(est.clientes, p && p.clienteId) + "</select>") +
      campo("p_est", "Estado", '<select id="p_est" name="estado">' + estados.map(function (e) {
        return '<option value="' + e + '"' + (p && p.estado === e ? " selected" : "") + ">" + ({ cotizacion: "Cotización", en_curso: "En curso", pausado: "Pausado", cerrado: "Cerrado" }[e]) + "</option>";
      }).join("") + "</select>") +
      campo("p_pre", "Total aceptado (MXN)", '<input id="p_pre" name="presupuesto" type="number" min="0" step="0.01" value="' + esc(p ? p.presupuesto : 0) + '">') +
      campo("p_ini", "Fecha de inicio", '<input id="p_ini" name="fechaInicio" type="date" value="' + esc(p ? p.fechaInicio : hoyISO()) + '">') +
      campo("p_not", "Notas", '<textarea id="p_not" name="notas">' + esc(p ? p.notas : "") + "</textarea>", true) +
      "</div>";
    abrirModal(formShell(p ? "Editar proyecto" : "Nuevo proyecto", cuerpo,
      '<button class="btn ghost" type="button" data-act="cerrar">Cancelar</button><button class="btn" type="submit">Guardar</button>'));
    document.getElementById("formModal").addEventListener("submit", function (ev) {
      ev.preventDefault();
      var fd = new FormData(ev.target);
      try {
        guardarEntidad("proyectos", {
          id: fd.get("id"), nombre: fd.get("nombre"), clienteId: fd.get("clienteId"),
          estado: fd.get("estado"), presupuesto: redondear(toNum(fd.get("presupuesto"))),
          fechaInicio: fd.get("fechaInicio"), notas: fd.get("notas"),
          anticipoInicial: redondear(toNum(p && p.anticipoInicial)),
          fechaAceptacion: p && p.fechaAceptacion ? p.fechaAceptacion : ""
        }, ["nombre", "clienteId", "estado", "presupuesto", "fechaInicio", "notas", "anticipoInicial", "fechaAceptacion"]);
        cerrarModal(); toast("Proyecto guardado."); render();
      } catch (err) {
        document.getElementById("errForm").innerHTML = '<div class="alert err">' + esc(err.message) + "</div>";
      }
    });
  }

  function formAceptarCotizacion(proyectoId) {
    var est = cargarDatos();
    var p = porId(est.proyectos, proyectoId);
    if (!p) { toast("No se encontró el proyecto."); return; }
    var principal = est.cuentas.filter(function (c) { return c.esPrincipal; })[0];
    var yaCobrado = ejecucionProyecto(est, p.id).ingresos;
    var cuerpo = '<div id="errForm"></div><div class="form-grid">' +
      '<input type="hidden" name="proyectoId" value="' + esc(p.id) + '">' +
      campo("ac_tot", "Total aceptado del proyecto (MXN)", '<input id="ac_tot" name="totalAceptado" type="number" min="0.01" step="0.01" required value="' + esc(p.presupuesto || "") + '">') +
      campo("ac_ant", "Monto de anticipo recibido (MXN)", '<input id="ac_ant" name="montoAnticipo" type="number" min="0" step="0.01" value="0">') +
      campo("ac_fec", "Fecha de aceptación / anticipo", '<input id="ac_fec" name="fecha" type="date" required value="' + esc(hoyISO()) + '">') +
      campoConAltaRapida("ac_cta", "Cuenta donde ingresa el anticipo", "cuenta", '<select id="ac_cta" name="cuentaId" data-ambito="todos">' + opts(est.cuentas, principal && principal.id) + "</select>", ' data-full="1"') +
      '<div class="field"><label for="ac_iva">IVA desglosado del anticipo (MXN)</label><div class="split">' +
      '<input id="ac_iva" name="iva" type="number" min="0" step="0.01" value="0" style="flex:1">' +
      '<button class="btn ghost sm" type="button" id="btnIva16">16%</button></div></div>' +
      '<div class="field check-row full">' +
      '<label class="check"><input type="checkbox" id="ac_reqfac" name="requiereFactura"> Requiere factura</label>' +
      '<label class="check"><input type="checkbox" id="ac_facturado" name="facturado"> Ya facturado</label>' +
      "</div>" +
      campo("ac_ref", "Referencia / Folio", '<input id="ac_ref" name="referencia" placeholder="ANT-01">', true) +
      "</div>" +
      (yaCobrado > 0 ? '<p class="muted">Este proyecto ya tiene cobros por ' + money(yaCobrado) + ". El anticipo que captures se suma como un ingreso nuevo.</p>" : "") +
      '<p class="muted">El total aceptado actualiza el presupuesto. Si hay anticipo, se registra un ingreso y el saldo por cobrar queda en total menos lo cobrado.</p>';
    abrirModal(formShell("Cotización aceptada — " + p.nombre, cuerpo,
      '<button class="btn ghost" type="button" data-act="cerrar">Cancelar</button><button class="btn" type="submit">Guardar</button>'));
    var chkReq = document.getElementById("ac_reqfac");
    var chkFac = document.getElementById("ac_facturado");
    function syncFactura() {
      chkFac.disabled = !chkReq.checked;
      if (!chkReq.checked) chkFac.checked = false;
    }
    chkReq.addEventListener("change", syncFactura);
    syncFactura();
    document.getElementById("btnIva16").addEventListener("click", function () {
      var monto = toNum(document.getElementById("ac_ant").value);
      document.getElementById("ac_iva").value = redondear(monto - (monto / 1.16)).toFixed(2);
    });
    document.getElementById("formModal").addEventListener("submit", function (ev) {
      ev.preventDefault();
      var fd = new FormData(ev.target);
      var total = redondear(toNum(fd.get("totalAceptado")));
      var monto = redondear(toNum(fd.get("montoAnticipo")));
      var fecha = String(fd.get("fecha") || "");
      var cuentaId = String(fd.get("cuentaId") || "");
      var iva = redondear(toNum(fd.get("iva")));
      try {
        if (!(total > 0)) throw new Error("El total aceptado debe ser mayor a cero.");
        if (monto < 0) throw new Error("El anticipo no puede ser negativo.");
        if (!fecha) throw new Error("La fecha de aceptación es obligatoria.");
        if (monto > 0) {
          var datos = cargarDatos();
          if (!cuentaId || !porId(datos.cuentas, cuentaId)) throw new Error("Selecciona la cuenta donde ingresa el anticipo.");
          if (iva < 0 || iva > monto) throw new Error("El IVA del anticipo no puede ser negativo ni mayor al monto.");
          var cat = datos.categoriasIngreso.filter(function (c) { return c.nombre === "Anticipo de proyecto"; })[0] || datos.categoriasIngreso[0];
          guardarEntidad("proyectos", {
            id: p.id, estado: "en_curso", presupuesto: total, anticipoInicial: monto, fechaAceptacion: fecha
          }, ["estado", "presupuesto", "anticipoInicial", "fechaAceptacion"]);
          guardarMovimiento({
            tipo: "ingreso",
            fecha: fecha,
            importe: monto,
            iva: iva,
            cuentaId: cuentaId,
            categoriaId: cat ? cat.id : "",
            proyectoId: p.id,
            clienteId: p.clienteId || "",
            referencia: String(fd.get("referencia") || "").trim(),
            descripcion: "Anticipo inicial — " + p.nombre,
            requiereFactura: !!fd.get("requiereFactura"),
            facturado: !!fd.get("facturado")
          }, null);
        } else {
          guardarEntidad("proyectos", {
            id: p.id, estado: "en_curso", presupuesto: total, anticipoInicial: 0, fechaAceptacion: fecha
          }, ["estado", "presupuesto", "anticipoInicial", "fechaAceptacion"]);
        }
        cerrarModal();
        toast("Cotización aceptada y registrada");
        render();
      } catch (err) {
        document.getElementById("errForm").innerHTML = '<div class="alert err">' + esc(err.message) + "</div>";
      }
    });
  }

  function formCategoria(coleccion, id) {
    var est = cargarDatos();
    var c = id ? porId(est[coleccion], id) : null;
    var titulo = (coleccion === "categoriasIngreso" ? "categoría de ingreso" : "categoría de egreso");
    var ambCat = c && (c.ambito === "empresa" || c.ambito === "personal" || c.ambito === "ambos") ? c.ambito : "ambos";
    var cuerpo = '<div id="errForm"></div><div class="form-grid"><input type="hidden" name="id" value="' + esc(c ? c.id : "") + '">' +
      campo("cat_nom", "Nombre", '<input id="cat_nom" name="nombre" required value="' + esc(c ? c.nombre : "") + '">') +
      campo("cat_amb", "Ámbito", '<select id="cat_amb" name="ambito">' +
        '<option value="empresa"' + (ambCat === "empresa" ? " selected" : "") + ">Empresa</option>" +
        '<option value="personal"' + (ambCat === "personal" ? " selected" : "") + ">Personal</option>" +
        '<option value="ambos"' + (ambCat === "ambos" ? " selected" : "") + ">Ambos</option></select>") +
      "</div>";
    abrirModal(formShell((c ? "Editar " : "Nueva ") + titulo, cuerpo,
      '<button class="btn ghost" type="button" data-act="cerrar">Cancelar</button><button class="btn" type="submit">Guardar</button>'));
    document.getElementById("formModal").addEventListener("submit", function (ev) {
      ev.preventDefault();
      var fd = new FormData(ev.target);
      var ambito = fd.get("ambito");
      if (ambito !== "empresa" && ambito !== "personal") ambito = "ambos";
      try {
        guardarEntidad(coleccion, { id: fd.get("id"), nombre: fd.get("nombre"), ambito: ambito }, ["nombre", "ambito"]);
        cerrarModal(); toast("Categoría guardada."); render();
      } catch (err) {
        document.getElementById("errForm").innerHTML = '<div class="alert err">' + esc(err.message) + "</div>";
      }
    });
  }

  function formGastoRecurrente(id) {
    var est = cargarDatos();
    var g = id ? porId(est.gastosRecurrentes, id) : null;
    var cuerpo = '<div id="errForm"></div><div class="form-grid">' +
      '<input type="hidden" name="id" value="' + esc(g ? g.id : "") + '">' +
      campo("gr_nom", "Nombre", '<input id="gr_nom" name="nombre" required value="' + esc(g ? g.nombre : "") + '" placeholder="Ej. Renta oficina">') +
      campo("gr_imp", "Importe sugerido", '<input id="gr_imp" name="importe" type="number" min="0.01" step="0.01" required value="' + esc(g ? g.importe : "") + '">') +
      campoConAltaRapida("gr_cta", "Cuenta por defecto", "cuenta", '<select id="gr_cta" name="cuentaId" required data-ambito="todos">' + opts(est.cuentas, g && g.cuentaId) + "</select>") +
      campoConAltaRapida("gr_cat", "Categoría por defecto", "categoria", '<select id="gr_cat" name="categoriaId" required data-coleccion="categoriasEgreso">' + opts(est.categoriasEgreso, g && g.categoriaId) + "</select>", ' data-coleccion="categoriasEgreso"') +
      "</div><p class=\"muted\">Al registrar el pago desde el resumen se prellenará el egreso con estos datos.</p>";
    abrirModal(formShell(g ? "Editar gasto recurrente" : "Nuevo gasto recurrente", cuerpo,
      '<button class="btn ghost" type="button" data-act="cerrar">Cancelar</button><button class="btn" type="submit">Guardar</button>'));
    document.getElementById("formModal").addEventListener("submit", function (ev) {
      ev.preventDefault();
      var fd = new FormData(ev.target);
      try {
        if (!(toNum(fd.get("importe")) > 0)) throw new Error("El importe sugerido debe ser mayor a cero.");
        if (!fd.get("cuentaId")) throw new Error("Selecciona una cuenta por defecto.");
        if (!fd.get("categoriaId")) throw new Error("Selecciona una categoría de egreso.");
        guardarEntidad("gastosRecurrentes", {
          id: fd.get("id"),
          nombre: fd.get("nombre"),
          importe: redondear(toNum(fd.get("importe"))),
          cuentaId: fd.get("cuentaId"),
          categoriaId: fd.get("categoriaId")
        }, ["nombre", "importe", "cuentaId", "categoriaId"]);
        cerrarModal(); toast("Gasto recurrente guardado."); render();
      } catch (err) {
        document.getElementById("errForm").innerHTML = '<div class="alert err">' + esc(err.message) + "</div>";
      }
    });
  }

  function abrirRegistroRecurrente(id) {
    var est = cargarDatos();
    var g = porId(est.gastosRecurrentes, id);
    if (!g) { toast("El gasto recurrente ya no existe."); return; }
    formMovimiento("egreso", null, {
      importe: g.importe,
      cuentaId: g.cuentaId,
      categoriaId: g.categoriaId,
      descripcion: g.nombre,
      recurrenteId: g.id,
      fecha: fechaEnMesActivo()
    });
  }

  function confirmar(msg, fn, etiqueta) {
    abrirModal(formShell("Confirmar", "<p>" + esc(msg) + "</p>",
      '<button class="btn ghost" type="button" data-act="cerrar">Cancelar</button><button class="btn danger" type="button" id="btnOk">' + esc(etiqueta || "Continuar") + "</button>"));
    document.getElementById("btnOk").addEventListener("click", function () {
      try { fn(); cerrarModal(); render(); }
      catch (err) { toast(err.message); }
    });
  }

  /* ---- vistas ---- */
  function vistaResumen() {
    var est = cargarDatos();
    var rango = rangoMes(mesActivo);
    var desde = rango.desde;
    var hasta = rango.hasta;
    var mes = totalesPeriodo(est, desde, hasta);
    var anioClave = mesActivo.slice(0, 4);
    var corteLiq = corteLiquidezMes(mesActivo);
    var anio = totalesPeriodo(est, anioClave + "-01-01", corteLiq);
    var liq = liquidezPorAmbito(est, ambitoActivo, corteLiq);
    var serie = serieMensual(est, 6, mesActivo);
    var max = Math.max.apply(null, serie.map(function (s) { return Math.max(s.ingresos, s.egresos, 1); }));
    var rec = est.movimientos.filter(function (m) {
      return m.fecha && m.fecha.slice(0, 7) === mesActivo && visibleEnAmbito(est, m);
    }).sort(function (a, b) { return a.fecha < b.fecha ? 1 : a.fecha > b.fecha ? -1 : 0; }).slice(0, 8);
    var etiLiq = ambitoActivo === "personal" ? "Liquidez personal" : ambitoActivo === "consolidado" ? "Liquidez consolidada" : "Liquidez empresa";
    var html = "";
    if (est.meta.demostracion) {
      html += '<div class="banner">Se cargaron datos de demostración para que puedas revisar relaciones (cliente → proyecto → movimiento → cuenta). En <strong>Datos y respaldo</strong> puedes vaciar o importar información real.</div>';
    }
    html += '<div class="kpis">' +
      kpi(etiLiq, money(liq), "Saldos al " + corteLiq + " (sin tarjetas)") +
      kpi("Ingresos del mes", money(mes.ingresos), etiquetaMes(mesActivo), "pos") +
      kpi("Egresos del mes", money(mes.egresos), "Incluye nómina y gastos de obra", "neg") +
      kpi("Resultado del mes", money(mes.resultado), "Ingresos − egresos", mes.resultado >= 0 ? "pos" : "neg") +
      "</div>";
    html += '<div class="grid-2" style="margin-bottom:18px">' +
      (ambitoActivo === "personal"
        ? '<div class="card pad"><h3>Cuentas por Cobrar (Proyectos Activos)</h3><p class="muted">Este indicador pertenece a la operación de la empresa.</p></div>'
        : widgetCuentasPorCobrar(est)) +
      widgetGastosRecurrentes(est, desde, hasta) + "</div>";
    html += '<div class="grid-2"><div class="card pad"><div class="split"><h3>6 meses hasta ' + esc(etiquetaMes(mesActivo)) + '</h3><div class="legend"><span><i class="dot in"></i>Ingresos</span><span><i class="dot out"></i>Egresos</span></div></div>';
    html += '<div class="chart">';
    serie.forEach(function (s) {
      var hi = Math.max(4, (s.ingresos / max) * 140);
      var ho = Math.max(4, (s.egresos / max) * 140);
      html += '<div class="bar-col"><div class="bar-pair"><div class="bar in" style="height:' + hi + 'px" title="' + money(s.ingresos) + '"></div><div class="bar out" style="height:' + ho + 'px" title="' + money(s.egresos) + '"></div></div><span>' + esc(s.etiqueta) + "</span></div>";
    });
    html += "</div></div>";
    html += '<div class="card pad"><h3>Acumulado ' + esc(anioClave) + '</h3>' +
      filaRes("Ingresos", money(anio.ingresos)) +
      filaRes("Egresos", money(anio.egresos)) +
      filaRes("Resultado", money(anio.resultado)) +
      filaRes("IVA trasladado", money(anio.ivaTrasladado)) +
      filaRes("IVA acreditable", money(anio.ivaAcreditable)) +
      filaRes("IVA neto del año", money(anio.ivaNeto)) +
      "</div></div>";
    html += '<div class="card" style="margin-top:14px"><div class="pad split"><h3>Movimientos de ' + esc(etiquetaMes(mesActivo)) + '</h3></div>' + tablaMovimientos(est, rec, true) + "</div>";
    return html;
  }

  function widgetCuentasPorCobrar(est) {
    var filas = [];
    (est.proyectos || []).forEach(function (p) {
      if (p.estado !== "en_curso") return;
      var x = ejecucionProyecto(est, p.id);
      var pendiente = redondear((Number(p.presupuesto) || 0) - x.ingresos);
      if (pendiente > 0) {
        filas.push({
          nombre: p.nombre,
          cliente: nombreDe(est.clientes, p.clienteId),
          pendiente: pendiente
        });
      }
    });
    var html = '<div class="card pad"><h3>Cuentas por Cobrar (Proyectos Activos)</h3>';
    if (!filas.length) {
      return html + '<p class="muted">No hay saldos pendientes de cobro en proyectos activos.</p></div>';
    }
    filas.sort(function (a, b) { return b.pendiente - a.pendiente; });
    filas.forEach(function (f) {
      html += '<div class="split" style="padding:8px 0;border-bottom:1px solid var(--line)">' +
        '<span>' + esc(f.nombre) + '<div class="muted">' + esc(f.cliente) + "</div></span>" +
        '<strong class="cxc-monto">' + money(f.pendiente) + "</strong></div>";
    });
    return html + "</div>";
  }

  function widgetGastosRecurrentes(est, desde, hasta) {
    var lista = (est.gastosRecurrentes || []).filter(function (g) {
      if (ambitoActivo === "consolidado") return true;
      return ambitoDeId(est, g.cuentaId) === ambitoActivo;
    });
    var html = '<div class="card pad"><h3>Gastos Recurrentes del Mes</h3>';
    if (!lista.length) {
      return html + '<p class="muted">No hay gastos recurrentes. Agrégalos en Catálogos.</p></div>';
    }
    var pagados = {};
    est.movimientos.forEach(function (m) {
      if (m.tipo !== "egreso" || !m.recurrenteId) return;
      if (!enPeriodo(m.fecha, desde, hasta)) return;
      pagados[m.recurrenteId] = true;
    });
    var pendientes = lista.filter(function (g) { return !pagados[g.id]; });
    if (!pendientes.length) {
      return html + '<p class="muted">Todos los gastos recurrentes de este mes ya están registrados.</p></div>';
    }
    pendientes.forEach(function (g) {
      html += '<div class="split" style="padding:8px 0;border-bottom:1px solid var(--line)">' +
        "<span>" + esc(g.nombre) + '<div class="muted">' + money(g.importe) + " · " + esc(nombreDe(est.cuentas, g.cuentaId)) + "</div></span>" +
        '<button class="btn sm" type="button" data-act="reg-rec" data-id="' + esc(g.id) + '">Registrar</button></div>';
    });
    return html + "</div>";
  }

  function kpi(label, value, hint, cls) {
    return '<div class="card kpi ' + (cls || "") + '"><div class="label">' + esc(label) + '</div><div class="value">' + esc(value) + '</div><div class="hint">' + esc(hint || "") + "</div></div>";
  }
  function filaRes(k, v, cls) {
    return '<div class="split" style="padding:8px 0;border-bottom:1px solid var(--line)"><span class="muted">' + esc(k) + '</span><strong' + (cls ? ' class="' + cls + '"' : "") + ">" + esc(v) + "</strong></div>";
  }

  function tablaMovimientos(est, lista, compacto) {
    if (!lista.length) return '<div class="empty">No hay movimientos con los filtros actuales.</div>';
    var html = '<table class="data"><thead><tr><th>Fecha</th><th>Tipo</th><th>Descripción</th><th>Cuenta</th>' +
      (compacto ? "" : "<th>Proyecto</th>") + '<th class="num">Importe</th>' + (compacto ? "" : "<th></th>") + "</tr></thead><tbody>";
    lista.forEach(function (m) {
      var faltaFac = !!m.requiereFactura && !m.facturado;
      var desc = esc(m.descripcion || m.referencia || "(sin descripción)");
      if (faltaFac) desc += ' <span class="tag fac-bad">Falta Factura</span>';
      else if (m.requiereFactura && m.facturado) desc += ' <span class="tag fac-ok">Facturado</span>';
      var cuenta = m.tipo === "transferencia"
        ? esc(nombreDe(est.cuentas, m.cuentaId)) + " → " + esc(nombreDe(est.cuentas, m.cuentaDestinoId))
        : esc(nombreDe(est.cuentas, m.cuentaId));
      html += "<tr" + (faltaFac ? ' class="alerta-factura"' : "") + "><td>" + esc(m.fecha) + "</td><td>" + etiquetaTipo(m.tipo) + "</td><td>" + desc +
        (m.referencia ? '<div class="muted">' + esc(m.referencia) + "</div>" : "") + "</td><td>" + cuenta + "</td>";
      if (!compacto) html += "<td>" + esc(nombreDe(est.proyectos, m.proyectoId)) + "</td>";
      html += '<td class="num">' + (m.tipo === "egreso" ? "−" : m.tipo === "ingreso" ? "+" : "") + money(m.importe) + "</td>";
      if (!compacto) {
        html += '<td><div class="btn-row"><button class="btn ghost sm" data-act="edit-mov" data-id="' + esc(m.id) + '">Editar</button>' +
          (faltaFac ? '<button class="btn sm" data-act="marcar-fac" data-id="' + esc(m.id) + '">Marcar facturado</button>' : "") +
          '<button class="btn ghost sm" data-act="del-mov" data-id="' + esc(m.id) + '">Borrar</button></div></td>';
      }
      html += "</tr>";
    });
    return html + "</tbody></table>";
  }

  function vistaMovimientos() {
    var est = cargarDatos();
    var rango = rangoMes(mesActivo);
    var desdeFiltro = filtroMov.desde || rango.desde;
    var hastaFiltro = filtroMov.hasta || rango.hasta;
    var lista = est.movimientos.filter(function (m) {
      if (!visibleEnAmbito(est, m)) return false;
      if (filtroMov.tipo && m.tipo !== filtroMov.tipo) return false;
      if (filtroMov.cuentaId && m.cuentaId !== filtroMov.cuentaId && m.cuentaDestinoId !== filtroMov.cuentaId) return false;
      if (filtroMov.proyectoId && m.proyectoId !== filtroMov.proyectoId) return false;
      if (!enPeriodo(m.fecha, desdeFiltro, hastaFiltro)) return false;
      if (filtroMov.q) {
        var blob = (m.descripcion + " " + m.referencia + " " + nombreDe(est.proyectos, m.proyectoId) + " " + nombreDe(est.clientes, m.clienteId)).toLowerCase();
        if (blob.indexOf(filtroMov.q.toLowerCase()) < 0) return false;
      }
      return true;
    }).sort(function (a, b) { return a.fecha < b.fecha ? 1 : a.fecha > b.fecha ? -1 : 0; });

    var porPagina = 15;
    var totalPag = Math.max(1, Math.ceil(lista.length / porPagina));
    if (paginaMov > totalPag) paginaMov = totalPag;
    var slice = lista.slice((paginaMov - 1) * porPagina, paginaMov * porPagina);
    var sumIng = 0, sumEgr = 0;
    lista.forEach(function (m) {
      if (m.tipo === "ingreso" && operaEnResultados(m)) sumIng += m.importe;
      if (m.tipo === "egreso" && operaEnResultados(m)) sumEgr += m.importe;
    });

    return '<div class="toolbar">' +
      '<div class="field grow"><label>Buscar</label><input id="flt_q" value="' + esc(filtroMov.q) + '" placeholder="Descripción, folio, proyecto…"></div>' +
      '<div class="field"><label>Tipo</label><select id="flt_tipo"><option value="">Todos</option>' +
      ["ingreso", "egreso", "transferencia"].map(function (t) {
        return '<option value="' + t + '"' + (filtroMov.tipo === t ? " selected" : "") + ">" + t + "</option>";
      }).join("") + "</select></div>" +
      '<div class="field"><label>Cuenta</label><select id="flt_cta">' + opts(ambitoActivo === "consolidado" ? est.cuentas : est.cuentas.filter(function (c) { return ambitoDeCuenta(c) === ambitoActivo; }), filtroMov.cuentaId) + "</select></div>" +
      '<div class="field"><label>Proyecto</label><select id="flt_pro">' + opts(est.proyectos, filtroMov.proyectoId) + "</select></div>" +
      '<div class="field"><label>Desde</label><input type="date" id="flt_d" value="' + esc(desdeFiltro) + '"></div>' +
      '<div class="field"><label>Hasta</label><input type="date" id="flt_h" value="' + esc(hastaFiltro) + '"></div>' +
      '<button class="btn ghost" type="button" id="btnFiltrar">Filtrar</button>' +
      "</div>" +
      '<div class="kpis" style="grid-template-columns:repeat(3,1fr)">' +
      kpi("Ingresos filtrados", money(sumIng)) + kpi("Egresos filtrados", money(sumEgr)) + kpi("Neto filtrado", money(sumIng - sumEgr), "", (sumIng - sumEgr) >= 0 ? "pos" : "neg") +
      "</div>" +
      '<div class="card">' + tablaMovimientos(est, slice, false) +
      '<div class="pager"><span>' + lista.length + " registro(s)</span>" +
      '<button class="btn ghost sm" type="button" data-act="pag" data-dir="-1">Anterior</button>' +
      "<span>Pág. " + paginaMov + " / " + totalPag + "</span>" +
      '<button class="btn ghost sm" type="button" data-act="pag" data-dir="1">Siguiente</button></div></div>';
  }

  function vistaCuentas() {
    var est = cargarDatos();
    function filasDe(lista) {
      return lista.map(function (c) {
        var s = saldoCuenta(est, c.id);
        var esTC = c.tipo === "tarjeta_credito";
        var limite = Number(c.limiteCredito) || 0;
        var disponible = redondear(limite - s);
        var altoUso = limite > 0 && (s / limite) >= 0.8;
        var colInicial = esTC ? money(limite) : money(c.saldoInicial);
        var colActual = esTC
          ? '<div class="saldo-tc"><span class="' + (altoUso ? "used-high" : "") + '">Utilizado: ' + money(s) + '</span>' +
            '<span class="muted">Disponible: ' + money(disponible) + "</span></div>"
          : "<strong>" + money(s) + "</strong>";
        return "<tr><td><strong>" + esc(c.nombre) + "</strong>" +
          (c.esPrincipal && ambitoDeCuenta(c) === "empresa" ? ' <span class="tag prin">★ Principal</span>' : "") +
          '<div class="muted">' + esc(c.banco || etiquetaTipoCuenta(c.tipo)) + (c.clabe ? " · " + esc(c.clabe) : "") + "</div></td>" +
          "<td>" + esc(etiquetaTipoCuenta(c.tipo)) + "</td><td class=\"num\">" + colInicial + "</td><td class=\"num\">" + colActual + "</td>" +
          '<td><div class="btn-row"><button class="btn ghost sm" data-act="edit-cta" data-id="' + esc(c.id) + '">Editar</button>' +
          '<button class="btn ghost sm" data-act="del-cta" data-id="' + esc(c.id) + '">Borrar</button></div></td></tr>';
      }).join("");
    }
    function bloque(titulo, ambito, nota) {
      var filas = filasDe(est.cuentas.filter(function (c) { return ambitoDeCuenta(c) === ambito; }));
      return '<div class="card" style="margin-bottom:14px"><div class="pad split"><h3>' + titulo + '</h3>' +
        '<span class="muted">' + nota + ': <strong>' + money(liquidezPorAmbito(est, ambito)) + '</strong></span></div>' +
        '<table class="data"><thead><tr><th>Cuenta</th><th>Tipo</th><th class="num">Saldo inicial</th><th class="num">Saldo actual</th><th></th></tr></thead><tbody>' +
        (filas || '<tr><td colspan="5" class="empty">No hay cuentas en este ámbito.</td></tr>') + "</tbody></table></div>";
    }
    return '<div class="toolbar"><button class="btn" type="button" data-act="new-cta">Nueva cuenta</button>' +
      "<span class=\"muted\">Las tarjetas de crédito no entran en la liquidez.</span></div>" +
      bloque("Cuentas de Empresa", "empresa", "Liquidez empresa") +
      bloque("Cuentas Personales", "personal", "Liquidez personal");
  }

  function vistaProyectos() {
    var est = cargarDatos();
    var cards = est.proyectos.map(function (p) {
      var x = ejecucionProyecto(est, p.id);
      var pendiente = redondear(Math.max(0, x.presupuesto - x.ingresos));
      var puedeAceptar = p.estado === "cotizacion" || !p.fechaAceptacion;
      return '<div class="card pad"><div class="split"><h3>' + esc(p.nombre) + "</h3>" + etiquetaEstado(p.estado) + "</div>" +
        '<div class="muted" style="margin:6px 0 10px">' + esc(nombreDe(est.clientes, p.clienteId)) + " · inicio " + esc(p.fechaInicio || "—") +
        (p.fechaAceptacion ? " · aceptado " + esc(p.fechaAceptacion) : "") + "</div>" +
        filaRes("Total aceptado", money(x.presupuesto)) +
        (Number(p.anticipoInicial) > 0 ? filaRes("Anticipo inicial", money(p.anticipoInicial)) : "") +
        filaRes("Total cobrado acumulado", money(x.ingresos) + " (" + x.avanceIngreso + "%)") +
        filaRes("Saldo pendiente por cobrar", money(pendiente), pendiente > 0 ? "cxc-monto" : "") +
        filaRes("Costos del proyecto", money(x.egresos)) +
        filaRes("Margen", money(x.margen)) +
        '<div class="btn-row" style="margin-top:12px">' +
        (puedeAceptar ? '<button class="btn gold sm" data-act="aceptar-cot" data-id="' + esc(p.id) + '">Cotización aceptada</button>' : "") +
        '<button class="btn ghost sm" data-act="edit-pro" data-id="' + esc(p.id) + '">Editar</button>' +
        '<button class="btn ghost sm" data-act="ver-pro" data-id="' + esc(p.id) + '">Ver movimientos</button>' +
        '<button class="btn ghost sm" data-act="del-pro" data-id="' + esc(p.id) + '">Borrar</button></div></div>';
    }).join("");
    return '<div class="toolbar"><button class="btn" type="button" data-act="new-pro">Nuevo proyecto</button></div>' +
      '<div class="grid-3">' + (cards || '<div class="card pad empty">No hay proyectos. Crea uno y luego vincúlalo a ingresos y egresos.</div>') + "</div>";
  }

  function vistaClientes() {
    var est = cargarDatos();
    var filas = est.clientes.map(function (c) {
      var nP = est.proyectos.filter(function (p) { return p.clienteId === c.id; }).length;
      var cobrado = est.movimientos.reduce(function (a, m) { return a + (m.tipo === "ingreso" && m.clienteId === c.id ? m.importe : 0); }, 0);
      return "<tr><td><strong>" + esc(c.nombre) + '</strong><div class="muted">' + esc(c.rfc || "") + "</div></td><td>" + esc(c.contacto || "—") +
        "</td><td>" + nP + '</td><td class="num">' + money(cobrado) + "</td>" +
        '<td><div class="btn-row"><button class="btn ghost sm" data-act="edit-cli" data-id="' + esc(c.id) + '">Editar</button>' +
        '<button class="btn ghost sm" data-act="del-cli" data-id="' + esc(c.id) + '">Borrar</button></div></td></tr>';
    }).join("");
    return '<div class="toolbar"><button class="btn" type="button" data-act="new-cli">Nuevo cliente</button></div>' +
      '<div class="card"><table class="data"><thead><tr><th>Cliente</th><th>Contacto</th><th>Proyectos</th><th class="num">Ingresos vinculados</th><th></th></tr></thead><tbody>' +
      (filas || '<tr><td colspan="5" class="empty">No hay clientes.</td></tr>') + "</tbody></table></div>";
  }

  function tablaCat(est, coleccion, titulo, alta) {
    var filas = est[coleccion].map(function (c) {
      var amb = c.ambito === "empresa" ? "Empresa" : c.ambito === "personal" ? "Personal" : "Ambos";
      return "<tr><td>" + esc(c.nombre) + "</td><td>" + amb + "</td><td>" + usosDe(est, coleccion, c.id) + '</td><td><div class="btn-row">' +
        '<button class="btn ghost sm" data-act="edit-cat" data-col="' + coleccion + '" data-id="' + esc(c.id) + '">Editar</button>' +
        '<button class="btn ghost sm" data-act="del-cat" data-col="' + coleccion + '" data-id="' + esc(c.id) + '">Borrar</button></div></td></tr>';
    }).join("");
    return '<div class="card"><div class="pad split"><h3>' + esc(titulo) + '</h3><button class="btn sm" data-act="new-cat" data-col="' + coleccion + '">' + esc(alta) + "</button></div>" +
      '<table class="data"><thead><tr><th>Nombre</th><th>Ámbito</th><th>Usos</th><th></th></tr></thead><tbody>' +
      (filas || '<tr><td colspan="4" class="empty">Vacío</td></tr>') + "</tbody></table></div>";
  }

  function tablaGastosRecurrentes(est) {
    var filas = (est.gastosRecurrentes || []).map(function (g) {
      return "<tr><td><strong>" + esc(g.nombre) + "</strong></td><td class=\"num\">" + money(g.importe) + "</td><td>" +
        esc(nombreDe(est.cuentas, g.cuentaId)) + "</td><td>" + esc(nombreDe(est.categoriasEgreso, g.categoriaId)) + "</td><td>" +
        usosDe(est, "gastosRecurrentes", g.id) + '</td><td><div class="btn-row">' +
        '<button class="btn ghost sm" data-act="edit-rec" data-id="' + esc(g.id) + '">Editar</button>' +
        '<button class="btn ghost sm" data-act="del-rec" data-id="' + esc(g.id) + '">Borrar</button></div></td></tr>';
    }).join("");
    return '<div class="card" style="margin-top:14px"><div class="pad split"><h3>Gastos Recurrentes</h3>' +
      '<button class="btn sm" data-act="new-rec">Nuevo</button></div>' +
      '<table class="data"><thead><tr><th>Nombre</th><th class="num">Importe sugerido</th><th>Cuenta</th><th>Categoría</th><th>Usos</th><th></th></tr></thead><tbody>' +
      (filas || '<tr><td colspan="6" class="empty">No hay gastos recurrentes. Úsalos para renta, software, servicios y otros pagos fijos.</td></tr>') +
      "</tbody></table></div>";
  }

  function vistaCatalogos() {
    var est = cargarDatos();
    return '<div class="grid-2">' + tablaCat(est, "categoriasIngreso", "Categorías de ingreso", "Nueva") +
      tablaCat(est, "categoriasEgreso", "Categorías de egreso", "Nueva") + "</div>" +
      tablaGastosRecurrentes(est) +
      '<p class="muted" style="margin-top:12px">Las transferencias entre cuentas no usan categoría ni afectan el resultado: solo mueven liquidez. Los gastos recurrentes no se contabilizan hasta que registras el egreso del mes.</p>';
  }

  function filasEstado(lineas) {
    if (!lineas.length) return '<tr><td class="concepto" colspan="3">Sin movimientos en el periodo</td></tr>';
    return lineas.map(function (r) {
      return '<tr><td class="concepto">' + esc(r.nombre) + '</td><td class="num">' + money(r.subtotal) + '</td><td class="num">' + money(r.total) + "</td></tr>";
    }).join("");
  }

  function vistaReportes() {
    var est = cargarDatos();
    var d = filtroRep.desde, h = filtroRep.hasta;
    var er = estadoResultados(est, d, h);
    var anioComp = (mesActivo || d || hoyISO()).slice(0, 4);
    var comp = comparativoAnual(est, anioComp);
    var clsNeto = er.utilidad >= 0 ? "pos" : "neg";
    var proy = est.proyectos.map(function (p) {
      var x = ejecucionProyecto(est, p.id);
      return "<tr><td>" + esc(p.nombre) + "</td><td>" + esc(nombreDe(est.clientes, p.clienteId)) +
        '</td><td class="num">' + money(x.presupuesto) + '</td><td class="num">' + money(x.ingresos) +
        '</td><td class="num">' + money(x.egresos) + '</td><td class="num">' + money(x.margen) + "</td></tr>";
    }).join("");
    function filaComp(etiqueta, campo, esMargen) {
      var celdas = comp.map(function (c) {
        if (esMargen) {
          var cls = c.margen == null ? "" : (c.margen >= 0 ? "pos" : "neg");
          return '<td class="' + cls + '">' + pctTxt(c.margen) + "</td>";
        }
        var v = c[campo];
        var cls = campo === "utilidad" ? (v >= 0 ? "pos" : "neg") : "";
        return '<td class="' + cls + '">' + money(v) + "</td>";
      }).join("");
      return "<tr><td>" + etiqueta + "</td>" + celdas + "</tr>";
    }
    return '<div class="toolbar no-print">' +
      '<div class="field"><label>Desde</label><input type="date" id="rep_d" value="' + esc(d) + '"></div>' +
      '<div class="field"><label>Hasta</label><input type="date" id="rep_h" value="' + esc(h) + '"></div>' +
      '<button class="btn" type="button" id="btnRep">Actualizar</button>' +
      '<button class="btn ghost" type="button" onclick="window.print()">Imprimir</button></div>' +
      '<div class="card er-card"><div class="pad">' +
      '<div class="split"><h3>Estado de Resultados</h3><span class="muted">' + esc(d) + " — " + esc(h) + "</span></div>" +
      '<p class="muted">ASTREA · ' + esc(ambitoActivo === "personal" ? "ámbito personal" : ambitoActivo === "consolidado" ? "consolidado" : "ámbito empresa") + '. No incluye transferencias, pagos de tarjeta, aportaciones de capital, reembolsos ni retiros de socio.</p>' +
      '<table class="data er-table"><thead><tr><th>Concepto</th><th class="num">Importe (Sin IVA / Subtotal)</th><th class="num">Total (Con IVA)</th></tr></thead><tbody>' +
      '<tr class="er-sec"><td colspan="3">(+) INGRESOS OPERATIVOS</td></tr>' +
      filasEstado(er.ingresos.lineas) +
      '<tr class="er-total"><td>Total de Ingresos</td><td class="num">' + money(er.ingresos.subtotal) + '</td><td class="num">' + money(er.ingresos.total) + "</td></tr>" +
      '<tr class="er-sec"><td colspan="3">(−) EGRESOS Y COSTOS</td></tr>' +
      filasEstado(er.egresos.lineas) +
      '<tr class="er-total"><td>Total de Egresos</td><td class="num">' + money(er.egresos.subtotal) + '</td><td class="num">' + money(er.egresos.total) + "</td></tr>" +
      '<tr class="er-neto ' + clsNeto + '"><td>(=) UTILIDAD O PÉRDIDA NETA DEL PERIODO<div>Margen neto: ' + pctTxt(er.margen) + '</div></td>' +
      '<td class="num">' + money(er.utilidadSub) + '</td><td class="num">' + money(er.utilidad) + "</td></tr>" +
      '<tr class="er-iva"><td colspan="3">Balance de IVA del periodo: trasladado ' + money(er.ivaTrasladado) +
      " − acreditable " + money(er.ivaAcreditable) + " = <strong>" + money(er.ivaNeto) + "</strong></td></tr>" +
      "</tbody></table></div></div>" +
      '<div class="card" style="margin-top:14px"><div class="pad"><h3>Comparativo Mensual (Año ' + esc(anioComp) + ')</h3>' +
      '<p class="muted">Ingresos, egresos y utilidad con IVA. El margen es utilidad ÷ ingresos.</p></div>' +
      '<div class="er-scroll"><table class="data er-comp"><thead><tr><th>Concepto</th>' +
      comp.map(function (c) { return "<th>" + c.mes + "</th>"; }).join("") +
      "</tr></thead><tbody>" +
      filaComp("Ingresos", "ingresos") +
      filaComp("Egresos", "egresos") +
      filaComp("Utilidad neta", "utilidad") +
      filaComp("Margen %", "margen", true) +
      "</tbody></table></div></div>" +
      '<div class="card" style="margin-top:14px"><div class="pad"><h3>Rentabilidad por proyecto (acumulado, no filtrado por fechas)</h3></div>' +
      '<table class="data"><thead><tr><th>Proyecto</th><th>Cliente</th><th class="num">Presupuesto</th><th class="num">Ingresos</th><th class="num">Costos</th><th class="num">Margen</th></tr></thead><tbody>' +
      (proy || '<tr><td colspan="6" class="empty">Sin proyectos</td></tr>') + "</tbody></table></div>" +
      '<p class="muted" style="margin-top:10px">El total con IVA es el importe que afecta la cuenta. El subtotal es ese importe menos el IVA desglosado. Las compras con tarjeta sí son egresos; el pago posterior de la tarjeta es una transferencia y no se vuelve a restar.</p>';
  }

  function vistaDatos() {
    var est = cargarDatos();
    return '<div class="grid-2">' +
      '<div class="card pad"><h3>Exportar</h3><p class="muted">Descarga un JSON completo de lo que está guardado en la base de datos del sistema.</p>' +
      '<button class="btn" type="button" data-act="exportar">Exportar datos</button></div>' +
      '<div class="card pad"><h3>Importar</h3><p class="muted">Reemplaza los datos guardados en el servidor por el contenido del archivo. Haz una exportación antes.</p>' +
      '<input type="file" id="fileImport" accept="application/json,.json"><div style="height:8px"></div>' +
      '<button class="btn ghost" type="button" data-act="importar">Importar archivo</button></div>' +
      '<div class="card pad"><h3>Datos de ejemplo</h3><p class="muted">Carga el escenario de ASTREA (sobrescribe lo actual).</p>' +
      '<button class="btn gold" type="button" data-act="demo">Cargar demostración</button></div>' +
      '<div class="card pad"><h3>Vaciar datos</h3><p class="muted">Elimina de la base de datos las cuentas, clientes, proyectos y movimientos, y deja el modelo vacío con los catálogos base.</p>' +
      '<button class="btn danger" type="button" data-act="reset">Eliminar todos los datos</button></div>' +
      "</div>" +
      '<div class="card pad" style="margin-top:14px"><h3>Contrato de datos</h3>' +
      "<p class=\"muted\">Versión de esquema: " + est.version + " · Última actualización: " + esc(est.meta.actualizadoEn) + "</p>" +
      "<p>La UI y las reglas de negocio hablan con <code>cargarDatos</code>, <code>guardarDatos</code>, <code>actualizarDatos</code>, <code>eliminarDatos</code>, <code>exportarDatos</code> e <code>importarDatos</code>. Esas funciones guardan el documento en la tabla <code>finance_panel_states</code> mediante <code>/finanzas/panel/state</code>, así que no hace falta reescribir pantallas ni validaciones.</p></div>";
  }

  function render() {
    var t = TITULOS[vista] || TITULOS.resumen;
    document.getElementById("tituloVista").textContent = t[0];
    document.getElementById("metaVista").textContent = t[1];
    llenarSelectorMes();
    var selAmb = document.getElementById("selectorAmbito");
    if (selAmb) selAmb.value = ambitoActivo;
    document.querySelectorAll(".nav button").forEach(function (b) {
      b.classList.toggle("active", b.getAttribute("data-view") === vista);
    });
    var fn = {
      resumen: vistaResumen,
      movimientos: vistaMovimientos,
      cuentas: vistaCuentas,
      proyectos: vistaProyectos,
      clientes: vistaClientes,
      catalogos: vistaCatalogos,
      reportes: vistaReportes,
      datos: vistaDatos
    }[vista];
    contenido.innerHTML = fn();
    bindVista();
  }

  function leerFiltrosMov() {
    filtroMov.q = (document.getElementById("flt_q") || {}).value || "";
    filtroMov.tipo = (document.getElementById("flt_tipo") || {}).value || "";
    filtroMov.cuentaId = (document.getElementById("flt_cta") || {}).value || "";
    filtroMov.proyectoId = (document.getElementById("flt_pro") || {}).value || "";
    filtroMov.desde = (document.getElementById("flt_d") || {}).value || "";
    filtroMov.hasta = (document.getElementById("flt_h") || {}).value || "";
    paginaMov = 1;
  }

  function bindVista() {
    var btnF = document.getElementById("btnFiltrar");
    if (btnF) btnF.addEventListener("click", function () { leerFiltrosMov(); render(); });
    var btnR = document.getElementById("btnRep");
    if (btnR) btnR.addEventListener("click", function () {
      filtroRep.desde = document.getElementById("rep_d").value;
      filtroRep.hasta = document.getElementById("rep_h").value;
      render();
    });
  }

  document.getElementById("selectorMesGlobal").addEventListener("change", function () {
    mesActivo = this.value || primerDiaMes(hoyISO()).slice(0, 7);
    paginaMov = 1;
    aplicarRangoMesActivo();
    render();
  });

  document.getElementById("selectorAmbito").addEventListener("change", function () {
    ambitoActivo = this.value === "personal" || this.value === "consolidado" ? this.value : "empresa";
    paginaMov = 1;
    render();
  });

  document.getElementById("nav").addEventListener("click", function (ev) {
    var b = ev.target.closest("button[data-view]");
    if (!b) return;
    vista = b.getAttribute("data-view");
    paginaMov = 1;
    render();
  });

  document.getElementById("btnNuevoIngreso").addEventListener("click", function () { formMovimiento("ingreso"); });
  document.getElementById("btnNuevoEgreso").addEventListener("click", function () { formMovimiento("egreso"); });
  document.getElementById("btnNuevaTransferencia").addEventListener("click", function () { formMovimiento("transferencia"); });

  document.body.addEventListener("click", function (ev) {
    var qAdd = ev.target.closest("[data-quick-add]");
    if (qAdd) {
      ev.preventDefault();
      abrirAltaRapida(qAdd);
      return;
    }
    var b = ev.target.closest("[data-act]");
    if (!b) return;
    var act = b.getAttribute("data-act");
    var id = b.getAttribute("data-id");
    var col = b.getAttribute("data-col");
    if (modalRapido.contains(b)) {
      if (act === "cerrar" || act === "cerrar-rapido") cancelarAltaRapida();
      return;
    }
    if (act === "cerrar") { cerrarModal(); return; }
    if (act === "edit-mov") formMovimiento(null, id);
    if (act === "marcar-fac") { marcarComoFacturado(id); return; }
    if (act === "del-mov") confirmar("¿Eliminar este movimiento? Si es un traspaso entre ámbitos, también se elimina el movimiento vinculado. El saldo se recalculará.", function () {
      borrarMovimiento(id); toast("Movimiento eliminado.");
    }, "Eliminar");
    if (act === "pag") {
      paginaMov += Number(b.getAttribute("data-dir"));
      if (paginaMov < 1) paginaMov = 1;
      render();
    }
    if (act === "new-cta") formCuenta();
    if (act === "edit-cta") formCuenta(id);
    if (act === "del-cta") confirmar("¿Eliminar la cuenta? Solo es posible si no tiene movimientos.", function () {
      borrarEntidad("cuentas", id); toast("Cuenta eliminada.");
    }, "Eliminar");
    if (act === "new-cli") formCliente();
    if (act === "edit-cli") formCliente(id);
    if (act === "del-cli") confirmar("¿Eliminar el cliente? Debe estar sin proyectos ni movimientos.", function () {
      borrarEntidad("clientes", id); toast("Cliente eliminado.");
    }, "Eliminar");
    if (act === "new-pro") formProyecto();
    if (act === "aceptar-cot") formAceptarCotizacion(id);
    if (act === "edit-pro") formProyecto(id);
    if (act === "del-pro") confirmar("¿Eliminar el proyecto? Debe estar sin movimientos.", function () {
      borrarEntidad("proyectos", id); toast("Proyecto eliminado.");
    }, "Eliminar");
    if (act === "ver-pro") {
      filtroMov = { q: "", tipo: "", cuentaId: "", proyectoId: id, desde: "", hasta: "" };
      vista = "movimientos"; paginaMov = 1; render();
    }
    if (act === "new-cat") formCategoria(col);
    if (act === "edit-cat") formCategoria(col, id);
    if (act === "del-cat") confirmar("¿Eliminar la categoría? Debe estar sin movimientos.", function () {
      borrarEntidad(col, id); toast("Categoría eliminada.");
    }, "Eliminar");
    if (act === "new-rec") formGastoRecurrente();
    if (act === "edit-rec") formGastoRecurrente(id);
    if (act === "del-rec") confirmar("¿Eliminar este gasto recurrente del catálogo? Los egresos ya registrados no se borran.", function () {
      actualizarDatos(function (est) {
        est.gastosRecurrentes = (est.gastosRecurrentes || []).filter(function (x) { return x.id !== id; });
        return est;
      });
      toast("Gasto recurrente eliminado.");
    }, "Eliminar");
    if (act === "reg-rec") { abrirRegistroRecurrente(id); return; }
    if (act === "exportar") { exportarDatos(); toast("Archivo exportado."); }
    if (act === "importar") {
      var inp = document.getElementById("fileImport");
      if (!inp || !inp.files || !inp.files[0]) { toast("Selecciona un archivo JSON."); return; }
      var reader = new FileReader();
      reader.onload = function () {
        try { importarDatos(String(reader.result)); toast("Datos importados."); render(); }
        catch (err) { toast(err.message || "No se pudo importar."); }
      };
      reader.readAsText(inp.files[0], "utf-8");
    }
    if (act === "demo") confirmar("Esto reemplaza todos los datos actuales por el escenario de demostración.", function () {
      guardarDatos(datosDemostracion());
      asegurarCategoriasPersonales();
      render();
      toast("Demostración cargada.");
    }, "Cargar demostración");
    if (act === "reset") confirmar("Se eliminarán todos los datos de este módulo guardados en el servidor.", function () {
      eliminarDatos();
      var base = catalogosBase();
      var vacio = estadoVacio();
      vacio.categoriasIngreso = base.categoriasIngreso;
      vacio.categoriasEgreso = base.categoriasEgreso;
      guardarDatos(vacio);
      asegurarCategoriasPersonales();
      render();
      toast("Datos eliminados.");
    }, "Vaciar datos");
  });

  function asegurarCategoriasPersonales() {
    var est = cargarDatos();
    var ing = ["Sueldo / Nómina externa", "Pago de nómina propia"];
    var egr = ["Despensa y hogar", "Gastos personales", "Salud y bienestar"];
    function falta(lista, nombres) {
      return nombres.some(function (n) {
        return !lista.some(function (c) { return c.nombre === n; });
      });
    }
    if (!falta(est.categoriasIngreso, ing) && !falta(est.categoriasEgreso, egr)) return;
    actualizarDatos(function (e) {
      function add(lista, nombre) {
        if (lista.some(function (c) { return c.nombre === nombre; })) return;
        lista.push({ id: nuevoId("cat"), nombre: nombre, ambito: "personal" });
      }
      ing.forEach(function (n) { add(e.categoriasIngreso, n); });
      egr.forEach(function (n) { add(e.categoriasEgreso, n); });
      return e;
    });
  }

  /* Arranque: el documento llega desde Laravel (window.__FINANZAS_ESTADO__).
     Si es la primera vez que se abre el módulo, se siembra el escenario de
     ejemplo para no dejar la pantalla vacía; después todo se guarda en la BD. */
  if (!window.__FINANZAS_ESTADO__) {
    guardarDatos(datosDemostracion());
    avisarGuardado("Datos iniciales creados en el servidor");
  } else {
    cacheEstado = hidratar(window.__FINANZAS_ESTADO__);
    avisarGuardado("Datos cargados del servidor");
  }
  cargarCatalogosVaciosSiHaceFalta();
  asegurarCategoriasPersonales();
  aplicarRangoMesActivo();
  render();
})();
  </script>
</body>
</html>
