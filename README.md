# Helpdesk

Aplicacion web Helpdesk desarrollada en PHP nativo con arquitectura MVC propia, PostgreSQL y frontend con HTML, CSS y JavaScript vanilla.

## Tecnologias

- PHP 8.x compatible con codigo estilo PHP 7.
- PostgreSQL 14.x.
- Apache con `mod_rewrite` o servidor embebido de PHP para desarrollo.
- PDO `pgsql` y extension `pgsql`.
- cURL para integraciones HTTP externas.
- ZipArchive para exportacion XLSX.

## Estructura

- `public/`: punto de entrada, router web y assets publicos.
- `app/Controllers/`: controladores por modulo.
- `app/Repositories/`: acceso a datos.
- `app/Services/`: logica de aplicacion.
- `app/Views/`: vistas PHP.
- `app/Middleware/`: autenticacion y roles.
- `app/Support/`: utilidades, storage y exportadores.
- `config/`: conexion y rutas.
- `storage/`: archivos generados en runtime, no versionados.

## Configuracion

Copiar `.env.example` como referencia y configurar estas variables en el entorno del servidor:

- `PGHOST`, `PGPORT`, `PGDATABASE`, `PGUSER`, `PGPASSWORD`
- `APP_TZ`
- `STORAGE_DRIVER`
- `SWITCH_API_URL`, `SWITCH_API_TOKEN`, `SWITCH_REMOTE_USER` si se usa el modulo Switch.

## Ejecucion Local

```bash
php -S 127.0.0.1:8000 -t public public/router.php
```

Luego abrir:

```text
http://127.0.0.1:8000
```

