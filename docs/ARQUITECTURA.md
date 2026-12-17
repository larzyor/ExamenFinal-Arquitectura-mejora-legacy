# Arquitectura: mejora del sistema de inventarios de Market Campo Verde

| | |
|---|---|
| **Etapa** | 0: evaluación de la arquitectura. Actualizado al terminar la etapa 3 (buscador, traslados y almacenes) |
| **Decisión** | Mantener **MVC por capas** en un solo despliegue de Laravel 12 sobre la base Firebird existente |
| **Fecha** | 2026-12-17 |
| **Evidencia** | Código de la rama `backend` y consultas `SELECT` a la base de trabajo (Firebird 3.0.14) |

Los tiempos de este documento se midieron en el PC de desarrollo. Sirven para comparar operaciones entre sí; en un hosting barato serán mayores.

## 1. Conclusión

La arquitectura actual (Controladores → Servicios → Firebird) **sirve para los cuatro requisitos y no hace falta cambiarla**. Lo que falta son funcionalidades dentro de esa estructura, no otra estructura.

Tres hechos condicionan las siguientes etapas:

1. **El cuello de botella es un trigger del legacy, no PHP.** Cada línea grabada en la cuenta `5932` tarda unos 0,56 s, porque el trigger suma sus 234 608 movimientos. Ninguna de las arquitecturas comparadas lo evita.
2. **El login usa los usuarios del legacy** (`FBUSERSV4`) desde la etapa 1. En la base de trabajo (`STORE_TRABAJO.FDB`) ya hay un usuario de prueba con categoría `ALMACEN`, creado a mano.
3. **Muchos hostings compartidos no ofrecen Firebird ni `pdo_firebird`.** Hay que confirmarlo antes de contratar.

## 2. Requisitos frente al estado actual

| Requisito | ¿La arquitectura lo permite? | Estado del código | Qué falta |
|---|---|---|---|
| **(a)** Login legacy y roles ADMIN / ALMACEN | Sí: proveedor de usuarios propio y middleware de rol | **Hecho en la etapa 1.** `UsuarioLegacyProvider` valida contra `FBUSERSV4` y el middleware `rol` protege las rutas | Crear el mismo usuario `ALMACEN` en `STORE_PRUEBAS.FDB` para la prueba automática del login |
| **(b)** Salidas y entradas desde celular o tablet | Sí: Blade adaptable y JS ligero | **Hecho en la etapa 2.** Pantallas Salidas y Entradas, solo para ADMIN, en una columna y con protección contra doble envío | Probarlo en un celular real |
| **(c)** Traslados con buscador por `;` | Sí: un servicio más, con la misma transacción | **Hecho en la etapa 3.** Pantallas Traslados y Almacenes, y un buscador JSON, para ADMIN y ALMACEN | Probarlo en un celular real |
| **(d)** Registros compatibles, solo `INSERT` en `REGISTRO` | Sí: la escritura está concentrada en dos servicios | **Cumplido en salidas, entradas, traslados, sobrantes y ajuste.** Salidas y traslados se comparan en las pruebas con muestras reales del legacy | Confirmar los supuestos de la sección 9 |

Al terminar la etapa 3 pasan 303 pruebas unitarias, 74 de funcionalidad y las de integración, que corren solo contra `STORE_PRUEBAS.FDB`. Se omite una: el login con un usuario `ALMACEN`, que existe en la base de trabajo pero todavía no en esa copia.

## 3. Decisión: MVC por capas

```mermaid
flowchart TD
    N["Navegador: celular, tablet o PC"] -->|HTTPS| R["Rutas + middleware<br/>sesión y rol"]
    R --> C["Controladores<br/>validan la petición y responden"]
    C --> V["Vistas Blade + JS ligero"]
    C --> S["Servicios<br/>reglas de negocio y transacción"]
    C -->|solo lectura| M["Modelos Cuenta y Registro"]
    S -->|"INSERT en REGISTRO"| F[("Firebird 3<br/>base del legacy")]
    M --> F
    F -.->|"triggers RECALCULO_*"| F
    L["Sistema legacy de escritorio"] --> F
```

