# decisiones técnicas

## objetivo

Prioricé una solución sencilla que resuelva correctamente el flujo principal del desafío para unas 100.000 filas, manteniendo margen para explicar cómo evolucionaría ante una escala mayor.

## procesamiento asíncrono

La petición HTTP no procesa los contactos. Guarda el CSV, crea la importación y despacha `ProcessImport` a Redis.

Esto evita mantener abierta la petición mientras se procesan miles de registros.

El worker lee el archivo mediante streaming y procesa chunks de 500 filas. No se carga el CSV completo en memoria.

## idempotencia y recuperación

Cada chunk se procesa dentro de una transacción. El cursor de lectura del archivo se persiste junto con los resultados.

Si el worker falla antes de confirmar una transacción, ese chunk se vuelve a ejecutar. Si falla después de confirmar, el cursor permite continuar desde el último punto confirmado.

Además, los contactos almacenan `import_id` y `source_row`, permitiendo distinguir un registro ya procesado de un duplicado real.

La restricción única de `clientes.email` y `insertOrIgnore` añade una protección a nivel de base de datos frente a carreras de concurrencia.

## errores y reintentos

Los errores de validación se almacenan en `import_failed_rows` con la fila y el motivo del error.

Los fallos de infraestructura del Job son gestionados mediante los reintentos de Laravel Queue.

También existe un endpoint para volver a enviar los registros fallidos sin volver a procesar los contactos que ya fueron almacenados correctamente.

## ownership

Cada importación pertenece a un usuario mediante `user_id`.

La autorización se centraliza mediante `ImportPolicy`. El usuario debe ser propietario de la importación para consultar su estado, sus contactos o solicitar un reintento.

Esto evita depender únicamente de ocultar datos en el frontend.

## índices y consultas

`clientes.email` tiene un índice único porque es la clave utilizada para detectar duplicados.

También existen índices sobre nombre, apellido, país y relaciones con la importación.

La consulta de contactos utiliza paginación y búsquedas por prefijo para evitar intentar cargar miles o millones de registros en una sola respuesta.

Para una escala mucho mayor habría que revisar la estrategia de búsqueda y probablemente separar las necesidades de lectura de las de escritura.

## decisiones de alcance

No intenté implementar una arquitectura distribuida completa para 5 millones de registros porque el desafío indica explícitamente que esa escala debe ser analizada, no necesariamente implementada.

Tampoco agregué un sistema complejo de microservicios. Para el alcance actual, Laravel + MySQL + Redis + workers independientes resuelve el problema con menor complejidad operacional.

Una mejora futura sería limitar el número de importaciones simultáneas por usuario. Esto funcionaría como mecanismo de backpressure y evitaría que un único usuario consuma demasiados workers o recursos de base de datos.

## de 100.000 a 5.000.000

Los principales posibles cuellos de botella serían:

- escritura masiva en MySQL;
- índices y tamaño de la tabla de contactos;
- conexiones simultáneas a la base de datos;
- cantidad de workers;
- capacidad de Redis;
- almacenamiento y lectura de los CSV;
- consultas de búsqueda;
- registros fallidos acumulados.

A esa escala evaluaría colas con múltiples workers y límites de concurrencia, procesamiento por lotes más grandes, almacenamiento de archivos dedicado, particionado/archivado cuando corresponda, read replicas para consultas y una estrategia específica para búsquedas de alto volumen.

## concurrencia y backpressure

La base de datos es la última barrera de consistencia mediante la restricción única de email.

Redis permite desacoplar la velocidad de ingreso de importaciones de la capacidad instantánea de procesamiento.

Como mejora, limitaría las importaciones simultáneas por usuario y establecería límites globales de workers para controlar la presión sobre MySQL.

## observabilidad

En producción observaría como mínimo:

- cantidad de importaciones activas;
- tiempo total y tiempo promedio por importación;
- throughput de contactos por segundo;
- tamaño y antigüedad de la cola;
- cantidad de reintentos y jobs fallidos;
- tasa de registros inválidos y duplicados;
- latencia y utilización de MySQL;
- conexiones disponibles y saturadas;
- memoria de workers;
- errores de almacenamiento y Redis.

## testing

Los tests automatizados cubren los comportamientos que considero críticos:

- una importación debe ser asíncrona;
- un usuario no puede acceder a la importación de otro usuario;
- validaciones, duplicados y registros válidos deben producir estadísticas coherentes;
- los registros fallidos deben quedar persistidos;
- el retry debe operar únicamente sobre los registros pendientes;
- la búsqueda debe devolver resultados paginados.

No se testea cada método trivialmente. La prioridad está puesta en integridad de datos, seguridad, asincronía y recuperación.

## utilización de inteligencia artificial

Se utilizó inteligencia artificial como herramienta de apoyo durante el desafío para:

- proponer y revisar casos de testing;
- identificar posibles optimizaciones;
- revisar decisiones técnicas y sus posibles implicaciones;
- ayudar en la documentación del proyecto.

Las sugerencias fueron revisadas antes de incorporarlas. No se tomó una solución generada automáticamente como decisión definitiva.

Por ejemplo, se evaluó separar el procesamiento en una gran cantidad de Jobs creados directamente desde la petición HTTP. Se descartó porque para 100.000 registros podría generar decenas de miles de Jobs antes de comenzar el procesamiento y aumentar innecesariamente el trabajo de la petición HTTP. Se priorizó un Job que hace streaming y controla internamente los chunks.

La responsabilidad sobre el código y las decisiones finales corresponde al desarrollador.
