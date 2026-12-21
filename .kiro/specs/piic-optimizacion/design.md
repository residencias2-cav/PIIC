# PIIC-Optimizacion — Diseño

> Versión: 1.0  
> Fecha: 2026-12-11  
> Rama: PIIC-Optimizacion  
> Fuente de verdad: código real auditado en esta rama.

---

## 1. Arquitectura actual

### 1.1 Estructura de carpetas relevante

```
app/
├── Enums/
│   ├── EstadoSolicitudPedido.php   # 10 cases (Borrador → Atendido)
│   ├── EstadoSurtidoPartida.php
│   ├── EmailTwoFactorResult.php
│   ├── Sexo.php
│   ├── sup_int.php
│   └── tipo.php
├── Http/
│   ├── Controllers/
│   │   ├── Admin/SeguridadUsuarioController.php
│   │   ├── Api/
│   │   │   ├── Compras/
│   │   │   │   ├── PedidoController.php          ← CANDIDATO PRINCIPAL
│   │   │   │   ├── PedidoReporteController.php   ← ya separado
│   │   │   │   ├── PedidoPapeleraController.php  ← ya separado
│   │   │   │   ├── AutorizacionController.php
│   │   │   │   ├── CotizacionController.php
│   │   │   │   ├── DetallePedidoController.php
│   │   │   │   ├── FolioComprasController.php
│   │   │   │   ├── PagoController.php
│   │   │   │   └── PedidoInternoController.php
│   │   │   ├── Oficios/
│   │   │   │   └── OficiosController.php         ← candidato secundario
│   │   │   ├── Epp/, Proveedores/, Usuarios/
│   │   ├── Auth/
│   │   │   ├── EmailTwoFactorController.php
│   │   │   └── LoginController.php
│   │   └── Catalogos/                            ← CRUD estándar, bajo riesgo
│   ├── Requests/Compras/
│   │   ├── StorePedidoRequest.php
│   │   ├── UpdatePedidoRequest.php
│   │   └── (16 Form Requests más para Compras)
│   └── Middleware/
├── Models/
│   ├── Compras/
│   │   ├── Pedido.php              # scopes, borradorVencido(), relaciones
│   │   ├── DetallePedido.php
│   │   ├── Autorizacion.php
│   │   ├── PedidoEvento.php
│   │   ├── FolioCompras.php
│   │   ├── PedidoInterno.php
│   │   ├── Cotizacion.php
│   │   ├── AutorizadoPor.php
│   │   └── Pago.php
│   ├── Catalogos/                  # 24 modelos de catálogo
│   ├── Oficios/                    # Oficios, OficiosRepse, etc.
│   ├── Usuarios/
│   │   ├── Usuario.php             # correo, routeNotificationForMail
│   │   └── Trabajador.php
│   └── User.php
├── Notifications/
│   ├── CodigoAccesoDosFactores.php   # usa view, no introLines
│   ├── PedidoSiguienteFase.php       # usa view, tiene código comentado
│   └── OficioGenerado.php            # attachData correcto
├── Policies/
│   └── Compras/
│       └── PedidoPolicy.php          # 15 habilidades, sin cambios
├── Services/
│   ├── FolioService.php              # generar(), generarSiguiente()
│   ├── PedidoRetentionService.php    # expireDrafts()
│   ├── OficioCorreoService.php       # enviarPdf()
│   ├── EmailTwoFactorService.php
│   ├── EmailTwoFactorPolicy.php
│   └── Compras/
│       └── PedidoTrackingService.php # registrarRecepcionCompras(),
│                                     # registrarEvento(),
│                                     # registrarNotificacion()
docs/
├── manual-tecnico-borrador.md
└── manual-usuario-borrador.md
```

### 1.2 Rutas de pedidos (web.php)

