-- SOLO PARA LA COPIA LOCAL DE PRUEBAS. NO EJECUTAR EN database/firebird/store.fdb.
-- Usuario de prueba con rol ALMACEN. La clave plana NO se versiona: define
-- una en tu copia local y cífrala con App\Support\LegacyCipher::encrypt().
-- El valor CLAVE de abajo es un ejemplo cifrado; reemplázalo por el de tu
-- clave local (o ejecuta el UPDATE con tu clave cifrada).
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
