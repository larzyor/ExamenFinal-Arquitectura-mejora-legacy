# Registros esperados

Los valores exactos, incluidas las columnas nulas y las calculadas, están en:

- [fixtures/salida-merma.json](fixtures/salida-merma.json) — ejemplo oficial de
  salida.
- [fixtures/traslado-ajinomen.json](fixtures/traslado-ajinomen.json) — ejemplo
  oficial de traslado.

Este documento explica cómo se obtuvieron y qué debe verificar cada prueba.

## Salida oficial (Merma)

**Fuente:** `salidas.xlsx` (hoja `Consulta`, filas 2 y 3).  
**Estado:** oficial, copiado sin cambiar valores.

### Entrada que genera el caso

| Dato | Valor |
|---|---|
| Fecha | `2026-12-16` |
| Movimiento | `Merma` |
| Detalle del movimiento | `POR CONTEO EN PRODUCTOS` |
| N° de documento | `123456` |
| Usuario | `SYSDBA` |
| Turno | `0` |
| Almacén | `20801` |
| Cuenta de producto | `2080100000005` (`NOREG` de `CUENTAS`: 1315) |
| Producto | `7401005914546` — `220 Energy 330ml` |
| Unidad | `NIU` |
| Cantidad | `4` |
| `PC` / `PV` | `1.2` / `1.2` |
| Contrapartida | `593109` (`Mermas`) |

### Secuencia de generación

Si el generador vale `642951` antes de la operación:

1. `DUAL = GEN_ID(GENNROREG, 1)` → `642952`.
2. Línea de contrapartida → `NOREG = 642953`.
3. Línea de producto → `NOREG = 642954`.

El generador queda en `642954`. El patrón es **un valor para DUAL y luego uno
por línea**, no `DUAL = primer NOREG`.

### Campos resultantes

| Campo | Línea 1 (contrapartida) | Línea 2 (producto) |
|---|---|---|
| `NOREG` | `642953` | `642954` |
| `DUAL` | `642952` | `642952` |
| `FECHA` | `2026-12-16` | `2026-12-16` |
| `ULINK` | `593109` | `2080100000005` |
| `DETALLE` | `Merma POR CONTEO EN PRODUCTOS Doc Nº123456; 4 NIU 7401005914546;` | `Stock Merma POR CONTEO EN PRODUCTOS Doc Nº123456; 4 NIU 74010059` |
| `CANTIDAD` | `4` | `-4` |
| `PC` / `PV` | `1.2` / `1.2` | `1.2` / `1.2` |
| `MONTO` | `4.8` | `-4.8` |
| `UNIDAD` | `NIU` | `NIU` |
| `PRODUCTO` | `7401005914546` | `7401005914546` |
| `CALCULO` | `0` | `0` |
| `CANCELADO` | `0` | `0` |
| `TURNO` | `0` | `0` |
| `TIPO_SESION` | `3` | `3` |
| `NICK` | `SYSDBA` | `SYSDBA` |
| `CODIGO_VENDEDOR` | `SYSDBA` | `SYSDBA` |
| `FECHADETALLE` | `2026-12-16 Merma POR CONTEO EN PRODUCTOS Doc Nº123456; 4 NIU 7401005914546;` | `2026-12-16 Stock Merma POR CONTEO EN PRODUCTOS Doc Nº123456; 4 NIU 74010059` |
| `UNIDADPRODUCTO` | `NIU 7401005914546x1.2000` | `NIU 7401005914546x1.2000` |

`FECHADETALLE` y `UNIDADPRODUCTO` son calculadas por Firebird; no se insertan.

### Campos vacíos y nulos en ambas líneas

`RESPONSABLE` y `NUMOP` se guardan como **cadena vacía** `''`, no `NULL`
(comprobado en `REGISTRO` legacy de `DUAL = 622984`). En el Excel se ven como
celdas vacías.

