# instalación

Esta guía está pensada para ejecutar el proyecto desde una computadora Windows sin instalar PHP, Composer, Node.js, MySQL ni Redis directamente en el sistema.

## requisitos

Instalar únicamente:

- Docker Desktop para Windows.

## Abrir terminal en la ubicacion

Colocar la ruta especifica o abrir terminal desde la carpeta raiz
`Ejemplo`

```bash
cd C:\Users\[name]\Desktop\ImportadorAPP
```

## levantar el entorno

Ejecutar:

```bash
docker compose up -d --build
```

La primera ejecución puede tardar porque Docker descarga las imágenes, instala las dependencias PHP/Node y compila los assets de Vue.

El contenedor de Laravel ejecuta automáticamente:

- generación de `APP_KEY` si todavía no existe;
- migraciones;
- configuración básica de Laravel.

La aplicación queda disponible en:

`http://localhost:8000`

Registrarse desde la interfaz y comenzar a crear importaciones.

## servicios

| Servicio | Función |
|---|---|
| `app` | Laravel + API + frontend compilado |
| `worker` | Procesamiento asíncrono de importaciones |
| `mysql` | Persistencia de datos |
| `redis` | Cola, cache y sesiones |

No es necesario iniciar manualmente el worker: Docker Compose lo ejecuta como un servicio independiente.

## Uso y pruebas de importacion

Registrar un nuevo usuario `http://localhost:8000/register`

Usar lo archivos CSV adjuntados en la raiz `clientes - success.csv` para una importacion sin fallidos
`clientes - Fallidos-Duplicados.csv` Para duplicados y fallidos


## variables de entorno

Las variables utilizadas por Docker están definidas en `docker-compose.yml`.

La configuración base también está disponible en `.env.example`.

No se deben subir credenciales reales, secretos ni archivos `.env` al repositorio.

## ejecutar tests

Con los contenedores levantados:

```bash
docker compose exec app php artisan test
```

También se puede ejecutar con una ejecución temporal:

```bash
docker compose run --rm app php artisan test
```

## observar el worker

Para comprobar el procesamiento asíncrono:

```bash
docker compose logs -f worker
```

## detener el entorno

```bash
docker compose down
```

Los datos de MySQL y Redis se conservan porque están almacenados en volúmenes Docker.

Para detener y eliminar también esos datos:

```bash
docker compose down -v
```

Esto elimina la base de datos y permite comenzar nuevamente desde cero.

## reiniciar

```bash
docker compose restart
```

Si se modificó el Dockerfile, `composer.json`, `package.json` o alguna configuración incluida durante el build:

```bash
docker compose up -d --build --force-recreate
```

## estructura relevante

```text
app/
├── Http/Controllers/ImportController.php
├── Jobs/ProcessImport.php
├── Jobs/RetryFailedImport.php
├── Models/Import.php
├── Models/ImportFailedRow.php
└── Policies/ImportPolicy.php

database/
└── migrations/

resources/js/
└── components/ImportClientes.vue

tests/
└── Feature/ImportTest.php

docker/
└── entrypoint.sh
```

## versión de Laravel

El proyecto utiliza **Laravel 12.67** y PHP **8.4** como versión mínima del entorno Docker.
