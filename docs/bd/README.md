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
| [registros-esperados.md](registros-esperados.md) | Lectura campo por campo de los dos Excel oficiales (salida y traslado) y la propuesta para entradas. |
| [fixtures/salida-merma.json](fixtures/salida-merma.json) | Registro esperado de la salida oficial, con las 43 columnas de `REGISTRO`. |
| [fixtures/traslado-ajinomen.json](fixtures/traslado-ajinomen.json) | Registro esperado del traslado oficial, con sus tres líneas. |
| [fixtures/usuario-almacen-prueba.json](fixtures/usuario-almacen-prueba.json) | Usuario `ALMACEN` de prueba para la copia local. |
| [sql/verificaciones.sql](sql/verificaciones.sql) | Consultas de aceptación e invariantes de datos. |
| [sql/crear-usuario-almacen-prueba.sql](sql/crear-usuario-almacen-prueba.sql) | Inserción del usuario `ALMACEN` de prueba (solo copia). |
| [referencia/](referencia/) | Copias de los Excel oficiales, `cifrado.pas` y las capturas legacy para tener la fuente junto al contrato. |

## Decisiones cerradas con el equipo

1. **Las credenciales se validan contra `FBUSERSV4`**, usando `NICK` y `CLAVE`
   con el algoritmo de `cifrado.pas`. No se usa bcrypt para las cuentas legacy.
2. **El rol web sale de `FBUSERSV4.CATEGORIA`**, no de la tabla `users` de
   Laravel. La categoría no se modifica para adaptarla al sistema nuevo.
3. **El mapeo de roles es configuración, no código fijo.** Propuesta:
   `ADMIN` → acceso total; `ALMACEN` → solo ajuste de stock, traslados y
   almacenes; cualquier otra categoría (`VENDEDOR`, etc.) → sin acceso. El
   README base agrega que **salidas y entradas son solo de `ADMIN`**; eso queda
   pendiente de unificar con el equipo/docente.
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

## Pendientes de confirmar con el docente

- Plantilla exacta de **entradas**: no hay Excel oficial. La propuesta se basa
  en registros legacy existentes (`5932`, signos invertidos respecto de la
  salida) y está marcada como tal en [registros-esperados.md](registros-esperados.md#entrada-patrón-legacy-propuesto).
- Fórmula de la **tercera línea de traslado** cuando `PC` de origen y destino
  son distintos. En el ejemplo oficial ambos valen `3.4`, por lo que la
  diferencia es `0`. La estructura de la línea sí está definida; no así la
  fórmula general.
- Inclusión concreta de las pantallas de **salidas/entradas** dentro del módulo
  «almacén» para el rol `ALMACEN`: el README base las reserva a `ADMIN`.
  La lista de permisos debe quedar en configuración para no tocar código si
  cambia.

## Cómo usar los fixtures

- Los JSON contienen todas las columnas de `REGISTRO` (incluidas las calculadas)
  tal como aparecen en los Excel oficiales. Para un `INSERT` no se envían
  `FECHADETALLE` ni `UNIDADPRODUCTO`: las calcula Firebird.
- `generador_antes` es el valor de `GEN_ID(GENNROREG, 0)` antes de la operación.
  Sirve para verificar la secuencia exacta de `DUAL` y `NOREG`.
- Los importes y cantidades del fixture son valores de ejemplo del docente; las
  pruebas pueden comparar estructura y signos sin fijar los números absolutos de
  `NOREG`, salvo que reinicien el generador en la copia.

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
- El login actual valida `users` con bcrypt; falta el puente a
  `FBUSERSV4`/`LegacyCipher` y el filtro de roles.
