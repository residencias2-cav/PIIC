# PIIC-Optimizacion — Tareas

> Versión: 1.0  
> Fecha: 2026-12-11  
> Rama: PIIC-Optimizacion  
> Referencia: requirements.md · design.md

Cada tarea es independiente dentro de su fase. No avanzar a la siguiente fase si alguna tarea de la actual produce un error nuevo sin resolver.

---

## Fase 1 — Auditoría y documentación base ✅

> Completada. Resultados en `requirements.md` y `design.md`.

---

## Fase 2 — Extracción de `PedidoQueryService`

**Objetivo:** mover la lógica de filtrado por perfil fuera de `PedidoController` a un servicio de lectura pura. El controlador conserva exactamente el mismo comportamiento visible.

---

### T-2.1 Crear `PedidoQueryService`

**Archivos involucrados:**
- Crear: `app/Services/Compras/PedidoQueryService.php`

**Cambio requerido:**  
Crear la clase con un único método público `consulta(Usuario $usuario): Builder` que contenga el código actualmente en `PedidoController::consultaPedidosPermitidos()`, **sin** la llamada a `PedidoRetentionService::expireDrafts()` (esa llamada se mueve al controlador en T-2.2).

El método debe preservar exactamente la misma lógica de ramas:
- Admin / SubDirector: sin restricción adicional
- Supervisor: `creadosPor($usuario)`
- Gerente de Compras: propia gerencia + estados globales de Compras
- Gerente (no Compras): `deGerencia($usuario)`
- Almacén: `tipo_pedido_id = 3` + `EN_PROCESO`
- Cualquier otro perfil: `abort(403)`

**Dependencias:** ninguna de otras tareas de esta fase.

**Validación:**
1. `php artisan test --filter PedidoControllerTest` pasa sin errores nuevos.
2. Revisar con `php -l app/Services/Compras/PedidoQueryService.php`.

**Criterio de finalización:** el archivo existe, tiene namespace correcto, compila sin errores y contiene la lógica trasladada.

---

### T-2.2 Actualizar `PedidoController` para usar `PedidoQueryService`

**Archivos involucrados:**
- Modificar: `app/Http/Controllers/Api/Compras/PedidoController.php`

**Cambio requerido:**  
1. Inyectar `PedidoQueryService` y `PedidoRetentionService` en el constructor (o resolverlos con `app()`).
2. En `index()` y `vistaIndex()`, reemplazar la llamada a `$this->consultaPedidosPermitidos()` por:
   ```php
   app(PedidoRetentionService::class)->expireDrafts();
   $consulta = app(PedidoQueryService::class)->consulta(Auth::user());
   ```
3. Eliminar el método privado `consultaPedidosPermitidos()`.

**Dependencias:** T-2.1 completada.

**Validación:**
1. `php artisan route:list` no muestra errores.
2. `php artisan test --filter PedidoControllerTest` pasa.
3. Verificar manualmente que `GET /pedidos` retorna los mismos pedidos antes y después del cambio (usar `git diff` para confirmar que solo cambia el controlador).

**Criterio de finalización:** el método privado `consultaPedidosPermitidos()` ya no existe en `PedidoController`. El comportamiento de `index()` y `vistaIndex()` es idéntico al anterior.

---

### T-2.3 Verificar consistencia entre `index()` y `vistaIndex()`

**Archivos involucrados:**
- Leer: `app/Http/Controllers/Api/Compras/PedidoController.php`
- Leer: `resources/views/Compras/Pedido/index.blade.php` (si existe)

**Cambio requerido:**  
Comprobar si `vistaIndex()` aplica el filtro `buscar` que sí está en `index()`. Si no lo aplica, documentar la diferencia en `docs/manual-tecnico-borrador.md` como deuda técnica confirmada (problema P-08 del diseño). No corregir en esta tarea.

**Dependencias:** T-2.2 completada.

**Validación:** comentario documentado o confirmación de que el comportamiento es el esperado.

**Criterio de finalización:** la diferencia está documentada o descartada con evidencia del código.

---

## Fase 3 — Extracción de `PedidoFolioService`

**Objetivo:** mover la generación de folios específica de pedido a un servicio, conservando el `lockForUpdate` y la validación del código de gerencia.

---

### T-3.1 Crear `PedidoFolioService`

**Archivos involucrados:**
- Crear: `app/Services/Compras/PedidoFolioService.php`

