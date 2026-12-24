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
| Reportes de pedidos PDF | Ruta y controlador disponibles para pedidos ya recibidos por Compras; depende del archivo de membrete. | Probar el PDF y revisar el membrete en cada ambiente. |
| Segundo factor por correo | Código, desafío, límites y verificación diaria están implementados. | Validar canal de correo productivo y probar casos de extremo a extremo. |
| Avisos por cambios de pedido | El servicio de seguimiento envía correo a la cuenta responsable de la siguiente fase y registra el resultado. | Probar las direcciones y el transporte del ambiente final; confirmar la matriz de eventos con el área funcional. |
| Oficio general y oficio de rutas | Funcionales: registro, edición, PDF con firma o nombre del elaborador, envío por correo y consulta del PDF desde el listado. | Probar con datos reales y las firmas escaneadas de los usuarios. |
| Contratos (compraventa y REPSE) y oficio de comisión | Funcionales: formulario, PDF propio, firmas y campos calculados. | Revisión legal del texto de los contratos; cargar los vehículos reales. |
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
- Zona horaria y locale. `APP_LOCALE=es`: los mensajes de Laravel (validación, inicio de sesión, contraseñas, páginas de error) están traducidos en `lang/es/` y `lang/es.json`. Los nombres legibles de los campos están en `lang/es/validation.php` (`attributes`).
- Driver y parámetros de correo.
- Driver de sesión, caché, colas y almacenamiento.
- Parámetros de HTTPS y cookies, cuando correspondan.

La configuración real de SMTP debe mantenerse fuera del repositorio. `config/mail.php` consume `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME`, `MAIL_FROM_ADDRESS` y `MAIL_FROM_NAME`. Registrar quién administra estos valores y cómo se rotan, no los secretos. La aplicación envía por SMTP; no inicia ni automatiza la interfaz de escritorio Thunderbird.

## 4. Modelo de datos

Entidades principales observadas:

| Entidad | Responsabilidad |
|---|---|
| `usuarios` | Credenciales, relación a trabajador/gerencia/tipo de usuario, preferencias de 2FA por correo y `firma_path` (referencia a la imagen de la firma digital, ver sección 17). |
| `trabajadores` | Datos del trabajador asociado a una cuenta. |
| `gerencias` y `tipo_usuarios` | Agrupación organizacional y perfiles utilizados por las reglas de acceso. |
| `pedidos` | Datos generales, folio de gerencia, tipo, solicitante, gerencia, proveedor (`proveedor_id`, obligatorio solo en pedidos generales), estado de solicitud y estado operativo. |
| `detalle_pedidos` | Partidas, cantidades, unidades, descripción, uso y seguimiento de surtido. |
| `pedido_internos` | Detalle asociado a pedidos internos. |
| `autorizacions` | Responsable, tipo, resultado, fecha y observaciones de cada autorización. |
| `pedido_eventos` | Historial de transiciones y acciones de seguimiento. |
| `folio_compras` | Folio de Compras (`GER-C-NNN/AA`, único) generado automáticamente al recibir el pedido en Compras. No se captura a mano. |
| `proveedors` | Catálogo de proveedores; un pedido general referencia uno. |
| `oficios` | Datos generales: folio, fecha, asunto, cuerpo, tipo, estado, lugar de emisión (`lugar_emision_id`), elaborador (`created_by`) y borrado lógico. Ya no tiene observaciones generales. |
| `oficios_rutas` | Un registro por concepto de la ruta: ruta, chofer (`trabajador_id`), pedido adjunto (`pedido_id`), tipo de aviso, carta porte, factura, número de recolección, recolección completa (por defecto "No") y observaciones opcionales. |
| `destinatarios` | Usuarios que reciben cada oficio por correo. |
| `lugares_emision` | Catálogo de municipio y estado desde donde se emite el oficio. |
| `oficios_productos`, `oficios_repses` | Detalle de los contratos de compraventa y REPSE (sección 11.6). |
| `oficios_comisiones` | Detalle del oficio de comisión: comisionado, vehículo, oficio solicitante, fechas y días (sección 11.7). |
| `vehiculos` | Catálogo de vehículos para las comisiones; se llena con seeder. |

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
- Separador (guion por defecto; el oficio de rutas usa espacio).
- Secuencia numérica con ceros a la izquierda; reinicia cada año.
- Dos dígitos del año.

