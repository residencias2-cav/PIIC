<?php

return [
    'membrete_path' => public_path('images/membrete_blanco.jpg'),

    /*
    | Oficio general: "GCOMP 001/26", como en el sistema original. Usa el mismo
    | prefijo y separador que los contratos, por lo que comparten consecutivo
    | (el folio es único en la tabla oficios).
    | Si se deja vacío (null), el folio usa el código de la gerencia de quien
    | crea el oficio: "DLyA-001/26" (pendiente de decisión del supervisor).
    */
    'generales' => [
        'prefijo_folio' => 'GCOMP',
    ],

    /*
    | Oficio de rutas (formato horizontal). Si alguna imagen no existe, el PDF
    | se genera sin membrete. Coloca los archivos en public/images/.
    */
    'rutas' => [
        // Identificador del proceso en el folio: "ASIGNACION DE RUTA 033/24".
        'prefijo_folio' => 'ASIGNACION DE RUTA',

        'membrete_path' => public_path('images/membrete_blanco_horizontal.jpg'),
        'membrete_cancelado_path' => public_path('images/membrete_blanco_horizontal_cancelado.jpg'),
    ],

    /*
    | Contratos (compraventa y REPSE). Comparten un mismo consecutivo:
    | "GCOMP 001/26". Formato vertical con el membrete de config.
    */
    'contratos' => [
        'prefijo_folio' => 'GCOMP',
        'membrete_cancelado_path' => public_path('images/membrete_blanco_cancelado.jpg'),
    ],

    /*
    | Comisiones de choferes: "GCOMP COM 001/26", consecutivo propio.
    */
    'comisiones' => [
        'prefijo_folio' => 'GCOMP COM',
        // Mismo membrete vertical de cancelado que los contratos.
        'membrete_cancelado_path' => public_path('images/membrete_blanco_cancelado.jpg'),
    ],

];
