# Reglas de base de datos y compatibilidad legacy

## 1. Fuentes y alcance

- `firebird` 3.0, base `store.fdb`.
- Tablas relevantes: `FBUSERSV4`, `CUENTAS`, `REGISTRO`.
- La base ya tiene datos y triggers; no se agregan migraciones de inventario.
- La compatibilidad se juzga contra los registros oficiales de
  [salidas.xlsx](referencia/salidas.xlsx) y
  [traslados.xlsx](referencia/traslados.xlsx), convertidos en
  [fixtures JSON](fixtures/).

## 2. Autenticación legacy y roles

### 2.1 `FBUSERSV4`

Campos usados por el sistema nuevo:

| Campo | Uso |
|---|---|
| `NICK` | Usuario. Es la clave primaria. Se normaliza con `TRIM` y mayúsculas al buscar. |
| `CLAVE` | Contraseña cifrada por `encriptasimple2` de `cifrado.pas`. |
| `CATEGORIA` | Rol web: `ADMIN`, `ALMACEN`, etc. Se normaliza con `TRIM` y mayúsculas. |

`FBUSERSV4` contiene 7 usuarios en los datos originales: `SYSDBA` con categoría
`ADMIN` y seis usuarios con categoría `VENDEDOR`. **No existe ningún usuario con
categoría `ALMACEN`** en los datos originales; el usuario de prueba de la copia
local agrega uno y deja el total en 8.

### 2.2 Cifrado de `CLAVE`

`cifrado.pas` define una sustitución carácter por carácter sobre 79 caracteres
ASCII imprimibles (dígitos, letras mayúsculas y minúsculas y signos). **No es
biyectivo**: `;` se cifra a `/`, pero `/` (ASCII 47) no está en el mapa y queda
igual; por eso `desencriptasimple2('/') = ';'` y descifrar no sirve para
verificar cualquier contraseña.

- Para iniciar sesión: cifrar la contraseña escrita con
  `encriptasimple2` y compararla contra `FBUSERSV4.CLAVE` recortada a la
  derecha (`rtrim`) usando `hash_equals`, en tiempo constante. En la base ya
  existe `App\Support\LegacyCipher::matches($typed, $stored)` con esta lógica;
  reutilizarlo en lugar de reimplementar el mapa.
- La comparación debe ser exacta (sensible a mayúsculas/minúsculas). No usar
  `Hash::check`/bcrypt.
- Los caracteres que no están en el mapa permanecen sin cambio.
- No aplicar `bcrypt` a las claves legacy ni copiar `CLAVE` a la tabla `users`.
- La contraseña cifrada de ejemplo del usuario de prueba está en
  [fixtures/usuario-almacen-prueba.json](fixtures/usuario-almacen-prueba.json).

### 2.3 Rol y permisos

El rol web se lee de `FBUSERSV4.CATEGORIA`. La tabla `users` de Laravel no
almacena roles nuevos ni sustituye a `FBUSERSV4`.

| `CATEGORIA` | Acceso vigente en el backend integrado |
|---|---|
| `ADMIN` | Todo el sistema. |
| `ALMACEN` | Solo ajuste de stock, traslados y almacenes. |
| Cualquier otra (`VENDEDOR`, etc.) | Sin acceso. No debe convertirse a `ALMACEN` ni concedérsele permisos de almacén. |

**Decisión vigente en el backend integrado:** `/ajuste-stock` y los futuros
`/traslados` y `/almacenes` son para `ADMIN` y `ALMACEN`. `/`, `/estado`,
`/cuentas`, `/registros`, `/almacen/nuevo`, `/salidas`, `/entradas` y
`/movimientos/productos` son solo para `ADMIN`. `VENDEDOR` no ingresa al
sistema. La matriz está en los grupos de rutas con middleware `rol` (enum
`Rol`); conviene centralizarla en configuración para cambios futuros.

> **No crear ni modificar usuarios de `FBUSERSV4` en la base real.** El usuario
> `ALMACEN.PRUEBA` se inserta únicamente en la copia local de pruebas mediante
> [sql/crear-usuario-almacen-prueba.sql](sql/crear-usuario-almacen-prueba.sql).
> En producción lo crea el administrador desde el sistema legacy.