| Nombre | Método HTTP | URI | Controlador#método |
|---|---|---|---|
| `pedido.index` | GET | `/pedidos` | `PedidoController#vistaIndex` |
| `pedido.create` | GET | `/pedidos/create` | `PedidoController#vistaCreate` |
| `pedido.create.tabular` | GET | `/pedidos/create/tabular` | `PedidoController#vistaCreateTabular` |
| `pedido.store` | POST | `/pedidos` | `PedidoController#store` |
| `pedido.show` | GET | `/pedidos/{pedido}` | `PedidoController#vistaShow` |
| `pedido.edit` | GET | `/pedidos/{pedido}/edit` | `PedidoController#vistaEdit` |
| `pedido.edit.tabular` | GET | `/pedidos/{pedido}/edit/tabular` | `PedidoController#vistaEditTabular` |
| `pedido.update` | PUT | `/pedidos/{pedido}` | `PedidoController#update` |
| `pedido.destroy` | DELETE | `/pedidos/{pedido}` | `PedidoController#destroy` |
| `pedido.revision` | PATCH | `/pedidos/{pedido}/revision` | `PedidoController#enviarARevision` *(alias)* |
| `pedido.enviarGerencia` | POST | `/pedidos/{pedido}/enviar-gerencia` | `PedidoController#enviarAGerencia` |
| `pedido.confirmar` | POST | `/pedidos/{pedido}/confirmar` | `PedidoController#confirmarPedido` |
| `pedido.compras.enviar` | PATCH | `/pedidos/{pedido}/compras` | `PedidoController#enviarACompras` *(alias)* |
| `pedido.gerencia.autorizar` | PATCH | `/pedidos/{pedido}/gerencia/autorizar` | `PedidoController#autorizar` |
| `pedido.gerencia.rechazar` | PATCH | `/pedidos/{pedido}/gerencia/rechazar` | `PedidoController#rechazar` |
| `pedido.compras.autorizar` | PATCH | `/pedidos/{pedido}/compras/autorizar` | `PedidoController#autorizarCompras` |
| `pedido.compras.rechazar` | PATCH | `/pedidos/{pedido}/compras/rechazar` | `PedidoController#rechazarCompras` |
| `pedido.seguimiento` | PATCH | `/pedidos/{pedido}/seguimiento` | `PedidoController#actualizarSeguimiento` |
| `pedido.confirmarSurtido` | PATCH | `/pedidos/{pedido}/confirmar-surtido` | `PedidoController#confirmarSurtido` |
| `pedido.reporte.pdf` | GET | `/pedidos/{pedido}/reporte/pdf` | `PedidoReporteController#pdf` |
| `pedido.reporte.excel` | GET | `/pedidos/{pedido}/reporte/excel` | `PedidoReporteController#excel` |

---

## 2. Problemas identificados

### P-01 PedidoController concentra demasiadas responsabilidades (crítico)

`app/Http/Controllers/Api/Compras/PedidoController.php` tiene ~700 líneas y mezcla:

| Grupo | Métodos |
|---|---|
| Consultas con filtros de perfil | `index()`, `vistaIndex()`, `consultaPedidosPermitidos()` |
| Renderización de vistas y catálogos para formularios | `vistaCreate()`, `vistaCreateTabular()`, `vistaEdit()`, `vistaEditTabular()`, `vistaShow()`, `mostrarFormularioCreate()`, `mostrarFormularioEdit()` |
| Respuestas JSON para catálogos | `create()`, `edit()`, `show()` |
| CRUD de pedido y partidas | `store()`, `update()`, `destroy()` |
| Generación de folios específica de pedido | `generarFolio()` |
| Lógica de autorizaciones | `crearAutorizacionGerencia()`, `crearAutorizacionCompras()`, `registrarAutorizacionPendiente()`, `resolverAutorizacionesPendientes()` |
| Transiciones de estado | `enviarAGerencia()`, `enviarARevision()`, `autorizar()`, `rechazar()`, `confirmarPedido()`, `enviarACompras()`, `autorizarCompras()`, `rechazarCompras()` |
| Seguimiento operativo | `actualizarSeguimiento()` |
| Confirmación de surtido | `confirmarSurtido()` |
| Helpers de respuesta HTTP | `respuestaTransicion()`, `mensajeFalloCorreo()` |
| Extracción de lógica transversal | `ejecutarTransicion()` |

Este diseño dificulta localizar dónde implementar nuevas funcionalidades, escribir pruebas aisladas y comprender el flujo sin leer el archivo completo.

### P-02 Lógica de folios de pedido embebida en el controlador (moderado)

