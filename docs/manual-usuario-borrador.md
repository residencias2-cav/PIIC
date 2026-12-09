# Manual de usuario de PIIC

**Estado:** borrador para revisión  
**Versión del sistema documentada:** completar al publicar  
**Fecha de revisión:** 3 de diciembre de 2026  
**Audiencia:** personal que consulta o registra información en PIIC

> Este borrador describe el comportamiento encontrado en el código del proyecto y las reglas de operación comunicadas hasta ahora. Antes de distribuirlo, confirmar los nombres visibles en el sistema, permisos habilitados en el ambiente de trabajo y cualquier cambio implementado después de esta fecha.

## 1. Objetivo y alcance

La Plataforma Integral de Información Corporativa (PIIC) permite registrar y dar seguimiento a pedidos, consultar sus reportes y administrar información de acuerdo con el perfil del usuario. El sistema también contiene módulos de oficios, catálogos y usuarios; el acceso y los procesos específicos de cada departamento deben verificarse antes de documentarlos como disponibles.

Este manual explica las operaciones de usuario. No sustituye las políticas internas de autorización ni los procedimientos administrativos de la empresa.

## 2. Acceso al sistema

1. Abrir la dirección de PIIC indicada por el área responsable.
2. Escribir el nombre de usuario y la contraseña asignados.
3. Si la cuenta tiene habilitada la verificación en dos pasos, completar el desafío de correo antes de entrar al panel.
4. Para salir, utilizar la opción de cierre de sesión del sistema.

No compartir la contraseña ni el código de verificación. Si no se puede iniciar sesión, comprobar que el nombre de usuario esté escrito correctamente y solicitar ayuda al área responsable.

### 2.1 Verificación en dos pasos por correo

Cuando se solicite la verificación:

1. Consultar el correo asociado a la cuenta.
2. Ingresar el código de seis dígitos en la pantalla de verificación.
3. Si el código expiró, solicitar uno nuevo cuando la opción esté disponible.
4. Si el código no llega, revisar la dirección registrada y la carpeta de correo no deseado; si el problema continúa, contactar al área responsable.

El código vigente dura cinco minutos. El sistema permite hasta cinco intentos y limita el reenvío para evitar solicitudes repetidas. La verificación se recuerda en el navegador hasta el cambio de día en la zona horaria de Ciudad de México. El segundo factor debe estar habilitado para la cuenta por una persona con permiso administrativo.

> **Por confirmar antes de publicar:** el texto de ayuda y los mensajes exactos de la pantalla; el canal de correo productivo; si el comportamiento varía entre navegadores o dispositivos.

## 3. Panel y navegación

Después de ingresar, el panel muestra las opciones y pedidos que corresponden al perfil. La disponibilidad de cada acción depende del rol, la gerencia, el estado del pedido y los permisos asignados.

- Utilizar los apartados de pedidos para consultar los registros recientes.
- Abrir el listado completo para consultar los pedidos permitidos al usuario.
- Usar el buscador o los filtros disponibles en la vista.
- Consultar el historial para localizar pedidos concluidos.
- Utilizar el acceso de regreso al panel cuando se necesite volver a la página principal.

Los pedidos de almacén se presentan en un alcance distinto al de los pedidos de otras áreas. No todos los perfiles tienen acceso a todos los tipos de pedido.

## 4. Perfiles y alcance general

La asignación efectiva de permisos se realiza en el sistema. Esta lista resume el alcance funcional y debe contrastarse con los nombres de perfil configurados en el ambiente de publicación.

| Perfil o función | Alcance general |
|---|---|
| Supervisor | Crear pedidos y consultar los propios. Puede corregir los pedidos devueltos en los estados habilitados. |
| Gerente | Consultar pedidos de su gerencia y atender las autorizaciones que tenga asignadas. |
| Gerente de GComp | Mantener sus funciones de gerente y atender la cola global de Compras. La cola de Compras corresponde al gerente de GComp, no a una gerencia independiente llamada Compras. |
| Almacén | Consultar pedidos de tipo almacén que estén en proceso y actualizar el surtido según los permisos disponibles. |
| Administrador o Subdirector | El código contempla alcance global para la consulta de pedidos. Las acciones de operación siguen sujetas a sus permisos específicos. |
| Compras y DLyA | La creación y envío de oficios para estos departamentos está en proceso de definición o validación. No asumir que tienen permisos activos por el solo hecho de pertenecer al departamento. |

El perfil `sup_gcomp` conserva el rol de Supervisor. La gestión de la cola de Compras está asignada al gerente de GComp, como `ger_gcomp`.

## 5. Crear un pedido

### 5.1 Preparar la solicitud