## 3. Almacenes, cuentas y búsqueda

### 3.1 Jerarquía

- `CUENTAS.LINK = '208'` es la cuenta padre **Almacenes**.
- Los almacenes son sus hijas directas: `TRIM(ULINK) = '208'`.
- Actualmente solo existe `20801` — **Market Campo Verde**. No se debe inventar
  un segundo almacén en los datos.
- Los productos de un almacén son cuentas con
  `TRIM(ULINK) = <LINK del almacén>` y `ESPRODUCTO = 1`.
- `CUENTAS.NOREG` es la clave interna del producto/cuenta; `CUENTAS.LINK` es el
  código de cuenta que se copia a `REGISTRO.ULINK`.

Un traslado puede tener origen y destino en el mismo almacén (así lo demuestra
el Excel: `2080100000053` → `2080100000054`, ambos bajo `20801`). El diseño es
genérico: cuando exista otro almacén hijo de `208`, aparecerá en los combos sin
cambiar código.

Validaciones del traslado:

- cuenta de origen ≠ cuenta de destino;
- ambas cuentas deben existir, ser hijas del almacén elegido y tener
  `ESPRODUCTO = 1`;
- cantidad mayor que cero y no superar el stock disponible (si el equipo decide
  bloquear stock negativo);
- el almacén de cada lado se valida contra el `ULINK` de su cuenta.

### 3.2 Búsqueda de productos

El legacy busca dentro de un almacén y acepta varios términos separados por
`;` (captura: `ajinomen;Gallina`). Regla:

1. Dividir la consulta por `;`, aplicar `trim` y descartar términos vacíos.
2. Buscar cada término de forma independiente (AND entre todos): debe aparecer
   en `DETALLE` o en `PRODUCTO`. Se puede usar `CONTAINING` de Firebird, que no
   interpreta comodines.
3. Limitar siempre por la cuenta del almacén: `TRIM(ULINK) = :almacen` y
   `ESPRODUCTO = 1`.
4. Devolver como mínimo: `NOREG`, `LINK`, `PRODUCTO`, `DETALLE`, `UNIDAD`,
   `CANTIDAD` (stock actual), `PC`, `PV`.

Ejemplo SQL para dos términos dentro del almacén `20801`:

```sql
SELECT FIRST 50 c.NOREG, TRIM(c.LINK) AS LINK, TRIM(c.PRODUCTO) AS PRODUCTO,
       TRIM(c.DETALLE) AS DETALLE, TRIM(c.UNIDAD) AS UNIDAD, c.CANTIDAD
FROM CUENTAS c
WHERE TRIM(c.ULINK) = '20801'
  AND c.ESPRODUCTO = 1
  AND (c.DETALLE CONTAINING ? OR c.PRODUCTO CONTAINING ?)
  AND (c.DETALLE CONTAINING ? OR c.PRODUCTO CONTAINING ?)
ORDER BY c.DETALLE;
```

## 4. `REGISTRO`

### 4.1 Columnas calculadas

No se insertan: las calcula Firebird.

| Columna | Expresión |
|---|---|
| `FECHADETALLE` | `FECHA \|\| ' ' \|\| DETALLE` |
| `UNIDADPRODUCTO` | `UNIDAD \|\| ' ' \|\| PRODUCTO \|\| 'x' \|\| CAST(CAST(PV AS DECIMAL(10,4)) AS VARCHAR(14))` |

En los fixtures aparecen sus valores esperados solo para verificación.

### 4.2 Reglas comunes

- `NOREG` es la clave primaria de `REGISTRO`.
- `TIPO_SESION = 3` para **salidas y entradas**; `TIPO_SESION = 30` para
  **traslados** (Excel oficial).
- Los ejemplos oficiales nuevos usan `TURNO = 0`, `TIPOOPERACION = NULL`,
  `CALCULO = 0` en salida y `CALCULO = NULL` en traslado. No reutilizar
  ciegamente los valores `-1`/`0` del ajuste anterior.
- `NICK` = usuario autenticado. En la salida oficial también
  `CODIGO_VENDEDOR = 'SYSDBA'`; en el traslado oficial `CODIGO_VENDEDOR` es
  `NULL`.
