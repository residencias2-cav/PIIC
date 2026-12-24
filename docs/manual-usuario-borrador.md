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
3. Completar la información general solicitada. La gerencia se obtiene de la relación del usuario cuando corresponde. En los pedidos generales, seleccionar el **proveedor**, que es obligatorio; en pedidos internos y de almacén el campo no aparece.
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

- **Recibir:** registra que Compras tomó el pedido, lo cambia a `En proceso` y le asigna automáticamente su folio de Compras (por ejemplo `GER-C-001/26`). Ese folio no se captura ni se modifica a mano; se consulta en la ficha del pedido.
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

En los listados de historial y en el listado de pedidos, el botón **PDF** descarga el reporte del pedido, diseñado para consulta o impresión. Solo aparece en los pedidos que Compras ya recibió (los que tienen folio de Compras); los pedidos rechazados por Compras no tienen reporte.

Incluye los nombres de quien solicitó, de quien autorizó en Gerencia y de quien recibió en Compras. El acceso al reporte conserva las mismas restricciones de consulta que el pedido. El nombre del archivo se construye a partir del folio. Si el reporte no se genera, informar el folio y el formato solicitado al área de soporte.

## 9. Oficios

Pueden crear y consultar oficios el Gerente de Compras y el Gerente de DLyA. Están disponibles el **oficio general**, el **oficio de rutas**, el **oficio de comisión** y los contratos (**compraventa** y **REPSE**).

### 9.1 Crear un oficio

1. Abrir **Oficios** y elegir **Nuevo oficio**.
2. Elegir el lugar de emisión. Si no aparece, seleccionar **+ Agregar otro lugar** y capturar municipio y estado.
3. Elegir el tipo de oficio. El folio que se muestra es una estimación; el definitivo se asigna al guardar.
4. Capturar asunto y cuerpo.
5. Seleccionar al menos un destinatario de la lista de usuarios con correo registrado.
6. Completar la sección del tipo elegido: rutas (9.2), contratos (9.2.1) o comisión (9.2.2).
7. Guardar. El sistema asigna el folio, deja el oficio en estado "En espera" y envía a cada destinatario un correo con el PDF adjunto.

Folios que asigna el sistema:

| Tipo | Ejemplo |
|---|---|
| Oficio general | `GCOMP 013/26` (comparte el consecutivo con los contratos) |
| Oficio de rutas | `ASIGNACION DE RUTA 033/24` (consecutivo y año) |
| Contrato de compraventa o REPSE | `GCOMP 012/26` (un solo consecutivo para ambos contratos y el oficio general) |
| Oficio de comisión | `GCOMP COM 004/26` (consecutivo propio y año) |

Si el envío falla total o parcialmente, el oficio queda registrado y el sistema muestra una advertencia. Consultar con soporte qué destinatarios recibieron el correo antes de solicitar otro envío, para evitar duplicados.

### 9.2 Oficio de rutas

1. Capturar el nombre de la ruta y elegir al chofer designado.
2. Agregar un concepto por cada pedido que se recolecta, con **+ Agregar concepto**. No hay límite de conceptos.
3. En cada concepto, elegir el tipo de aviso y el **pedido adjunto**. Solo aparecen los pedidos que ya recibió Compras; cada opción muestra el folio de gerencia y el folio de Compras.
4. Indicar carta porte, factura y número de recolección. Las observaciones son opcionales.
5. **Recolección completa** inicia en "No". Cuando la ruta concluya, editar el oficio y cambiarla a "Sí".

El PDF toma de cada pedido el proveedor, el proyecto y los dos folios.

### 9.2.1 Contratos de compraventa y REPSE

Solo el Gerente de Compras puede crear, editar o eliminar contratos. El Gerente de DLyA puede consultarlos y ver su PDF.

Al elegir uno de estos tipos, el campo **Cuerpo del oficio** se oculta: el texto del contrato lo arma el sistema con los datos capturados.

- **Compraventa:** elegir empresa y proveedor, describir los productos y capturar el monto total, el tipo de pago, el folio de factura y las fechas de entrega y firma.
  - **Pago total:** el monto a pagar es el monto total.
  - **Anticipo** (pago parcial): aparecen el porcentaje solicitado, cómo se pagará el resto, los días de notificación y el descuento. El monto a pagar se calcula con el porcentaje. El contrato agrega las cláusulas de garantía, verificación y rescisión; las dos últimas son texto fijo.
- **REPSE:** elegir empresa y proveedor y capturar las declaraciones (objetos sociales, credencial, registro REPSE, actividad), el servicio, la vigencia, los montos, las condiciones de pago, los correos para facturas, el aviso de terminación, el contacto del contratante y la fecha de firma.