| Capa | Responsabilidad | No debe |
|---|---|---|
| Rutas y middleware | Exigir sesión y rol | Contener reglas de negocio |
| Controladores | Validar, llamar a un servicio, devolver vista o JSON | Escribir en la base ni armar líneas de `REGISTRO` |
| Servicios (`app/Services`) | Abrir la transacción, bloquear productos, validar stock e insertar | Conocer HTTP o HTML |
| Modelos (`Cuenta`, `Registro`) | Consultas y filtros de lectura | Grabar |
| `app/Database` | Adaptar Laravel a Firebird, incluidas las transacciones reales | Contener reglas de inventario |

**Por qué es la adecuada aquí:**

- **Cuesta poco.** Es una sola aplicación PHP: no necesita procesos residentes, colas, Redis ni Node en el servidor.
- **Conserva la atomicidad.** Un movimiento se graba completo o no se graba, con una sola transacción de base de datos.
- **Protege la compatibilidad.** El formato del legacy está en un solo lugar (`LineasMovimiento`), sin dependencia de la base y con pruebas.
- **Ya funciona.** Cambiar de arquitectura obligaría a rehacer código probado sin cubrir ningún requisito adicional.

### Dónde encaja lo pendiente

| Pieza | Capa |
|---|---|
| Lectura de `FBUSERSV4` y comparación con `LegacyCipher` (hecho) | `app/Auth/UsuarioLegacyProvider` |
| Permisos: ADMIN todo; ALMACEN solo ajuste, traslados y almacenes (hecho) | Middleware `rol` en grupos de rutas |
| Salidas y entradas con documento (hecho) | `MovimientoController` + `RegistrarMovimiento` + `DocumentoMovimiento` |
| Traslados (hecho) | `TrasladoController` + `RegistrarMovimiento::trasladar` + `LineasTraslado` |
| Búsqueda por `;` y lista de almacenes (hecho) | `CatalogoAlmacenes`, con consultas directas |

Ocultar un enlace del menú no es control de acceso: el rol se comprueba siempre en el servidor.

## 4. Alternativas comparadas

| Criterio | **MVC por capas** | MVP | Microservicios |
|---|---|---|---|
| Despliegue en hosting barato | Una aplicación | Una aplicación | Varios servicios, red interna y supervisión |
| Memoria y procesos | Los de PHP | Similares a MVC | Se multiplican por servicio |
| Peticiones de red por operación | Navegador → app → base | Igual | Se suman llamadas entre servicios |
| Movimiento atómico en `REGISTRO` | Una transacción | Una transacción | Requiere que un solo servicio sea dueño de la base, o transacciones distribuidas |
| Ajuste a Laravel 12 | Nativo | Hay que añadir presentadores e interfaces de vista | Hay que añadir API, autenticación entre servicios y versionado |
| Pruebas de las reglas | En servicios, sin HTTP | En servicios; además, presentadores | Además, contratos y fallos de red |
| Trabajo para el equipo | Solo lo pendiente | Reescribir pantallas | Reescribir y operar el conjunto |
| **Resultado** | **Elegida** | Descartada | Descartada |

**MVP (Modelo-Vista-Presentador).** Un presentador intermedia entre la vista y el modelo y decide qué se muestra. Es útil en interfaces con mucho estado, como las de escritorio. En una web renderizada en el servidor, cada petición empieza de cero y Blade ya es una vista casi pasiva. El presentador repetiría el trabajo del controlador, con más clases y la misma velocidad. La separación que MVP busca ya la dan los servicios.