`generarFolio()` en `PedidoController` orquesta `FolioService::generarSiguiente()` pero también resuelve la gerencia, el tipo de pedido, el prefijo ALM y aplica el `lockForUpdate`. Esta lógica es específica del dominio de pedidos y podría encapsularse en un servicio sin cambiar `FolioService`.

### P-03 Lógica de autorizaciones sin servicio propio (moderado)

Los cuatro métodos privados relacionados con `Autorizacion` (`crearAutorizacionGerencia`, `crearAutorizacionCompras`, `registrarAutorizacionPendiente`, `resolverAutorizacionesPendientes`) están embebidos en el controlador. Contienen validaciones de estado, búsquedas de usuarios responsables y escrituras en base de datos que son reutilizables fuera del controlador.

### P-04 Consulta de pedidos permitidos invocada desde el controlador (bajo)

`consultaPedidosPermitidos()` incluye la llamada a `PedidoRetentionService::expireDrafts()` como efecto secundario, además de la lógica de filtrado por perfil. Ambas responsabilidades coexisten en el mismo método privado.

### P-05 OficiosController mezcla vistas, API y lógica de negocio (moderado)

`store()` incluye un `switch` para seleccionar el modelo de detalle según el tipo de oficio. Esta lógica podría extraerse cuando el número de tipos crezca, pero actualmente es manejable. Se documenta como deuda técnica de baja urgencia.

### P-06 Código comentado en PedidoSiguienteFase (bajo)

`PedidoSiguienteFase::toMail()` tiene el bloque original con `->greeting()` comentado. El bloque activo usa `->view()`. El código comentado debe eliminarse para reducir confusión.

### P-07 Migraciones incompatibles con SQLite (bajo, bloquea pruebas)

`2026_11_30_140210_actualizar_estados_y_autorizaciones_pedidos.php` usa `ALTER TABLE ... MODIFY ENUM`, sintaxis no soportada por SQLite. Esto impide ejecutar pruebas con base de datos en memoria. Se necesita una estrategia explícita para el entorno de pruebas.

### P-08 Búsqueda en listado HTML actúa sobre la página actual (a verificar)

`vistaIndex()` aplica filtros de tipo pero no incluye el parámetro `buscar`. La búsqueda está implementada en `index()` (endpoint JSON). Debe verificarse si las vistas Blade consumen el endpoint JSON o el método `vistaIndex()` directamente, para confirmar si la búsqueda funciona sobre el conjunto completo de pedidos o solo sobre la página visible.

### P-09 PedidoSiguienteFase no limpia el enlace de acción al rechazar (a verificar)

La notificación envía siempre `route('pedido.show', $pedido)`. Para un Supervisor cuyo pedido fue rechazado por Gerencia, el enlace debe ser accesible. Verificar que PedidoPolicy::view() permite al Supervisor ver su propio pedido rechazado (actualmente sí lo permite por `created_by`).

---

## 3. Arquitectura propuesta

### 3.1 Principio guía

Extraer responsabilidades del controlador hacia servicios especializados. El controlador conserva el control del flujo HTTP: recibe la petición, delega al servicio, construye la respuesta. No se crean interfaces, repositorios ni capas adicionales.

### 3.2 Nuevos servicios a crear

#### `App\Services\Compras\PedidoFolioService`

**Responsabilidad única:** generar el folio de un pedido a partir del usuario y el tipo de pedido.

**Extrae de:** `PedidoController::generarFolio()`

**Método principal:**
```
public function generar(Usuario $usuario, int $tipoPedidoId, bool $bloquearRegistros = false): string
```

**Dependencias:** `FolioService` (inyectado), `Pedido::withTrashed()`, `Gerencia`, `TipoPedido`.

**Riesgo:** bajo. Es código puro de generación, sin efectos secundarios sobre el estado del pedido.

---

#### `App\Services\Compras\PedidoAutorizacionService`

**Responsabilidad única:** gestionar el ciclo de vida de los registros `Autorizacion` relacionados con un pedido.

**Extrae de:**
- `PedidoController::crearAutorizacionGerencia()`
- `PedidoController::crearAutorizacionCompras()`
- `PedidoController::registrarAutorizacionPendiente()`
- `PedidoController::resolverAutorizacionesPendientes()`

