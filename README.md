# Examen Final - Arquitectura de Software: mejora del sistema de inventarios (Market Campo Verde)

Laravel 12 + Firebird 3 (`xgrz/firebird-support`). Equipo: Salazar Ramos Jhordy Antonio, Alvarado Ichpas Benny Joshua,
Yanac Osorio Melor Smith, Herrera Isidro Franco Andre. Docente: Solís Bonifacio, Hubel.

## Puesta en marcha
1. `composer install`
2. Copiar `.env.example` a `.env` y poner la ruta de la base y la clave de Firebird (el `.env` NO se sube).
3. `php artisan key:generate`
4. `php artisan serve`

## Requisitos del caso
Login con usuarios del legacy (FBUSERSV4), roles ADMIN/ALMACEN, salidas y entradas, traslados entre almacenes,
buscador con `;`, y registros compatibles con el sistema legacy.

## Supuestos (el docente no pudo responder consultas)
- Rol = `FBUSERSV4.CATEGORIA`. `ADMIN`: todo. `ALMACEN`: solo ajuste de stock, traslados y almacenes. Otras categorías (p. ej. `VENDEDOR`): sin acceso.
- Salidas y entradas: solo ADMIN. Turno «Mañana» = `TURNO 0`.
- Entradas: inversa de la salida con contrapartida `5932` (configurable en `config/inventario.php`).
- Existe un solo almacén (`20801 Market Campo Verde`): el traslado se hace entre productos del mismo almacén, como en `traslados.xlsx`.
- El ajuste de stock existente no se modifica.

## Ramas
`main` (integración), `bd`, `frontend`, `backend`, `pruebas`.
