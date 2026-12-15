# Manual técnico de PIIC

**Estado:** borrador para revisión  
**Versión del sistema documentada:** completar al publicar  
**Fecha de revisión:** 3 de diciembre de 2026  
**Audiencia:** desarrollo, soporte, administración de infraestructura y responsables funcionales

> Este documento distingue el comportamiento observado en el repositorio de las funciones pendientes de validar o completar. No incluir credenciales, secretos, códigos 2FA ni datos personales reales. Confirmar configuración, versiones y procedimientos en el ambiente de despliegue antes de usarlo como guía operativa.

## 1. Propósito y alcance

PIIC es una aplicación web basada en Laravel para gestionar pedidos, autorizaciones, seguimiento, reportes, oficios, usuarios y catálogos. Este manual describe su estructura técnica y los procesos necesarios para instalar, configurar, probar y mantener la aplicación.

### 1.1 Estado funcional observado

| Funcionalidad | Estado observado en el proyecto | Acción antes de publicar |
|---|---|---|
| Flujo de pedidos y autorizaciones | Implementado en controladores, modelos, políticas y vistas. | Validar con los perfiles reales y datos del ambiente de publicación. |
| Folios de pedidos y otros módulos | Servicio común de generación; pedido muestra folio estimado y genera el folio al guardar. | Confirmar prefijos por tipo y verificar concurrencia en la base de producción. |
| Reportes de pedidos PDF y Excel | Rutas y controlador disponibles; PDF depende de un archivo de membrete. | Probar ambos formatos y revisar el recurso requerido en cada ambiente. |
| Segundo factor por correo | Código, desafío, límites y verificación diaria están implementados. | Validar canal de correo productivo y probar casos de extremo a extremo. |
| Avisos por cambios de pedido | El servicio de seguimiento envía correo a la cuenta responsable de la siguiente fase y registra el resultado. | Probar las direcciones y el transporte del ambiente final; confirmar la matriz de eventos con el área funcional. |
| Módulo general de oficios | Formularios existentes; al crear, guarda destinatarios seleccionados y envía el PDF generado como adjunto. Reporta fallos parciales. | Confirmar permisos y flujo departamental de Compras y DLyA; probar tipos y datos reales del formato. |
| Administración de usuarios | Rutas web y formularios protegidos por permiso existen en el código. | Confirmar acceso, permisos, validaciones y experiencia funcional en el ambiente final. |

## 2. Tecnologías y arquitectura

La aplicación utiliza PHP y Laravel. Las dependencias y versiones exactas deben obtenerse de `composer.json`, `composer.lock`, `package.json` y del ambiente de despliegue.

Organización principal del código:

- `routes/web.php`: rutas web y middleware.
- `app/Http/Controllers`: controladores web/API agrupados por módulo.
- `app/Models`: modelos y relaciones de persistencia.
- `app/Policies`: reglas de autorización por recurso.
- `app/Enums`: estados y valores controlados.
- `app/Services`: lógica reutilizable de folios, seguimiento, retención y 2FA.
- `app/Http/Requests`: validación de solicitudes.
- `resources/views`: vistas Blade.
- `database/migrations` y `database/seeders`: estructura y datos iniciales.
- `public/images`: recursos públicos usados por vistas y reportes.

El flujo de pedidos está principalmente en `PedidoController`, `AutorizacionController`, `PedidoPolicy`, `PedidoTrackingService`, `PedidoRetentionService` y el modelo `Pedido`.

## 3. Instalación y configuración

### 3.1 Requisitos por confirmar

Registrar aquí las versiones compatibles y aprobadas:

- PHP: `[versión]`
- Composer: `[versión]`
- Base de datos: `[motor y versión]`
- Node.js y npm: `[versiones si la compilación de frontend los requiere]`
- Servidor web y sistema operativo: `[valores del ambiente]`

### 3.2 Preparación local o de servidor

Procedimiento base que debe ajustarse al método oficial de despliegue:

1. Obtener la versión aprobada del repositorio.
2. Instalar dependencias PHP con Composer.
3. Crear el archivo de entorno a partir de la plantilla del proyecto.
4. Configurar base de datos, URL, zona horaria, correo, sesiones y almacenamiento.
5. Generar la clave de aplicación en una instalación nueva.
6. Ejecutar las migraciones aprobadas.
7. Cargar seeders solo cuando corresponda al ambiente y exista autorización.
8. Compilar recursos de frontend si el despliegue los utiliza.
9. Limpiar o reconstruir las cachés apropiadas para el ambiente.
10. Ejecutar pruebas y comprobaciones de salud antes de habilitar el acceso.

