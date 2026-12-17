# Referencias del sistema legacy

| Artefacto | Requisito | Campos de la interfaz que se contrastan |
|---|---|---|
| `formSalidas.jpg` | b | Nº de documento, fecha, turno, tipo de movimiento, texto libre, productos y cantidades. |
| `formTraslados.jpg` | c | Almacén/sucursal, producto de origen, producto de destino, cantidad y fecha. |
| `Buscador.jpg` | Buscador `;` | Texto de búsqueda, separación de términos con `;`, selección de producto y almacén. |
| `cifrado.pas` | a | Contrato de autenticación legacy: usuario y contraseña; no se debe reproducir el cifrado en JavaScript. |
| `salidas.xlsx` | d | Campos de `REGISTRO` para las líneas de salida: producto, cantidad, precio/costo, detalle, almacén y `DUAL`. |
| `traslados.xlsx` | c, d | Líneas de salida y entrada del traslado, cuentas de origen/destino, cantidad y `DUAL`. |

En `salidas.xlsx`, las líneas de un mismo documento comparten el mismo `DUAL`. En `traslados.xlsx`, las líneas de salida y entrada también se relacionan mediante el mismo `DUAL`; debe conservarse esa relación al comparar los registros de la interfaz con el sistema legacy.