Formatos vigentes:

| Documento | Formato | Ejemplo | Consecutivo | Dónde se genera |
|---|---|---|---|---|
| Pedido (folio de gerencia) | `{GERENCIA}-NNN/AA` (almacén: `{GERENCIA}-ALM-NNN/AA`) | `GTI-001/26` | Por gerencia | `PedidoFolioService`, al guardar el pedido |
| Folio de Compras | `GER-C-NNN/AA` | `GER-C-001/26` | Global | `FolioComprasService`, al recibir el pedido en Compras |
| Oficio general | `GCOMP NNN/AA` | `GCOMP 013/26` | Global, compartido con los contratos | `OficioFolioService`, al guardar el oficio |
| Oficio de rutas | `ASIGNACION DE RUTA NNN/AA` | `ASIGNACION DE RUTA 033/24` | Global | `OficioFolioService`, al guardar el oficio |
| Contratos (compraventa y REPSE) | `GCOMP NNN/AA` | `GCOMP 012/26` | Global, compartido con el oficio general | `OficioFolioService`, al guardar el oficio |
| Oficio de comisión | `GCOMP COM NNN/AA` | `GCOMP COM 004/26` | Global, propio | `OficioFolioService`, al guardar el oficio |

Los prefijos de los oficios están en `config/oficios.php` (`generales`, `rutas`, `contratos` y `comisiones`, clave `prefijo_folio`). El folio de un oficio no cambia al editarlo, aunque se cambie su tipo.

### 7.1 Pendiente de decisión: folios de oficios frente al sistema original

En el sistema original cada tipo de oficio tenía su propia tabla y su propio contador, así que dos tipos podían tener el mismo folio. En PIIC todos los oficios se guardan en la tabla `oficios` y el folio es único, por lo que estos formatos chocan:

| Folio original | Tipo (tabla original) | Choca con | Solución vigente |
|---|---|---|---|
| `GCOMP 001/ 26` | Oficio general (`oficios_generales`, contador `folios_ofg`) | Contratos de compraventa y REPSE, también `GCOMP NNN` | **Opción A (vigente):** oficio general y contratos comparten un solo consecutivo `GCOMP NNN/AA`. Los números se intercalan entre tipos. |
| `GCOMP NNN` | Contrato de compraventa y contrato REPSE | Entre ellos y con el oficio general | Mismo consecutivo compartido. |

**Opción B (propuesta):** el oficio general usa el código de la gerencia de quien lo crea (`GComp-001/26`, `DLyA-001/26`), con consecutivo propio por gerencia; los contratos conservan `GCOMP NNN/AA` sin compartir números. En el original todo salía como GCOMP porque era el sistema de Compras; en PIIC también crea oficios DLyA. Para aplicarla basta con dejar `generales.prefijo_folio` en `null`.

Otras diferencias de formato con el original, también por confirmar:

- El original deja un espacio después de la diagonal (`/ 26`); PIIC no (`/26`).
- En el original el consecutivo no se reinicia cada año (es el id autoincremental de la tabla de folios); en PIIC vuelve a 001 cada año.
- El original tiene un **oficio de incidencias** (`oficios_incidencias`, contador `folios_ofi`, folio `GCOMP INC001/ 26`, sin espacio entre `INC` y el número) que no existe en PIIC. Su prefijo `GCOMP INC` no choca con los demás.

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

### 11.1 Acceso

`OficiosPolicy` permite consultar, crear, editar y eliminar oficios a dos perfiles: el Gerente de Compras (gerencia `GComp`) y el Gerente de DLyA. Los demás perfiles, incluido el administrador, no tienen acceso.

Los contratos (compraventa y REPSE) solo los crea, edita y elimina el Gerente de Compras (`OficiosPolicy::usarTipo`); el Gerente de DLyA puede consultarlos y ver su PDF, pero no los ve como opción al crear un oficio.

### 11.2 Componentes