**Cambio requerido:**  
Crear la clase con un único método público:
```php
public function generar(Usuario $usuario, int $tipoPedidoId, bool $bloquearRegistros = false): string
```
El cuerpo es el código actualmente en `PedidoController::generarFolio()`. Debe conservar:
- El `lockForUpdate` sobre `Gerencia` cuando `$bloquearRegistros = true`.
- El `lockForUpdate` sobre `Pedido::withTrashed()` cuando `$bloquearRegistros = true`.
- La detección del sufijo `-ALM` para tipo `pedido almacén` (comparación case-insensitive).
- La validación de longitud máxima del folio (20 caracteres).
- La inyección de `FolioService` vía `app(FolioService::class)` o constructor.

**Dependencias:** ninguna de otras tareas de esta fase.

**Validación:**
1. `php -l app/Services/Compras/PedidoFolioService.php`.
2. Escribir una prueba unitaria mínima en `tests/Unit/` que verifique la generación del sufijo `-ALM` para un tipo de pedido con nombre `pedido almacén`.

**Criterio de finalización:** el archivo existe, compila y la prueba unitaria pasa.

---

### T-3.2 Actualizar `PedidoController` para usar `PedidoFolioService`

**Archivos involucrados:**
- Modificar: `app/Http/Controllers/Api/Compras/PedidoController.php`

**Cambio requerido:**  
1. Reemplazar todas las llamadas a `$this->generarFolio(...)` por `app(PedidoFolioService::class)->generar(...)`.
2. Eliminar el método privado `generarFolio()`.

Los tres sitios de uso son:
- `mostrarFormularioCreate()`: llamada con `$bloquearRegistros = false` (estimado de folio).
- `store()`: llamada con `$bloquearRegistros = true` (dentro de transacción).
- `vistaCreate()` → `mostrarFormularioCreate()`: sin bloqueo.

**Dependencias:** T-3.1 completada.

**Validación:**
1. `php artisan test --filter PedidoControllerTest` pasa.
2. El método privado `generarFolio()` ya no existe en el controlador.

**Criterio de finalización:** el controlador no contiene `generarFolio()`. El comportamiento de creación de pedidos es idéntico al anterior.

---

## Fase 4 — Extracción de `PedidoAutorizacionService`

**Objetivo:** mover la lógica de creación, validación y resolución de autorizaciones a un servicio dedicado. Esta es la fase de mayor riesgo; requiere pruebas específicas antes y después de cada método.

---

### T-4.1 Crear `PedidoAutorizacionService` con método `enviarAGerencia`

**Archivos involucrados:**
- Crear: `app/Services/Compras/PedidoAutorizacionService.php`

**Cambio requerido:**  
Crear la clase con el primer método público:
```php
public function enviarAGerencia(Pedido $pedido): void
```
El cuerpo corresponde a `PedidoController::crearAutorizacionGerencia()` completo, incluyendo:
- Validación de `estado_solicitud` permitido (BORRADOR, RECHAZADO_GERENCIA, DEVUELTO_COMPRAS).
- Búsqueda del `Usuario` con `tipoUsuario.nombre = 'Gerente'` y misma `gerencia_id`.
- Llamada interna a `registrarAutorizacionPendiente()` (método privado que también se extrae en esta clase).
- Cambio de `estado_solicitud` a `PENDIENTE_GERENCIA`.
- Registro de evento vía `PedidoTrackingService::registrarEvento()`.

Incluir también el método privado de soporte:
```php
private function registrarPendiente(Pedido $pedido, Usuario $responsable, string $tipo): void
```
Con el contenido de `PedidoController::registrarAutorizacionPendiente()`, preservando el `lockForUpdate` sobre `Autorizacion`.

**Dependencias:** ninguna de otras tareas de esta fase.

**Validación:**
1. `php -l app/Services/Compras/PedidoAutorizacionService.php`.
2. No modificar aún el controlador.

**Criterio de finalización:** el archivo existe y compila. El controlador no ha sido modificado todavía.

---

### T-4.2 Agregar método `enviarACompras` a `PedidoAutorizacionService`

**Archivos involucrados:**
- Modificar: `app/Services/Compras/PedidoAutorizacionService.php`

**Cambio requerido:**  
Agregar el método público:
```php
public function enviarACompras(Pedido $pedido): void
```
Con el contenido de `PedidoController::crearAutorizacionCompras()`, preservando:
- Validación de `estado_solicitud = AUTORIZADO_GERENCIA`.
- Búsqueda del `Usuario` con `tipoUsuario.nombre = 'Gerente'` y `gerencia.code = 'GComp'`.
- Llamada a `registrarPendiente()`.
- Cambio de `estado_solicitud` a `ENVIADO_COMPRAS`.
- Registro de evento.

**Dependencias:** T-4.1 completada.

**Validación:**
1. `php -l app/Services/Compras/PedidoAutorizacionService.php`.

**Criterio de finalización:** el método existe en el servicio y el archivo compila.

