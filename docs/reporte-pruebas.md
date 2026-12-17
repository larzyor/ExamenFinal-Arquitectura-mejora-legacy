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

## 3. Resultado final sobre `main`

Corrida sobre el `main` integrado de GitHub (`56fcbe3`), que contiene `backend`, `pruebas`, `bd` y `feature/frontend`:

| Suite | Resultado |
|---|---|
| Unit + Feature (`php artisan test`) | **471 pasan** (1160 verificaciones), 0 fallan |
| Integración (`php artisan test -c phpunit.integration.xml`) | **46 pasan** (490 verificaciones), 0 omitidas |

## 4. Fallas encontradas durante la integración (ya corregidas)

Antes de integrar se simuló la unión de las cuatro ramas. Sin conflictos de Git, pero al sumar `feature/frontend` (`fc4a563`) fallaban 6 pruebas Feature: el layout ya no mostraba el nombre y rol del usuario, la página 403 no mostraba su mensaje ni el botón Salir, el menú no seguía el rol, y `RoleAccessTest` llamaba a `assertSessionMissing()` sobre la clase de prueba en vez de sobre la respuesta. Se reportaron al grupo y quedaron corregidas en `main`:

| Commit | Corrección |
|---|---|
| `65ed573` | Menú por rol y pruebas ajustadas al menú nuevo |
| `5b552a4` | Estilos de movimientos recuperados y login limpio |

## 5. Pendiente

- Verificar las pantallas en un celular real (no se puede comprobar desde las pruebas automáticas).