**Métodos principales:**
```
public function enviarAGerencia(Pedido $pedido): void
public function enviarACompras(Pedido $pedido): void
public function resolver(Pedido $pedido, string $tipo, string $resultado, ?string $observaciones): void
public function autorizacionPendiente(Pedido $pedido, string $tipo): ?Autorizacion
```

**Dependencias:** `Autorizacion`, `Usuario`, `PedidoTrackingService` (para registrar eventos).

**Riesgo:** moderado. Los métodos actuales hacen escrituras en base de datos y cambian el `estado_solicitud` del pedido. La extracción debe mantener exactamente el mismo orden de operaciones y los mismos `lockForUpdate`.

---

#### `App\Services\Compras\PedidoQueryService`

**Responsabilidad única:** construir la consulta Eloquent de pedidos visible para un usuario dado, aplicando los filtros de perfil correctos.

**Extrae de:** `PedidoController::consultaPedidosPermitidos()`

**Método principal:**
```
public function consulta(Usuario $usuario): Builder
```

**Nota:** la llamada a `PedidoRetentionService::expireDrafts()` debe separarse de esta consulta. El controlador debe invocar `expireDrafts()` explícitamente antes de llamar a `consulta()`, para que los efectos secundarios sean visibles.

**Dependencias:** `Pedido`, `EstadoSolicitudPedido`, `PedidoRetentionService`.

**Riesgo:** bajo. Es lógica de lectura. No modifica datos.

---

### 3.3 Servicios existentes que se conservan sin cambios

| Servicio | Responsabilidad | Estado |
|---|---|---|
| `FolioService` | Generación de cadenas de folio | Sin cambios |
| `PedidoRetentionService` | Expiración de borradores | Sin cambios |
| `PedidoTrackingService` | Recepción por Compras, eventos, notificaciones | Sin cambios |
| `OficioCorreoService` | Preparación de PDF y envío por correo de oficios | Sin cambios |
| `EmailTwoFactorService` | Gestión del 2FA por correo | Sin cambios |

---

### 3.4 Distribución de responsabilidades después de la refactorización

```
PedidoController (punto de entrada HTTP)
├── Recibe Request, valida con Gate, construye respuesta
├── Delega consultas a PedidoQueryService
├── Delega folio a PedidoFolioService
├── Delega autorizaciones a PedidoAutorizacionService
├── Delega eventos/notificaciones a PedidoTrackingService (ya existe)
└── Delega expiración de borradores a PedidoRetentionService (ya existe)

PedidoQueryService
└── Aplica filtros de perfil por tipo de usuario

PedidoFolioService
└── Genera folio con prefijo de gerencia y tipo de pedido

PedidoAutorizacionService
├── Crea autorización pendiente (Gerencia o Compras)
├── Busca el responsable correcto (Gerente de gerencia / Gerente GComp)
├── Cambia estado_solicitud del pedido
├── Registra evento vía PedidoTrackingService
└── Resuelve autorizaciones pendientes

PedidoTrackingService (sin cambios)
├── registrarRecepcionCompras()
├── registrarEvento()
└── registrarNotificacion()
```

---

### 3.5 Cambios a OficiosController (fase posterior, baja urgencia)

El `switch` para seleccionar el modelo de detalle según el tipo de oficio puede extraerse a un método privado `resolverDetalleOficio()` dentro del mismo controlador, sin crear un servicio nuevo. Esto reduce la longitud del método `store()` sin añadir complejidad.

---

### 3.6 Limpieza sin extracción de lógica

Los siguientes cambios no requieren nuevos servicios:

- **PedidoSiguienteFase:** eliminar el bloque comentado con `->greeting()`.
- **OficiosController:** mover la lógica del `switch` a un método privado `resolverDetallePorTipo()`.
- **PedidoController::index():** verificar que el filtro de Gerentes no duplica la restricción ya aplicada en `consultaPedidosPermitidos()`.

---

## 4. Estrategia de migración incremental

Cada fase deja el sistema funcionando. Las fases son independientes excepto donde se indica la dependencia.