| Componente | Responsabilidad |
|---|---|
| `OficiosController` | Listado, formularios, registro y edición. Valida destinatarios y pedidos adjuntos, guarda en una transacción y después envía el correo. |
| `OficioPdfController` | Muestra el PDF en una pestaña (`oficios.pdf.visualizar`) o lo descarga (`oficios.pdf.descargar`). |
| `OficioFolioService` | Folio según el tipo (sección 7). |
| `OficioRutaService` | Crea, actualiza y elimina los conceptos del oficio de rutas. |
| `OficioDocumentoService` | Genera el PDF. El oficio general se personaliza por destinatario; rutas, contratos y comisión usan un formato propio, igual para todos. |
| `OficioCorreoService` | Envía el PDF adjunto a cada destinatario con correo válido. En rutas genera el PDF una sola vez. |
| `config/oficios.php` | Rutas de los membretes y el identificador del folio de rutas. |

### 11.3 Registro

1. Se valida el formulario y que cada destinatario tenga un correo válido.
2. En rutas, cada pedido adjunto debe ser visible para el usuario (`PedidoQueryService`) y **estar recibido por Compras** (tener folio de Compras).
3. En una transacción: se resuelve el lugar de emisión (puede crearse uno nuevo), se genera el folio, se crea el oficio con estado "En espera" y se guardan el detalle y los destinatarios.
4. Fuera de la transacción se envía el correo. Si falla, el oficio queda guardado y se muestra una advertencia.

El estado no se elige al crear; se cambia al editar. Al editar no se modifican los destinatarios ni se reenvía el correo.

### 11.4 Oficio de rutas

Cada concepto toma de su pedido el proveedor, el proyecto, el folio de Compras y el folio de gerencia. "Recolección completa" inicia en "No" y se actualiza al editar, cuando la ruta concluye.

El PDF usa hoja carta horizontal (279.4 × 215.9 mm), la misma proporción que el membrete horizontal. La tabla usa anchos en porcentaje y márgenes mayores al área no imprimible de una impresora, por lo que no se recorta. Si los conceptos no caben, continúan en otra página. El oficio general usa carta vertical.

Si el estado del oficio es "Cancelado", el PDF usa el membrete de cancelado.

### 11.5 Membretes

Los membretes están en `public/images/` (vertical, horizontal y sus versiones de cancelado). Deben estar a una resolución de impresión (unos 200 DPI): una imagen demasiado grande hace que cada PDF pese varios MB y el envío por correo puede exceder el tiempo de espera. Los originales en alta resolución se respaldaron en `storage/app/membretes-originales/`.

### 11.6 Contratos (compraventa y REPSE)

Ambos tipos generan un contrato en PDF (carta vertical) cuyo texto está en `resources/views/Oficios/Contratos/reportes/pdf.blade.php`, basado en el contrato del sistema original. No usan el cuerpo del oficio: el formulario lo oculta.

| Tipo | Tabla | Datos que captura |
|---|---|---|
| Contrato compraventa | `oficios_productos` | Empresa, proveedor, productos, monto total, IVA (%), tipo de pago, monto a pagar, folio de factura, fecha de entrega y fecha de firma. Solo con pago de **Anticipo** (pago parcial): porcentaje, cómo se pagará el resto, días de notificación y descuento (%); el PDF agrega las cláusulas cuarta a sexta. Con **Pago total**, el modelo guarda porcentaje = 100 y deja vacíos los demás. |
| Contrato REPSE | `oficios_repses` | Empresa, proveedor, objetos sociales, credencial, registro REPSE, folio y actividad especializada, servicio a realizar, vigencia y fechas, servicios prestados, precio, IVA, total, observaciones, plazo de pago, correos para facturas, aviso de terminación, contacto del contratante y fecha de firma. |

Datos que el PDF toma de otros registros:

- Empresa: nombre, RFC y domicilio fiscal (`empresas`).
- Proveedor: razón social y RFC (`proveedors`); domicilio, teléfono y correo del registro más reciente de `datos_proveedors`.
- Representante de la empresa: el usuario que elaboró el oficio, con su firma digital o su nombre.
- Coordinador de Compras (REPSE, contacto del contratante y testigo): un usuario de la gerencia `GComp` (`oficios_repses.contacto_usuario_id`), con su firma digital o su nombre.