1. Desde el panel, elegir la opción para crear un pedido.
2. Seleccionar el tipo de pedido.
3. Completar la información general solicitada. La gerencia se obtiene de la relación del usuario cuando corresponde.
4. Agregar las partidas requeridas. Revisar cantidades, unidades, descripciones, uso y cualquier otro dato aplicable al tipo de pedido.
5. Para los pedidos internos, completar también la información del servicio y sus fechas, cuando se solicite.
6. Revisar el folio mostrado en el formulario. El valor mostrado antes de guardar es una estimación; el folio se genera al guardar el pedido.
7. Elegir guardar como borrador o enviar a revisión de Gerencia si la opción está disponible.

El formulario puede ofrecer una presentación normal o tabular. Ambas corresponden al registro del mismo tipo de información.

### 5.2 Borrador o envío inmediato

- **Guardar como borrador:** deja el pedido en estado `Borrador`; no inicia la autorización de Gerencia.
- **Enviar a Gerencia:** crea el pedido y lo deja en estado `Pendiente de gerencia`.

Un borrador puede ser consultado por su creador y tiene una duración de siete días. Al vencer, el registro deja de estar disponible como borrador activo. El identificador de base de datos no se reutiliza.

> **Por confirmar:** la ubicación exacta de cada botón en la versión publicada y el comportamiento mostrado cuando el borrador vence.

## 6. Flujo de pedidos y estados

El flujo general es:

1. El Supervisor captura el pedido, lo guarda como borrador o lo envía a Gerencia.
2. El Gerente de la gerencia del solicitante revisa el pedido.
3. Si Gerencia lo autoriza, el pedido regresa al Supervisor para que confirme su envío.
4. Al confirmar, pasa a la cola global de Compras, atendida por el gerente de GComp.
5. Compras registra la recepción y da seguimiento.
6. Si corresponde al proceso de surtido, el Supervisor confirma el resultado cuando todas las partidas tienen un resultado final.

### 6.1 Estados de solicitud

| Estado | Significado y acción esperada |
|---|---|
| `Borrador` | El creador aún no envía el pedido a revisión. |
| `Pendiente de gerencia` | Espera revisión del Gerente correspondiente. |
| `Autorizado por gerencia` | Gerencia autorizó; el Supervisor debe confirmar el envío a Compras. |
| `Enviado a Compras` | Está en la cola global de Compras para su recepción. |
| `En proceso` | Compras registró la recepción y el pedido continúa su seguimiento. |
| `Devuelto por Compras` | Compras solicita correcciones. El Supervisor puede editarlo y volver a enviarlo según las opciones habilitadas. |
| `Rechazado por Gerencia` | Gerencia no autorizó el pedido; el Supervisor puede corregirlo y volver a enviarlo. |
| `Rechazado por Compras` | Rechazo definitivo. El pedido no vuelve a edición; se debe crear otro si la necesidad persiste. |
| `Atendido` | El proceso concluyó. |
| `Cancelado` | Estado previsto en el sistema; confirmar con el responsable cuándo y por quién se utiliza. |

No se debe interpretar `Rechazado` como un estado único. El sistema diferencia `Rechazado por Gerencia` —que permite corrección— de `Rechazado por Compras` —definitivo—. Compras también puede devolver un pedido para correcciones, que no es lo mismo que rechazarlo definitivamente.

### 6.2 Acciones de Gerencia

1. Abrir la autorización pendiente y revisar la información general y las partidas.
2. Elegir autorizar o rechazar.
3. Al rechazar por Gerencia, registrar observaciones para que el Supervisor pueda corregir el pedido.
4. Si se autoriza, el Supervisor debe confirmar el pedido para enviarlo a Compras.

### 6.3 Acciones de Compras

El gerente de GComp atiende los pedidos de Compras a nivel global, además de conservar el alcance de su propia gerencia.

- **Recibir:** registra que Compras tomó el pedido y lo cambia a `En proceso`.
- **Devolver:** requiere observaciones y permite que el Supervisor corrija el pedido cuando el flujo lo habilite.
- **Rechazar:** requiere observaciones y deja el pedido en `Rechazado por Compras`, sin opción de edición para el Supervisor.

### 6.4 Seguimiento de almacén y partidas

Cuando el pedido involucra surtido, cada partida puede tener uno de estos resultados:

- `Pendiente`
- `Parcialmente surtido`
- `Surtido`
- `No surtido`
- `Cancelado`

Antes de confirmar el surtido, todas las partidas deben tener un resultado final; no pueden quedar como pendientes o parcialmente surtidas. La confirmación del Supervisor concluye el pedido como `Atendido`.

El estado general de la solicitud y el estado operativo del pedido son datos distintos. Una etiqueta como `En proceso` describe el flujo de autorización/atención; el estado operativo y los resultados de partidas describen el seguimiento del trabajo.

