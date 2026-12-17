-- Consultas de apoyo para la base de pruebas. Todas son de lectura; las de
-- escritura se hacen en la copia *PRUEBAS* dentro de una transaccion.

-- 1. Almacenes disponibles (hijos directos de la cuenta 208).
SELECT c.NOREG, TRIM(c.LINK) AS LINK, TRIM(c.DETALLE) AS DETALLE
FROM CUENTAS c
WHERE TRIM(c.ULINK) = '208'
ORDER BY c.LINK;

-- 2. Productos del almacen 20801. Se debe repetir la condicion de cada termino
--    de la busqueda (AND entre terminos; cada termino en DETALLE o PRODUCTO).
SELECT FIRST 50 c.NOREG, TRIM(c.LINK) AS LINK, TRIM(c.PRODUCTO) AS PRODUCTO,
       TRIM(c.DETALLE) AS DETALLE, TRIM(c.UNIDAD) AS UNIDAD, c.CANTIDAD
FROM CUENTAS c
WHERE TRIM(c.ULINK) = '20801'
  AND c.ESPRODUCTO = 1
  AND (c.DETALLE CONTAINING 'ajinomen' OR c.PRODUCTO CONTAINING 'ajinomen')
  AND (c.DETALLE CONTAINING 'Gallina' OR c.PRODUCTO CONTAINING 'Gallina')
ORDER BY c.DETALLE;

-- 3. Grupos de REGISTRO de las operaciones de ejemplo: lineas, suma de
--    cantidades y montos. Salida/entrada: 2 lineas, sumas 0. Traslado:
--    3 lineas; la linea de diferencia tiene CANTIDAD NULL y no afecta la
--    suma de cantidades. Los DUAL de ejemplo son 642952 (salida),
--    642955 (traslado) y 642958 (entrada, decision del equipo).
SELECT DUAL, COUNT(*) AS LINEAS,
       SUM(CANTIDAD) AS SUMA_CANTIDAD,
       SUM(MONTO) AS SUMA_MONTO,
       COUNT(CASE WHEN CANTIDAD IS NULL THEN 1 END) AS LINEAS_SIN_CANTIDAD
FROM REGISTRO
WHERE DUAL IN (642952, 642955, 642958)
GROUP BY DUAL
ORDER BY DUAL;

-- 4. Detectar grupos de una operacion (2 o 3 lineas) que no sumen cero.
--    Ajustar el filtro de fecha/rango a la prueba concreta.
SELECT DUAL, COUNT(*) AS LINEAS,
       SUM(COALESCE(CANTIDAD, 0)) AS SUMA_CANTIDAD,
       SUM(COALESCE(MONTO, 0)) AS SUMA_MONTO
FROM REGISTRO
WHERE FECHA = DATE '2026-12-16'
  AND TIPO_SESION IN (3, 30)
GROUP BY DUAL
HAVING SUM(COALESCE(MONTO, 0)) <> 0
    OR SUM(COALESCE(CANTIDAD, 0)) <> 0;

-- 5. Verificar los ultimos grupos generados (reemplazar por los valores reales
--    de la prueba; sirve para copiar las filas a un fixture).
SELECT r.NOREG, r.DUAL, TRIM(r.ULINK) AS ULINK, TRIM(r.DETALLE) AS DETALLE,
       r.CANTIDAD, r.MONTO, r.PC, r.PV, r.TIPO_SESION, r.TURNO,
       r.FECHA, TRIM(r.NICK) AS NICK, TRIM(r.CODIGO_VENDEDOR) AS CODIGO_VENDEDOR
FROM REGISTRO r
ORDER BY r.NOREG DESC
ROWS 10;

-- 6. Verificar el stock de las cuentas de ejemplo. Valores iniciales en la
--    copia actual: 2080100000005 = 0; 2080100000053 = 7; 2080100000054 = 29.
SELECT TRIM(LINK) AS LINK, TRIM(DETALLE) AS DETALLE, CANTIDAD, PC, PV, MONTO
FROM CUENTAS
WHERE TRIM(LINK) IN ('2080100000005', '2080100000053', '2080100000054')
ORDER BY LINK;

-- 7. Verificar que solo el usuario de prueba de la copia tenga CATEGORIA
--    ALMACEN (los VENDEDOR originales no deben haber cambiado).
SELECT TRIM(CATEGORIA) AS CATEGORIA, COUNT(*) AS USUARIOS
FROM FBUSERSV4
GROUP BY 1
ORDER BY 1;

SELECT TRIM(NICK) AS NICK, TRIM(CATEGORIA) AS CATEGORIA
FROM FBUSERSV4
WHERE TRIM(CATEGORIA) IN ('ALMACEN', 'VENDEDOR')
ORDER BY CATEGORIA, NICK;