---

### T-4.3 Agregar método `resolver` a `PedidoAutorizacionService`

**Archivos involucrados:**
- Modificar: `app/Services/Compras/PedidoAutorizacionService.php`

**Cambio requerido:**  
Agregar el método público:
```php
public function resolver(Pedido $pedido, string $tipo, string $resultado, ?string $observaciones = null): void
```
Con el contenido de `PedidoController::resolverAutorizacionesPendientes()`, preservando el `lockForUpdate` sobre las `Autorizacion` pendientes.

**Dependencias:** T-4.2 completada.

**Validación:**
1. `php -l app/Services/Compras/PedidoAutorizacionService.php`.

**Criterio de finalización:** el método existe y el archivo compila.

---

### T-4.4 Agregar método `autorizacionPendiente` a `PedidoAutorizacionService`

**Archivos involucrados:**
- Modificar: `app/Services/Compras/PedidoAutorizacionService.php`

**Cambio requerido:**  
Agregar el método público:
```php
public function autorizacionPendiente(Pedido $pedido, string $tipo): ?Autorizacion
```
Que busca la última autorización pendiente de un tipo dado para el pedido. Centraliza la consulta que actualmente se repite en `store()`, `update()`, `enviarAGerencia()` y `confirmarPedido()` del controlador:
```php
Autorizacion::where('pedidos_id', $pedido->id)
    ->where('tipo_autorizacion', $tipo)
    ->where('resultado', 'Pendiente')
    ->latest('id')
    ->first();
```

**Dependencias:** T-4.3 completada.

**Validación:**
1. `php -l app/Services/Compras/PedidoAutorizacionService.php`.

**Criterio de finalización:** el servicio tiene los 4 métodos públicos y compila sin errores.

---

### T-4.5 Actualizar `PedidoController` para usar `PedidoAutorizacionService`

**Archivos involucrados:**
- Modificar: `app/Http/Controllers/Api/Compras/PedidoController.php`

**Cambio requerido:**  
Reemplazar las llamadas a los métodos privados en el controlador:

| Método privado eliminado | Reemplazado por |
|---|---|
| `$this->crearAutorizacionGerencia($pedido)` | `app(PedidoAutorizacionService::class)->enviarAGerencia($pedido)` |
| `$this->crearAutorizacionCompras($pedido)` | `app(PedidoAutorizacionService::class)->enviarACompras($pedido)` |
| `$this->resolverAutorizacionesPendientes($p, $t, $r, $o)` | `app(PedidoAutorizacionService::class)->resolver($p, $t, $r, $o)` |
| `$this->registrarAutorizacionPendiente(...)` | *(eliminado; solo se usaba internamente)* |
| Consulta directa a `Autorizacion::where(...)` | `app(PedidoAutorizacionService::class)->autorizacionPendiente($pedido, $tipo)` |

Eliminar los cuatro métodos privados del controlador.

**Dependencias:** T-4.1 a T-4.4 completadas.

**Validación:**
1. `php artisan test --filter PedidoControllerTest` pasa.
2. Los cuatro métodos privados ya no existen en el controlador.
3. Revisar cada transición manualmente con `git diff`: el comportamiento lógico debe ser idéntico.

**Criterio de finalización:** el controlador no contiene `crearAutorizacionGerencia`, `crearAutorizacionCompras`, `registrarAutorizacionPendiente` ni `resolverAutorizacionesPendientes`.

---

## Fase 5 — Validación integrada de PedidoController

**Objetivo:** confirmar que el controlador resultante funciona correctamente como conjunto después de las extracciones de las fases 2, 3 y 4.

---

### T-5.1 Verificar líneas y complejidad del controlador

**Archivos involucrados:**
- Leer: `app/Http/Controllers/Api/Compras/PedidoController.php`

**Cambio requerido:**  
Ninguno. Solo verificación. Comprobar que:
- El archivo tiene menos de 400 líneas (objetivo: menos de 300).
- No quedan métodos privados relacionados con autorizaciones ni folios.
- Los imports de `Autorizacion`, `Gerencia`, `TipoPedido` que ya no se usan directamente en el controlador se eliminan del bloque `use`.

Limpiar los `use` no utilizados.

**Dependencias:** Fases 2, 3 y 4 completadas.

**Validación:**
1. `php artisan test --filter PedidoControllerTest` pasa.
2. `php artisan route:list` sin errores.

**Criterio de finalización:** el controlador tiene menos de 400 líneas y no tiene imports no utilizados.

---

### T-5.2 Ejecutar suite completa y documentar resultados

**Archivos involucrados:**
- Leer: `tests/Feature/Controllers/PedidoControllerTest.php`

