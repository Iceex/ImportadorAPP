# contact importer

Prueba técnica para **Software Engineer — Laravel Backend Focus**.

La aplicación permite que usuarios autenticados carguen archivos CSV de contactos, procesarlos de forma asíncrona, validar registros, detectar duplicados, registrar errores y consultar el resultado mediante una interfaz Vue.js.

## stack

- PHP 8.4
- Laravel 12.67
- MySQL 8.4
- Redis 7
- Vue 3
- Vite
- PHPUnit 11
- Docker Compose

## funcionalidades

- Registro e inicio de sesión.
- Creación de importaciones mediante API.
- Asociación de cada importación con su usuario.
- Procesamiento asíncrono mediante Laravel Queue + Redis.
- Lectura del CSV mediante streaming y procesamiento por chunks de 500 registros.
- Validación de nombre, apellido y email.
- Detección de duplicados por email.
- Registro persistente de registros fallidos.
- Reintento de registros fallidos sin volver a procesar los registros exitosos.
- Reanudación segura del procesamiento mediante un cursor de archivo persistido.
- Estadísticas de cada importación.
- Consulta paginada de contactos.
- Búsqueda por email, nombre, apellido y país.
- Índices para las columnas utilizadas en búsquedas y relaciones.
- Autorización por ownership: un usuario solamente puede operar sobre sus propias importaciones.

## decisiones principales

La petición HTTP únicamente almacena el archivo, crea la importación y despacha un Job. El procesamiento del CSV ocurre en segundo plano.

El Job utiliza streaming para evitar cargar el archivo completo en memoria. Cada chunk se procesa dentro de una transacción y el cursor del archivo se persiste junto con los resultados. De esta forma, si un worker falla después de un chunk confirmado, el siguiente intento puede continuar desde el último punto confirmado.

La restricción única sobre `clientes.email`, combinada con `insertOrIgnore`, protege frente a condiciones de concurrencia entre procesos que intenten insertar el mismo contacto.

Los registros que fallan por validación se almacenan en `import_failed_rows`

## escala

La solución está orientada al escenario inicial de aproximadamente 100.000 contactos por importación. Para 5.000.000 de registros y múltiples importaciones simultáneas habría que revisar especialmente:

- capacidad y cantidad de workers;
- throughput de Redis y la cola;
- conexiones y escritura de MySQL;
- tamaño de los índices;
- estrategia de almacenamiento temporal del CSV;
- particionado o archivado de datos;
- backpressure y límites de importaciones concurrentes;
- observabilidad y métricas.

Una mejora considerada es establecer un **máximo de importaciones simultáneas por usuario**, evitando que un único usuario pueda consumir una cantidad desproporcionada de workers o recursos de base de datos.

## tests

Los tests se concentran en comportamientos críticos:

- creación asíncrona de una importación;
- autorización y ownership;
- procesamiento de registros válidos, inválidos y duplicados;
- persistencia de registros fallidos;
- reintento de registros fallidos;
- búsqueda de contactos.

El objetivo no es acumular tests, sino cubrir comportamientos cuyo fallo afectaría directamente la integridad o seguridad del sistema.

## instalación

La instalación completa está documentada en [`INSTALLATION.md`](INSTALLATION.md).

Las decisiones técnicas, limitaciones y evolución propuesta están documentadas en [`DECISIONS.md`](DECISIONS.md).