Firmas: las personas registradas en el sistema (elaborador y coordinador) llevan su firma digital o su nombre dentro del recuadro. Las personas ajenas a la empresa o no registradas (proveedor/contratista y el primer testigo del REPSE) tienen un recuadro vacío para firmar.

Campos calculados (`public/js/oficios/contratos-calculos.js`): el total del REPSE (precio + IVA en pesos), el monto de la compraventa (monto total × porcentaje) y la vigencia del REPSE (a partir de las fechas) se llenan solos y siguen siendo editables; si el usuario los cambia a mano, se respeta su valor.
- Ciudad de firma y jurisdicción: el lugar de emisión del oficio.

`TipoOficio` concentra los nombres de los tipos y, para cada uno, el campo del formulario, la relación y la sección que se muestra. Usar sus constantes en lugar de escribir el nombre como texto.

### 11.7 Oficio de comisión

Lo crean el Gerente de Compras y el Gerente de DLyA. Tabla `oficios_comisiones` (migración `2026_12_22_150100_completar_oficios_comisiones`). No usa el cuerpo del oficio: el texto lo arma `resources/views/Oficios/Comisiones/reportes/pdf.blade.php` (carta vertical, basado en el oficio del sistema original). El PDF es el mismo para todos los destinatarios.

| Campo | Contenido |
|---|---|
| `trabajador_id` | Comisionado o chofer, de la tabla `trabajadors` (todos los trabajadores; la tabla no tiene puesto). |
| `vehiculo_id` | Vehículo del catálogo `vehiculos` (solo activos). |
| `comision`, `ciudad_destino` | Qué se hará y a dónde. |
| `oficio_solicitante`, `emite_oficio`, `fecha_oficio` | Folio, emisor y fecha del oficio que solicita la comisión. Son texto: ese oficio puede ser externo a PIIC. |
| `fecha_hora_inicio`, `fecha_hora_termino` | Inicio y término; el término no puede ser anterior al inicio. |
| `dias` | Días naturales de la comisión, contando el día de inicio y el de término. Se calcula en el formulario (`data-calculo="dias"`) y se puede corregir. |

Catálogo `vehiculos` (migración `2026_12_22_150000_create_vehiculos_table`): número económico (opcional, único), marca, modelo, año, placas (únicas), color y `activo`. No tiene pantallas; se llena con `VehiculoSeeder` (los registros incluidos son de ejemplo y deben reemplazarse por los reales).

Firmas: el elaborador lleva su firma digital o su nombre. El comisionado lleva la firma del usuario ligado a su trabajador (`usuarios.trabajador_id`) si existe y tiene firma; si no, un recuadro vacío para firmar a mano. Si el oficio está cancelado se usa `comisiones.membrete_cancelado_path`.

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

Los formularios de creación y edición incluyen un campo para seleccionar la imagen de la firma digital del usuario (sección 17).

La verificación en dos pasos con aplicación autenticadora (Fortify TOTP) se retiró: no se usaba por restricciones de la empresa. Se eliminaron sus columnas (`two_factor_*`), la página `/seguridad` y el trait `TwoFactorAuthenticatable`. La única verificación en dos pasos es la de correo (sección 9).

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
- Reporte PDF (solo pedidos recibidos por Compras) y ausencia del recurso de membrete.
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
| Borrador | 22/12/2026 | Oficio general y de rutas, folios por tipo, folio de Compras automático, proveedor en pedidos, firmas digitales y retiro del 2FA con aplicación. |

## 17. Firmas digitales

Los PDF de oficios llevan un recuadro de firma para el usuario que elaboró el oficio. Si el usuario tiene una firma registrada, la imagen aparece en el recuadro y su nombre debajo. Si no tiene, el recuadro muestra su nombre.

### 17.1 Dónde se guardan