**Microservicios.** Permiten escalar y desplegar partes por separado, algo que este caso no necesita: hay un cliente, un equipo pequeño y una sola base. Todos los servicios dependerían de las mismas tablas y triggers, por lo que el cuello de botella seguiría igual y se sumaría latencia de red.

**Otras opciones descartadas:**

- **SPA (React o Vue) con API:** más JavaScript que descargar y ejecutar en celulares, y un proyecto más que mantener. Basta con Blade y `fetch` para el buscador.
- **PHP sin framework:** arranca con menos carga, pero habría que rehacer sesión, CSRF, validación y pruebas.

### Cuándo revisar la decisión

- Si otro sistema, como una tienda en línea, necesita consumir el inventario: añadir una API en esta misma aplicación.
- Si aparecen varios locales con bases separadas.
- Si hace falta trabajar sin conexión: evaluar una PWA.

## 5. Restricciones del legacy

- **Escritura:** solo `INSERT` en `REGISTRO`. Nunca `UPDATE` ni `DELETE`, y nunca escribir en `CUENTAS`. Un error se corrige con un movimiento compensatorio.
- **Stock y saldos:** los calcula el trigger `RECALCULO_R_INSERTAR`. La aplicación no los actualiza.
- **Operación:** las líneas comparten `DUAL` y su `MONTO` suma cero. Las entradas antiguas del legacy redondean a veces la contrapartida a dos decimales; la aplicación cuadra exacto.
- **Numeración:** `NOREG` y `DUAL` salen del generador `GENNROREG`, nunca de `MAX(NOREG) + 1`.
- **Decimales:** `NUMERIC(16,6)`, tratados como texto con `bcmath`, sin `float` en los cálculos que se graban. También en los filtros: `pdo_firebird` lee un entero como millonésimas al compararlo con estas columnas (5 pasa a ser 0,000005).
- **Transacción:** una por operación, con el producto bloqueado mediante `WITH LOCK` antes de validar el stock.
- **Usuarios:** `FBUSERSV4` se usa solo para leer. `NICK` es la clave primaria y `CATEGORIA` define el rol.
- **Esquema:** la aplicación no ejecuta migraciones contra la base del legacy.

Formato real de una entrada en el legacy, que servirá de modelo:

| Línea | `ULINK` | `CANTIDAD` | `DETALLE` |
|---|---|---|---|
| Contrapartida | `5932` | −53 | `Entradas  53 NIU 8809467122087;` |
| Producto | producto | +53 | `Stock Entradas  -53.00 NIU 8809467122087;` |

## 6. Riesgos

### Prioridad alta

| Riesgo | Evidencia | Mitigación |
|---|---|---|
| **Entradas con muchos productos superan el tiempo de respuesta** | Unos 0,56 s por línea en `5932`; 10 productos tardan 5,7 s. Las mermas no tienen este problema: 10 productos, 0,15 s | Las entradas se limitan a 20 productos, unos 11 s. Volver a medir en el servidor definitivo |
| **Bloqueo entre usuarios y con las ventas del legacy** | Los triggers actualizan `5932`, `20801` y sus cuentas superiores, comunes a todos. La transacción espera sin límite (`lock_timeout = -1`) y luego puede fallar por conflicto | Transacciones cortas, reintento limitado (2 o 3 veces) y aviso claro. Comprobar que Laravel reconoce el error de conflicto de Firebird como reintentable |
| **El hosting no admite Firebird** | La aplicación exige `pdo_firebird`, `bcmath` y PHP 8.3 | Verificar antes de contratar (sección 8) |
| **Nadie puede entrar como ALMACEN en producción** | La base original tiene 1 usuario `ADMIN` y 6 `VENDEDOR`. El de prueba existe solo en la copia de trabajo | La aplicación no crea usuarios: el administrador debe crearlo desde el legacy |
| **Claves débiles** | El cifrado del legacy es una sustitución reversible, no un hash | HTTPS obligatorio, límite de intentos (ya existe), no registrar ni mostrar `CLAVE`, y copias de la base protegidas |