| Fase | Nombre | Dependencias previas |
|---|---|---|
| 1 | Auditoría y documentación | — *(esta fase)* |
| 2 | Extracción de `PedidoQueryService` | Fase 1 |
| 3 | Extracción de `PedidoFolioService` | Fase 1 |
| 4 | Extracción de `PedidoAutorizacionService` | Fase 2 y 3 |
| 5 | Reducción del controlador (usar los tres servicios) | Fases 2, 3 y 4 |
| 6 | Limpieza menor en OficiosController y notificaciones | Independiente |
| 7 | Estrategia de pruebas con MySQL dedicado | Independiente |
| 8 | Revisión de otros módulos (EPP, Proveedores, Usuarios) | Independiente |
| 9 | Actualización de documentación técnica | Todas las anteriores |

---

## 5. Dependencias entre componentes

```
web.php / api.php
    └── PedidoController
            ├── PedidoPolicy (Gate::authorize)
            ├── StorePedidoRequest / UpdatePedidoRequest
            ├── PedidoQueryService [NUEVO]
            │       ├── Pedido (scopes, sinBorradoresVencidos)
            │       └── PedidoRetentionService
            ├── PedidoFolioService [NUEVO]
            │       ├── FolioService
            │       ├── Gerencia
            │       ├── TipoPedido
            │       └── Pedido::withTrashed()
            ├── PedidoAutorizacionService [NUEVO]
            │       ├── Autorizacion
            │       ├── Usuario
            │       ├── Pedido
            │       └── PedidoTrackingService
            └── PedidoTrackingService
                    ├── Estado
                    ├── FolioCompras
                    ├── PedidoEvento
                    └── PedidoSiguienteFase (Notification)
```

---

## 6. Riesgos

| Riesgo | Probabilidad | Impacto | Mitigación |
|---|---|---|---|
| `PedidoAutorizacionService` rompe el orden de operaciones (lockForUpdate, cambio de estado, evento) | Media | Alto | Extraer paso a paso con prueba antes y después de cada método |
| `consultaPedidosPermitidos` separada de `expireDrafts` cambia el comportamiento observable | Baja | Medio | Llamar `expireDrafts()` explícitamente en el controlador antes de la consulta |
| Folio duplicado si `PedidoFolioService` pierde el `lockForUpdate` | Baja | Alto | Mantener el bloqueo dentro del servicio, documentarlo en el método |
| Pruebas de `PedidoControllerTest` fallan por incompatibilidad SQLite | Alta | Bajo (funcional) | Configurar base de datos de prueba en MySQL; documentar pruebas bloqueadas |
| Código comentado en `PedidoSiguienteFase` confunde a futuros desarrolladores | Alta | Bajo | Eliminar en fase de limpieza, verificar que la vista funciona antes |

---

## 7. Compatibilidad con código existente

### Contratos que no cambian

- Todas las rutas nombradas en `web.php` y `api.php`.
- Los métodos públicos de `PedidoController` (mismos nombres y firmas).
- Las estructuras de respuesta JSON (`status`, `data`, `message`, `mail_sent`, `notification_warning`).
- Las vistas Blade (`Compras.Pedido.index`, `.create`, `.edit`, `.show`, etc.).
- `PedidoPolicy` completa.
- `EstadoSolicitudPedido` y `EstadoSurtidoPartida` enums.
- `PedidoTrackingService` sin cambios.
- `FolioService` sin cambios.

### Cambios internos invisibles al exterior

- Los métodos privados de `PedidoController` se mueven a servicios.
- El controlador pasa a usar inyección de dependencias para los nuevos servicios.
- El comportamiento observable de cada ruta permanece idéntico.

---

## 8. Criterios de aceptación de arquitectura

Al terminar la refactorización:

1. `PedidoController` tiene menos de 300 líneas.
2. Ningún método del controlador supera 40 líneas.
3. `PedidoAutorizacionService`, `PedidoFolioService` y `PedidoQueryService` existen y tienen pruebas unitarias propias.
4. Los 19 endpoints de pedido responden con el mismo comportamiento que antes de la refactorización.
5. No existe código duplicado entre el controlador y los servicios.
6. Los servicios existentes (`FolioService`, `PedidoTrackingService`, `PedidoRetentionService`) no fueron modificados.
7. `PedidoPolicy` no fue modificada.
8. Los documentos `docs/manual-tecnico-borrador.md` y `docs/manual-usuario-borrador.md` están actualizados.

