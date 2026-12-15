# PIIC-Optimizacion — Requisitos

> Versión: 1.0  
> Fecha: 2026-12-11  
> Rama: PIIC-Optimizacion  
> Fuente de verdad: código real auditado en esta rama.

---

## 1. Propósito

Este documento describe los requisitos que debe satisfacer la refactorización progresiva de PIIC. El objetivo es mejorar la organización interna sin alterar el comportamiento observable por los usuarios ni los contratos de datos consumidos por las vistas y rutas existentes.

---

## 2. Requisitos funcionales

### RF-01 Conservar el flujo completo de pedidos

El sistema debe mantener exactamente las siguientes transiciones de estado para `estado_solicitud`:

| Desde | Acción | Hacia |
|---|---|---|
| `Borrador` | Supervisor envía a Gerencia | `Pendiente de gerencia` |
| `Rechazado por Gerencia` | Supervisor reenvía corregido | `Pendiente de gerencia` |
| `Devuelto por Compras` | Supervisor reenvía | `Pendiente de gerencia` |
| `Pendiente de gerencia` | Gerente autoriza | `Autorizado por gerencia` |
| `Pendiente de gerencia` | Gerente rechaza | `Rechazado por Gerencia` |
| `Autorizado por gerencia` | Supervisor confirma envío | `Enviado a Compras` |
| `Enviado a Compras` | Compras recibe | `En proceso` |
| `Enviado a Compras` | Compras rechaza | `Rechazado por Compras` |
| `En proceso` | Supervisor confirma surtido | `Atendido` |

**Criterio de aceptación:** ninguna transición puede ejecutarse sin pasar por la etapa anterior. El campo `estado_solicitud` en base de datos debe reflejar el valor correcto después de cada operación. El historial en `pedido_eventos` debe registrar el estado anterior y el nuevo.

### RF-02 Conservar las reglas de visibilidad por perfil

Cada tipo de usuario debe ver únicamente los pedidos que le corresponden:

- **Supervisor:** solo sus propios pedidos (filtro `created_by`).
- **Gerente (no Compras):** pedidos de su gerencia en estado `Pendiente de gerencia`.
- **Gerente de Compras (GComp):** pedidos de su propia gerencia más todos los que están en `Enviado a Compras`, `En proceso`, `Atendido` o `Rechazado por Compras`.
- **Admin / SubDirector:** todos los pedidos.
- **Almacén:** únicamente `tipo_pedido_id = 3` con estado `En proceso`.

**Criterio de aceptación:** el endpoint `GET /pedidos` y la vista `Compras.Pedido.index` deben devolver el mismo conjunto de pedidos para cada perfil. No deben aparecer pedidos ajenos ni ocultarse pedidos propios.

### RF-03 Conservar la generación de folios con bloqueo transaccional

El folio debe seguir el patrón `{CODIGO_GERENCIA}-{NNN}/{AA}` (con sufijo `-ALM` para pedidos de almacén). La generación debe ocurrir dentro de la misma transacción que crea el pedido y con `lockForUpdate` para evitar duplicados en concurrencia.

**Criterio de aceptación:** dos peticiones simultáneas de creación de pedido para la misma gerencia no deben generar el mismo folio.

### RF-04 Conservar las Policies y Gates

Todas las habilidades definidas en `PedidoPolicy` deben seguir siendo verificadas antes de ejecutar cada operación. No se puede procesar una transición sin la habilidad correspondiente.

**Criterio de aceptación:** una petición HTTP que intente realizar una transición sin el perfil correcto debe recibir respuesta 403.

### RF-05 Conservar el registro de autorizaciones

Cada envío a Gerencia o a Compras debe crear un registro en la tabla `autorizacions` con `resultado = 'Pendiente'`. Cuando se resuelve la transición, ese registro debe actualizarse con `resultado`, `proceso_autorizado`, `fecha_autorizacion` y `observaciones`.

**Criterio de aceptación:** después de cualquier transición, la tabla `autorizacions` debe reflejar el resultado correcto. No deben existir duplicados de tipo `Pendiente` para el mismo tipo de autorización y el mismo pedido.

### RF-06 Conservar las notificaciones por correo

Las notificaciones deben enviarse fuera de la transacción crítica y no deben bloquear la operación si falla el SMTP. Cuando falla el envío, la operación se confirma igualmente y la respuesta incluye `notification_warning`.

**Criterio de aceptación:** si el servidor SMTP no está disponible, la operación de pedido se guarda correctamente y la respuesta al usuario indica la advertencia sin revertir el cambio.

### RF-07 Conservar las partidas (DetallePedido) y sus validaciones

Las partidas deben conservar su número de partida secuencial, sus validaciones de cantidad surtida según `EstadoSurtidoPartida`, y el registro de eventos individuales cuando cambia su estado.