Son nulos en ambas líneas:
`RESTO`, `IGV`, `PU`, `SUBTOTAL`, `PUNTOVENTA`,
`VVUNIT`, `VVITEM`, `TIPOAFECTACION`, `ITEM`, `TIPOOPERACION`, `PU_OR`,
`ESPRODUCTO`, `DNIATIENDE`, `DNIMEDICO`, `PAGOXORDENAR`, `PAGOXATENDER`,
`RCPNUMOP`, `REFERENCIA`, `CODIGOSUNAT`, `MULTIPLO`, `PESO`, `PMAYOR`.

### Construcción de `DETALLE`

Para este caso:

```text
encabezado = "{movimiento} {texto} Doc Nº{documento};"
detalle_contrapartida = substr(encabezado + " " + cantidad + " " + unidad + " " + producto + ";", 250)
detalle_producto = substr("Stock " + encabezado + " " + cantidad + " " + unidad + " " + producto + ";", 64)
```

- El encabezado ya incluye `;`; le sigue un espacio, la cantidad, la unidad, el
  código de producto y `;`.
- `Nº` es U+00BA (ordinal masculino), no el símbolo de grado `°`.
- La **contrapartida** se trunca a 250; en el Excel oficial mide exactamente 64.
- La **línea de producto** se trunca a **64**: pierde el final del código de
  producto (`...74010059`). Esto es intencional para reproducir el Excel legacy.

## Traslado oficial (Ajinomen)

**Fuente:** `traslados.xlsx` (hoja `Consulta`, filas 2, 3 y 4).  
**Estado:** oficial, copiado sin cambiar valores.

### Entrada que genera el caso

| Dato | Origen | Destino |
|---|---|---|
| Almacén | `20801` Market Campo Verde | `20801` Market Campo Verde |
| Cuenta (`CUENTAS.LINK`) | `2080100000053` | `2080100000054` |
| Detalle del producto | `Ajinomen Gallina 50g` | `Ajinomen Gallina Picante 50g` |
| `CUENTAS.NOREG` | `1363` | `1364` |
| `UNIDAD` | `NIU` | `NIU` |
| Cantidad | `2` | — |
| `PC` / `PV` / `PU` | `3.4` / `3.4` / `4.5` | `3.4` / `3.4` / `4.5` |

Fecha `2026-12-16`, usuario `SYSDBA`, turno `0`.

### Secuencia de generación

Si el generador vale `642954` antes:

1. Línea 1: `NOREG = GEN_ID(GENNROREG, 1)` → `642955`; ese valor también es
   `DUAL`.
2. Línea 2 → `642956`.
3. Línea 3 (diferencia) → `642957`.

Aquí **no** se gasta un `GEN_ID` adicional para el `DUAL`.

### Campos resultantes

| Campo | Línea 1 (origen) | Línea 2 (destino) | Línea 3 (diferencia) |
|---|---|---|---|
| `NOREG` | `642955` | `642956` | `642957` |
| `DUAL` | `642955` | `642955` | `642955` |
| `FECHA` | `2026-12-16` | `2026-12-16` | `2026-12-16` |
| `DETALLE` | `TRASLADO A Ajinomen Gallina Picante 50g` | `TRASLADO DE Ajinomen Gallina 50g` | `Dif. por traslado de productos 2080100000053 a 2080100000054` |
| `ULINK` | `2080100000053` | `2080100000054` | `2080100000054` |
| `CANTIDAD` | `-2` | `2` | `NULL` |
| `PC` / `PV` | `3.4` / `3.4` | `3.4` / `3.4` | `3.4` / `3.4` |
| `MONTO` | `-6.8` | `6.8` | `0` |
| `SUBTOTAL` | `-6.8` | `6.8` | `0` |
| `IGV` | `0.18` | `0.18` | `NULL` |
| `PU` | `4.5` | `4.5` | `4.5` |
| `PU_OR` | `4.5` | `4.5` | `4.5` |
| `ESPRODUCTO` | `1` | `1` | `1` |
| `ITEM` | `0` | `0` | `0` |
| `UNIDAD` | `NIU` | `NIU` | `''` (vacío) |
| `PRODUCTO` | `NULL` | `NULL` | `NULL` |
| `CALCULO` | `NULL` | `NULL` | `NULL` |
| `CANCELADO` / `RESTO` | `0` / `0` | `0` / `0` | `0` / `0` |
| `TURNO` | `0` | `0` | `0` |
| `TIPO_SESION` | `30` | `30` | `30` |
| `NICK` | `SYSDBA` | `SYSDBA` | `SYSDBA` |
| `CODIGO_VENDEDOR` | `''` | `''` | `''` |
| `RESPONSABLE` / `NUMOP` | `''` / `''` | `''` / `''` | `''` / `''` |
| `TIPOOPERACION` | `NULL` | `NULL` | `NULL` |
| `FECHADETALLE` | `2026-12-16 TRASLADO A Ajinomen Gallina Picante 50g` | `2026-12-16 TRASLADO DE Ajinomen Gallina 50g` | `2026-12-16 Dif. por traslado de productos 2080100000053 a 2080100000054` |
| `UNIDADPRODUCTO` | `NULL` | `NULL` | `NULL` |

