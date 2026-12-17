# Base de datos — Examen Final de Arquitectura de Software

**Rama:** `bd`  
**Responsable:** Bennt  
**Fuentes:** enunciado del examen, `cifrado.pas`, capturas del sistema legacy,
`salidas.xlsx`, `traslados.xlsx` y la base `store.fdb`.

Este directorio contiene las reglas de datos y los registros esperados que
necesitan backend, frontend y pruebas. La documentación no reemplaza a los
archivos originales del docente: los resume y los convierte en contratos
verificables.

## Documentos

| Archivo | Contenido |
|---|---|
| [reglas-base-datos.md](reglas-base-datos.md) | Autenticación legacy, roles, almacenes, búsqueda, plantillas de `REGISTRO`, generadores y validaciones. |
| [registros-esperados.md](registros-esperados.md) | Lectura campo por campo de los dos Excel oficiales (salida y traslado) y la plantilla de entradas acordada por el equipo. |
| [fixtures/salida-merma.json](fixtures/salida-merma.json) | Registro esperado de la salida oficial, con las 43 columnas de `REGISTRO`. |
| [fixtures/traslado-ajinomen.json](fixtures/traslado-ajinomen.json) | Registro esperado del traslado oficial, con sus tres líneas. |
| [fixtures/entrada-energia.json](fixtures/entrada-energia.json) | Entrada con documento (`COMPRA`, Nº 77), contrato alineado con la pantalla Entradas y `DocumentoMovimiento`. |
| [fixtures/usuario-almacen-prueba.json](fixtures/usuario-almacen-prueba.json) | Usuario `ALMACEN` de prueba para la copia local. |
| [sql/verificaciones.sql](sql/verificaciones.sql) | Consultas de aceptación e invariantes de datos. |
| [sql/crear-usuario-almacen-prueba.sql](sql/crear-usuario-almacen-prueba.sql) | Inserción del usuario `ALMACEN` de prueba (solo copia). |
| [referencia/](referencia/) | Copias de los Excel oficiales, `cifrado.pas` y las capturas legacy para tener la fuente junto al contrato. |

## Decisiones cerradas con el equipo

1. **Las credenciales se validan contra `FBUSERSV4`**, usando `NICK` y `CLAVE`
   con el algoritmo de `cifrado.pas`. No se usa bcrypt para las cuentas legacy.
2. **El rol web sale de `FBUSERSV4.CATEGORIA`**, no de la tabla `users` de
   Laravel. La categoría no se modifica para adaptarla al sistema nuevo.
3. **Decisión de roles (vigente en el backend integrado):** `ADMIN` → acceso
   total; `ALMACEN` → solo ajuste de stock, traslados y almacenes; cualquier
   otra categoría (`VENDEDOR`, etc.) → sin acceso. `/almacen/nuevo`,
   `/salidas`, `/entradas`, `/movimientos/productos`, `/cuentas`, `/registros`,
   `/` y `/estado` son solo de `ADMIN`. `/ajuste-stock`, `/traslados`,
   `/almacenes` y `/productos/buscar` son de `ADMIN` y `ALMACEN`. No se cambia
   la categoría de los vendedores. El mapeo está en los grupos de rutas con
   middleware `rol`.
4. **No se convierten los vendedores en almacén**: sería una escalada de
   privilegios. Para las pruebas se crea un usuario nuevo con
   `CATEGORIA = 'ALMACEN'` en la copia local, con clave cifrada por
   `cifrado.pas`. En producción lo crea el administrador desde el legacy.
5. **Los almacenes son las cuentas hijas de `CUENTAS.LINK = '208'`.** Hoy solo
   existe `20801`; no se inventa una segunda. El traslado es genérico entre dos
   cuentas de producto y el almacén se usa como filtro del buscador.
6. **No se crean tablas nuevas de inventario ni se cambia el esquema de
   `FBUSERSV4`, `CUENTAS` o `REGISTRO`.** La base legacy sigue siendo la fuente
   de verdad.