---

## 9. Actualización 2026-12-21 — Módulo de Oficios

> Base: commits `7b55a88`, `62eaa61`, `cf63eeb` y cambios sin commit del árbol de trabajo.
> Estado confirmado por el usuario: Pedidos funciona; **Oficio general** funciona completo; **Oficio de rutas** está a medias; RepSe, productos y comisiones aún no se han modificado.

### 9.1 Cambios en la arquitectura desde la versión 1.0

**Pedidos**
- Se crearon `PedidoQueryService`, `PedidoFolioService` y `PedidoAutorizacionService` (fases 2 a 4 de `tasks.md`).
- `PedidoReporteController` se redujo en unas 400 líneas. La vista `reportes/pdf.blade.php` se rediseñó.
- Se eliminó la ruta `pedido.reporte.excel`. Ya no existe el reporte Excel de pedidos.
- `PanelController` usa `esGerenteCompras()` en lugar de `esCompras()`.

**Oficios (nuevo)**

| Componente | Ruta | Responsabilidad |
|---|---|---|
| `OficiosController` | `app/Http/Controllers/Api/Oficios/` | CRUD web. `store()` valida destinatarios, crea el oficio en transacción, delega el detalle a `crearDetalleOficio()` y envía el PDF por correo. |
| `OficioPdfController` | ídem | `visualizar` y `descargar` del PDF para un destinatario. Rutas `oficios.pdf.visualizar` y `oficios.pdf.descargar`. |
| `OficioDocumentoService` | `app/Services/Oficios/` | Genera el PDF personalizado por destinatario con DomPDF (`Oficios.Oficios.reportes.pdf`). |
| `OficioRutaService` | ídem | `guardarConceptos()` y `actualizarConceptos()` para los conceptos del oficio de rutas. |
| `OficioRegistroService` | ídem | Archivo vacío, sin uso. |
| `OficioCorreoService` | `app/Services/` | Simplificado: delega la generación del PDF en `OficioDocumentoService` y envía el PDF a cada destinatario. |
| `PdfResponseService` | `app/Services/Documentos/` | Respuestas inline y de descarga para PDF. |
| `ReglasOficio` | `app/Http/Requests/Oficios/` | Reglas compartidas (generales y destinatarios). Todavía no la usan `StoreOficiosRequest` ni `UpdateOficiosRequest`. |
| `OficiosPolicy` | `app/Policies/Oficios/` | Usa `Usuario`. Permite gestionar oficios al Gerente de Compras y al Gerente con gerencia `DLyA`. |
| `config/oficios.php` | | `membrete_path` apunta a `public/images/membrete_blanco.jpg`. |

**Modelo de datos nuevo**
- Catálogo `lugares_emision` (`LugarEmision`, municipio y estado) con CRUD en Catálogos. Un oficio guarda `lugar_emision_id`. El formulario permite crear un lugar nuevo al vuelo (`lugar_emision_id = nuevo`).
- `oficios.created_by` (elaborador) y `oficios.deleted_at` (soft delete).
- Relación `destinatarios` (usuarios con correo válido), sincronizada con `sync()`.
- Frontend: `destinatarios.js`, `lugar-emision.js`, `rutas-conceptos.js` y los parciales `Compartidos/destinatarios` y `Compartidos/lugar-emision`.

**Flujo de `store()` de oficios**
1. Valida el request y los destinatarios (correo válido, sin duplicados).
2. En transacción: resuelve el lugar de emisión, crea el oficio con folio `OFI`, crea el detalle según el tipo y sincroniza destinatarios.
3. Fuera de la transacción: envía el PDF por correo. Si falla el envío, el oficio queda guardado y se avisa al usuario.

### 9.2 Estado por tipo de oficio

| Tipo | Estado | Observación |
|---|---|---|
| Oficio general | Funcional | Sin detalle. Flujo completo. |
| Oficios rutas | **A medias** | Ver 9.3. |
| Oficios RepSe | Sin revisar | Usa `oficio_id`. |
| Oficios producto | Sin revisar | Usa `oficios_id` (distinto a los demás). |
| Oficios comisiones | Sin revisar | Usa `oficio_id`. |