No ejecutar seeders de desarrollo sobre una base de producción sin revisar su efecto. No sobrescribir archivos de entorno con información real.

### 3.3 Variables de entorno

Documentar los nombres y propósito de las variables sin publicar sus valores:

- Conexión a base de datos.
- URL y clave de aplicación.
- Zona horaria y locale.
- Driver y parámetros de correo.
- Driver de sesión, caché, colas y almacenamiento.
- Parámetros de HTTPS y cookies, cuando correspondan.

La configuración real de SMTP debe mantenerse fuera del repositorio. `config/mail.php` consume `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME`, `MAIL_FROM_ADDRESS` y `MAIL_FROM_NAME`. Registrar quién administra estos valores y cómo se rotan, no los secretos. La aplicación envía por SMTP; no inicia ni automatiza la interfaz de escritorio Thunderbird.

## 4. Modelo de datos

Entidades principales observadas:

| Entidad | Responsabilidad |
|---|---|
| `usuarios` | Credenciales, relación a trabajador/gerencia/tipo de usuario y preferencias de seguridad. |
| `trabajadores` | Datos del trabajador asociado a una cuenta. |
| `gerencias` y `tipo_usuarios` | Agrupación organizacional y perfiles utilizados por las reglas de acceso. |
| `pedidos` | Datos generales, folio, tipo, solicitante, gerencia, estado de solicitud y estado operativo. |
| `detalle_pedidos` | Partidas, cantidades, unidades, descripción, uso y seguimiento de surtido. |
| `pedido_internos` | Detalle asociado a pedidos internos. |
| `autorizacions` | Responsable, tipo, resultado, fecha y observaciones de cada autorización. |
| `pedido_eventos` | Historial de transiciones y acciones de seguimiento. |
| `folio_compras` | Referencia generada al recibir el pedido en Compras. |
| `oficios` y tablas de detalle | Datos generales y detalles específicos según el tipo de oficio. |

Revisar las migraciones vigentes antes de mantener esta tabla. Las migraciones son la fuente de verdad para tipos, restricciones, índices y nulabilidad.

### 4.1 Historial y retención

Los pedidos utilizan borrado lógico. Los borradores tienen una duración de siete días (`Pedido::BORRADOR_DURACION_DIAS`). El servicio de retención busca los borradores vencidos y los elimina lógicamente; la consulta del panel también excluye los vencidos. Los identificadores de base de datos no se deben reutilizar.

La papelera de pedidos ofrece operaciones de restauración y eliminación permanente sujetas a autorización. Confirmar quién tiene acceso efectivo y cómo se respalda la información antes de eliminarla permanentemente.

## 5. Autenticación y autorización

### 5.1 Inicio de sesión

El proyecto configura autenticación personalizada mediante Laravel Fortify. La autenticación compara el usuario sin distinguir mayúsculas/minúsculas y verifica la contraseña almacenada. Las rutas protegidas requieren sesión autenticada y aplican middleware de verificación diaria cuando corresponda.

El modelo `Usuario` usa la tabla `usuarios`, define `contrasena` como campo de autenticación y mantiene ocultos los campos sensibles de serialización. Confirmar qué controlador de inicio de sesión atiende las rutas activas del ambiente antes de modificar el flujo.

### 5.2 Perfiles y reglas

- Supervisor: alcance sobre sus pedidos y operaciones que permita `PedidoPolicy`.
- Gerente: alcance de autorización sobre pedidos de su gerencia.
- Gerente GComp: es un Gerente cuyo código de gerencia es `GComp`; conserva el alcance de su gerencia y gestiona además la cola global de Compras.
- Almacén: alcance limitado a pedidos de almacén en proceso y acciones de surtido permitidas.
- Administrador y Subdirector: consulta global contemplada en la vista del panel; las operaciones siguen sujetas a políticas.
- Los demás perfiles no obtienen acceso a pedidos salvo que una regla explícita lo habilite.

La cuenta especial de tipo `Compras` puede permanecer en datos existentes, pero el flujo definido asigna las nuevas autorizaciones de Compras al gerente de GComp. No cambiar el tipo de `sup_gcomp` ni concederle la cola de Compras.

La ruta web de administración de usuarios está bajo `can:administrar-usuarios`. Verificar el Gate correspondiente, formularios, validaciones, redirecciones y el acceso visible antes de afirmar que el módulo está disponible en producción.