| Qué | Dónde |
|---|---|
| Imagen que usa el sistema | `storage/app/private/firmas/{id del usuario}.png` (o `.jpg`). Es el disco privado `local`: no es accesible desde el navegador. |
| Referencia en la base de datos | `usuarios.firma_path`, con la ruta relativa al disco (por ejemplo `firmas/7.png`). |
| Escaneos originales | Pueden guardarse fuera del sistema, en una carpeta de la empresa con acceso restringido. El sistema no depende de ellos: al subir la firma guarda su propia copia. |

No colocar las firmas en `public/`, porque cualquiera con la dirección podría descargarlas.

### 17.2 Cómo se registran

Desde **Administración de usuarios**, al crear o editar un usuario, seleccionar la imagen en el campo **Firma digital** y guardar. Formatos aceptados: PNG o JPG, máximo 2 MB. Recomendado: PNG con fondo blanco o transparente, recortado al trazo de la firma.

Al editar se puede reemplazar la firma (seleccionando otra imagen) o quitarla (casilla "Quitar la firma registrada"). Al reemplazarla, el archivo anterior se elimina.

### 17.3 Componentes

- `FirmaUsuarioService` (`app/Services/Usuarios`): guarda, reemplaza, elimina y lee la firma.
- `UsuarioController::guardarWeb` y `actualizarWeb`: reciben el archivo del formulario.
- `OficioDocumentoService`: incrusta la firma en el PDF.

### 17.4 Respaldo

Incluir `storage/app/private/firmas/` en los respaldos del servidor. Si se pierde la carpeta, los PDF muestran el nombre del usuario en lugar de la firma hasta que se vuelva a subir.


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
| `PedidoAutorizacionService` | `App\Services\Compras` | Gestiona el ciclo de vida de los registros `Autorizacion`: crea pendientes, busca responsables, cambia `estado_solicitud`, registra las decisiones de Gerencia y Compras (`decidir`, `recibirEnCompras`) y avisa al responsable pendiente (`notificarResponsable`). |
| `PedidoRegistroService` | `App\Services\Compras` | Alta y edición de pedidos con sus partidas (agrega, actualiza, elimina y renumera) y su detalle de pedido interno. Puede enviar el pedido a Gerencia en la misma transacción. |
| `PedidoSeguimientoService` | `App\Services\Compras` | Seguimiento de Compras (estado operativo y surtido por partida, con sus reglas de cantidad) y confirmación de surtido del Supervisor. |
| `PedidoTrackingService` | `App\Services\Compras` | Recepción de pedidos por Compras, registro de eventos en `pedido_eventos` y envío de notificaciones por correo. |
| `OficioCorreoService` | `App\Services` | Prepara el PDF de un oficio y lo envía a sus destinatarios. El oficio queda guardado aunque falle el correo. |
| `EmailTwoFactorService` | `App\Services` | Generación, validación y gestión del código 2FA por correo. |

### Componentes de vista reutilizables

Están en `resources/views/components/` (en minúsculas: Laravel busca ahí los componentes `<x-…>`; con mayúscula fallan en un servidor Linux). Se usan como etiquetas:

| Componente | Uso | Dónde se usa |
|---|---|---|
| `<x-cavi-background />` | Decoración de fondo y diálogos del sistema. | Panel, pedidos, proveedores, autorizaciones. |
| `<x-mensajes-sesion />` | Mensajes de éxito (`success`) y aviso (`warning`) después de guardar. | Panel. |
| `<x-pedido.estado :pedido="$pedido" />` | Etiqueta de color con el estado de solicitud del pedido. | Panel, listado y detalle de pedidos. |
| `<x-panel.menu :usuario="$usuario" />` | Menú lateral; cada opción según los permisos del usuario. | Panel. |
| `<x-panel.encabezado :usuario titulo descripcion />` | Barra superior con datos del usuario y cierre de sesión. | Panel. |
| `<x-panel.acceso-rapido :href titulo texto />` | Botón de acceso rápido. | Panel. |
| `<x-panel.tabla-pedidos … />` | Sección con tabla de pedidos, buscador y enlace "Ver todos". | Panel (6 tablas). |
| `<x-panel.tabla-oficios … />` | Sección con tabla de oficios: ver el PDF y, si se puede, editar. | Panel (recibidos, enviados, historial). |
| `<x-panel.actividad :grupos :usuario />` | Tarjeta de actividad pendiente. Con varios grupos (por ejemplo, el Gerente de Compras) muestra un botón por grupo con su total; el primero está seleccionado al entrar. | Inicio del panel. |
| `<x-buscador-tabla tabla="id" placeholder="…" [:columnas] />` | Buscador instantáneo en el navegador: filtra las filas mientras se escribe, sin distinguir mayúsculas ni acentos (`public/js/buscador-tabla.js`). Con `:columnas` agrega un selector "Todas las columnas / una columna". | Catálogos, oficios, usuarios, trabajadores, proveedores y pedidos (este con selector de columna). |

