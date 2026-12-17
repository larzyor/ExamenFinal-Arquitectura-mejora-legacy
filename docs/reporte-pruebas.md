# Reporte de pruebas – Examen final Arquitectura de Software

**Responsable:** Melor-Smith (rol 4: pruebas unitarias) · **Fecha:** 2026-12-17

## 1. Cómo se ejecutan

| Suite | Comando | Base de datos |
|---|---|---|
| Unit + Feature | `php artisan test` | No toca ninguna base |
| Integración | `php artisan test -c phpunit.integration.xml` | Solo `storage/firebird/STORE_PRUEBAS.FDB`, configurada en `.env.testing` (no se sube) |

Las pruebas de escritura se omiten solas si la ruta de la base no contiene `PRUEBAS`. El usuario ALMACEN de prueba se crea en la copia con `docs/bd/sql/crear-usuario-almacen-prueba.sql`.

## 2. Qué se prueba, por requisito del caso

| Requisito | Prueba | Qué demuestra |
|---|---|---|
| a) Login con el usuario y la clave del sistema anterior | `tests/Unit/LegacyCipherContraPascalTest.php` | El cifrado PHP es idéntico a `cifrado.pas`: lee las dos tablas del fuente Pascal y compara los 95 caracteres ASCII imprimibles, al cifrar y al descifrar |
| a) Roles ADMIN y ALMACEN | `tests/Integration/RolesYBuscadorUsuariosRealesTest.php` | Con usuarios **reales** de `FBUSERSV4` (login por `/login`): ADMIN entra a las 9 pantallas; ALMACEN solo a ajuste de stock, traslados y almacenes, y recibe 403 en las otras 6 |
| b, c) Buscador por `;` entre almacenes | mismo archivo | `ajinomen;Gallina` en el almacén 20801 devuelve los 4 productos de `Buscador.jpg`, en el mismo orden, PU 4.5, NIU; en cualquier orden y sin distinguir mayúsculas |
| c, d) Traslados compatibles con el legacy | `tests/Unit/TrasladosCompatibilidadLegacyTest.php` | Las 3 líneas, columna por columna, iguales a `traslados.xlsx` (DUAL 642955): DUAL = NOREG de la primera línea, línea "Dif.", TIPO_SESION 30, IGV 0.18, suma 0 por DUAL, sin columnas COMPUTED BY |
| b, d) Salidas y entradas compatibles | `tests/Unit/LineasDocumentoTest.php` (backend) | Revisado por pruebas: coincide con `salidas.xlsx` y con mermas reales de la base (`RESPONSABLE` y `NUMOP` vacíos, `TIPOOPERACION` NULL) |
| d) Grabación real en Firebird | suite de integración | Inserta en la copia, verifica que cada DUAL suma 0 y que el trigger actualiza el stock; cada prueba se revierte |

## 3. Resultados

`main` en GitHub aún no tenía la integración al momento de este reporte (`33c9aae`). Por eso se simuló la integración que corresponde, uniendo las ramas en el orden `backend → pruebas → bd → feature/frontend` sin commit:

| Código probado | Unit + Feature | Integración |
|---|---|---|
| `backend` (1c92a9f) + `pruebas` + `bd` | **462 pasan**, 0 fallan | **46 pasan**, 0 omitidas |
| + `feature/frontend` (fc4a563) | 462 pasan, **6 fallan** | 46 pasan |

Ninguna de las cuatro uniones tiene conflictos de Git.

## 4. Fallas encontradas y responsable

Las 6 fallas también ocurren en la rama `feature/frontend` sola (`fc4a563`), así que vienen de la resolución de conflictos de esa rama al traer `backend` (layout, menú, página 403, `TestCase`).

| Prueba | Falla | Responsable |
|---|---|---|
| `LoginLegacyTest` › almacen ingresa a ajuste aunque pidiera otra pagina | La pantalla ya no muestra `Luis · ALMACEN` (nombre y rol del usuario) | Frontend |
| `LoginLegacyTest` › si el legacy quita el acceso la sesion abierta deja de servir | La página 403 no muestra `Tu usuario no tiene acceso a este sistema.` ni `Salir` | Frontend |
| `RolesTest` › otra categoria no entra a ninguna pagina | La página 403 no muestra `no tiene acceso` | Frontend |
| `RolesTest` › el menu muestra solo lo permitido | El menú no muestra o no oculta las opciones según el rol, como espera la prueba | Frontend |
| `RoleAccessTest` › admin ve todos los modulos en el menu y accesos rapidos | El texto esperado del menú no aparece | Frontend |
| `RoleAccessTest` › cerrar sesion elimina autenticacion y datos de interfaz | Usa `assertSessionMissing()`, que no existe en Laravel (el método es `assertSessionMissing` de la respuesta o `assertNull(session(...))`) | Frontend |

## 5. Pendiente

- Repetir las dos suites sobre el `main` final cuando esté en GitHub.
- Verificar las pantallas en un celular real (no se puede comprobar desde las pruebas automáticas).