Resto de columnas: `NULL`. Los textos caben en 64 caracteres, por lo que no hay
truncamiento en este ejemplo. Las celdas vacías del Excel corresponden a
cadena vacía `''` en `CODIGO_VENDEDOR`, `RESPONSABLE`, `NUMOP` y `UNIDAD` de la
línea 3 (confirmado contra `LineasTraslado`).

### Reglas de la línea de diferencia

- Va siempre a la cuenta **destino** (`ULINK` destino).
- `CANTIDAD` debe ser `NULL` para no alterar el stock; el trigger de Firebird
  recalcula solo `MONTO` cuando `CANTIDAD` es nula.
- **Criterio implementado (`LineasTraslado`):** las tres líneas usan `PC` y `PU`
  del **producto de origen**; el costo/precio del destino no se usa. Por eso:

  ```text
  MONTO1 = -q × PC_origen
  MONTO2 = +q × PC_origen
  MONTO3 = 0.000000
  ```

  La suma es `0` por construcción, aunque el `PC` del destino sea distinto
  (p. ej. `PC_origen = 3.4`, `PC_destino = 9.99`, `q = 2` → `-6.8`, `+6.8`,
  `0`). El destino recibe el inventario valorizado al costo de origen. El
  Excel oficial solo muestra un caso con costos iguales. Si el docente pidiera
  otra valoración, se cambia en `LineasTraslado`.

## Entrada con documento (decisión del equipo)

No hay ejemplo oficial de entrada en los anexos. La evidencia sale de
`REGISTRO`: registros con `TIPO_SESION = 3` y detalles `Entradas ...` /
`Stock Entradas ...`, por ejemplo el grupo `DUAL = 339043`:

- contrapartida `ULINK = 5932` (`Utilidades Empresa`), `CANTIDAD` y `MONTO`
  negativos;
- línea de producto con `CANTIDAD` y `MONTO` positivos;
- `DUAL` consumido antes que las líneas (el grupo citado tiene
  `DUAL = 339043`, líneas `339044` y `339045`).

La pantalla `Entradas` exige Nº de documento y usa `DocumentoMovimiento`,
igual que `Salidas`. Para un documento `COMPRA` Nº `77`, el encabezado es
`Entradas COMPRA Doc Nº77;`; si el texto libre está vacío, quedan dos espacios
(`Entradas  Doc Nº77;`). El formato acordado (y ya implementado en backend) es:

| Campo | Línea 1 (contrapartida) | Línea 2 (producto) |
|---|---|---|
| `ULINK` | `5932` | `LINK` de la cuenta del producto |
| `CANTIDAD` | `-q` | `+q` |
| `MONTO` | `-q × PC` | `+q × PC` |
| `DETALLE` | `Entradas COMPRA Doc Nº77; {q} {unidad} {producto};` | `Stock Entradas COMPRA Doc Nº77; -{q con 2 decimales} {unidad} {producto};` |
| `TIPO_SESION` | `3` | `3` |