La tabla puede llevar `data-paginar="10"` y un contenedor `<div data-paginacion-de="idTabla">`: el script divide en páginas las filas que coinciden y dibuja "Mostrando x a y de z" con los botones de página (mismos estilos de la paginación anterior). Así lo usa el listado de pedidos: `PedidoController::vistaIndex` entrega todos los pedidos visibles del usuario y la búsqueda y la paginación ocurren en el navegador, sin peticiones al servidor. La columna "Creado por" muestra el nombre de quien creó el pedido (`Pedido::nombreCreador()`).

Si el volumen de pedidos llega a varios miles por usuario, conviene volver a paginar en el servidor y buscar con una petición por pausa de escritura.

Las tablas de acceso rápido del panel (pedidos actuales e historial, oficios enviados e historial de oficios) muestran lo que tuvo movimiento (`updated_at`) en los últimos 7 días, hasta ocho registros (`PanelController::DIAS_RECIENTES`). La actividad pendiente y los oficios recibidos en espera no vencen.

#### Qué muestra el panel a cada usuario

`PanelController` usa la misma consulta que el listado de pedidos (`PedidoQueryService`), así que el panel y el listado muestran los mismos pedidos:

| Perfil | Pedidos visibles | Actividad pendiente (inicio) |
|---|---|---|
| Administrador y Director | Todos. | Vacía. |
| Supervisor | Los suyos. | Sus pedidos por corregir, enviar o confirmar. |
| Gerente | Los de su gerencia pendientes de su autorización (los únicos que puede abrir). | Pedidos por autorizar. |
| Gerente de Compras | Los pendientes de su autorización y los de la etapa de Compras de todas las gerencias. | Dos tarjetas: "Pedidos por autorizar de tu gerencia" y "Pedidos por recibir en Compras". |
| Almacén | Pedidos de almacén en proceso. | — |
| Sin acceso a pedidos | Ninguno: se ocultan el menú de pedidos, los contadores y las tablas. | — |

Oficios, para cualquier usuario: "Recibidos" (oficios que le enviaron y siguen "En espera") e "Historial" (los que ya cambiaron de estado). Los recibidos en espera también aparecen en la tarjeta "Oficios recibidos" del inicio. Quien gestiona oficios ve además "Enviados" y el enlace "Consultar oficios". El destinatario abre el PDF de su propia copia (`OficiosPolicy::verPdf`); no puede abrir la de otro destinatario.

No hay listado de folios de Compras: el folio se consulta en la ficha del pedido.

El JavaScript del panel (menú y buscadores) está en `public/js/panel.js`.

### Dónde implementar nuevas funcionalidades

- **Nueva transición de estado del pedido** → agregar la habilidad en `PedidoPolicy`, el método en `PedidoAutorizacionService` si implica crear o resolver una `Autorizacion`, y el método público en `PedidoController`. Si es una decisión (cambia el estado y cierra la autorización), basta con llamar al método privado `decidir()` del controlador.
- **Cambios en el alta o edición de pedidos o sus partidas** → `PedidoRegistroService`. Las reglas de validación siguen en `StorePedidoRequest` y `UpdatePedidoRequest`.
- **Cambios en el seguimiento de Compras o en las reglas de surtido** → `PedidoSeguimientoService` y `ActualizarSeguimientoPedidoRequest`. Los estados operativos permitidos están en `Pedido::ESTADOS_SEGUIMIENTO`.
- **Cambios en la búsqueda del listado de pedidos** → scope `Pedido::buscar()`.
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