### 9.3 Problemas abiertos en Oficios de rutas

La renombración de `folio_ac` a `folio_ar` quedó inconsistente, con un typo `foilio_ar`. Las columnas y claves no coinciden entre capas:

| Capa | Archivo | Nombre usado | ¿Correcto? |
|---|---|---|---|
| Migración | `2026_10_16_144636_create_oficios_rutas_table.php` | `folio_ar` | Sí (pero editada in situ; si la tabla ya existe, la columna sigue como `folio_ac`) |
| Form Request de oficio | `StoreOficiosRequest`, `UpdateOficiosRequest` | `folio_ar` | Sí |
| Formulario | `_form.blade.php` (`name` y `data-campo`) | `folio_ar` | Sí |
| Formulario | `_form.blade.php` (`value` y arreglo por defecto) | `foilio_ar` | No |
| Vista edición | `edit.blade.php` | clave `foilio_ar` | No |
| Servicio | `OficioRutaService` (2 lugares) | `$concepto['foilio_ar']` y columna `foilio_ar` | No. Falla con clave inexistente y columna inexistente. |
| Modelo | `OficiosRutas::$fillable` | `foilio_ar` | No |
| Requests independientes | `StoreOficiosRutasRequest`, `UpdateOficiosRutasRequest` | `foilio_ar` | No |

Otros hallazgos del mismo flujo:

| ID | Hallazgo | Ubicación |
|---|---|---|
| OF-01 | Typo `foilio_ar` en 7 archivos (tabla anterior). Con el código actual, crear un oficio de rutas falla. | Servicio, modelo, requests, vistas |
| OF-02 | La validación usa `exists:trabajadores,id` pero la tabla se llama `trabajadors`. Falla con error SQL al validar `rutas.trabajador_id`. | `StoreOficiosRequest`, `UpdateOficiosRequest` |
| OF-03 | Se quitó el máximo de 10 conceptos en `StoreOficiosRequest`, el servicio y el JS, pero `UpdateOficiosRequest` conserva `max:10`. | `UpdateOficiosRequest` |
| OF-04 | `observaciones` es `nullable` en el request y en el servicio, pero la columna es `NOT NULL`. Un concepto sin observaciones produce error de BD. | Migración vs. requests |
| OF-05 | El PDF solo muestra el primer concepto de rutas (`->first()` en `detalleParaPdf`). | `OficioDocumentoService` |
| OF-06 | `resources/views/Oficios/OficiosRutas/reportes/pdf.blade.php` está vacío. El PDF de rutas usa la plantilla genérica. | Vistas |
| OF-07 | `actualizarConceptos()` no elimina los conceptos que el usuario quitó del formulario. | `OficioRutaService` |
| OF-08 | `StoreOficiosRutasRequest` declara `namespace App\Http\Requests` pero está en `Requests/Oficios/`. Su regla `exists:trabajadors` es correcta. | Requests |
| OF-09 | `carta_porte` se valida como `Si,No` pero la columna es `string(50)`. Confirmar si es un dato libre o un booleano. | Requests |
| OF-10 | `OficiosPolicy::restaurar()` es un método de controlador dentro de la política, usa `Gate` sin importarlo y no es una habilidad válida. | `OficiosPolicy` |
| OF-11 | `StoreOficiosRequest::authorize()` devuelve `true`. La autorización se hace en el controlador con `Gate`. | Requests |
| OF-12 | `ReglasOficio` existe pero ningún request la usa; las reglas generales están duplicadas. | Requests |
| OF-13 | `OficioRegistroService.php` y `OficiosRutas/reportes/pdf.blade.php` están vacíos. | Servicios, vistas |
| OF-14 | Al editar un oficio no se pueden cambiar los destinatarios (ni `UpdateOficiosRequest` ni `edit.blade.php` los incluyen) y tampoco se reenvía el correo. Probablemente es intencional; confirmar con el usuario. | `OficiosController::update` |

### 9.4 Deuda técnica previa que sigue vigente

DT-05 y DT-06 (`index()` y `vistaIndex()` sin paginación) siguen igual: `vistaIndex()` hace `->get()` sin paginar.
