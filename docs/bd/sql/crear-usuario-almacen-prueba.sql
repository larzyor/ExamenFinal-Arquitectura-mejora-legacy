-- SOLO PARA LA COPIA LOCAL DE PRUEBAS. NO EJECUTAR EN database/firebird/store.fdb.
-- Usuario de prueba con rol ALMACEN. Su clave plana es Almacen2026$ y fue
-- cifrada con encriptasimple2 de cifrado.pas.
-- NICK es la clave primaria de FBUSERSV4; MATCHING (NICK) hace la operacion
-- idempotente en Firebird 3.

UPDATE OR INSERT INTO FBUSERSV4 (NICK, CATEGORIA, CLAVE, NOMBRE, PERMISOS)
VALUES ('ALMACEN.PRUEBA', 'ALMACEN', '?h76:L;yMy=$', 'ALMACEN DE PRUEBA', 'ACDIM')
MATCHING (NICK);

COMMIT;

-- Verificacion (sin mostrar la clave cifrada en reportes):
-- SELECT TRIM(NICK) AS NICK, TRIM(CATEGORIA) AS CATEGORIA, CHAR_LENGTH(TRIM(CLAVE)) AS LARGO_CLAVE
-- FROM FBUSERSV4
-- WHERE TRIM(NICK) = 'ALMACEN.PRUEBA';
