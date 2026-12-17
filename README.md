# Mejora del sistema de inventarios de Market Campo Verde

Examen final de Arquitectura de Software. Aplicación web que lleva al navegador del celular, la tablet o la PC las operaciones de almacén del sistema de escritorio de Market Campo Verde: salidas, entradas, traslados y ajuste de stock.

Trabaja sobre **la misma base Firebird del sistema legacy**, con los mismos usuarios y el mismo formato de registros, para que ambos sistemas puedan convivir.

**Tecnología:** Laravel 12, PHP 8.3, Firebird 3 (`xgrz/firebird-support`), Blade y JavaScript sin framework.

## Requisitos

- PHP 8.3 o superior con `pdo_firebird`, `bcmath` y `mbstring`
- Composer 2
- Servidor Firebird 3 en ejecución (puerto 3050) y su librería cliente (`fbclient`)
- Una copia de la base del legacy (`.FDB`), que no se incluye en el repositorio

No hace falta Node: el CSS y el JavaScript propios son archivos estáticos en `public/`.

> **El diseño necesita internet.** Bootstrap y sus iconos se cargan desde un servidor externo (`cdn.jsdelivr.net`). Sin conexión, las pantallas pierden parte del formato y el menú no se despliega en el celular.

## Instalación

```bash
git clone https://github.com/larzyor/ExamenFinal-Arquitectura-mejora-legacy.git
cd ExamenFinal-Arquitectura-mejora-legacy
composer install
```

Crear el archivo `.env` a partir del ejemplo:

```bash
copy .env.example .env      # Windows (cmd o PowerShell)
cp .env.example .env        # Linux, macOS o Git Bash
```