- En **salidas y entradas con documento**, el `DETALLE` de la **contrapartida**
  se trunca a 250 y el de la **línea de producto** a **64** caracteres (columna
  física 250). En el Excel oficial la contrapartida mide exactamente 64. Las
  operaciones antiguas sin documento truncan ambas a 250. Si no se trunca la
  línea de producto, no se reproduce el Excel.
- En las líneas con documento, `RESPONSABLE` y `NUMOP` se guardan como
  **cadena vacía** `''`, no `NULL` (comprobado en `REGISTRO` legacy y en
  `LineasMovimiento`).
- Los importes usan `MONTO = CANTIDAD × PC`; `PC = PV` en los ejemplos. Para la
  salida oficial, la contrapartida usa signo positivo y el producto signo
  negativo. Para una entrada, al revés.
- Las columnas `NUMERIC(18,6)` (`CANTIDAD`, `MONTO`, `PC`, `PV`, `IGV`, `PU`,
  `SUBTOTAL`, `PU_OR`, …) deben enlazarse como **cadena decimal con 6
  decimales** (bcmath / `LineasMovimiento::decimal`). No enviar enteros de PHP:
  en la prueba el driver `pdo_firebird` guardó `4` como `0.000004`.
- `FECHA` es la fecha del movimiento (en los fixtures, `2026-12-16`).
- El detalle de una operación con documento se arma con `DocumentoMovimiento`:
  `encabezado = "{movimiento} {texto} Doc Nº{documento};"` (con el carácter
  exacto `º`, U+00BA). Luego:
  - contrapartida: `encabezado + " " + cantidad + " " + unidad + " " + producto + ";"`
    (truncado a 250);
  - producto: `"Stock " + encabezado + " " + cantidadStock + " " + unidad + " " + producto + ";"`
    (truncado a 64). `cantidadStock` = misma cantidad para salida y
    `-q` con 2 decimales para entrada.

### 4.3 `DUAL` y generador

El generador real de `store.fdb` se llama **`GENNROREG`** y todos los valores
se obtienen con `GEN_ID(GENNROREG, 1)` dentro de la misma transacción.

| Operación | Patrón observado en el Excel oficial |
|---|---|
| Salida (y entrada legacy) | El primer `GEN_ID` se guarda como `DUAL`; luego cada línea recibe su `NOREG`. Ejemplo: `DUAL=642952`, líneas `642953`, `642954`. |
| Traslado | El primer `NOREG` generado es a la vez `DUAL` de las tres líneas: `DUAL=642955`, líneas `642955`, `642956`, `642957`. |

El `DUAL` agrupa las líneas de la operación. Reproducir esta diferencia es
parte del requisito d) de compatibilidad. Los generadores de Firebird no se
revierten con el rollback: una transacción fallida puede dejar huecos; no es un
error.

### 4.4 Salida oficial (Merma)

Fuente: [fixtures/salida-merma.json](fixtures/salida-merma.json).

- 2 líneas.
- Línea 1: `ULINK = '593109'` (Mermas), `CANTIDAD = +4`, `MONTO = +4.8`.
- Línea 2: `ULINK = '2080100000005'`, `CANTIDAD = -4`, `MONTO = -4.8`.
- `TIPO_SESION = 3`, `DUAL = 642952`, `NOREG = 642953/642954`.
- Contrapartida: `DETALLE = "Merma POR CONTEO EN PRODUCTOS Doc Nº123456; 4 NIU 7401005914546;"`.
- Producto: `DETALLE = "Stock Merma POR CONTEO EN PRODUCTOS Doc Nº123456; 4 NIU 74010059"` (64 caracteres).
- `UNIDAD = 'NIU'`, `PRODUCTO = '7401005914546'`, `PC = PV = 1.2` en ambas
  líneas, `ESPRODUCTO = NULL`, `CODIGO_VENDEDOR = 'SYSDBA'`, `TURNO = 0`.
- `RESPONSABLE = ''` y `NUMOP = ''` en ambas líneas.
- `DETALLE` de la segunda línea es exactamente `("Stock " . detalle_primera)`
  truncado a 64 caracteres.

### 4.5 Entrada con documento (pantalla Entradas)