7. **Compatibilidad de `DUAL`:** se replica lo observado en los Excel oficiales
   (salida/entrada consumen el `DUAL` antes de las líneas; traslado usa como
   `DUAL` el primer `NOREG`). El detalle está en
   [reglas-base-datos.md](reglas-base-datos.md#43-dual-y-generador).

## Decisiones adoptadas para cerrar los puntos abiertos

El docente no respondió las consultas. Como equipo asumimos estas decisiones,
las dejamos documentadas y las hacemos verificables en los fixtures. Si el
docente las observa después, se cambian en la plantilla/configuración, no se
reescribe la lógica.

- **Entradas:** la pantalla `Entradas` exige Nº de documento y usa el
  encabezado `Entradas {texto} Doc Nº{documento};` (por ejemplo,
  `Entradas COMPRA Doc Nº77;`). Contrapartida `5932`, dos líneas, signos
  invertidos respecto de la salida, `DUAL` pre-generado y `RESPONSABLE` /
  `NUMOP` = `''`. La plantilla exacta y un fixture están en
  [registros-esperados.md](registros-esperados.md#entrada-con-documento-decisión-del-equipo)
  y [fixtures/entrada-energia.json](fixtures/entrada-energia.json).
- **Diferencia de traslado:** cuando los costos difieren, la línea 3 lleva
  `ULINK = destino`, `CANTIDAD = NULL` y
  `MONTO = -(MONTO₁ + MONTO₂) = q × (PC_origen − PC_destino)`. Con costos
  iguales da `0`, como el Excel oficial. La fórmula y un ejemplo están en
  [reglas-base-datos.md](reglas-base-datos.md#46-traslado-oficial).
- **Rol `ALMACEN`:** queda limitado a `/ajuste-stock`, `/traslados`,
  `/almacenes` y `/productos/buscar`. **No** puede abrir `/almacen`, `/salidas`
  ni `/entradas`: esas rutas son solo de `ADMIN`. Es lo que ya validan las
  pruebas de roles del backend integrado. `VENDEDOR` no ingresa.

## Cómo usar los fixtures

- Los JSON contienen todas las columnas de `REGISTRO` (incluidas las calculadas)
  tal como aparecen en los Excel oficiales o, para entrada, en la plantilla
  acordada por el equipo. Para un `INSERT` no se envían `FECHADETALLE` ni
  `UNIDADPRODUCTO`: las calcula Firebird.
- `generador_antes` es el valor de `GEN_ID(GENNROREG, 0)` antes de la operación.
  Sirve para verificar la secuencia exacta de `DUAL` y `NOREG`.
- Los importes y cantidades son valores de ejemplo del docente o del caso de
  entrada acordado; las pruebas pueden comparar estructura y signos sin fijar
  los números absolutos de `NOREG`, salvo que reinicien el generador en la copia.
- [entrada-energia.json](fixtures/entrada-energia.json) está marcado
  `estado: decision_equipo`: no es un Excel oficial, pero es el contrato que
  debe cumplir la implementación de entradas.

### QA de los fixtures

En la copia segura se insertaron los 3 fixtures (7 líneas) dentro de una
transacción, usando cadenas decimales de 6 posiciones para los campos
`NUMERIC`. Se compararon **301 campos**, incluidas las columnas calculadas
`FECHADETALLE` y `UNIDADPRODUCTO`: todos coincidieron. Los triggers
`RECALCULO_R_INSERTAR` actualizaron `CUENTAS` y el rollback dejó la copia sin
filas nuevas ni cambios de saldo.

Nota: en la copia actual, `CUENTAS.CANTIDAD/MONTO` de las contrapartidas
históricas `593109` y `5932` está desfasado respecto de `SUM(REGISTRO)`; al
insertar, el trigger lo recalcula. Por eso la prueba de los fixtures se hizo
contra `SUM(REGISTRO)` y no contra el saldo previo de esas cuentas. Las cuentas
de producto (`20801…`) sí coinciden con su suma histórica.

## Regla de oro

Toda prueba que escriba en `REGISTRO` se ejecuta sobre una copia `*PRUEBAS*` de
`store.fdb` y dentro de una transacción que se revierte. La base real no se usa
para escribir durante el desarrollo.

## Estado de la implementación tras integrar `origin/backend`

Esta rama ya incluye el backend completo de Jhordy: login legacy con
`FBUSERSV4` y `LegacyCipher`, roles por `CATEGORIA`, `DocumentoMovimiento`,
salidas con documento (`Merma`, `593109`), entradas con documento (`Entradas`,
`5932`), buscador por `;` con filtro por almacén (`CatalogoAlmacenes`),
traslados de tres líneas (`LineasTraslado` + `RegistrarMovimiento::trasladar`)
y la pantalla de almacenes.

Criterios que aplica el backend actual y quedan documentados:

- las tres líneas del traslado usan `PC` y `PU` del **producto de origen**; el
  `PC` del destino no se usa. Por eso `MONTO3 = 0.000000` siempre y la suma de
  `MONTO` es cero;
- el buscador admite hasta 8 términos separados por `;` (AND entre todos, sin
  distinguir mayúsculas ni tildes), busca en `DETALLE`, `CODIGOS`, `PRODUCTO` y
  `LINK`, acepta `almacen` opcional y devuelve hasta 50 productos;
- `/ajuste-stock`, `/traslados`, `/almacenes` y `/productos/buscar` son
  `ADMIN` + `ALMACEN`; `/salidas`, `/entradas`, `/almacen` y
  `/movimientos/productos` son solo `ADMIN`.

Pendiente para el cierre (no es de BD):

- ejecutar la suite de integración contra `STORE_PRUEBAS.FDB` para salidas,
  entradas y traslados y validar que el stock de `CUENTAS` coincida con el
  contado;
- confirmar con el docente la regla de costos del traslado (hoy todo al costo
  de origen, con línea 3 en cero).
