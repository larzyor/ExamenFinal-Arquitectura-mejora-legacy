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

## Decisiones adoptadas (el docente no pudo responder consultas)
- Rol = `FBUSERSV4.CATEGORIA`. `ADMIN`: todo. `ALMACEN`: solo ajuste de stock, traslados y almacenes; no puede abrir `/almacen`, `/salidas` ni `/entradas`. Otras categorías (p. ej. `VENDEDOR`): sin acceso.
- Turno «Mañana» = `TURNO 0`. El ajuste de stock existente no se modifica.
- Salidas y entradas: solo `ADMIN`, con Nº de documento (`Merma ... Doc Nº...`, `Entradas ... Doc Nº...`). Contrapartidas: `593109` y `5932` (configurables en `config/inventario.php`), dos líneas y `DUAL` pre-generado. Contrato en `docs/bd/fixtures/entrada-energia.json`.
- Traslado: tres líneas, `TIPO_SESION = 30`, `DUAL` = primer `NOREG`. Si `PC_origen != PC_destino`, la línea 3 lleva `MONTO = q × (PC_origen − PC_destino)` —equivalente a `-(MONTO1 + MONTO2)`—, `CANTIDAD = NULL` y `ULINK = destino`.
- Existe un solo almacén (`20801 Market Campo Verde`): el traslado se hace entre productos del mismo almacén, como en `traslados.xlsx`.
- Buscador: términos separados por `;` unidos por AND (todos deben aparecer), dentro del almacén seleccionado.

## Ramas
`main` (integración), `bd`, `frontend`, `backend`, `pruebas`.