No hay Excel oficial de entradas. La pantalla `Entradas` exige Nº de documento
y reutiliza `DocumentoMovimiento`; su formato se basa en el legacy
`Entradas` / `Stock Entradas` y es el espejo de la salida:

- 2 líneas, `TIPO_SESION = 3`, `DUAL` pre-generado, contrapartida `5932`
  (Utilidades Empresa);
- `encabezado = "Entradas {texto} Doc Nº{documento};"`; si no hay texto libre
  quedan dos espacios (`Entradas  Doc Nº77;`). Ejemplo:
  `Entradas COMPRA Doc Nº77;`;
- contrapartida: `CANTIDAD = -q`, `MONTO = -q × PC`, `ULINK = '5932'`,
  `DETALLE = "Entradas COMPRA Doc Nº77; {q} {unidad} {producto};"` (truncado a
  250);
- producto: `CANTIDAD = +q`, `MONTO = +m`, `ULINK = LINK` del producto,
  `DETALLE = "Stock Entradas COMPRA Doc Nº77; -{q con 2 decimales} {unidad} {producto};"`
  (truncado a 64);
- `TURNO` = turno de la pantalla (`0` = Mañana), `CALCULO = 0`,
  `CANCELADO = 0`, `RESPONSABLE = ''`, `NUMOP = ''`,
  `NICK`/`CODIGO_VENDEDOR` = usuario, `TIPOOPERACION = NULL`; `PC = PV`,
  `UNIDAD`, `PRODUCTO` y `FECHA` igual que en la salida.

El patrón legacy sin documento (`Entradas  53 NIU ...;` /
`Stock Entradas  -53.00 NIU ...;`, p. ej. `DUAL = 339043`) sigue soportado por
`LineasMovimiento` para operaciones antiguas, pero **la pantalla nueva siempre
envía documento**. Los registros antiguos tienen `TURNO = -1`, `CANCELADO`
irregular y redondeos; el código nuevo usa `TURNO = 0` y bcmath para que la
suma sea exactamente cero.

Fixture acordado: [fixtures/entrada-energia.json](fixtures/entrada-energia.json)
(producto 220 Energy 330ml, `PC = 1.2`, cantidad `53`, `COMPRA`, Nº `77`,
`DUAL = 642958`, `NOREG = 642959/642960`; totales `-63.6` / `+63.6`). Está
marcado `estado: decision_equipo` porque no proviene de un Excel oficial.

### 4.6 Traslado oficial

Fuente: [fixtures/traslado-ajinomen.json](fixtures/traslado-ajinomen.json).

- 3 líneas, `TIPO_SESION = 30`.
- `DUAL = 642955` = primer `NOREG`.
- Línea 1 (`ULINK = 2080100000053`, origen):
  `DETALLE = 'TRASLADO A Ajinomen Gallina Picante 50g'`, `CANTIDAD = -2`,
  `MONTO = -6.8`.
- Línea 2 (`ULINK = 2080100000054`, destino):
  `DETALLE = 'TRASLADO DE Ajinomen Gallina 50g'`, `CANTIDAD = +2`,
  `MONTO = +6.8`.
- Línea 3 (`ULINK = 2080100000054`, diferencia):
  `DETALLE = 'Dif. por traslado de productos 2080100000053 a 2080100000054'`,
  `CANTIDAD = NULL`, `MONTO = 0`.
- Las tres llevan `TURNO = 0`, `CANCELADO = 0`, `RESTO = 0`, `ESPRODUCTO = 1`,
  `ITEM = 0`, `PC = PV = 3.4`, `PU = 4.5`, `PU_OR = 4.5` y
  `TIPOOPERACION = NULL`.
- Líneas 1 y 2: `IGV = 0.18` y `SUBTOTAL = MONTO`. Solo la línea 1 lleva
  `UNIDAD = 'NIU'`; la 2ª y la 3ª no llevan `UNIDAD`. `PRODUCTO = NULL` en las
  tres.
- La tercera línea no lleva `CANTIDAD` (NULL) para que el trigger no recalcule
  stock; su `ULINK` es la cuenta destino. En el ejemplo, al tener origen y
  destino el mismo `PC`, la diferencia es `0`.