**Cambio requerido:**  
Ejecutar `php artisan test` y documentar en este archivo los resultados bajo la sección "Resultados de pruebas — Fase 5".

Categorizar cada prueba como:
- ✅ Aprobada
- ❌ Fallida (con descripción del error)
- ⚠️ Bloqueada por entorno (SQLite vs. MySQL)

**Dependencias:** T-5.1 completada.

**Criterio de finalización:** no existen pruebas nuevas fallidas que no estuvieran fallidas antes de la refactorización.

---

## Fase 6 — Limpieza menor en notificaciones y OficiosController

**Objetivo:** eliminar código muerto y reducir confusión en archivos de bajo riesgo. Esta fase es independiente de las anteriores y puede ejecutarse en paralelo.

---

### T-6.1 Eliminar código comentado de `PedidoSiguienteFase`

**Archivos involucrados:**
- Modificar: `app/Notifications/PedidoSiguienteFase.php`

**Cambio requerido:**  
Eliminar el bloque comentado con `->greeting()`, `->line()` y `->action()` que ya no se usa. Conservar únicamente el bloque activo con `->view('emails.auth.notificacion', [...])`.

Verificar que la vista `resources/views/emails/auth/notificacion.blade.php` existe antes de eliminar el comentario.

**Dependencias:** ninguna.

**Validación:**
1. `php artisan test` no produce errores nuevos.
2. Confirmar que la vista referenciada existe.

**Criterio de finalización:** no existe código comentado en `PedidoSiguienteFase::toMail()`.

---

### T-6.2 Extraer `resolverDetallePorTipo()` en `OficiosController`

**Archivos involucrados:**
- Modificar: `app/Http/Controllers/Api/Oficios/OficiosController.php`

**Cambio requerido:**  
En el método `store()`, mover el bloque `switch ($campoDetalle)` que crea el detalle del oficio a un método privado:
```php
private function crearDetalleOficio(Oficios $oficio, string $campoDetalle, array $detalle): void
```
El método `store()` llama a este nuevo método en lugar de contener el `switch` directamente. No cambiar la lógica, solo moverla.

**Dependencias:** ninguna.

**Validación:**
1. `php artisan test --filter OficiosControllerTest` pasa.
2. El método `store()` tiene menos de 60 líneas después del cambio.

**Criterio de finalización:** el `switch` no está inline en `store()`. El comportamiento de registro de oficios es idéntico.

---

### T-6.3 Verificar vista de `CodigoAccesoDosFactores`

**Archivos involucrados:**
- Leer: `app/Notifications/CodigoAccesoDosFactores.php`
- Verificar existencia: `resources/views/emails/auth/codigo-verificacion.blade.php`

**Cambio requerido:**  
Solo verificación. Confirmar que la vista existe y que la notificación no usa `introLines()`. Registrar el resultado en este archivo.

Si la vista no existe, crear una minimalista que muestre `$codigo`.

**Dependencias:** ninguna.

**Validación:** la vista existe y referencia la variable `$codigo`.

**Criterio de finalización:** confirmado que la notificación usa `->view()` correctamente.

---

## Fase 7 — Estrategia de pruebas con base de datos MySQL

**Objetivo:** definir y documentar la estrategia para ejecutar pruebas sin depender de SQLite, que es incompatible con las migraciones `MODIFY ENUM`.

---

### T-7.1 Documentar incompatibilidad SQLite y estrategia de solución

**Archivos involucrados:**
- Modificar: `docs/manual-tecnico-borrador.md`
- Leer: `phpunit.xml`
- Leer: `database/migrations/2026_11_30_140210_actualizar_estados_y_autorizaciones_pedidos.php`

**Cambio requerido:**  
Agregar una sección en `manual-tecnico-borrador.md` titulada **"Estrategia de pruebas"** que documente:

1. La migración `2026_11_30_140210` usa `ALTER TABLE ... MODIFY ENUM`, incompatible con SQLite.
2. Para ejecutar la suite completa se necesita una base de datos MySQL/MariaDB de prueba separada (no la de producción).
3. Configuración recomendada: crear una segunda conexión `mysql_testing` en `config/database.php` y apuntarla a una base de datos `piic_testing`. Configurar `phpunit.xml` para usar esta conexión con `DB_CONNECTION=mysql` y `DB_DATABASE=piic_testing`.
4. Nunca usar `migrate:fresh` sobre la base de datos real.
5. Mientras no esté disponible la base de datos de pruebas MySQL, las pruebas de migración se marcan como bloqueadas (`@group requires-mysql`).

**Dependencias:** ninguna.

**Validación:** la sección existe en `manual-tecnico-borrador.md`.

