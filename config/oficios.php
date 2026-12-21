<?php

return [
    'membrete_path' => public_path('images/membrete_blanco.jpg'),

    /*
    | Oficio de rutas (formato horizontal). Si alguna imagen no existe, el PDF
    | se genera sin membrete. Coloca los archivos en public/images/.
    */
    'rutas' => [
        'membrete_path' => public_path('images/membrete_blanco_horizontal.jpg'),
        'membrete_cancelado_path' => public_path('images/membrete_blanco_horizontal_cancelado.jpg'),
    ],
];