## 6. Flujo técnico de pedidos

### 6.1 Creación y folio

`PedidoController::store` valida y guarda el pedido dentro de una transacción. El estado inicial es `Borrador`; si se solicita envío inmediato, se crea la autorización de Gerencia y el estado pasa a `Pendiente de gerencia`. Las partidas y los detalles de pedido interno se registran en la misma operación.

El folio enviado desde el navegador no se toma como valor autoritativo. El backend lo genera al guardar mediante `FolioService` y la regla asociada al tipo de pedido.

### 6.2 Transiciones principales

| Origen | Actor/acción | Resultado | Nota funcional |
|---|---|---|---|
| Nuevo | Supervisor guarda borrador | `Borrador` | Visible al creador; vence a los siete días. |
| Borrador o pedido corregible | Supervisor envía a Gerencia | `Pendiente de gerencia` | Crea autorización pendiente para un Gerente de la misma gerencia. |
| `Pendiente de gerencia` | Gerente autoriza | `Autorizado por gerencia` | El Supervisor debe confirmar el envío. |
| `Pendiente de gerencia` | Gerente rechaza | `Rechazado por Gerencia` | Registra observaciones; el Supervisor puede corregir y reenviar. |
| `Autorizado por gerencia` | Supervisor confirma | `Enviado a Compras` | Crea autorización pendiente de tipo Compras asignada a un Gerente GComp. |
| `Enviado a Compras` | Gerente GComp recibe | `En proceso` | Registra recepción y genera referencia de Compras. |
| `Enviado a Compras` o etapa aplicable | Compras devuelve | `Devuelto por Compras` | Se requieren observaciones; el Supervisor puede corregir cuando la política lo habilita. |
| Etapa de Compras | Compras rechaza | `Rechazado por Compras` | Rechazo definitivo; no habilitar edición para el solicitante. |
| Pedido surtido | Supervisor confirma surtido | `Atendido` | Solo después de que las partidas tengan resultado final. |

El enum `EstadoSolicitudPedido` es la referencia de nombres exactos. No agregar un estado genérico `Rechazado`: se distinguen los resultados de Gerencia y Compras.

### 6.3 Estado operativo y partidas

`estado_solicitud` representa el flujo principal; `estado_id` representa el estado operativo asociado al catálogo de estados. Las partidas usan `EstadoSurtidoPartida`: Pendiente, Parcialmente surtido, Surtido, No surtido o Cancelado.

`confirmarSurtido` impide concluir mientras existan partidas pendientes o parcialmente surtidas. El seguimiento y las transiciones generan eventos mediante `PedidoTrackingService::registrarEvento`.

### 6.4 Autorizaciones

Las autorizaciones se guardan en `autorizacions`, enlazando pedido y usuario, con tipo, resultado, observaciones y fecha. El controlador comprueba la pertenencia, vuelve a validar el estado dentro de una transacción y bloquea los registros durante la transición para evitar procesamientos duplicados.

Tipos y resultados que se manejan actualmente:

- Gerencia: `Autorizado` o `Rechazado`.
- Compras: `Recibido`, `Devuelto` o `Rechazado`.

Las autorizaciones antiguas de Compras asignadas a una cuenta especial pueden requerir compatibilidad para el gerente GComp. Mantener esa regla solo mientras existan registros históricos que la necesiten; documentar cualquier eliminación posterior.

## 7. Folios

`FolioService` genera folios con el formato general `PREFIJO-001/26`:

- Prefijo según el módulo o tipo.
- Secuencia numérica con ceros a la izquierda.
- Dos dígitos del año.

El servicio conserva la continuidad respecto de folios heredados sin año y considera folios con año cuando corresponden al año vigente. El formulario puede mostrar una estimación; la generación autoritativa ocurre al guardar.

Registrar en una tabla de mantenimiento los prefijos por tipo de pedido, oficio y EPP, y confirmar el comportamiento ante solicitudes concurrentes. No renumerar registros existentes ni reutilizar IDs por motivo de folios.

## 8. Reportes de pedidos

Rutas de aplicación:

- PDF: `/pedidos/{pedido}/reporte/pdf`

El controlador verifica `view` sobre el pedido antes de generar el archivo.

- PDF: utiliza DomPDF y la vista de reporte. El archivo requiere `public/images/membrete_blanco.jpg`; debe estar presente y legible en cada ambiente.
- El nombre del archivo se deriva del folio.