### Prioridad media

| Riesgo | Evidencia | Mitigación |
|---|---|---|
| **Movimiento duplicado** por doble toque o red lenta | Resuelto en Salidas, Entradas y Traslados con un identificador por envío. La pantalla Almacén no lo tiene | Retirar la pantalla Almacén o añadirlo |
| **Autoría poco fiable** | En la pantalla Almacén, el responsable es un texto libre. Salidas y Entradas usan el usuario de la sesión | Retirar la pantalla Almacén o tomar `NICK` de la sesión |
| **Acceso total a la base** | `.env.example` propone conectarse como `SYSDBA` | Usuario de Firebird con permisos mínimos, probado antes en una copia porque intervienen triggers y `WITH LOCK` |
| **Stock negativo** | 353 productos de `20801` ya están en negativo, y la aplicación rechaza salidas sin stock | Regularizarlos con ajuste de stock antes de empezar |

## 7. Recomendaciones de rendimiento

### Mediciones

| Operación | Tiempo | Lectura |
|---|---|---|
| Buscar productos por uno o varios términos, sin distinguir tildes | 11–14 ms | Suficiente: son 3 465 productos |
| Abrir una conexión a Firebird local | 32 ms | Se paga en cada petición |
| Últimos 30 días de `REGISTRO` | 29 ms | Mantener el límite por defecto |
| Buscar texto en `REGISTRO` en casi dos años | 1 566 ms | Exigir un rango de fechas corto |
| Suma del trigger para `3707` (364 movimientos) | 2–5 ms | El ajuste de stock es rápido |
| **Insertar una línea en `5932` (234 608 movimientos)** | **≈ 560 ms** | **Principal límite del sistema** |
| Insertar una línea en `593109` Mermas (103 movimientos) | ≈ 2 ms | Sin límite práctico |
| Insertar la línea del producto | ≈ 11 ms | Sin límite práctico |

### En la aplicación

1. **Reducir las líneas contra `5932`.** Una sola contrapartida por operación, en vez de una por producto, dejaría el coste en unos 0,56 s fijos. Cambia el formato del legacy, así que solo debe hacerse si el cliente lo aprueba.
2. **Trasladar de producto a producto**, sin pasar por `5932`. Las dos líneas suman cero entre sí y evitan el trigger costoso.
3. **Conservar los listados acotados:** columnas explícitas, `limit` y `simplePaginate`, sin contar las 606 474 filas de `REGISTRO`.
4. **Evitar `MAX(NOREG)`:** tarda unos 850 ms porque el índice es ascendente.
5. **Cargar las relaciones por adelantado** con `with()`, como ya se hace, para no lanzar una consulta por fila.
6. **Mantener el buscador con espera entre teclas** (250 ms) y exigir al menos 2 caracteres.
7. **No guardar el stock en caché:** el legacy lo modifica en cualquier momento.

### En el despliegue