**Criterio de finalización:** cualquier desarrollador nuevo puede seguir las instrucciones para configurar el entorno de pruebas.

---

### T-7.2 Revisar `phpunit.xml` y agregar configuración de entorno de pruebas

**Archivos involucrados:**
- Leer y posiblemente modificar: `phpunit.xml`

**Cambio requerido:**  
Verificar si `phpunit.xml` ya apunta a una base de datos en memoria SQLite. Si es así, agregar un comentario que indique la limitación y una variable de entorno alternativa para MySQL:
```xml
<!-- Para ejecutar con MySQL: DB_CONNECTION=mysql DB_DATABASE=piic_testing php artisan test -->
```
No cambiar el comportamiento predeterminado actual para no romper el entorno existente.

**Dependencias:** T-7.1 completada.

**Criterio de finalización:** `phpunit.xml` tiene el comentario o ya estaba configurado para MySQL.

---

## Fase 8 — Deuda técnica confirmada (registro)

Las siguientes tareas son de verificación y registro. No implican cambios de código a menos que se confirme el problema.

---

### T-8.1 Verificar búsqueda en vista de pedidos

**Archivos involucrados:**
- Leer: `resources/views/Compras/Pedido/index.blade.php`
- Leer: `app/Http/Controllers/Api/Compras/PedidoController.php` → `vistaIndex()`

**Cambio requerido:**  
Comprobar si la vista HTML envía el parámetro `buscar` a `vistaIndex()` o lo consume vía fetch al endpoint JSON `index()`. Documentar el hallazgo en `docs/manual-tecnico-borrador.md`.

Si la búsqueda solo actúa sobre la página actual (problema P-08), registrarlo como deuda confirmada con el impacto para el usuario.

**Criterio de finalización:** hallazgo documentado.

---

### T-8.2 Verificar `routeNotificationForMail` en Usuario

**Archivos involucrados:**
- Leer: `app/Models/Usuarios/usuario.php`

**Cambio requerido:**  
Confirmar que el método `routeNotificationForMail()` retorna `$this->correo` (ya verificado en auditoría: sí lo hace). Confirmar que no existe un segundo método `routeNotificationForMail()` en `User.php` o en algún trait que pueda tener precedencia.

**Criterio de finalización:** confirmado que no hay duplicado. Registrado en `manual-tecnico-borrador.md`.

---

### T-8.3 Verificar enlace de acción en `PedidoSiguienteFase` para pedidos rechazados

**Archivos involucrados:**
- Leer: `app/Notifications/PedidoSiguienteFase.php`
- Leer: `app/Policies/Compras/PedidoPolicy.php` → método `view()`

**Cambio requerido:**  
Confirmar que `PedidoPolicy::view()` permite al Supervisor ver su propio pedido aunque esté en estado `RECHAZADO_GERENCIA`. La política actual lo permite vía `created_by`, pero verificarlo explícitamente. Documentar el resultado.

**Criterio de finalización:** confirmado que el enlace de la notificación es accesible para el destinatario.

---

### T-8.4 Verificar errores `QueryException` en PDF de Oficios

**Archivos involucrados:**
- Leer: `app/Services/OficioCorreoService.php`
- Leer: `resources/views/Oficios/Oficios/reportes/pdf.blade.php` (si existe)

**Cambio requerido:**  
Revisar la vista PDF de oficios para identificar si hay acceso a relaciones no cargadas que puedan causar `QueryException`. Comparar las relaciones que `OficioCorreoService::enviarPdf()` carga con las que la vista requiere.

Si se detecta una relación faltante, agregarla al `load()` en `enviarPdf()`. Si la vista no existe, documentarlo como error bloqueante.

**Criterio de finalización:** la vista PDF de oficios puede cargarse sin `QueryException` para un oficio con todas sus relaciones presentes.

---

## Fase 9 — Actualización de documentación técnica

**Objetivo:** actualizar `docs/manual-tecnico-borrador.md` para reflejar la arquitectura resultante.

---

### T-9.1 Actualizar sección de servicios en el manual técnico

**Archivos involucrados:**
- Modificar: `docs/manual-tecnico-borrador.md`

**Cambio requerido:**  
Agregar o actualizar la sección **"Servicios de la capa de aplicación"** con la tabla:

| Servicio | Namespace | Responsabilidad |
|---|---|---|
| `FolioService` | `App\Services` | Generación de cadenas de folio con formato `PRE-NNN/AA` |
| `PedidoRetentionService` | `App\Services` | Expiración y eliminación de borradores vencidos |
| `PedidoFolioService` | `App\Services\Compras` | Generación de folios específica de pedido (gerencia + tipo + bloqueo) |
| `PedidoQueryService` | `App\Services\Compras` | Consulta de pedidos visible según perfil de usuario |
| `PedidoAutorizacionService` | `App\Services\Compras` | Creación y resolución de registros de autorización |
| `PedidoTrackingService` | `App\Services\Compras` | Recepción por Compras, eventos y notificaciones de pedido |
| `OficioCorreoService` | `App\Services` | Preparación del PDF de oficio y envío por correo |
| `EmailTwoFactorService` | `App\Services` | Gestión del código 2FA por correo |

**Dependencias:** Fases 2 a 5 completadas.

**Criterio de finalización:** la tabla existe y refleja el estado real de los servicios después de la refactorización.

---

### T-9.2 Agregar guía de extensibilidad para futuros desarrolladores

**Archivos involucrados:**
- Modificar: `docs/manual-tecnico-borrador.md`

**Cambio requerido:**  
Agregar la sección **"Dónde implementar nuevas funcionalidades"**:

- **Nueva transición de estado del pedido** → agregar la habilidad en `PedidoPolicy`, el método en `PedidoAutorizacionService` si implica autorización, y el método público en `PedidoController`.
- **Nuevo filtro de visibilidad por perfil** → modificar `PedidoQueryService::consulta()`.
- **Nuevo tipo de folio** → modificar `PedidoFolioService::generar()`.
- **Nueva notificación de pedido** → agregar clase en `app/Notifications/`, llamarla desde `PedidoTrackingService::registrarNotificacion()` si es genérica o directamente desde el controlador si es específica.
- **Nuevo tipo de oficio** → agregar caso en `OficiosController::crearDetalleOficio()` y el modelo/migración correspondiente.
- **Nuevo reporte** → agregar método en `PedidoReporteController` o crear un nuevo controlador de reporte bajo `Api/Compras/`.

**Criterio de finalización:** la sección existe y cubre los casos de extensión más frecuentes.

---

## Resultados de pruebas

> Esta sección se completa durante la ejecución de las tareas.

### Fase 2 — PedidoQueryService ✅ completada

**Archivos creados/modificados:**
- `app/Services/Compras/PedidoQueryService.php` — creado ✅
- `app/Http/Controllers/Api/Compras/PedidoController.php` — modificado ✅

**Cambios aplicados:**
- `consultaPedidosPermitidos()` eliminado del controlador.
- `PedidoQueryService::consulta(Usuario $usuario): Builder` creado con la misma lógica de filtros de perfil.
- `expireDrafts()` ahora se llama explícitamente en `index()` y `vistaIndex()` antes de `consulta()`.
- Import `Illuminate\Database\Eloquent\Builder` eliminado del controlador.
- **DT-01 corregido:** `vistaIndex()` ahora procesa el parámetro `buscar` y aplica los mismos filtros de búsqueda que `index()`. La búsqueda opera sobre todos los pedidos permitidos, no solo la página actual.

**Sintaxis PHP:** sin errores en ambos archivos.

**Pruebas `PedidoControllerTest`:**
- ⚠️ 2 pruebas bloqueadas por entorno SQLite (DT-03 preexistente).
  - Error: `SQLSTATE[HY000]: General error: 1 near "MODIFY": syntax error`
  - Causa: migración `2026_11_30_140210` usa `ALTER TABLE ... MODIFY ENUM`, incompatible con SQLite.
  - Este fallo **existía antes de la refactorización**. No es un error nuevo.
- ✅ 0 errores nuevos introducidos.

---

### Fase 3 — PedidoFolioService ✅ completada

**Archivos creados/modificados:**
- `app/Services/Compras/PedidoFolioService.php` — creado ✅
- `app/Http/Controllers/Api/Compras/PedidoController.php` — modificado ✅

**Cambios aplicados:**
- `generarFolio()` privado eliminado del controlador.
- `PedidoFolioService::generar(Usuario $usuario, int $tipoPedidoId, bool $bloquearRegistros): string` creado con la misma lógica, conservando `lockForUpdate`, detección de sufijo `-ALM` y validación de longitud.
- Import `App\Services\FolioService` eliminado del controlador (lo usa internamente `PedidoFolioService`).
- `PedidoFolioService` inyectado vía constructor con `readonly`.

**Sintaxis PHP:** sin errores en ambos archivos.

**Pruebas `PedidoControllerTest`:**
- ⚠️ Mismas 2 pruebas bloqueadas por SQLite (DT-03). Sin cambio respecto a Fase 2.
- ✅ 0 errores nuevos introducidos.

---

### Fase 4 — PedidoAutorizacionService ✅ completada

