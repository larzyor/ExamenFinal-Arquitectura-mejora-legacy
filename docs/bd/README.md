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
| [fixtures/entrada-energia.json](fixtures/entrada-energia.json) | Entrada de prueba: plantilla del equipo basada en el formato legacy de «Entradas». |
| [fixtures/usuario-almacen-prueba.json](fixtures/usuario-almacen-prueba.json) | Usuario `ALMACEN` de prueba para la copia local. |
| [sql/verificaciones.sql](sql/verificaciones.sql) | Consultas de aceptación e invariantes de datos. |
| [sql/crear-usuario-almacen-prueba.sql](sql/crear-usuario-almacen-prueba.sql) | Inserción del usuario `ALMACEN` de prueba (solo copia). |
| [referencia/](referencia/) | Copias de los Excel oficiales, `cifrado.pas` y las capturas legacy para tener la fuente junto al contrato. |

## Decisiones cerradas con el equipo

1. **Las credenciales se validan contra `FBUSERSV4`**, usando `NICK` y `CLAVE`
   con el algoritmo de `cifrado.pas`. No se usa bcrypt para las cuentas legacy.
2. **El rol web sale de `FBUSERSV4.CATEGORIA`**, no de la tabla `users` de
   Laravel. La categoría no se modifica para adaptarla al sistema nuevo.
3. **Decisión de roles:** `ADMIN` → acceso total; `ALMACEN` → módulo Almacén
   (salidas y entradas), ajuste de stock y traslados; cualquier otra categoría
   (`VENDEDOR`, etc.) → sin acceso. No se cambia la categoría de los
   vendedores. El mapeo se mantiene en la capa de autorización (idealmente en
   configuración), no disperso en vistas.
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

- **Entradas:** se adopta el formato legacy de `Entradas` / `Stock Entradas`
  (contrapartida `5932`, dos líneas, signos invertidos respecto de la salida,
  `DUAL` pre-generado). La plantilla exacta y un fixture están en
  [registros-esperados.md](registros-esperados.md#entrada-decisión-del-equipo)
  y [fixtures/entrada-energia.json](fixtures/entrada-energia.json).
- **Diferencia de traslado:** cuando los costos difieren, la línea 3 lleva
  `ULINK = destino`, `CANTIDAD = NULL` y
  `MONTO = -(MONTO₁ + MONTO₂) = q × (PC_origen − PC_destino)`. Con costos
  iguales da `0`, como el Excel oficial. La fórmula y un ejemplo están en
  [reglas-base-datos.md](reglas-base-datos.md#46-traslado-oficial).
- **Rol `ALMACEN`:** incluye el módulo Almacén (salidas y entradas), ajuste de
  stock y traslados. La rama `backend` ya protege `/almacen` y `/ajuste-stock`
  con `rol:ADMIN,ALMACEN`; los futuros `/traslados` deben ir en el mismo grupo
  y `/cuentas`, `/registros`, `/` y `/estado` siguen reservados a `ADMIN`.
  `VENDEDOR` no ingresa.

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

## Brechas detectadas en la base actual (`main`)

Estos puntos son para Jhordy; están desarrollados en
[reglas-base-datos.md](reglas-base-datos.md#7-brechas-con-la-base-actual).

- `config/inventario.php` todavía tiene `turno = -1`, `tipo_operacion = 0` y
  una sola `cuenta_contrapartida = 5932`; los Excel nuevos exigen `TURNO = 0`,
  `TIPOOPERACION = NULL` y contrapartidas distintas según la operación
  (`593109` para Merma, `5932` para Entrada).
- `LineasMovimiento` trunca `DETALLE` a 250; los Excel oficiales lo guardan a
  64. El ajuste de stock existente no se debe romper.
- `RegistrarMovimiento` solo cubre salida/sobrante con dos líneas; faltan
  salida Merma, entrada y traslado de tres líneas con `TIPO_SESION = 30`.
- `Cuenta::scopeBuscar` y `AlmacenController::buscar` buscan una sola cadena y
  no filtran por almacén; la captura exige términos separados por `;` y el
  almacén como filtro.
- En `origin/backend` (aún no fusionado en `main` al escribir esto) ya están el
  login legacy, `LegacyCipher` y los roles. Al integrarlo hay que verificar que
  `/traslados` quede bajo `rol:ADMIN,ALMACEN` y que la matriz de roles sea
  coherente con §2.3.