El domicilio, teléfono y correo del proveedor se toman de sus **datos de proveedor**; si no están registrados, aparecen en blanco en el contrato. Firma por la empresa quien elabora el oficio.

Algunos campos se llenan solos y se pueden corregir: el **total** del REPSE (precio + IVA en pesos), el **monto** de la compraventa (monto total × porcentaje) y la **vigencia** del REPSE (a partir de las fechas). Debajo de los campos de texto libre se muestra cómo se leerán en el contrato, para capturarlos de forma que la frase tenga sentido.

### 9.2.2 Oficio de comisión

Lo pueden crear el Gerente de Compras y el Gerente de DLyA. Como en los contratos, el campo **Cuerpo del oficio** se oculta: el texto lo arma el sistema.

1. Elegir al **comisionado / chofer** de la lista de trabajadores y el **vehículo**.
2. Describir la comisión y la ciudad destino. Se lee: "Solicitamos su apoyo para: *la comisión* a la ciudad de *ciudad destino*".
3. Capturar los datos del oficio que solicita la comisión: folio, quién lo emite y su fecha.
4. Capturar la fecha y hora de inicio y de término. Los **días de comisión** se calculan solos (días naturales, contando el día de inicio y el de término) y se pueden corregir.

En el PDF firman quien elaboró el oficio (con su firma registrada o su nombre) y el comisionado. Si el comisionado no tiene una firma registrada en el sistema, su recuadro queda vacío para firmarlo a mano.

Los vehículos no se dan de alta desde el sistema; si falta uno, solicitarlo a soporte.

### 9.3 Consultar, ver el PDF y editar

- En el listado, **Ver PDF** abre el documento en una pestaña nueva, sin descargarlo. Si el oficio tiene varios destinatarios, se elige de cuál ver el PDF.
- **Editar** permite cambiar el estado del oficio, el lugar de emisión, el contenido y los datos de su tipo. Al terminar hay dos opciones: **Guardar cambios** (no envía correo) y **Guardar cambios y volver a enviar** (envía el PDF actualizado a los mismos destinatarios). Esta última pide confirmación antes de enviar, para evitar reenvíos por error.

### 9.3.1 Oficios recibidos

Cualquier usuario consulta en el panel, en el menú **Oficios**, los oficios que le enviaron:

- **Recibidos:** los que siguen "En espera". También aparecen en la tarjeta **Oficios recibidos** de la pantalla de inicio.
- **Historial:** los que ya fueron atendidos o cancelados.

El ícono de ver abre el PDF en una pestaña nueva. Cada destinatario ve solo su copia. Quien gestiona oficios tiene además **Enviados** (los que elaboró) y **Consultar oficios** (el listado completo).

### 9.4 Firma en el PDF

El PDF tiene un recuadro de firma para quien elaboró el oficio. Si su cuenta tiene una firma registrada (ver sección 10), aparece la imagen; si no, aparece su nombre.

El oficio de rutas se imprime en hoja carta horizontal; el oficio general, los contratos y el oficio de comisión, en carta vertical.

## 10. Usuarios y seguridad de cuentas

La versión del proyecto contiene rutas de administración de usuarios protegidas por un permiso administrativo. Antes de redactar este proceso como disponible para usuarios finales, confirmar que el menú, los formularios y los permisos están habilitados en el ambiente de trabajo.

Una vez validado, documentar:

- Quién puede crear o modificar cuentas.
- Cómo relacionar la cuenta con trabajador, gerencia y tipo de usuario.
- Cómo activar o desactivar el segundo factor.
- Cómo solicitar ayuda para recuperar el acceso.

No registrar contraseñas ni códigos de verificación en documentos o solicitudes de soporte.

### 10.1 Registrar la firma digital de un usuario

La firma se usa en los PDF de los oficios que elabora el usuario.

1. Escanear la firma y guardarla como imagen PNG o JPG de máximo 2 MB. Se recomienda recortarla al trazo, con fondo blanco o transparente.
2. Abrir **Administración de usuarios** y crear o editar al usuario.
3. En **Firma digital**, seleccionar la imagen y guardar.

Para reemplazarla, seleccionar otra imagen al editar. Para quitarla, marcar **Quitar la firma registrada**. La ficha del usuario indica si tiene firma registrada.

Los escaneos originales pueden conservarse en una carpeta de la empresa fuera del sistema; PIIC guarda su propia copia en una ubicación privada.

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
| Borrador | 22/12/2026 | Oficio general y de rutas, consulta del PDF desde el listado, firma digital de usuarios y retiro del reporte Excel. |