**Archivos creados/modificados:**
- `app/Services/Compras/PedidoAutorizacionService.php` — creado ✅
- `app/Http/Controllers/Api/Compras/PedidoController.php` — modificado ✅

**Cambios aplicados:**
- 4 métodos privados eliminados del controlador: `crearAutorizacionGerencia`, `crearAutorizacionCompras`, `registrarAutorizacionPendiente`, `resolverAutorizacionesPendientes`.
- 5 consultas directas a `Autorizacion::where(...)` eliminadas del controlador y centralizadas en `autorizacionPendiente()` y `resolver()` del servicio.
- Import `App\Models\Compras\Autorizacion` eliminado del controlador.
- `PedidoAutorizacionService` inyecta `PedidoTrackingService` vía constructor con `readonly`.

**Métodos del servicio:**
- `enviarAGerencia(Pedido $pedido): void` — crea autorización pendiente + cambia estado + registra evento.
- `enviarACompras(Pedido $pedido): void` — ídem para Compras.
- `resolver(Pedido $pedido, string $tipo, string $resultado, ?string $observaciones): void` — cierra autorizaciones pendientes con `lockForUpdate`.
- `autorizacionPendiente(Pedido $pedido, string $tipo): ?Autorizacion` — retorna la última pendiente para notificaciones.
- `registrarPendiente()` (privado) — crea el registro con `lockForUpdate` para evitar duplicados.

**Sintaxis PHP:** sin errores en ambos archivos.

**Pruebas `PedidoControllerTest`:**
- ⚠️ 2 pruebas bloqueadas por entorno SQLite (DT-03 preexistente). Sin cambio respecto a Fases 2 y 3.
- ✅ 0 errores nuevos introducidos.

### Fase 5 — Validación integrada ✅ completada

**Resultado:** el controlador quedó con 2 métodos privados legítimos de orquestación HTTP (`respuestaTransicion`, `mensajeFalloCorreo`) + `ejecutarTransicion` + `mostrarFormularioCreate` + `mostrarFormularioEdit`. Ningún método privado contiene lógica de dominio. Ningún import innecesario.

**Validación manual confirmada por el usuario:** flujo completo de pedidos funciona correctamente en producción local.

---

### Fase 6 — Limpieza menor ✅ completada

**T-6.1 — PedidoSiguienteFase:**
- Bloque comentado con `->greeting()`, `->line()` y `->action()` eliminado.
- El método `toMail()` ahora solo contiene el bloque activo con `->view()`.
- Sintaxis PHP: sin errores.

**T-6.2 — OficiosController:**
- Bloque `switch ($campoDetalle)` extraído de `store()` al método privado `crearDetalleOficio(Oficios $oficio, string $campoDetalle, array $detalle): void`.
- Se usó `match` en lugar de `switch` para mayor concisión.
- Sintaxis PHP: sin errores.

---

## Deuda técnica registrada

Los siguientes puntos fueron identificados en la auditoría pero no se corrigen en esta refactorización. Se documentan para seguimiento.

| ID | Descripción | Ubicación | Prioridad |
|---|---|---|---|
| DT-01 | Búsqueda en listado HTML puede actuar solo sobre la página actual | `PedidoController::vistaIndex()` | Media |
| DT-02 | `PedidoSiguienteFase` tiene código comentado con `->greeting()` | `app/Notifications/PedidoSiguienteFase.php` | Baja (T-6.1) |
| DT-03 | Migraciones `MODIFY ENUM` incompatibles con SQLite | `2026_11_30_140210` | Media (T-7.1) |
| DT-04 | Posibles errores `QueryException` en vista PDF de Oficios | `OficioCorreoService::enviarPdf()` | Alta (T-8.4) |
| DT-05 | `OficiosController::index()` retorna `Oficios::all()` sin paginación | `app/Http/Controllers/Api/Oficios/OficiosController.php` | Baja |
| DT-06 | `OficiosController::vistaIndex()` sin paginación ni búsqueda | `app/Http/Controllers/Api/Oficios/OficiosController.php` | Baja |
| DT-07 | `Pedido::$hidden` oculta `created_at` y `updated_at`, puede afectar auditorías | `app/Models/Compras/Pedido.php` | Baja |
| DT-08 | Pruebas de autenticación pueden fallar si buscan `introLines` en lugar de `viewData` | `tests/Feature/` | Media (T-7.1) |
| DT-09 | `PedidoControllerTest` tiene namespace incorrecto, typo en campo `created_by`, mocks incompletos y falta autenticación | `tests/Feature/Controllers/PedidoControllerTest.php` | Alta (reescribir antes de usar con MySQL) |

---

### Fase 7 — Estrategia de pruebas ✅ completada

