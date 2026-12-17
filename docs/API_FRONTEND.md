# Guía de rutas para el frontend

Contrato entre el backend y las pantallas del sistema de inventarios, según la rama `backend` al 17/12/2026. La mayoría de las rutas devuelve vistas Blade; cinco devuelven JSON.

**Contenido:** [1. Resumen](#1-resumen-de-rutas) · [2. Reglas comunes](#2-reglas-comunes) · [3. Sesión](#3-sesión) · [4. Buscador JSON](#4-buscador-json-de-productos) · [5. Traslados y almacenes](#5-traslados-y-almacenes) · [6. Ajuste de stock](#6-ajuste-de-stock) · [7. Salidas y entradas](#7-salidas-y-entradas) · [8. Almacén](#8-almacén-pantalla-anterior) · [9. Consultas](#9-consultas-cuentas-registro-y-estado) · [10. Menú, permisos y estilos](#10-menú-permisos-y-estilos)

## 1. Resumen de rutas

| Método | URL | Nombre | Roles | Respuesta |
|---|---|---|---|---|
| GET | `/login` | `login` | Visitante | Vista `auth.login` |
| POST | `/login` | `login.store` | Visitante | Redirige al inicio del rol |
| POST | `/logout` | `logout` | Con sesión | Redirige a `/login` |
| GET | `/productos/buscar` | `productos.buscar` | ADMIN, ALMACEN | **JSON** |
| GET | `/traslados` | `traslados.create` | ADMIN, ALMACEN | Vista `traslados.create` |
| POST | `/traslados` | `traslados.store` | ADMIN, ALMACEN | Redirige a `/traslados` |
| GET | `/almacenes` | `almacenes.index` | ADMIN, ALMACEN | Vista `almacenes.index` |
| GET | `/ajuste-stock` | `ajuste.index` | ADMIN, ALMACEN | Vista `ajuste-stock.index` |
| GET | `/ajuste-stock/productos` | `ajuste.productos` | ADMIN, ALMACEN | **JSON** |
| POST | `/ajuste-stock` | `ajuste.store` | ADMIN, ALMACEN | **JSON** |
| GET | `/salidas` | `salidas.create` | ADMIN | Vista `movimientos.create` |
| POST | `/salidas` | `salidas.store` | ADMIN | Redirige a `/registros/{noreg}` |
| GET | `/entradas` | `entradas.create` | ADMIN | Vista `movimientos.create` |
| POST | `/entradas` | `entradas.store` | ADMIN | Redirige a `/registros/{noreg}` |
| GET | `/movimientos/productos` | `movimientos.productos` | ADMIN | **JSON** |
| GET | `/almacen/nuevo` | `almacen.create` | ADMIN | Vista `almacen.create` |
| GET | `/almacen/productos` | `almacen.buscar` | ADMIN | **JSON** |
| POST | `/almacen` | `almacen.store` | ADMIN | Redirige a `/registros/{noreg}` |
| GET | `/cuentas` | `cuentas.index` | ADMIN | Vista `cuentas.index` |
| GET | `/cuentas/{cuenta}` | `cuentas.show` | ADMIN | Vista `cuentas.show` |
| GET | `/registros` | `registros.index` | ADMIN | Vista `registros.index` |
| GET | `/registros/{registro}` | `registros.show` | ADMIN | Vista `registros.show` |
| GET | `/` | `estado` | ADMIN | Vista `estado` |
| GET | `/estado` | `estado.json` | ADMIN | **JSON** |

Laravel publica además `/up`, sin sesión, para comprobar que la aplicación responde.

Generen las URL con `route('nombre')`, no escritas a mano.

## 2. Reglas comunes

### Sesión y permisos

Agreguen `Accept: application/json` en cada `fetch`. Sin esa cabecera, los errores llegan como redirección o HTML.

| Situación | Navegación normal | Con `Accept: application/json` |
|---|---|---|
| Sin sesión | 302 a `/login` | 401 `{"message":"Unauthenticated."}` |
| Rol sin permiso | 403, vista `errors.403` | 403 `{"message":"Tu usuario no tiene permiso para usar esta opción."}` |
| Categoría sin acceso, p. ej. `VENDEDOR` | 403, vista `errors.403` | 403 `{"message":"Tu usuario no tiene acceso a este sistema."}` |
| Token CSRF vencido o ausente | 419 | 419 |
| Datos inválidos | 302 a la página anterior | 422 |

El rol se vuelve a leer de la base en cada petición, así que un usuario puede recibir 403 a mitad de la sesión. Ocultar un enlace del menú no reemplaza ese control.

### CSRF

Todo `POST` lo exige: `@csrf` en los formularios, o la cabecera `X-CSRF-TOKEN` en `fetch`, con el valor de `<meta name="csrf-token">` del layout.

### Errores de validación

En un formulario normal se vuelve a la página anterior con `$errors` y los valores en `old()`. En JSON:

```json
{
  "message": "Selecciona el producto de origen. (and 1 more error)",
  "errors": {
    "origen": ["Selecciona el producto de origen."],
    "cantidad": ["Ingresa la cantidad."]
  }
}
```

- Muestren `errors`, no `message`, que añade texto en inglés cuando hay varios errores.
- Un campo puede traer varios mensajes. Por ejemplo, `cantidad = "abc"` devuelve tres.
- En las listas, la clave incluye la posición: `items.0.cantidad`.

### Mensajes generales

Las reglas sin mensaje propio usan los textos de [lang/es/validation.php](../lang/es/validation.php). En las tablas siguientes se marcan como *(general)* y siguen estos modelos:

| Regla | Mensaje |
|---|---|
| Obligatorio | `El campo fecha es obligatorio.` |
| Número entero | `El campo producto debe ser un número entero.` |
| Número | `El campo cantidad debe ser un número.` |
| Mínimo | `El campo origen debe ser como mínimo 1.` |
| Máximo numérico | `El campo cantidad no debe ser mayor que 999999.` |
| Largo máximo | `El campo Nº de documento no debe tener más de 16 caracteres.` |
| Opción no permitida | `El valor elegido en turno no es válido.` |
| Formato de fecha | `El campo fecha debe tener el formato AAAA-MM-DD.` |
| UUID | `El campo envío debe ser un UUID válido.` |
| Formato | `El formato del campo usuario no es válido.` |

Conviene evitar esos casos desde el formulario con `required`, `maxlength`, `min`, `max` y `type="date"`.

### Protección contra doble envío

Salidas, Entradas y Traslados llevan un campo oculto `envio` con un UUID. La vista lo recibe en `$envio`.

- Cada `envio` sirve para **una** operación grabada y se recuerda 24 horas.
- Si la operación se rechaza (stock insuficiente, bloqueo), el mismo `envio` se puede reutilizar. Por eso se usa `old('envio', $envio)`.
- Si ya se grabó, se devuelve un error en `envio`. Para registrar otra operación hay que volver a abrir la pantalla y obtener un UUID nuevo.

### Formularios que redirigen

Salidas, Entradas, Almacén y Traslados están pensados para envío normal, no para `fetch`. Responden 302 cuando graban, y también cuando el `envio` está repetido u otro usuario tiene bloqueado el producto, aunque se pida JSON.

El mensaje de éxito llega en `session('exito')`. El layout ya muestra `session('exito')` y `$errors`.

### Formatos

- Fechas: `AAAA-MM-DD`, nunca posteriores a hoy (hora de Lima).
- Cantidades: punto decimal y hasta 4 decimales.
- Un producto se identifica en los formularios por su `noreg`, no por su código de barras.

## 3. Sesión

### `POST /login`

| Campo | Reglas | Mensajes |
|---|---|---|
| `username` | Obligatorio, máximo 32 | `El campo usuario es obligatorio.` · `El campo usuario no debe tener más de 32 caracteres.` |
| `password` | Obligatorio, máximo 255 | `El campo contraseña es obligatorio.` · `El campo contraseña no debe tener más de 255 caracteres.` |

`username` no distingue mayúsculas; `password` sí.

**Si ingresa:** ADMIN va a la página que había pedido o a `/cuentas`. ALMACEN va siempre a `/ajuste-stock`.

**Si falla**, el error llega en `username`:

- `Usuario o contraseña incorrectos.`
- `Tu usuario no tiene acceso a este sistema. Solo pueden ingresar ADMIN y ALMACEN.`
- `Demasiados intentos. Intenta de nuevo en N segundos.` Aparece tras 5 fallos del mismo usuario e IP; el bloqueo dura un minuto.

Quien ya tiene sesión y abre `/login` va al inicio de su rol. No existe "recordarme" ni recuperación de contraseña.

### `POST /logout`

Sin campos. Cierra la sesión y redirige a `/login`. Debe ser un formulario `POST`, no un enlace.

### Usuario en las vistas

| Expresión | Valor |
|---|---|
| `auth()->user()->nick` | Usuario |
| `auth()->user()->nombre` | Nombre; puede estar vacío |
| `auth()->user()->categoria` | `"ADMIN"` o `"ALMACEN"`, en texto |
| `auth()->user()->rol()` | `App\Enums\Rol` o `null`. Es un método, no una propiedad |
| `auth()->user()->esAdmin()` | `true` o `false` |

## 4. Buscador JSON de productos

`GET /productos/buscar` · ADMIN y ALMACEN

Es el buscador de Traslados y sirve para cualquier pantalla que permita elegir un producto de un almacén.

### Parámetros

| Parámetro | Reglas | Descripción |
|---|---|---|
| `q` | Obligatorio, máximo 100 | Uno o varios términos separados por `;` |
| `almacen` | Opcional, solo dígitos, máximo 32 | Cuenta del almacén, p. ej. `20801`. Vacío: busca en todos |

### Cómo busca

- `ajinomen;gallina` devuelve los productos que cumplen **todos** los términos, en cualquier orden.
- Un espacio no separa términos: `ajinomen gallina` busca esa frase exacta.
- Cada término se busca dentro de la descripción o de los códigos. El número de cuenta debe escribirse completo.
- En la descripción no distingue mayúsculas ni tildes.
- Se ignoran los términos vacíos o repetidos, y los que pasen de 8.

### Respuesta 200

Un arreglo ordenado por descripción. Sin coincidencias devuelve `[]`, no un error.

```http
GET /productos/buscar?q=ajinomen%3Bgallina&almacen=20801
Accept: application/json
```

```json
[
  {
    "noreg": 1363,
    "cuenta": "2080100000053",
    "codigo": "",
    "descripcion": "Ajinomen Gallina 50g",
    "precio": "4.5",
    "stock": "2",
    "unidad": "NIU",
    "almacen": "Market Campo Verde"
  }
]
```

Los valores son ilustrativos.

| Campo | Tipo | Significado |
|---|---|---|
| `noreg` | entero | **Identificador que se envía** en `origen` y `destino` |
| `cuenta` | texto | Cuenta del producto en el sistema legacy |
| `codigo` | texto | Código de barras; puede ser `""` |
| `descripcion` | texto | Nombre del producto |
| `precio` | texto decimal | Precio de venta |
| `stock` | texto decimal | Stock actual; puede ser negativo |
| `unidad` | texto | Unidad, p. ej. `NIU`; puede ser `""` |
| `almacen` | texto | Nombre del almacén |

`precio` y `stock` son textos para no perder decimales. Conviértanlos con `Number()` solo para mostrarlos.

**Máximo 50 resultados**, sin paginación ni aviso de que hay más. Si llegan exactamente 50, sugieran afinar la búsqueda.

### Errores

| Código | Caso | Mensaje |
|---|---|---|
| 422 | `q` vacío o solo espacios | `El campo búsqueda es obligatorio.` |
| 422 | `q` de más de 100 caracteres | `El campo búsqueda no debe tener más de 100 caracteres.` |
| 422 | `almacen` con letras | `El formato del campo almacén no es válido.` |
| 401 / 403 | Sin sesión o sin permiso | Ver [reglas comunes](#2-reglas-comunes) |

### Recomendaciones

- Codifiquen el texto con `encodeURIComponent`: el `;` debe viajar como `%3B`.
- Esperen 250 ms entre teclas y pidan al menos 2 caracteres.
- Descarten las respuestas que lleguen después de una búsqueda más reciente.

[public/js/traslado.js](../public/js/traslado.js) ya hace las tres cosas.

### Los otros buscadores

Reciben solo `q` (obligatorio, máximo 100), **no separan por `;`** y usan otros nombres de campo:

| Ruta | Roles | Alcance | Máximo | Campos |
|---|---|---|---|---|
| `/ajuste-stock/productos` | ADMIN, ALMACEN | Almacén `20801` | 50 | `noreg`, `producto`, `detalle`, `unidad`, `cantidad` (texto) |
| `/movimientos/productos` | ADMIN | Almacén `20801` | 15 | `noreg`, `detalle`, `codigo`, `unidad`, `stock` (texto) |
| `/almacen/productos` | ADMIN | Todos los productos | 15 | `noreg`, `detalle`, `codigo`, `unidad`, `stock` (número), `costo` (número) |

Buscan el texto dentro de la descripción o los códigos alternos; el código principal y la cuenta deben coincidir completos. En estos tres, `unidad` puede ser `null`. `/movimientos/productos` rechaza emojis y similares con 422: `El texto contiene caracteres que el sistema no puede guardar.`

## 5. Traslados y almacenes

### `GET /traslados`

| Variable | Contenido |
|---|---|
| `$almacenes` | Lista de `cuenta`, `nombre`, `productos` (entero) y `stock` (texto) |
| `$hoy` | Fecha actual, `AAAA-MM-DD` |
| `$envio` | UUID para el campo oculto |

### `POST /traslados`

Pasa una cantidad de un producto a otro. El usuario sale de la sesión; no se envía.

| Campo | Reglas | Mensajes |
|---|---|---|
| `envio` | Obligatorio, UUID | *(general)* · `Este traslado ya fue enviado. Busca el producto y revisa su stock antes de repetirlo.` |
| `origen` | Obligatorio, `noreg` del producto | `Selecciona el producto de origen.` · *(general)* si no es entero positivo |
| `destino` | Obligatorio, distinto de `origen` | `Selecciona el producto de destino.` · `El producto de origen y el de destino deben ser distintos.` |
| `cantidad` | Obligatorio, mayor que 0, hasta 4 decimales, máximo 999999 | `Ingresa la cantidad.` · `La cantidad debe ser mayor que cero.` · `La cantidad admite hasta 4 decimales.` |
| `fecha` | Obligatorio, no futura | `La fecha no puede ser posterior a hoy.` · *(general)* si falta o tiene otro formato |

**Errores al grabar:**

| Campo | Mensaje |
|---|---|
| `cantidad` | `Stock insuficiente de {producto}: hay {stock} y se quiere trasladar {cantidad}.` |
| `origen` o `destino` | `El producto seleccionado no existe o no es un producto.` |
| `origen` o `destino` | `El producto seleccionado no pertenece a ningún almacén.` |
| `origen` | `Otro usuario está grabando movimientos en este momento. Vuelve a intentarlo.` |

**Si graba:** redirige a `/traslados` con `exito` = `Traslado registrado: DUAL {número}.`

Los campos `origen_nombre`, `origen_info`, `destino_nombre` y `destino_info` son opcionales. El servidor no los usa: solo permiten volver a mostrar la selección con `old()` tras un error.

### `GET /almacenes`

Entrega `$almacenes`, con el mismo formato que en Traslados. Hoy existe un solo almacén: `20801 Market Campo Verde`.

## 6. Ajuste de stock

### `GET /ajuste-stock`

Entrega `$cuentaStock` (`20801`) y `$contrapartida` (`3707`). Después la pantalla trabaja con JSON.

### `POST /ajuste-stock`

Recibe el stock **contado**, no la diferencia.

| Campo | Reglas | Mensajes |
|---|---|---|
| `producto` | Obligatorio, `noreg` del producto | `Selecciona un producto de la lista.` · *(general)* si no es entero positivo |
| `stock` | Obligatorio, 0 o más, hasta 4 decimales, máximo 999999 | `Ingresa la cantidad de stock contada.` · `El stock contado no puede ser negativo.` · `La cantidad admite hasta 4 decimales.` |

**Respuesta 201:**

```json
{
  "dual": 900,
  "noregs": [900, 901],
  "tipo": "salida",
  "diferencia": "-6.000000",
  "stock_anterior": "10.000000",
  "stock_nuevo": "4.000000",
  "message": "Ajuste registrado (salida 6): stock 10 → 4.",
  "url": "http://localhost/registros/900"
}
```

`tipo` es `sobrante` o `salida`. `url` es `null` para ALMACEN, que no puede ver el registro.

**Errores al grabar:**

| Código | Mensaje |
|---|---|
| 422, `producto` | `El producto no existe o no pertenece a la cuenta de stock 20801.` |
| 422, `stock` | `El stock ya es {stock}: no hay nada que ajustar.` |
| 409, solo `message` | `Otro usuario está modificando este producto. Vuelve a intentarlo.` |

Esta pantalla no usa `envio`. Desactiven el botón mientras se espera la respuesta.

## 7. Salidas y entradas

Solo ADMIN. Comparten la vista, los campos y los mensajes; cambian el movimiento y el límite de productos.

| | Salidas | Entradas |
|---|---|---|
| Valor de `movimiento` | `merma` | `entradas` |
| Máximo de productos | 100 | 20 |
| Mensaje `exito` | `Salida registrada: DUAL {número}.` | `Entrada registrada: DUAL {número}.` |

### `GET /salidas` y `GET /entradas`

| Variable | Contenido |
|---|---|
| `$tipo` | `salida` o `entrada` |
| `$titulo` | `Salidas` o `Entradas` |
| `$turnos` | Código y nombre: `[0 => 'Mañana']` |
| `$movimientos` | Clave y datos: `['merma' => ['nombre' => 'Merma', 'cuenta' => '593109']]` |
| `$maximo` | Máximo de productos |
| `$hoy`, `$envio` | Igual que en Traslados |

Armen las listas de turno y movimiento con estas variables, sin valores fijos.

### `POST /salidas` y `POST /entradas`

| Campo | Reglas | Mensajes |
|---|---|---|
| `envio` | Obligatorio, UUID | *(general)* · `Esta operación ya fue enviada. Revisa en Registro si se grabó antes de repetirla.` |
| `documento` | Obligatorio, máximo 16; letras, números, `.`, `_`, `/` y `-`, sin espacios | `Ingresa el Nº de documento.` · `El Nº de documento solo admite letras, números, guion, punto y barra.` · *(general)* por largo |
| `fecha` | Obligatorio, no futura | `La fecha no puede ser posterior a hoy.` · *(general)* si falta o tiene otro formato |
| `turno` | Obligatorio, una clave de `$turnos` | *(general)* |
| `movimiento` | Obligatorio, una clave de `$movimientos` | *(general)* |
| `texto` | Opcional, máximo 100 | `El texto contiene caracteres que el sistema no puede guardar.` (emojis, saltos de línea) |
| `items` | De 1 producto al máximo de la pantalla | `Agrega al menos un producto.` · `Se permiten como máximo {máximo} productos por operación.` |
| `items[n][producto]` | Obligatorio, `noreg` del producto | *(general)* |
| `items[n][cantidad]` | Obligatorio, mayor que 0, hasta 4 decimales, máximo 999999 | `La cantidad debe ser mayor que cero.` · `La cantidad admite hasta 4 decimales.` · *(general)* si falta o no es número |

**Errores al grabar:**

| Campo | Mensaje |
|---|---|
| `items.n.cantidad` (solo salidas) | `Stock insuficiente de {producto}: hay {stock} y se quiere retirar {cantidad}.` |
| `items.n.producto` | `El producto seleccionado no existe o no es un producto.` |
| `items.n.producto` | `El producto seleccionado no pertenece al almacén.` |
| `items` | `Otro usuario está grabando movimientos en este momento. Vuelve a intentarlo.` |

**Si graba:** redirige a `/registros/{noreg}` con el mensaje `exito`. Si un producto falla, no se graba ninguno.

- Si un producto se repite, sus cantidades se suman.
- `items[n][nombre]` e `items[n][info]` son opcionales y solo sirven para volver a mostrar la lista con `old()`.
- Una entrada con 20 productos puede tardar unos 11 segundos. Desactiven el botón y muestren "Grabando…".

## 8. Almacén (pantalla anterior)

Solo ADMIN. Registra salidas y sobrantes sin número de documento. Para entradas con documento se usa `/entradas`.

### `GET /almacen/nuevo`

Entrega `$tipos` (cada uno con `->value` y `->etiqueta()`) y `$usuario`, el último responsable escrito.

### `POST /almacen`

| Campo | Reglas | Mensajes |
|---|---|---|
| `tipo` | Obligatorio: `salida` o `sobrante` | *(general)* |
| `usuario` | Obligatorio, máximo 32; letras, números, espacio, `.`, `_` y `-` | *(general)* |
| `items` | De 1 a 100 productos | `Agrega al menos un producto.` · `El campo productos no debe tener más de 100 elementos.` |
| `items[n][producto]` | Obligatorio, `noreg` | *(general)* |
| `items[n][cantidad]` | Obligatorio, mayor que 0, hasta 4 decimales, máximo 999999 | `La cantidad debe ser mayor que cero.` · `La cantidad admite hasta 4 decimales.` |

**Errores al grabar:** los de salidas sobre stock y producto inexistente. Si hay bloqueo, en `items`: `Otro usuario está modificando uno de los productos. Vuelve a intentarlo.`

**Si graba:** redirige a `/registros/{noreg}` con `exito` = `Movimiento de almacén registrado.`

Esta pantalla **no tiene** protección contra doble envío. Desactiven el botón al enviar.

## 9. Consultas: cuentas, registro y estado

Solo ADMIN. Todos los filtros son opcionales y van en la URL. Sus errores usan los [mensajes generales](#mensajes-generales).

### `GET /cuentas`

| Parámetro | Reglas |
|---|---|
| `q` | Máximo 100. Busca en descripción, código y cuenta; no separa por `;` |
| `tipo` | `productos` (por defecto), `cuentas` o `todos` |
| `page` | Página; 25 filas por página, con total |

Entrega `$cuentas` (paginador), `$q` y `$tipo`.

### `GET /cuentas/{cuenta}`

`{cuenta}` es el `NOREG`. Entrega `$cuenta`, `$movimientos` (25 por página, sin total) y `$hijas` (hasta 200; vacío si es un producto). Responde 404 si no existe o no es un número.

### `GET /registros`

| Parámetro | Reglas |
|---|---|
| `desde` | `AAAA-MM-DD` |
| `hasta` | `AAAA-MM-DD`, igual o posterior a `desde` |
| `numop` | Nº de documento exacto, máximo 16 |
| `q` | Texto en el detalle, máximo 100 |
| `sesion` | Tipo de sesión, de 0 a 99. `3` = almacén; `30` = traslados |
| `page` | Página; 50 filas por página, sin total |

Sin fechas ni documento muestra los últimos 30 días. Buscar texto en un rango largo es lento; conviene pedir un rango corto.

El Nº de documento de Salidas y Entradas se guarda dentro del detalle, como en el legacy. Se encuentra con `q`, no con `numop`.

Entrega `$registros` (paginador) y los filtros `$desde`, `$hasta`, `$numop`, `$q` y `$sesion`.

### `GET /registros/{registro}`

`{registro}` es el `NOREG`. Entrega `$registro` y `$lineas`, con todas las líneas de la misma operación (máximo 500). Responde 404 si no existe.

### `GET /` y `GET /estado`

`/` entrega `$estado` a la vista. `/estado` devuelve los mismos datos en JSON, con 200 si hay conexión o 503 si no la hay:

```json
{
  "conectado": false,
  "conexion": "firebird",
  "base": null,
  "charset": null,
  "ods": null,
  "fecha_servidor": null,
  "error": "No se pudo conectar con la base de datos."
}
```

Con `APP_DEBUG=true`, `error` contiene el detalle técnico. No lo muestren al usuario.

## 10. Menú, permisos y estilos

La rama `feature/frontend` ya está unida y sus diferencias con el backend están resueltas.

### Menú

[config/acceso.php](../config/acceso.php) define el menú. El rol se lee de `auth()->user()->categoria`.

| Enlace | Ruta | Roles |
|---|---|---|
| Estado | `estado` | ADMIN |
| Cuentas | `cuentas.index` | ADMIN |
| Registros | `registros.index` | ADMIN |
| Salidas | `salidas.create` | ADMIN |
| Entradas | `entradas.create` | ADMIN |
| Movimiento rápido | `almacen.create` | ADMIN |
| Traslados | `traslados.create` | ADMIN, ALMACEN |
| Ajuste de stock | `ajuste.index` | ADMIN, ALMACEN |
| Almacenes | `almacenes.index` | ADMIN, ALMACEN |

Al agregar una pantalla hay que declararla en dos lugares, con los mismos roles:

1. `routes/web.php`, que es el control de acceso real.
2. `config/acceso.php`: en `roles`, porque el layout responde 403 a las páginas que no figuran ahí, y en `menu` si lleva enlace.

`tests/Feature/RolesTest.php` falla si los dos archivos no coinciden.

### Estilos

| Archivo | Contenido |
|---|---|
| Bootstrap 5.3.3 y Bootstrap Icons 1.11.3 | Base del diseño. Se cargan desde `cdn.jsdelivr.net` y necesitan internet |
| `public/css/app.css` | Colores, cabecera, botones, paneles y tablas |
| `public/css/movimientos.css` | Formularios de Salidas, Entradas y Traslados, buscador, filtros y paginación |

`movimientos.css` se carga al final, así que no debe redefinir lo que ya está en `app.css`.