**Criterio de aceptación:** no se puede confirmar surtido si existen partidas en estado `Pendiente` o `Parcial`. Las cantidades surtidas deben ser coherentes con el estado indicado.

### RF-08 Conservar los reportes PDF y Excel

Los endpoints `GET /pedidos/{pedido}/reporte/pdf` y `GET /pedidos/{pedido}/reporte/excel` deben seguir funcionando con el mismo formato y contenido. El PDF usa DomPDF y el Excel usa PhpSpreadsheet con diseño institucional rojo y blanco.

**Criterio de aceptación:** ambos endpoints responden con archivo descargable para cualquier pedido al que el usuario tenga acceso.

### RF-09 Conservar el flujo de Oficios

El registro de un oficio debe persistir en base de datos aunque falle el envío del correo. La notificación `OficioGenerado` debe adjuntar el PDF correctamente mediante `attachData()`.

**Criterio de aceptación:** después de registrar un oficio, el registro existe en base de datos independientemente del resultado del correo. El correo enviado incluye el PDF adjunto.

### RF-10 Conservar la autenticación y el 2FA por correo

El flujo de `EmailTwoFactorController` y `CodigoAccesoDosFactores` debe permanecer intacto. La notificación usa vista `emails.auth.codigo-verificacion` y no `introLines`.

**Criterio de aceptación:** el proceso de inicio de sesión con 2FA sigue funcionando. Las pruebas de autenticación no deben fallar por cambios en la notificación.

### RF-11 Conservar borradores y su expiración

Los pedidos en estado `Borrador` expiran tras `BORRADOR_DURACION_DIAS = 7` días. `PedidoRetentionService::expireDrafts()` los elimina. El scope `sinBorradoresVencidos` los oculta de los listados.

**Criterio de aceptación:** un pedido borrador con más de 7 días de antigüedad no aparece en listados ni puede ser consultado directamente.

---

## 3. Requisitos no funcionales

### RNF-01 Sin cambios en contratos externos

Las rutas nombradas, los métodos públicos de los controladores, las estructuras JSON de respuesta (`status`, `data`, `message`, `mail_sent`, `notification_warning`) y los nombres de las vistas Blade deben permanecer idénticos tras la refactorización.

### RNF-02 Alta cohesión y bajo acoplamiento

Cada clase debe tener una responsabilidad principal. Los servicios no deben depender entre sí en cadenas largas. Los controladores deben delegar la lógica de negocio a servicios pero conservar el control del flujo HTTP.

### RNF-03 Sin dependencias nuevas innecesarias

No se instalarán paquetes adicionales para esta refactorización. Se reutilizan las dependencias existentes: Laravel 12, Fortify, Eloquent, DomPDF, PhpSpreadsheet, openspout.

### RNF-04 Compatibilidad con MySQL/MariaDB

No se modificarán migraciones existentes ni se renombrarán tablas o columnas. Las migraciones que usan `ALTER TABLE ... MODIFY ENUM` son incompatibles con SQLite y deben ejecutarse solo en MySQL/MariaDB.

### RNF-05 Pruebas independientes por módulo

Cada fase de refactorización debe poder validarse con las pruebas del módulo correspondiente sin necesidad de ejecutar la suite completa. Las pruebas bloqueadas por incompatibilidad de entorno deben documentarse explícitamente.

### RNF-06 Commits pequeños y descriptivos

Cada fase termina con un commit que describe el cambio. No se combinan modificaciones de diferentes fases en un solo commit.

### RNF-07 Mantenibilidad

Un desarrollador nuevo debe poder identificar dónde implementar una nueva funcionalidad sin leer PedidoController completo. Los servicios resultantes deben tener nombres que describan su responsabilidad.

### RNF-08 Seguridad conservada

Las verificaciones con `Gate::authorize()` deben ejecutarse antes de cualquier operación de escritura. No se puede debilitar ninguna Policy ni Gate durante la refactorización.

---

## 4. Restricciones técnicas verificadas

| Componente | Versión real |
|---|---|
| PHP | ^8.2 |
| Laravel Framework | ^12.0 |
| Laravel Fortify | ^1.43 |
| Laravel Sanctum | ^4.0 |
| barryvdh/laravel-dompdf | ^3.1 |
| phpoffice/phpspreadsheet | ^5.12 |
| openspout/openspout | ^4.28 |
| PHPUnit | ^11.5 |

---

## 5. Límites del alcance

Esta refactorización **no incluye**:

- Cambios en rutas, nombres de métodos públicos o estructuras de respuesta JSON.
- Modificación de tablas, columnas o relaciones en base de datos.
- Nuevas funcionalidades para los usuarios.
- Cambios en el diseño institucional de las vistas Blade.
- Integración con la rama `main`, `develop` o `integracion-main`.
- Modificación de los archivos `.env` o credenciales.