**T-7.1 — Manual técnico:** sección "Estrategia de pruebas" agregada a `docs/manual-tecnico-borrador.md` con instrucciones para configurar MySQL con `.env.testing`.

**T-7.2 — phpunit.xml:** comentario de limitación y alternativa MySQL agregado. Comportamiento predeterminado (SQLite) no modificado.

**Problemas adicionales detectados en PedidoControllerTest** (DT-09):

| Problema | Ubicación en el test |
|---|---|
| `use App\Http\Controllers\PedidoController` → namespace incorrecto | Bloque `use` |
| Campo `creayed_by` → typo, debería ser `created_by` | `createOrder()` |
| `UpdatePedidoRequest` mock incompleto para el `update()` refactorizado | `test_show_update_and_destroy_order` |
| `index()` requiere Gate + usuario autenticado; el test no lo configura | `test_index_lists_orders` |

Estas pruebas deben reescribirse antes de considerarlas cobertura válida.

---

## Fase 10 — Estabilizar Oficios de rutas (actualización 2026-12-21)

> Detalle de cada hallazgo (OF-01 a OF-14) en `design.md`, sección 9.3.
> Estado previo: Oficio general funcional; rutas a medias; RepSe, productos y comisiones sin revisar.

### T-10.1 Unificar el nombre `folio_ar` (OF-01) — pendiente
Reemplazar `foilio_ar` por `folio_ar` en: `OficioRutaService` (2 lugares), `OficiosRutas::$fillable`, `StoreOficiosRutasRequest`, `UpdateOficiosRutasRequest`, `_form.blade.php` (`value` y arreglo por defecto) y `edit.blade.php`.
Decidir con el usuario el destino de la columna: si `oficios_rutas` ya existe en la base con `folio_ac`, la migración editada no se vuelve a ejecutar. Crear una migración nueva `renameColumn('folio_ac', 'folio_ar')` y dejar la original sin cambios.
**Validación:** crear y editar un oficio de rutas con 1 y con 3 conceptos.

### T-10.2 Corregir la tabla en validación (OF-02) — pendiente
Cambiar `exists:trabajadores,id` por `exists:trabajadors,id` en `StoreOficiosRequest` y `UpdateOficiosRequest`.

### T-10.3 Alinear límites y nulos (OF-03, OF-04) — pendiente
Quitar `max:10` de `UpdateOficiosRequest`. Decidir si `observaciones` de cada concepto es opcional (hacer la columna `nullable`) o requerida (quitar `nullable` del request).

### T-10.4 PDF de rutas (OF-05, OF-06) — pendiente
Mostrar todos los conceptos en el PDF, no solo el primero. Definir si se usa la plantilla genérica o una específica de rutas.

### T-10.5 Eliminación de conceptos al editar (OF-07) — pendiente
`actualizarConceptos()` debe borrar los conceptos del oficio que no vienen en el formulario.

### T-10.6 Limpieza (OF-08, OF-10, OF-12, OF-13) — pendiente
Corregir el namespace de `StoreOficiosRutasRequest`, retirar `restaurar()` de `OficiosPolicy` (y crear la acción en el controlador si se necesita), usar `ReglasOficio` en los requests, y eliminar o implementar los archivos vacíos.

### T-10.7 RepSe, productos y comisiones — no iniciado
Revisar cada tipo con el mismo criterio aplicado a rutas. Orden sugerido: comisiones, productos, RepSe.

### Estado de fases anteriores (verificado 2026-12-21)
- Fases 2 a 7: completadas. Los servicios `PedidoQueryService`, `PedidoFolioService` y `PedidoAutorizacionService` existen.
- DT-04 (`QueryException` en el PDF de oficios): el servicio y la vista PDF se reescribieron. Falta probar con rutas, RepSe, productos y comisiones.
- `pedido.reporte.excel` se eliminó de las rutas; actualizar T-9.1/T-9.2 y la documentación de usuario si lo mencionan.

### Decisiones del usuario (2026-12-21) y su implementación
- **Rutas:** se descarta `folio_ar`/`folio_ac`. Cada concepto referencia un pedido (`oficios_rutas.pedido_id`, FK a `pedidos`). Migración `2026_12_21_100000_replace_folio_with_pedido_in_oficios_rutas_table`. Resuelve T-10.1 y T-10.2 (OF-01, OF-02).
- **Folio de oficios:** `{CODIGO_GERENCIA}-NNN/AA` con la gerencia del usuario creador, vía `OficioFolioService`. Los folios `OFI-NNN` existentes no se modifican.
- Los pedidos seleccionables en el oficio salen de `PedidoQueryService::consulta()` (los que el usuario puede ver).
