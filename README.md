<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Cómo ejecutar el proyecto en local

Requisitos: PHP **8.2** (obligatorio, ver nota), Composer, Node.js 18+ con pnpm y MySQL.

```bash
# 1. Dependencias de PHP
composer install

# 2. Archivo de entorno y clave
cp .env.example .env
php artisan key:generate

# 3. Base de datos (ajusta las credenciales en .env)
php artisan migrate

# 4. Dependencias y compilación del frontend (Vue + Inertia + Vite)
pnpm install
pnpm run build     # compila a public/build (producción)
# o bien, para desarrollo con recarga en caliente:
pnpm run dev

# 5. Enlaces de almacenamiento (Spatie Media Library)
php artisan storage:link

# 6. Servidor local
php artisan serve
```

La aplicación queda disponible en `http://127.0.0.1:8000`.

> **Nota sobre la versión de PHP:** `inertiajs/inertia-laravel` v0.6.x fijado en
> `composer.lock` solo admite hasta PHP 8.2. Con PHP 8.3+ `composer install`
> falla; usa PHP 8.2 (por ejemplo `herd isolate php82` o el binario de PHP 8.2
> de Laragon/Herd) para este proyecto.

> **Nota sobre pnpm:** `pnpm-workspace.yaml` debe permitir el script de
> instalación de `esbuild` (`allowBuilds: esbuild: true`); de lo contrario
> `pnpm run dev` termina con `ERR_PNPM_IGNORED_BUILDS`.

## Datos reales de producción en local

El seeder `ProduccionDataSeeder` copia a la base local los datos reales del dump
`dtwcommx_ingenieriazafiro.sql` **conservando sus IDs originales**:

| Tabla | Qué trae |
| --- | --- |
| `users` | Admin, Miguel DTW y Eli (3 cuentas, ya verificadas). |
| `quotes` | La cotización autorizada de Yolanda Aguilar (deslinde de balastro). |

```bash
php artisan db:seed --class=ProduccionDataSeeder   # solo estos datos
php artisan db:seed                                # + cuentas de desarrollo
```

- **No** se importan `sessions` (son visitas de bots), `migrations` (la base local
  conserva su historial) ni las tablas que venían vacías (`media`, `messages`,
  `works`, `subdivisions`, `batches`).
- El módulo **“Cobros e IVA”** se retiró de la aplicación (ver *Módulo de Finanzas*),
  por lo que sus datos (`finance_services`, `finance_invoices`, `finance_entries`,
  `finance_payments`, `finance_expenses`) ya no se importan.
- Es **idempotente**: se puede ejecutar las veces que haga falta sin duplicar filas.
  También ajusta los `AUTO_INCREMENT` a los valores de producción.
- El hash de contraseña de producción no es reversible, así que el seeder asigna a
  esas cuentas la contraseña local `123123123` (configurable con la variable
  `LOCAL_USER_PASSWORD`). Los tokens de “recordarme” **no** se copian.
- Se niega a ejecutarse con `APP_ENV=production`.
- Las pruebas con `RefreshDatabase` recrean el esquema y **vacían** la base: después
  de correr la suite completa, vuelve a ejecutar el seeder.
- Pruebas del seeder: `php artisan test --filter=ProduccionDataSeederTest`.

## Módulo de Finanzas

El módulo financiero de la aplicación es **solo el Panel financiero**; se abre desde
el ítem **Finanzas** del sidebar (o desde la tarjeta del Dashboard):

| Opción | Ruta | Descripción |
| --- | --- | --- |
| Finanzas (Panel financiero) | `GET /finanzas/panel` (`finanzas.panel`) | Cuentas, movimientos, proyectos, clientes, catálogos y reportes (Estado de Resultados, IVA y comparativo mensual). |

La ruta vive dentro del grupo `auth:sanctum` + `verified`, por lo que requiere sesión
iniciada.

**Módulo retirado: “Cobros e IVA”**

La pantalla anterior (`GET /finanzas`, `finanzas.index`, con su React embebido, su
controlador `FinanceController`, sus modelos `FinanceEntry`/`FinanceExpense`/
`FinanceInvoice`/`FinancePayment`/`FinanceService` y el endpoint `/finanzas/quick`)
se eliminó porque duplicaba la captura de ingresos, egresos y facturación que ya
resuelve el panel. Consecuencias:

- La migración `2026_05_09_000000_drop_finance_cobros_module_tables` elimina las
  tablas `finance_payments`, `finance_entries`, `finance_invoices`,
  `finance_services` y `finance_expenses`. Su `down()` las vuelve a crear vacías,
  así que `php artisan migrate:rollback --step=1` restaura el esquema.
- Antes de eliminarlas se guardó una copia de las filas que había en local en
  `database/backups/finance_cobros_iva_<fecha>.json` (los datos originales siguen
  además en el dump `dtwcommx_ingenieriazafiro.sql`).
- Si alguna automatización externa (por ejemplo el flujo de WhatsApp) apuntaba a
  `/finanzas/quick`, debe reemplazarse por la captura dentro del panel.

**Adaptar una base existente sin perder datos**

`database/sql/2026_12_08_adaptacion_panel_financiero.sql` convierte una base de la
versión anterior (por ejemplo el dump `dtwcommx_ingenieriazafiro.sql`) al esquema
nuevo **sin borrar información**: crea las tablas `finance_panel_*`, siembra los
catálogos base, migra servicios → categorías, facturas → ingresos, gastos →
egresos y trámites → clientes + ingresos, deja la cabecera del panel lista y
registra en `migrations` las 13 migraciones que faltaban. Las tablas `finance_*`
del módulo retirado se conservan como respaldo (el bloque para eliminarlas está
comentado al final del archivo). Se ejecuta desde phpMyAdmin → *Importar* y es
idempotente.

**Persistencia del Panel financiero (tablas normalizadas)**

Los datos del panel viven en tablas propias con llaves foráneas reales. Cada tabla
conserva la columna `panel_id`, que es el id que usa el motor del panel en el
navegador (`mov_1a2b…`): el frontend no cambia y las filas se pueden consultar o
editar por SQL.

| Tabla | Contenido |
| --- | --- |
| `finance_panel_clients` | Clientes (RFC, contacto, teléfono, notas). |
| `finance_panel_accounts` | Bancos, caja, efectivo y tarjetas: saldo inicial, límite de crédito, ámbito empresa/personal y cuenta principal. |
| `finance_panel_categories` | Catálogo de categorías con `type` = `ingreso` / `egreso` y ámbito. |
| `finance_panel_projects` | Proyectos con presupuesto aceptado, anticipo inicial, fechas y estado. |
| `finance_panel_recurring_expenses` | Gastos recurrentes (plantilla del egreso mensual). |
| `finance_panel_transactions` | Ingresos, egresos y transferencias; `transfer_group_id` une los traspasos empresa ⇄ personal. |
| `finance_panel_states` | Cabecera del módulo: `meta` (empresa, moneda, fechas), `payload` (respaldo íntegro del último documento) y `updated_by`. |

- `App\Services\FinancePanelRepository` traduce documento ⇄ tablas: `document()`
  reconstruye el documento desde la base y `store()` hace *upsert* por `panel_id` y
  elimina lo que ya no viene, todo dentro de una transacción.
- `GET /finanzas/panel/state` devuelve el documento y los conteos por tabla;
  `PUT /finanzas/panel/state` lo sincroniza. La vista entrega el estado ya cargado
  desde Laravel, así que el panel **no usa localStorage**: todo se persiste en MySQL.
- Si la base tiene un documento de la versión anterior (JSON en
  `finance_panel_states.payload`) y las tablas están vacías, se importa
  automáticamente la primera vez que se abre el módulo.
- El guardado es automático (~400 ms después de cada edición) y el pie del menú
  lateral muestra el estado (`Guardando…` / `Guardado en el servidor`).
- "Datos y respaldo → Cargar demostración" siembra el escenario de ejemplo y
  "Eliminar todos los datos" deja el documento vacío con los catálogos base.
- Migraciones: `php artisan migrate`. Pruebas: `php artisan test --filter=FinancePanelTest`.


Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains over 2000 video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the Laravel [Patreon page](https://patreon.com/taylorotwell).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Cubet Techno Labs](https://cubettech.com)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[Many](https://www.many.co.uk)**
- **[Webdock, Fast VPS Hosting](https://www.webdock.io/en)**
- **[DevSquad](https://devsquad.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[OP.GG](https://op.gg)**
- **[WebReinvent](https://webreinvent.com/?utm_source=laravel&utm_medium=github&utm_campaign=patreon-sponsors)**
- **[Lendio](https://lendio.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