Demás campos: `TURNO = 0` (Mañana), `CALCULO = 0`, `CANCELADO = 0`,
`RESPONSABLE = ''`, `NUMOP = ''`, `NICK`/`CODIGO_VENDEDOR` = usuario,
`TIPOOPERACION = NULL`, `PC = PV` del producto, `UNIDAD` y `PRODUCTO` del
producto. El `DUAL` se consume antes que las dos líneas, como en la salida.
El `DETALLE` de contrapartida se trunca a 250 y el de producto a 64.

**Fixture acordado:** [fixtures/entrada-energia.json](fixtures/entrada-energia.json)
(producto 220 Energy 330ml, `PC = 1.2`, cantidad `53`, `COMPRA` Nº `77`,
`DUAL = 642958`, `NOREG = 642959/642960`, contrapartida `-63.6`, producto
`+63.6`). Está marcado `estado: decision_equipo`: no es un Excel oficial. Ya
coincide con `LineasMovimiento::construir` y `DocumentoMovimiento`.

El formato legacy **sin documento** (`Entradas  53 NIU ...;` /
`Stock Entradas  -53.00 NIU ...;`, p. ej. `DUAL = 339043`) sigue soportado por
`LineasMovimiento` para operaciones antiguas. Esos registros tienen
`TURNO = -1`, `CANCELADO` irregular y redondeos; no se copian. Las pantallas
nuevas usan documento, `TURNO = 0` y bcmath exacto.

## Verificaciones sugeridas para GAMA

1. El fixture de salida tiene exactamente 2 líneas; su `DUAL` es anterior a
   ambos `NOREG`; la contrapartida es positiva y el producto negativo; ambos
   suman cero.
2. El fixture de traslado tiene exactamente 3 líneas; `DUAL` == primer `NOREG`;
   la línea de diferencia tiene `CANTIDAD NULL` y `MONTO 0` en este ejemplo.
   En la implementación vigente las tres líneas usan `PC`/`PU` del producto de
   origen, por lo que `MONTO3 = 0.000000` aunque el destino tenga otro `PC`, y
   la suma total siempre es `0`.
3. Los textos `DETALLE` y `FECHADETALLE` coinciden carácter por carácter con
   los fixtures (incluido `Nº`, `RESPONSABLE = ''`, `NUMOP = ''` y el truncado
   de 64 solo en la línea de producto).
4. En ambos casos `FECHADETALLE` y `UNIDADPRODUCTO` coinciden con las fórmulas
   calculadas, pero no forman parte del `INSERT`.
5. Un usuario `VENDEDOR` no puede acceder a ningún módulo; `ALMACEN` entra a
   ajuste de stock, traslados y almacenes (y `/productos/buscar`), pero no a
   salidas, entradas ni `/almacen`; `ADMIN` entra a todo.
6. La búsqueda `ajinomen;Gallina` dentro de `20801` devuelve los productos cuyo
   `DETALLE` contiene ambos términos, sin mezclar otros almacenes. En la copia
   actual son 4: «Ajinomen Gallina 50g», «Ajinomen Gallina Picante 50g»,
   «Ajinomen Sabor Gallina 51gr NO USAR» y «Ajinomen Sabor Gallina Picante
   51gr. NO USAR».
7. La entrada de [fixtures/entrada-energia.json](fixtures/entrada-energia.json)
   tiene 2 líneas con `DETALLE`:
   `Entradas COMPRA Doc Nº77; 53 NIU 7401005914546;` y
   `Stock Entradas COMPRA Doc Nº77; -53.00 NIU 7401005914546;`,
   `ULINK` `5932` y `2080100000005`, signos `-53/+53`, `-63.6/+63.6`,
   `DUAL = 642958`, `RESPONSABLE=''`, `NUMOP=''` y suma cero.
