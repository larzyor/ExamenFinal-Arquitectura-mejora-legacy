# Arquitectura (borrador inicial; la Etapa 0 con el agente lo completa)

Sistema: Market Campo Verde. Mejora del sistema de inventarios web y funciones del sistema legacy.

## Decisión
**MVC por capas sobre Laravel 12**, optimizado para hosting barato:

- Controladores delgados (HTTP) -> Servicios (reglas de negocio y armado de líneas de REGISTRO) -> Modelos/consultas Firebird.
- Rendimiento: `php artisan config:cache route:cache view:cache`, OPcache activo, `composer install --no-dev --optimize-autoloader`,
  `SESSION_DRIVER=file`, sin colas ni caché en base de datos, consultas directas (query builder) en lugar de relaciones Eloquent en listados.
- Frontend: vistas Blade responsivas (celular/tablet) con JS ligero; sin SPA.

## Alternativas descartadas
- Microservicios: costo operativo y de red inviable en hosting barato; la base es única (Firebird legacy).
- MVP/SPA: más JavaScript y más peticiones; no aporta con un solo cliente.
- PHP puro: sin sesión, validación ni pruebas integradas; más riesgo en tiempo corto.

## Restricciones del legacy que mandan sobre el diseño
- Solo `INSERT` en REGISTRO; los triggers recalculan stock y monto. Correcciones = movimiento compensatorio.
- Una operación = líneas cuya suma de MONTO es 0 agrupadas por DUAL.
- Cada operación va en una transacción (stock con `WITH LOCK`); decimales NUMERIC(16,6) como texto con bcmath.
- Login con `FBUSERSV4` y el cifrado propio del legacy (`App\Support\LegacyCipher`).