Probar archivos con datos faltantes, pedidos internos y tipos distintos. Los errores de recurso faltante deben quedar visibles para soporte y no convertirse en descargas vacías.

## 9. Verificación en dos pasos por correo

La implementación actual usa `EmailTwoFactorService`, `EmailTwoFactorPolicy`, `EmailTwoFactorController` y la notificación `CodigoAccesoDosFactores`.

Reglas observadas:

- Requiere el desafío solo para cuentas con `email_2fa_enabled`.
- Código numérico de seis dígitos.
- Expiración del código: cinco minutos.
- Máximo: cinco intentos.
- Reenvío sujeto a espera de sesenta segundos y limitador de ruta.
- El código se almacena como hash y se invalida después de usarse, expirar o cancelar el desafío.
- La verificación diaria utiliza la zona `America/Mexico_City` y una cookie asociada al usuario y a la fecha local. Al cambiar el día, se requiere una nueva verificación.
- La opción de habilitar/deshabilitar 2FA por usuario está restringida al permiso administrativo.

El envío utiliza el canal `mail` de Laravel y la dirección de correo del usuario. Esto no demuestra por sí mismo que la integración con Thunderbird o el servidor corporativo esté configurada en producción. La configuración de transporte, TLS, autenticación, remitente, límites y registros debe completarse con el responsable de infraestructura sin incluir secretos en este documento.

## 10. Notificaciones de pedidos y correo corporativo

`PedidoTrackingService::registrarNotificacion` resuelve el usuario responsable, valida que tenga correo y envía una notificación mediante el canal mail de Laravel. Si falta la cuenta/dirección o falla el transporte, registra el evento de error sin exponer datos SMTP y devuelve un resultado de fallo al controlador. El cambio del pedido se conserva y el usuario recibe una advertencia para evitar que vuelva a enviar la misma transición.

### 10.1 Matriz requerida al implementar el envío

Completar una fila por evento:

| Evento | Estado origen/destino | Destinatario(s) | Contenido/plantilla | Adjuntos | Reintento y registro |
|---|---|---|---|---|---|
| Envío a Gerencia | Pedido pasa a pendiente de Gerencia | Gerente asignado a la gerencia del pedido | `PedidoSiguienteFase` | No | Resultado en logs; fallo devuelto a la interfaz |
| Resolución de Gerencia | Autorizado o devuelto/rechazado | Supervisor creador | `PedidoSiguienteFase` | No | Resultado en logs; fallo devuelto a la interfaz |
| Confirmación a Compras | Supervisor confirma pedido autorizado | Gerente de GComp | `PedidoSiguienteFase` | No | Resultado en logs; fallo devuelto a la interfaz |
| Recepción/devolución/rechazo de Compras | Cambio en autorización de Compras | Supervisor creador | `PedidoSiguienteFase` | No | Resultado en logs; fallo devuelto a la interfaz |
| Cambio de seguimiento | Seguimiento actualizado | Supervisor creador | `PedidoSiguienteFase` | No | Resultado en logs; fallo devuelto a la interfaz |
| Envío de oficio | Creación del oficio | Usuarios seleccionados que tengan correo válido | `OficioGenerado` | PDF creado desde los datos generales y el detalle del oficio | Resultado en logs; el oficio se conserva si falla el correo |
| Código de segundo factor | Login/desafío | Correo del usuario | `CodigoAccesoDosFactores` | No | Código temporal; registrar resultado sin exponerlo |

Las notificaciones utilizan los valores cargados por `config/mail.php` desde `.env`. Al cambiar dichos valores, reconstruir o limpiar la caché de configuración según el procedimiento de despliegue. Proteger credenciales, evitar registrar códigos o contenido sensible y recordar que un error de correo no revierte una transición ya confirmada.

## 11. Oficios

Existe un módulo general de oficios con tipos y detalles específicos, incluidos Repse, productos, comisiones y rutas. El controlador obtiene catálogos, calcula el folio siguiente con prefijo `OFI`, guarda el oficio, el detalle y las relaciones de destinatarios en una transacción. Después, `OficioCorreoService` crea un PDF en memoria y lo envía como adjunto a cada usuario seleccionado que tenga una dirección válida.

La implementación de permisos y flujo para crear oficios específicamente desde usuarios de Compras y DLyA debe revisarse como alcance propio. Antes de marcarlo como completado, documentar:

1. Perfiles y permisos de consulta, creación, edición y envío.
2. Tipos de oficio disponibles para cada departamento.
3. Campos generales y campos específicos por tipo.
4. Reglas de folio y generación del documento.
5. Destinatarios seleccionados y tratamiento de datos de contacto.
6. Validación del correo, generación del PDF en memoria y envío por SMTP.
7. Registro de auditoría, reintentos manuales y errores de correo.

Las políticas genéricas de oficios deben revisarse junto con las rutas y middleware reales antes de concluir cuál es el acceso efectivo en producción.

## 12. Administración de usuarios

El proyecto tiene rutas web de listado, creación, edición y consulta bajo el prefijo `admin/usuarios`, protegidas por `can:administrar-usuarios`. Los formularios utilizan solicitudes validadas para creación y actualización.

Antes de publicar el flujo como disponible, comprobar:

- Gate y asignación del permiso administrativo.
- Relación entre usuario, trabajador, gerencia y tipo de usuario.
- Reglas de contraseña y almacenamiento seguro.
- Unicidad y validación del nombre de usuario y correo.
- Cambio de rol/gerencia y su impacto en permisos.
- Activación de 2FA y baja o desactivación de cuentas.
- Rutas de retorno y nombres de rutas usados por los formularios.
- Pruebas de acceso no autorizado y de cada operación.

No confundir estos formularios web con rutas API antiguas que puedan tener reglas de autorización diferentes.

## 13. Seguridad, registros y privacidad

- Mantener credenciales y secretos solo en el gestor/configuración segura del ambiente.
- No guardar contraseñas en texto claro; revisar siempre las reglas de hash vigentes.
- No incluir códigos de 2FA en logs, capturas ni reportes.
- Aplicar políticas de autorización en servidor, además de ocultar acciones en la interfaz.
- Restringir descargas de reportes al mismo alcance del pedido.
- Proteger archivos y datos personales de trabajadores, proveedores y destinatarios.
- Definir retención, respaldo y acceso a los registros de eventos y errores.

## 14. Pruebas y validación

Ejecutar las pruebas relevantes antes de cada publicación. Entre las existentes/relevantes para este flujo se encuentran:

```text
php artisan test tests/Unit/PedidoPolicyTest.php
php artisan test tests/Unit/FolioServiceTest.php
php artisan view:cache
php artisan view:clear
git diff --check
```

Agregar o ejecutar pruebas de integración para:

- Crear borrador y enviar directamente a Gerencia.
- Aislamiento de pedidos por supervisor y gerencia.
- Acceso global del gerente GComp a la cola de Compras.
- Rechazo definitivo de Compras frente a devolución corregible.
- Expiración de borradores y visibilidad en papelera.
- Reportes PDF/Excel y ausencia del recurso de membrete.
- 2FA correcto, código incorrecto, expirado, límite y cambio de día.
- Envío de correo, reintentos y fallo del transporte cuando la integración se incorpore.
- Permisos de creación de usuarios y oficios para cada departamento.

Los comandos exactos deben ajustarse a la base de datos de pruebas y a las restricciones de las migraciones del proyecto.

## 15. Despliegue, respaldo y soporte

Completar según el procedimiento aprobado por infraestructura:

- Responsable y ventana de despliegue.
- Respaldo previo y procedimiento de restauración.
- Aplicación de migraciones y revisión posterior.
- Reinicio de workers/cachés si se incorporan colas.
- Pruebas de humo para login, panel, pedido, 2FA, reportes y correo.
- Ubicación y nivel de logs.
- Procedimiento de reversión.
- Contactos responsables de aplicación, base de datos y correo.

## 16. Registro de cambios

| Versión | Fecha | Cambio |
|---|---|---|
| Borrador | 03/12/2026 | Estructura inicial basada en el repositorio y los flujos revisados. |


---

## Sección agregada por PIIC-Optimizacion (diciembre 2026)

### Servicios de la capa de aplicación

Después de la refactorización de la rama PIIC-Optimizacion, los servicios disponibles son:

| Servicio | Namespace | Responsabilidad |
|---|---|---|
| `FolioService` | `App\Services` | Generación de cadenas de folio con formato `PRE-NNN/AA`. No tiene efectos secundarios. |
| `PedidoRetentionService` | `App\Services` | Expiración y eliminación de pedidos en estado Borrador vencidos. |
| `PedidoFolioService` | `App\Services\Compras` | Generación de folios específica de pedido: resuelve gerencia, tipo, prefijo `-ALM` y aplica `lockForUpdate` cuando corresponde. |
| `PedidoQueryService` | `App\Services\Compras` | Construye la consulta Eloquent de pedidos visible para un usuario según su perfil. Solo lectura, sin efectos secundarios. |
| `PedidoAutorizacionService` | `App\Services\Compras` | Gestiona el ciclo de vida de los registros `Autorizacion`: crea pendientes, busca responsables, cambia `estado_solicitud` y los cierra al resolverse. |
| `PedidoTrackingService` | `App\Services\Compras` | Recepción de pedidos por Compras, registro de eventos en `pedido_eventos` y envío de notificaciones por correo. |
| `OficioCorreoService` | `App\Services` | Prepara el PDF de un oficio y lo envía a sus destinatarios. El oficio queda guardado aunque falle el correo. |
| `EmailTwoFactorService` | `App\Services` | Generación, validación y gestión del código 2FA por correo. |

### Dónde implementar nuevas funcionalidades

- **Nueva transición de estado del pedido** → agregar la habilidad en `PedidoPolicy`, el método en `PedidoAutorizacionService` si implica crear o resolver una `Autorizacion`, y el método público en `PedidoController`.
- **Nuevo filtro de visibilidad por perfil** → modificar `PedidoQueryService::consulta()`.
- **Nuevo tipo de folio** → modificar `PedidoFolioService::generar()` para agregar el caso correspondiente.
- **Nueva notificación de pedido** → agregar clase en `app/Notifications/`, llamarla desde `PedidoTrackingService::registrarNotificacion()` si es genérica o directamente desde el controlador si es específica de una transición.
- **Nuevo tipo de oficio** → agregar caso en `OficiosController::crearDetalleOficio()`, crear modelo y migración correspondientes.
- **Nuevo reporte de pedido** → agregar método en `PedidoReporteController` o crear un nuevo controlador bajo `Api/Compras/`.

### Estrategia de pruebas

#### Bloqueo conocido: incompatibilidad SQLite (DT-03)

La migración `2026_11_30_140210_actualizar_estados_y_autorizaciones_pedidos.php` contiene:

```sql
ALTER TABLE pedidos MODIFY estado_solicitud ENUM(...) NOT NULL
```

SQLite no admite `MODIFY COLUMN`. Esto bloquea cualquier prueba Feature que ejecute migraciones completas con `DatabaseMigrations` usando la configuración predeterminada de `phpunit.xml` (SQLite en memoria).

**Síntoma:** `SQLSTATE[HY000]: General error: 1 near "MODIFY": syntax error`

#### Configuración recomendada para pruebas con MySQL

1. Crear una base de datos dedicada (nunca usar la base de producción):
   ```sql
   CREATE DATABASE piic_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. Crear el archivo `.env.testing` en la raíz del proyecto con las variables de conexión MySQL:
   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=piic_testing
   DB_USERNAME=tu_usuario
   DB_PASSWORD=tu_contraseña
   ```
   Laravel usa `.env.testing` automáticamente cuando ejecuta `php artisan test`.

3. Ejecutar las pruebas:
   ```
   php artisan test
   ```

4. Para ejecutar solo las pruebas de un módulo específico:
   ```
   php artisan test --filter PedidoControllerTest
   ```

**Regla absoluta:** nunca ejecutar `php artisan migrate:fresh` sobre la base de datos de producción. La base `piic_testing` es desechable; la de producción no.

#### Estado de las pruebas existentes (diciembre 2026)

| Prueba | Estado | Causa |
|---|---|---|
| `PedidoControllerTest::test_index_lists_orders` | ⚠️ Bloqueada | SQLite + `MODIFY ENUM` (DT-03) |
| `PedidoControllerTest::test_show_update_and_destroy_order` | ⚠️ Bloqueada | SQLite + `MODIFY ENUM` (DT-03) |

Problemas adicionales detectados en `PedidoControllerTest` que deben corregirse antes de ejecutar con MySQL:

- El namespace importado es `App\Http\Controllers\PedidoController` pero la clase real está en `App\Http\Controllers\Api\Compras\PedidoController`.
- El campo `creayed_by` en `createOrder()` tiene un typo; el campo real es `created_by`.
- Los mocks de `UpdatePedidoRequest` están incompletos para el método `update()` refactorizado.
- El método `index()` requiere un usuario autenticado con Gate; las pruebas no configuran usuario ni autenticación.

Estas pruebas deben reescribirse antes de considerarlas como cobertura válida. Documentar como tarea pendiente.