Completar en `.env` la ruta de la base y la clave de Firebird (ver [la sección siguiente](#configuración-de-las-bases)). Luego:

```bash
php artisan key:generate
php artisan serve
```

Abrir <http://localhost:8000> e ingresar con un usuario del sistema legacy de categoría `ADMIN` o `ALMACEN`.

> **No ejecutar `php artisan migrate` ni `php artisan db:seed`.** La base ya tiene su estructura y sus datos, y los usuarios se leen de `FBUSERSV4`.

## Configuración de las bases

Se usan dos copias. La base original de la tienda no se usa durante el desarrollo.

| Base | Ruta | Uso | Se configura en |
|---|---|---|---|
| Trabajo | `C:/BD/store/STORE_TRABAJO.FDB` | La aplicación | `.env` |
| Pruebas | `C:/BD/store/STORE_PRUEBAS.FDB` | Las pruebas automáticas, incluidas las que escriben | `.env.testing` |

**`.env`** (base de trabajo):

```ini
DB_CONNECTION=firebird
DB_HOST=localhost
DB_PORT=3050
DB_DATABASE="C:/BD/store/STORE_TRABAJO.FDB"
DB_USERNAME=SYSDBA
DB_PASSWORD=
```

**`.env.testing`** (base de pruebas): copiar `.env` y cambiar o agregar estas líneas. Sin `DB_DATABASE_PRUEBAS`, las pruebas buscan la copia en `storage/firebird/STORE_PRUEBAS.FDB`.

```ini
DB_DATABASE="C:/BD/store/STORE_PRUEBAS.FDB"
DB_DATABASE_PRUEBAS="C:/BD/store/STORE_PRUEBAS.FDB"
```

`DB_PASSWORD` se completa solo en cada equipo. Los archivos `.env`, `.env.testing` y `.fdb` están en `.gitignore` y **nunca se suben**.

Las cuentas contables y los límites están en [config/inventario.php](config/inventario.php).

## Roles y permisos

El rol es la categoría del usuario en el legacy (`FBUSERSV4.CATEGORIA`). Se comprueba en el servidor en cada petición.

| Opción | ADMIN | ALMACEN | Otras categorías |
|---|:---:|:---:|:---:|
| Ajuste de stock | Sí | Sí | No |
| Traslados y buscador de productos | Sí | Sí | No |
| Almacenes | Sí | Sí | No |
| Salidas y entradas | Sí | No | No |
| Almacén (salidas y sobrantes sin documento) | Sí | No | No |
| Cuentas, registro y estado de la conexión | Sí | No | No |

Las demás categorías, como `VENDEDOR`, no pueden ingresar.

## Requisitos del caso

| | Requisito | Cómo se resolvió | Dónde |
|---|---|---|---|
| **a** | Login con los usuarios del legacy y roles ADMIN / ALMACEN | Valida contra `FBUSERSV4` con el cifrado original, solo en lectura. Los permisos se aplican por grupos de rutas | [UsuarioLegacyProvider](app/Auth/UsuarioLegacyProvider.php), [LegacyCipher](app/Support/LegacyCipher.php), [Rol](app/Enums/Rol.php), [VerificarRol](app/Http/Middleware/VerificarRol.php), [LoginController](app/Http/Controllers/Auth/LoginController.php) |
| **b** | Salidas y entradas desde celular o tablet | Formularios adaptables con Nº de documento, varios productos y protección contra doble envío | [MovimientoController](app/Http/Controllers/MovimientoController.php), [RegistrarMovimiento](app/Services/Almacen/RegistrarMovimiento.php), [vista](resources/views/movimientos/create.blade.php) |
| **c** | Traslados con buscador por `;` | `ajinomen;gallina` encuentra los productos que contienen todos los términos. Incluye la lista de almacenes | [TrasladoController](app/Http/Controllers/TrasladoController.php), [CatalogoAlmacenes](app/Services/Almacen/CatalogoAlmacenes.php), [LineasTraslado](app/Services/Almacen/LineasTraslado.php), [vista](resources/views/traslados/create.blade.php) |
| **d** | Registros compatibles con el legacy | Solo `INSERT` en `REGISTRO`, en una transacción y con suma cero. El stock lo actualizan los triggers del legacy | [LineasMovimiento](app/Services/Almacen/LineasMovimiento.php), [LineasTraslado](app/Services/Almacen/LineasTraslado.php), [AjustarStock](app/Services/Almacen/AjustarStock.php), [RegistrarMovimiento](app/Services/Almacen/RegistrarMovimiento.php) |

## Pruebas

| Suite | Qué comprueba | Base de datos | Comando |
|---|---|---|---|
| Unit | Cifrado, formato de los registros, cálculos y roles | No usa | `php artisan test --testsuite=Unit` |
| Feature | Login, permisos, formularios y respuestas JSON | Simulada | `php artisan test --testsuite=Feature` |
| Integration | Login, consultas y escritura reales en Firebird | `STORE_PRUEBAS.FDB` | `php artisan test -c phpunit.integration.xml` |

`php artisan test` ejecuta Unit y Feature: 377 pruebas superadas el 17/12/2026.

Integration está separada para no escribir por accidente:

- Requiere `.env.testing`, y las pruebas de escritura solo corren si la ruta de la base contiene `PRUEBAS`.
- Deshacen sus cambios al terminar, aunque el generador de números `GENNROREG` sí avanza.
- Si no hay conexión con la copia, se omiten. El login de ALMACEN también se omite si la copia no tiene un usuario de esa categoría.

## Arquitectura

MVC por capas en una sola aplicación Laravel:

```text
Navegador → Rutas y rol → Controladores → Servicios → Firebird (REGISTRO)
                               ↓                          ↓
                         Vistas Blade             Triggers del legacy
                                              (actualizan stock y saldos)
```

- **Controladores:** validan la petición y responden.
- **Servicios** (`app/Services`): contienen las reglas de inventario y son los únicos que graban.
- **Modelos** (`Cuenta`, `Registro`): solo lectura.

Se eligió frente a MVP y microservicios porque mantiene cada operación en una sola transacción y cuesta poco de alojar. La comparación, los riesgos, las mediciones y las opciones de despliegue están en [docs/ARQUITECTURA.md](docs/ARQUITECTURA.md).

Para trabajar en las pantallas, ver las rutas, campos y mensajes en [docs/API_FRONTEND.md](docs/API_FRONTEND.md).

## Supuestos

No se obtuvo respuesta a las consultas sobre el caso, así que el equipo adoptó estas decisiones:

| Tema | Supuesto |
|---|---|
| Rol | Es el valor de `FBUSERSV4.CATEGORIA` |
| Permisos de ALMACEN | Solo ajuste de stock, traslados y almacenes |
| Salidas y entradas | Solo ADMIN |
| Turno | "Mañana" se graba como `TURNO = 0` en salidas, entradas y traslados. El ajuste de stock y la pantalla Almacén conservan su valor anterior (`-1`) |
| Salidas | Son mermas, con contrapartida `593109` |
| Entradas | Contrapartida `5932` y un máximo de 20 productos por operación: en esa cuenta, el trigger del legacy tarda unos 0,56 s por línea |
| Traslados | Entre productos del mismo almacén, porque solo existe `20801 Market Campo Verde` |
| Precio en los traslados | Las tres líneas llevan el `PU` del producto de origen |
| Usuario ALMACEN | La aplicación no crea usuarios. El de prueba se creó a mano en la copia de trabajo (`STORE_TRABAJO.FDB`) |

## Equipo

- Salazar Ramos, Jhordy Antonio
- Alvarado Ichpas, Benny Joshua
- Yanac Osorio, Melor Smith
- Herrera Isidro, Franco Andre

**Docente:** Solís Bonifacio, Hubel

**Ramas:** `main` (integración), `backend`, `feature/frontend`, `bd` y `pruebas`.