## 7. Consultar pedidos, fechas e historial

- Consultar los pedidos recientes desde el panel.
- Abrir la vista de pedidos para consultar el listado permitido al perfil.
- Seleccionar el tipo de pedido correspondiente, cuando existan filtros por tipo.
- Buscar por los criterios habilitados en la pantalla.
- Consultar el historial para revisar pedidos finalizados.

La fecha y hora de creación no siempre equivale al inicio de la espera de la acción actual. Para saber desde cuándo está pendiente, revisar la fecha de la transición o el evento de seguimiento que muestre la ficha del pedido.

> **Verificación pendiente:** confirmar en la interfaz publicada qué fecha se muestra en las tarjetas y tablas, y cuál representa el inicio de la etapa pendiente.

## 8. Reportes de pedidos

Desde la ficha de un pedido, utilizar la opción correspondiente para descargar:

- **PDF:** reporte diseñado para consulta o impresión.
- **Excel:** reporte tabular con información general, partidas y, cuando aplica, detalle del pedido interno.

El acceso al reporte conserva las mismas restricciones de consulta que el pedido. El nombre del archivo se construye a partir del folio. Si el reporte no se genera, informar el folio y el formato solicitado al área de soporte.

## 9. Oficios

El módulo contiene formularios para distintos tipos de oficio. Cuando la opción esté habilitada para la cuenta:

1. Abrir **Oficios** y elegir **Nuevo oficio**.
2. Seleccionar el tipo y estado que correspondan.
3. Capturar asunto, cuerpo y los datos específicos del tipo seleccionado.
4. Seleccionar al menos un destinatario de la lista de usuarios con correo registrado.
5. Guardar el oficio. El sistema genera el folio y envía a cada destinatario seleccionado un correo con el PDF adjunto.
6. Volver al listado para consultar el oficio.

No asumir que todos los oficios tienen el mismo formulario: los datos dependen del tipo de oficio.
Si el envío falla total o parcialmente, el oficio queda registrado y el sistema muestra una advertencia. Consultar con soporte qué destinatarios recibieron el correo antes de solicitar otro envío, para evitar duplicados. El acceso específico de Compras y DLyA debe validarse con los permisos de la versión desplegada.

## 10. Usuarios y seguridad de cuentas

La versión del proyecto contiene rutas de administración de usuarios protegidas por un permiso administrativo. Antes de redactar este proceso como disponible para usuarios finales, confirmar que el menú, los formularios y los permisos están habilitados en el ambiente de trabajo.

Una vez validado, documentar:

- Quién puede crear o modificar cuentas.
- Cómo relacionar la cuenta con trabajador, gerencia y tipo de usuario.
- Cómo activar o desactivar el segundo factor.
- Cómo solicitar ayuda para recuperar el acceso.

No registrar contraseñas ni códigos de verificación en documentos o solicitudes de soporte.

## 11. Correos y notificaciones

Los cambios principales de proceso de un pedido envían avisos a la persona responsable de la siguiente acción: Gerencia al enviar un pedido, GComp al confirmar el Supervisor y el Supervisor al resolverse una autorización o cambiar el seguimiento. El correo de verificación en dos pasos también usa el servicio de correo de la aplicación.

El envío utiliza el transporte SMTP configurado para la aplicación; no abre ni controla el programa Thunderbird del usuario. Si el aviso no se pudo enviar, el cambio del pedido se conserva y se muestra una advertencia para contactar al área de soporte.

## 12. Ayuda y problemas frecuentes

| Problema | Qué revisar |
|---|---|
| No puedo entrar | Usuario, contraseña y estado de la cuenta; contactar al administrador si persiste. |
| No recibo el código de verificación | Correo asociado, carpeta no deseada, vencimiento y límite de reenvío. |
| No veo un pedido | Perfil, gerencia, autoría del pedido, tipo y estado actual. |
| No puedo editar | El estado puede no permitir edición; los rechazos definitivos de Compras no se editan. |
| El pedido no avanza | Revisar quién tiene la acción pendiente y las observaciones registradas. |
| No puedo descargar un reporte | Confirmar que se tiene acceso al pedido y reportar folio y formato. |
| No llega un correo de pedido u oficio | Confirmar que el envío de ese tipo de aviso esté implementado y configurado; no confundirlo con el correo de 2FA. |

Al solicitar soporte, incluir el folio, la acción realizada, la fecha aproximada y el mensaje de error. No enviar contraseñas, códigos 2FA ni información sensible innecesaria.

## 13. Cambios del manual

| Versión | Fecha | Cambio |
|---|---|---|
| Borrador | 03/12/2026 | Estructura inicial basada en los flujos revisados del proyecto. |