```bash
composer install --no-dev --optimize-autoloader
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

- Estos comandos se repiten en cada despliegue y después de cada cambio en `.env`.
- **OPcache activo.** Es la mejora más importante para PHP en un servidor lento. En el PC de desarrollo está desactivado en `php.ini`.
- `APP_ENV=production`, `APP_DEBUG=false` y `LOG_LEVEL=warning`.
- `SESSION_DRIVER=file`, `CACHE_STORE=file` y `QUEUE_CONNECTION=sync`, como propone `.env.example`. Así no se crean tablas en la base.
- CSS y JS como archivos estáticos con compresión y caché del navegador.

### En Firebird

Requieren autorización del cliente y una prueba previa en una copia:

- **Aumentar la caché de páginas.** Hoy son 2 048 páginas de 4 KB, unos 8 MB para una base de 208 MB.
- **No modificar los triggers.** Es la solución de fondo para `5932`, pero afecta al sistema legacy y queda fuera de este proyecto.

## 8. Dónde alojarlo

La regla es **poner la aplicación junto a la base**. Un movimiento de *n* productos hace unas 2 + 5*n* consultas. Con 80 ms de latencia hasta una base remota, 15 productos añadirían unos 6 s.

| Opción | Valoración |
|---|---|
| **PC o servidor de la tienda, publicado por túnel seguro o VPN** | **Recomendada** si el legacy sigue funcionando en la tienda: usa la base en vivo y no expone Firebird. Depende de la luz e internet del local |
| **VPS económico con PHP y Firebird** | Adecuada si el legacy también puede conectarse a ese servidor |
| **Hosting compartido con base remota** | No recomendada: puede faltar `pdo_firebird`, suma latencia y obliga a exponer el puerto 3050 |

No se debe trabajar con dos copias de la base: el stock de la web y el del legacy se separarían.

**Antes de contratar, confirmar:** PHP 8.3 con `pdo_firebird`, `bcmath` y OPcache; Firebird 3 instalado o instalable; HTTPS; acceso SSH; tiempo máximo de ejecución; y copias de seguridad automáticas.

## 9. Decisiones

### Confirmadas

| Tema | Decisión |
|---|---|
| Traslado | Entre productos (cuentas `LINK`) del mismo almacén, porque solo existe `20801` |
| Formato del traslado | El de `traslados.xlsx`, que se conserva fuera del repositorio: 3 líneas con `TIPO_SESION = 30` y `DUAL` = `NOREG` de la primera. Las líneas de producto llevan el precio de costo y `PU` = precio de venta |
| `PRODUCTO` en los traslados | `NULL` en las tres líneas. Así la columna calculada `UNIDADPRODUCTO` queda vacía, como en la muestra |
| Usuario `ALMACEN` | La aplicación solo lee `FBUSERSV4` y no crea usuarios |
| `TURNO` | `0` en salidas y traslados nuevos, como en `salidas.xlsx`. El ajuste de stock existente no cambia |
| Buscador | `leche;gloria` exige todos los términos, en cualquier orden, en la descripción o el código |
| Zona horaria | `America/Lima` |
| Salidas, Entradas y Almacén | Solo `ADMIN` |
| Formato de salidas y entradas | `DUAL` se toma antes de las líneas y ninguna lo usa como `NOREG`. Mermas contra `593109`, entradas contra `5932`. `DETALLE` lleva movimiento, texto libre y Nº de documento |

### Supuestos

No hay una muestra del legacy que los confirme:

- **Entradas con Nº de documento:** la línea de stock escribe la cantidad como `-53.00`, igual que las entradas antiguas sin documento.
- **`DETALLE`:** se guarda completo y se recorta a 250 caracteres, el tamaño de la columna según `RDB$FIELDS`. La línea de stock de salidas y entradas se corta a 64, como en la muestra.
- **Precio en los traslados:** `PU` es el precio de venta del producto de origen en las tres líneas. En la muestra, ambos productos cuestan lo mismo.

### Pendientes

| # | Pregunta | Por qué importa | Propuesta |
|---|---|---|---|
| 1 | ¿Se acepta una sola contrapartida por operación? | Reduce mucho el tiempo de salidas y entradas | Mantener una por producto hasta tener respuesta |
| 2 | ¿Dónde estará la base en producción? | Define el hosting | Junto al legacy, en la tienda |

## 10. Siguientes etapas

Cada una empieza después de confirmar la anterior:

1. Login con `FBUSERSV4`, roles y zona horaria. **Hecha.**
2. Entradas y salidas desde celular: estilos, doble envío y límite de productos. **Hecha.**
3. Buscador por `;`, traslados y almacenes. **Hecha.**
4. Pruebas de compatibilidad y concurrencia en `STORE_PRUEBAS.FDB`.
5. Despliegue y medición en el servidor definitivo.