**Fórmula acordada para costos distintos.** Si las líneas 1 y 2 usan el costo
de su respectiva cuenta (`PC_origen` y `PC_destino`), la línea 3 debe llevar:

```text
MONTO3 = -(MONTO1 + MONTO2) = q × (PC_origen − PC_destino)
```

Ejemplo: `PC_origen = 3.4`, `PC_destino = 4.0`, `q = 2` →
`MONTO1 = -6.8`, `MONTO2 = +8.0`, `MONTO3 = -1.2`. La suma queda `0` y la
cuenta destino recibe valorizado el stock al costo de origen; el inventario
total no cambia de valor. Si ambos `PC` son `3.4`, `MONTO3 = 0`, como en el
Excel oficial. La línea 3 no lleva `CANTIDAD` (NULL), por lo que el trigger
solo recalcula `CUENTAS.MONTO` y no altera el stock.

## 5. Invariantes que debe verificar el backend

1. La operación se ejecuta en una transacción con bloqueo de las cuentas de
   producto (`WITH LOCK`).
2. Ambos `NOREG`/`DUAL` se generan dentro de la misma transacción.
3. `SUM(MONTO)` de las líneas de una operación es `0`. Para salida/entrada
   también `SUM(CANTIDAD) = 0`; en traslado la línea de diferencia tiene
   `CANTIDAD NULL` y no cuenta para esa suma.
4. Deben quedar exactamente 2 líneas por salida/entrada y 3 por traslado.
5. Los triggers `RECALCULO_R_INSERTAR` actualizan `CUENTAS.CANTIDAD` y
   `CUENTAS.MONTO`; después del insert hay que releer el stock y confirmar que
   coincide con el esperado.
6. Si falla cualquier validación o inserción, rollback total (nunca una línea
   suelta).

Consultas de aceptación: [sql/verificaciones.sql](sql/verificaciones.sql).

## 6. Datos de prueba

- Las pruebas de escritura usan una copia local marcada como `*PRUEBAS*`; la
  base real no se modifica.
- El usuario de prueba `ALMACEN.PRUEBA` se agrega solo a esa copia con la clave
  cifrada. Datos y SQL: [fixtures/usuario-almacen-prueba.json](fixtures/usuario-almacen-prueba.json)
  y [sql/crear-usuario-almacen-prueba.sql](sql/crear-usuario-almacen-prueba.sql).
- El usuario `ADMIN` de ejemplo es `SYSDBA` (categoría `ADMIN`); su contraseña
  no se publica en este repositorio: se obtiene descifrando `CLAVE` con el
  algoritmo de `cifrado.pas`. Para pruebas unitarias del cifrado se pueden usar
  los mapeos del `.pas` como vectores.

## 7. Brechas con la base actual

Esta rama `bd` ya tiene integrado `origin/backend` con login legacy
(`UsuarioLegacyProvider` + `LegacyCipher`), roles, `DocumentoMovimiento`,
salidas con documento y entradas con documento. Las brechas antiguas de login,
turno, contrapartida y truncado de 64 ya están cubiertas en ese código.

Pendientes al cierre de esta documentación:

- **Buscador por `;` y filtro por almacén:** `Cuenta::scopeBuscar` y las
  consultas de productos de `/movimientos/productos` y `/almacen/productos`
  todavía tratan el texto como una sola cadena y no limitan por la cuenta de
  almacén. Hay que dividir por `;` (AND entre términos) y restringir a
  `ULINK = <almacén>` y `ESPRODUCTO = 1`.
- **Traslados:** faltan el servicio y la pantalla de tres líneas
  (`TIPO_SESION = 30`, `DUAL = primer NOREG`, fórmula de la línea 3 y
  validaciones de cuentas origen/destino). Al agregarlos, su ruta debe ir en
  el grupo `rol:ADMIN,ALMACEN`.
- **Pantalla de almacenes:** el rol `ALMACEN` la tiene prevista; todavía no
  existe ruta. Debe ir también en `rol:ADMIN,ALMACEN`.
- **Pruebas de integración** contra `STORE_PRUEBAS.FDB` para salidas, entradas
  y traslados; verificar stock en `CUENTAS` y `SUM(MONTO) = 0` por `DUAL`.
