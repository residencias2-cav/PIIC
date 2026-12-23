{{--
    PDF de contratos: compraventa ($esRepse = false) y REPSE ($esRepse = true).
    Hoja carta vertical. Texto basado en el contrato del sistema original.
--}}
@php
    $dinero = fn ($valor) => '$' . number_format((float) $valor, 2);

    $porcentaje = fn ($valor) => rtrim(rtrim(number_format((float) $valor, 2, '.', ','), '0'), '.');

    $fecha = fn ($valor) => $valor
        ? $valor->locale('es')->translatedFormat('j \d\e F \d\e Y')
        : '';

    $lugar = $lugarEmision ?: 'Sombrerete, Zacatecas';
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <style>

        /* Carta vertical. El margen superior deja libre el membrete
           en todas las páginas. */
        @page {
            size: letter portrait;
            margin: 38mm 22mm 25mm 22mm;
        }

        body {
            margin: 0;
            padding: 0;

            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5px;
            line-height: 1.55;

            color: #1e293b;
        }

        .membrete-fondo {
            position: fixed;

            top: -38mm;
            left: -22mm;

            width: 215.9mm;
            height: 279.4mm;

            z-index: -1;
        }

        .titulo {
            text-align: center;
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }

        .numero {
            text-align: right;
            margin: 6px 0 14px;
            font-weight: bold;
            color: #7f1d1d;
        }

        p {
            margin: 0 0 7px;
            text-align: justify;
        }

        .subtitulo {
            margin: 14px 0 8px;
            text-align: center;
            font-weight: bold;
            letter-spacing: 3px;
        }

        .clausula {
            font-weight: bold;
        }

        .inciso {
            margin-left: 7mm;
        }

        .montos p {
            margin: 0 0 2px;
        }

        /* Firmas */

        table.firmas {
            width: 100%;
            margin-top: 22px;
            border-collapse: collapse;
            page-break-inside: avoid;
        }

        table.firmas td {
            width: 50%;
            padding: 0 6mm 14px;
            text-align: center;
            vertical-align: top;
        }

        table.recuadro {
            width: 70mm;
            height: 22mm;
            margin: 0 auto 4px;
            border: 1px solid #1e293b;
            border-collapse: collapse;
        }

        table.recuadro td {
            padding: 0;
            text-align: center;
            vertical-align: middle;
        }

        table.recuadro img {
            max-width: 64mm;
            max-height: 18mm;
        }

        .nombre-firma {
            font-weight: bold;
        }

    </style>
</head>

<body>

    @if (!empty($membrete))
        <img class="membrete-fondo" src="{{ $membrete }}" alt="">
    @endif

@if (!$esRepse)
{{-- =========================================================
     CONTRATO DE COMPRAVENTA
     ========================================================= --}}

    <div class="titulo">CONTRATO DE COMPRAVENTA</div>
    <div class="numero">Contrato No. {{ $oficio->folio }}</div>

    <p>
        Contrato de compraventa de productos que establece los términos y
        condiciones que celebran por una parte {{ $empresa['nombre'] }}, con RFC
        {{ $empresa['rfc'] }}, con domicilio en {{ $empresa['domicilio'] }}, en su
        carácter de cliente, y por otra parte {{ $proveedor['nombre'] }} como
        proveedor, con RFC {{ $proveedor['rfc'] }}, con domicilio en
        {{ $proveedor['domicilio'] }}.
    </p>

    <div class="subtitulo">C L Á U S U L A S</div>

    <p>
        <span class="clausula">PRIMERA.</span>
        El proveedor se obliga a la entrega de {{ $detalle->productos }} propiedad
        del cliente, con un monto total de {{ $dinero($detalle->monto_total) }} que
        incluye IVA del {{ $porcentaje($detalle->iva) }}%.
    </p>

    @if ($detalle->esAnticipo())
        <p>
            <span class="clausula">SEGUNDA.</span>
            El cliente se obliga a pagar mediante transferencia el monto de
            anticipo de {{ $dinero($detalle->monto) }} correspondiente al
            {{ $porcentaje($detalle->porcentaje) }}% solicitado por el proveedor,
            con folio de factura {{ $detalle->folio_factura }}, acordando que el
            resto se pagará {{ $detalle->resto_pagara }}.
        </p>
    @else
        {{-- Pago total: no hay porcentaje ni resto por pagar. --}}
        <p>
            <span class="clausula">SEGUNDA.</span>
            El cliente se obliga a pagar mediante transferencia el monto total
            de {{ $dinero($detalle->monto) }}, con folio de factura
            {{ $detalle->folio_factura }}.
        </p>
    @endif

    <p>
        <span class="clausula">TERCERA.</span>
        La entrega de los productos será el día {{ $fecha($detalle->fecha_entrega) }}.
    </p>

    @if ($detalle->esAnticipo())
        <p>
            <span class="clausula">CUARTA.</span>
            Se establece como garantía la entrega en la fecha estipulada, en su
            totalidad, de los productos o servicios del presente contrato. En caso
            de no cumplir en la fecha, se debe notificar al cliente con
            {{ $detalle->notificacion }} días hábiles de anticipación para su
            conocimiento, y así aplicar un descuento del
            {{ $porcentaje($detalle->descuento) }}% del monto a depositar en el último
            pago del presente contrato, una vez entregado el producto y/o servicio,
            esto manejándose como descuento. En caso de afectar la operación de la
            obra se procederá a realizar un anexo al contrato.
        </p>

        <p>
            <span class="clausula">QUINTA.</span>
            El vendedor debe pagar los gastos de aquellas operaciones de
            verificación, comprobar la calidad de la mercancía, medida, peso y
            recuento.
        </p>

        <p>
            <span class="clausula">SEXTA.</span>
            En caso de no cumplir con la fecha estipulada en el anexo al contrato,
            se procede a rescindir el contrato establecido, obligándose el
            proveedor a regresar al 100% el monto transferido.
        </p>
    @endif

    <p>
        El presente contrato se firma de conformidad por ambas partes,
        comprometiéndose cada una de ellas a cumplirlo cabalmente, el día
        {{ $fecha($detalle->fecha_firma) }} en la ciudad de {{ $lugar }}.
    </p>

    <table class="firmas">
        <tr>
            <td>
                <table class="recuadro"><tr><td></td></tr></table>
                <div class="nombre-firma">{{ $proveedor['nombre'] }}</div>
                <div>Proveedor</div>
            </td>

            <td>
                <table class="recuadro">
                    <tr>
                        <td>
                            @if (!empty($representante['firma']))
                                <img src="{{ $representante['firma'] }}" alt="">
                            @else
                                <span class="nombre-firma">{{ $representante['nombre'] }}</span>
                            @endif
                        </td>
                    </tr>
                </table>
                @if (!empty($representante['firma']))
                    <div class="nombre-firma">{{ $representante['nombre'] }}</div>
                @endif
                <div>{{ $empresa['nombre'] }}</div>
                <div>Cliente</div>
            </td>
        </tr>
    </table>

@else
{{-- =========================================================
     CONTRATO REPSE
     ========================================================= --}}

    <div class="titulo">CONTRATO REPSE</div>
    <div class="numero">Contrato No. {{ $oficio->folio }}</div>

    <p>
        Contrato de prestación de servicios que celebran, por una parte,
        {{ $empresa['nombre'] }} (en lo sucesivo "EL CONTRATANTE"), representada en
        este acto por {{ $representante['nombre'] }}@if ($representante['cargo']), {{ $representante['cargo'] }}@endif,
        y por otra parte, {{ $proveedor['nombre'] }} (en lo sucesivo
        "EL CONTRATISTA"), al tenor de las siguientes declaraciones y cláusulas:
    </p>

    <div class="subtitulo">D E C L A R A C I O N E S</div>

    <p>I. Declara EL CONTRATANTE, que:</p>
    <p class="inciso">a) Su clave de Registro Federal de Contribuyentes es {{ $empresa['rfc'] }}.</p>
    <p class="inciso">b) Su domicilio fiscal es el ubicado en {{ $empresa['domicilio'] }}.</p>
    <p class="inciso">c) Requiere que EL CONTRATISTA le preste los servicios que se describen en la cláusula primera de este contrato.</p>
    <p class="inciso">d) Objeto social: {{ $detalle->ob_social_ctt }}.</p>

    <p>II. Declara EL CONTRATISTA, que:</p>
    <p class="inciso">a) Se identifica con su credencial de elector No. {{ $detalle->identificacion }}.</p>
    <p class="inciso">b) Dentro de su objeto social se encuentran, entre otras actividades, {{ $detalle->ob_social_cts }}.</p>
    <p class="inciso">c) Su clave de Registro Federal de Contribuyentes es {{ $proveedor['rfc'] }}.</p>
    <p class="inciso">d) Su número de Registro de Prestadoras de Servicios Especializados y Obras Especializadas es {{ $detalle->repse }}.</p>
    <p class="inciso">e) El folio que contiene la actividad u obra especializada es {{ $detalle->folio_actividad }}, actividad: {{ $detalle->actividad }}.</p>
    <p class="inciso">f) Su domicilio fiscal es el ubicado en {{ $proveedor['domicilio'] }}.</p>
    <p class="inciso">g) Su teléfono de contacto es: {{ $proveedor['telefono'] }}.</p>
    <p class="inciso">h) Su correo electrónico es: {{ $proveedor['correo'] }}.</p>

    <p>III. Declaran EL CONTRATANTE y EL CONTRATISTA, en adelante "LAS PARTES", que:</p>
    <p class="inciso">a) Se reconocen mutuamente la personalidad con la que comparecen a la celebración del presente contrato.</p>
    <p class="inciso">b) Es su deseo celebrar el presente contrato por así convenir a sus respectivos intereses.</p>

    <p>Expuestas las declaraciones precedentes, LAS PARTES convienen en otorgar las siguientes:</p>

    <div class="subtitulo">C L Á U S U L A S</div>

    <p class="clausula">PRIMERA. OBJETO DEL CONTRATO.</p>
    <p>
        EL CONTRATISTA se obliga a realizar a favor de EL CONTRATANTE el servicio
        consistente en {{ $detalle->actividad_realizar }}. En lo sucesivo y para todos
        los efectos del presente contrato, a los servicios descritos en esta
        cláusula se les denominará simplemente como LOS SERVICIOS.
    </p>

    <p class="clausula">SEGUNDA. PLAZO DEL CONTRATO.</p>
    <p>
        El presente contrato tendrá una vigencia de {{ $detalle->vigencia }} a partir
        de la firma del presente contrato; es decir, el contrato iniciará su
        vigencia el día {{ $fecha($detalle->fecha_inicio) }} y terminará el día
        {{ $fecha($detalle->fecha_fin) }}. Dicha vigencia podrá ser prorrogada
        siempre que EL CONTRATANTE lo solicite por escrito a EL CONTRATISTA.
    </p>

    <p class="clausula">TERCERA. CONTRAPRESTACIÓN.</p>
    <p>
        Los servicios prestados son: {{ $detalle->servicio_prestado }}. EL
        CONTRATANTE pagará a EL CONTRATISTA por la prestación de LOS SERVICIOS la
        cantidad total de:
    </p>
    <div class="montos inciso">
        <p>Precio: {{ $dinero($detalle->precio) }}</p>
        <p>I.V.A.: {{ $dinero($detalle->iva) }}</p>
        <p>Total: {{ $dinero($detalle->total) }}</p>
    </div>
    @if ($detalle->observaciones)
        <p>{{ $detalle->observaciones }}</p>
    @endif

    <p class="clausula">CUARTA. CONDICIONES DE PAGO.</p>
    <p>
        El pago de LOS SERVICIOS ejecutados se realizará dentro de los
        {{ $detalle->pago_servicio }}, contados a partir de que EL CONTRATANTE
        reciba la factura que refleje LOS SERVICIOS prestados, debiendo cumplir
        dicha factura con los requisitos fiscales que establecen o establezcan las
        leyes de la materia.
    </p>
    <p>
        Toda factura deberá llenarse con la siguiente información:
        {{ $empresa['nombre'] }} y el Registro Federal de Contribuyentes
        {{ $empresa['rfc'] }}, y ser enviada a la siguiente dirección de correo
        electrónico: {{ $detalle->correos_contacto }}.
    </p>
    <p>
        El pago de la contraprestación se realizará por medio de transferencia
        electrónica en la cuenta bancaria que para tal efecto señale EL CONTRATISTA.
    </p>

    <p class="clausula">QUINTA. OBLIGACIONES LABORALES DE EL CONTRATISTA.</p>
    <p>
        EL CONTRATISTA se obliga, bajo su más estricta responsabilidad, a poner a
        EL CONTRATANTE, así como a cualquiera de sus subsidiarias y afiliadas, en
        un plazo máximo de cuatro meses, libre y a salvo de cualquier reclamación
        relacionada con la Ley Federal del Trabajo, la Ley del Seguro Social, la
        legislación del INFONAVIT o cualquier otra disposición legal vigente en la
        cual se encuentre involucrada la persona o personas físicas que, bajo su
        dependencia y subordinación, ejecuten LOS SERVICIOS objeto del presente
        contrato, ya que no existirá de ninguna manera relación individual de
        trabajo, contrato individual de trabajo, subordinación jurídica ni vínculo
        alguno de derecho laboral entre EL CONTRATANTE, sus subsidiarias y
        afiliadas, y la persona o personas físicas que ejecuten LOS SERVICIOS
        objeto del presente contrato; por lo mismo, queda expresamente establecido
        que dicha persona o personas físicas son trabajadores exclusivos al
        servicio y subordinación de EL CONTRATISTA, y por ello la totalidad de los
        sueldos o salarios, prestaciones laborales y demás prestaciones o
        indemnizaciones a que esta persona o personas físicas tuvieren derecho
        serán responsabilidad única y exclusivamente de EL CONTRATISTA, quien será
        el único patrón y el único responsable frente a la persona o personas
        físicas mencionadas, toda vez que cuenta con elementos propios y
        suficientes para realizar el objeto del presente contrato y hacer frente a
        las obligaciones laborales que pudiese llegar a tener derivadas de la
        celebración de este instrumento.
    </p>
    <p>
        EL CONTRATISTA se obliga a cumplir puntualmente con las obligaciones a su
        cargo derivadas de los ordenamientos legales anteriormente citados;
        asimismo, se obliga a mantener afiliados a sus trabajadores ante el
        Instituto Mexicano del Seguro Social desde antes de que empiece la
        ejecución de LOS SERVICIOS objeto del presente contrato, y a mantenerlos
        durante todo el tiempo que dure el presente contrato, con derechos vigentes
        en el Régimen Obligatorio de Seguridad Social, cotizando con los salarios
        reales, obligándose a demostrar lo anterior con la entrega de la
        documentación respectiva a solicitud verbal o por escrito de EL
        CONTRATANTE, quien tendrá derecho a recibir de forma electrónica o impresa
        dicha documentación en el momento y bajo las condiciones que lo requiera.
        La violación a lo aquí dispuesto es causa de rescisión inmediata de este
        contrato.
    </p>
    <p>
        Acuerdan LAS PARTES que el plazo establecido en el primer párrafo de la
        presente cláusula podrá ser prorrogado a juicio de EL CONTRATANTE.
    </p>
    <p>
        En ningún momento EL CONTRATANTE, sus subsidiarias, afiliadas o alguno de
        sus representantes dará órdenes o instrucciones de trabajo a los
        trabajadores al servicio y subordinación de EL CONTRATISTA, y por ello en
        ningún momento existirá subordinación jurídica, relación de trabajo,
        contrato de trabajo ni vínculo alguno de derecho laboral entre EL
        CONTRATANTE, sus subsidiarias y afiliadas, y los trabajadores de EL
        CONTRATISTA; por ello, la totalidad de sus sueldos o salarios,
        prestaciones laborales y demás prestaciones o indemnizaciones a que esta
        persona o personas físicas tuvieren derecho serán responsabilidad única y
        exclusiva de EL CONTRATISTA.
    </p>
    <p>
        En caso de que, eventualmente, por un litigio o cualquier procedimiento
        contencioso administrativo donde fuera involucrado EL CONTRATANTE, se le
        imponga una condena económica o sanción administrativa derivada de
        cualquier reclamación de los trabajadores de EL CONTRATISTA con los que
        ejecute los servicios objeto del presente contrato, EL CONTRATISTA se
        obliga a cubrir cualquier cantidad en dinero y resarcir económicamente el
        daño en su totalidad que se genere o que se le imponga a EL CONTRATANTE,
        además de pagar los costos que por honorarios de abogados, asesores,
        gestores y cualquier otro realice EL CONTRATANTE para su adecuada defensa.
    </p>

    <p class="clausula">SEXTA. OBLIGACIONES FISCALES DE LAS PARTES.</p>
    <p>
        LAS PARTES se obligan a cumplir puntualmente con las obligaciones a su
        cargo derivadas de los ordenamientos fiscales vinculados con el presente
        contrato. En virtud de lo anterior, EL CONTRATISTA autoriza a EL
        CONTRATANTE a realizar todas las retenciones que correspondan por
        cualquier impuesto federal, estatal o municipal, como es el caso de los
        aplicables conforme a la ley, al pago de la contraprestación por LOS
        SERVICIOS. Asimismo, EL CONTRATANTE se obliga a entregar a EL CONTRATISTA,
        en términos de las disposiciones fiscales aplicables, los comprobantes de
        dichas retenciones.
    </p>
    <p>
        En caso de que EL CONTRATISTA aparezca en la publicación emitida por el
        Servicio de Administración Tributaria en términos del artículo 69 del
        Código Fiscal de la Federación, EL CONTRATANTE retendrá los pagos
        pendientes por la prestación de LOS SERVICIOS hasta en tanto EL
        CONTRATISTA no haya resuelto su situación fiscal y el Servicio de
        Administración Tributaria lo elimine de la lista en la que fue publicado.
    </p>
    <p>
        Por su parte, en caso de que EL CONTRATISTA sea señalado en cualquiera de
        las publicaciones emitidas por el Servicio de Administración Tributaria en
        términos del artículo 69-B del Código Fiscal de la Federación:
    </p>
    <p class="inciso">
        a) EL CONTRATANTE podrá dar por terminado el presente contrato sin
        responsabilidad para este, bastando notificación por escrito a EL
        CONTRATISTA, y retendrá todos los pagos pendientes que se hubieran generado
        por la prestación de LOS SERVICIOS, hasta en tanto EL CONTRATISTA no haya
        resuelto su situación fiscal y el Servicio de Administración Tributaria
        publique su nombre o denominación social en el listado de contribuyentes
        que desvirtuaron la presunción de inexistencia de operaciones, en el Diario
        Oficial de la Federación, o, en su caso, emita un oficio en donde considere
        que los montos pagados por EL CONTRATANTE a EL CONTRATISTA cumplen todos
        los requisitos fiscales para que se consideren deducibles.
    </p>
    <p class="inciso">
        b) EL CONTRATISTA se obliga a entregar a EL CONTRATANTE toda la
        información que sea necesaria para que este pueda demostrar, a
        satisfacción de la autoridad fiscal, la efectiva prestación de LOS
        SERVICIOS, a fin de hacer deducible el monto pagado y/o acreditar el
        Impuesto al Valor Agregado pagado.
    </p>
    <p class="inciso">
        c) En caso de que la autoridad fiscal resuelva que no es deducible el monto
        pagado por LOS SERVICIOS y/o no acreditable el Impuesto al Valor Agregado
        pagado por el mismo concepto, EL CONTRATISTA se obliga a responder por los
        daños y perjuicios que genere a EL CONTRATANTE.
    </p>

    <p class="clausula">SÉPTIMA. ENTREGA DE INFORMACIÓN FISCAL.</p>
    <p>
        Con el objeto de poder comprobar la materialidad de LOS SERVICIOS que
        ampara el presente contrato, EL CONTRATISTA se obligará a entregar a EL
        CONTRATANTE la siguiente documentación, siendo esta solicitada mediante
        oficio:
    </p>
    <p class="inciso">
        a) Los comprobantes fiscales de pago de salarios a sus trabajadores que
        hayan realizado LOS SERVICIOS, debiendo cuidar que dichos comprobantes
        cuenten con los requisitos que establecen las disposiciones fiscales y con
        el RFC de EL CONTRATISTA en su carácter de emisor.
    </p>
    <p class="inciso">b) Los acuses de recibo de los citados comprobantes fiscales de los trabajadores de EL CONTRATISTA.</p>
    <p class="inciso">c) La declaración de entero de las retenciones de impuestos efectuadas a dichos trabajadores.</p>
    <p class="inciso">d) Los comprobantes de pago al Instituto Mexicano del Seguro Social de las cuotas obrero-patronales.</p>
    <p>
        La entrega de la documentación antes mencionada será de forma electrónica
        y/o de cualquier otra forma que EL CONTRATANTE le requiera de manera verbal
        o por escrito a EL CONTRATISTA.
    </p>
    <p>
        LAS PARTES acuerdan que, ante cualquier requerimiento del Servicio de
        Administración Tributaria a EL CONTRATANTE en relación con LOS SERVICIOS
        que ampara este contrato, EL CONTRATISTA se obliga a proporcionarle a EL
        CONTRATANTE, de forma inmediata, cualquier información o documentación que
        sea necesaria y/o suficiente para cumplir con dicho requerimiento.
    </p>
    <p>
        Adicionalmente, EL CONTRATANTE solicitará información a EL CONTRATISTA con
        fundamento en lo señalado en el párrafo primero de la fracción II del
        artículo 5o. de la Ley del Impuesto al Valor Agregado: cuando se trate de
        servicios especializados o de la ejecución de obras especializadas a que se
        refiere el artículo 15-D, tercer párrafo, del Código Fiscal de la
        Federación, cuando se efectúe el pago de la contraprestación por el
        servicio recibido, el contratante deberá verificar que el contratista
        cuente con el registro a que se refiere el artículo 15 de la Ley Federal
        del Trabajo; asimismo, deberá obtener del contratista copia de la
        declaración del Impuesto al Valor Agregado y el acuse de recibo del pago
        correspondiente al periodo en que el contratante efectuó el pago de la
        contraprestación y del Impuesto al Valor Agregado que le fue trasladado. A
        su vez, el contratista estará obligado a proporcionar al contratante copia
        de la documentación mencionada, la cual deberá entregarse a más tardar el
        último día del mes siguiente a aquel en el que el contratante haya
        efectuado el pago de la contraprestación por el servicio recibido y el
        Impuesto al Valor Agregado a que se refiere esta fracción; en caso de no
        obtenerla en el plazo señalado, el contratante deberá presentar
        declaración complementaria en la cual disminuya los montos que hubiera
        acreditado por dicho concepto.
    </p>

    <p class="clausula">OCTAVA. TERMINACIÓN.</p>
    <p>
        EL CONTRATANTE se reserva la facultad de dar por terminado anticipadamente
        el presente contrato en cualquier tiempo, de forma unilateral, por así
        convenir a sus intereses, sin necesidad de recabar y obtener el
        consentimiento o autorización de la otra parte y sin necesidad de obtener
        resolución de los tribunales, bastando con notificación por escrito que sea
        entregada a EL CONTRATISTA con {{ $detalle->terminacion }}, en el entendido
        de que, en tal supuesto, la única responsabilidad a cargo de EL CONTRATANTE
        será el pago de LOS SERVICIOS efectivamente prestados hasta la fecha de
        terminación señalada en la notificación a que se refiere esta cláusula.
    </p>

    <p class="clausula">NOVENA. CONTACTOS, DOMICILIOS Y NOTIFICACIONES.</p>
    <p>
        Con el propósito de facilitar la comunicación de LAS PARTES en virtud del
        presente contrato, las personas que se mencionan a continuación serán los
        contactos entre LAS PARTES, en el entendido de que LAS PARTES podrán
        designar, en su caso, a otras personas que las sustituyan, debiendo dar
        aviso por escrito a la otra parte en los términos del presente contrato.
        Asimismo, todas las notificaciones que deban hacerse LAS PARTES en relación
        con el presente contrato serán por escrito, dirigidas a los domicilios que
        igualmente se señalan a continuación, y entregadas personalmente o por
        correo certificado con acuse de recibo.
    </p>
    <p class="inciso">Por EL CONTRATANTE: {{ $coordinador['nombre'] }}</p>
    <p class="inciso">Por EL CONTRATISTA: {{ $proveedor['nombre'] }}</p>
    <p>
        En el caso de que alguna de LAS PARTES cambie su domicilio, deberá
        notificarlo por escrito a la otra parte con anticipación de 15 (quince)
        días calendario; en caso contrario, la notificación se tendrá por hecha si
        es entregada en el domicilio que aparece en las declaraciones del presente
        contrato.
    </p>

    <p class="clausula">DÉCIMA. LEYES APLICABLES Y JURISDICCIÓN.</p>
    <p>
        Este contrato se celebra al amparo del Código de Comercio, el Código Civil
        Federal y demás ordenamientos aplicables; por lo mismo, para todo aquello
        que no se encuentre expresamente pactado en el presente contrato, LAS
        PARTES estarán a las disposiciones de los referidos ordenamientos en cuanto
        resulten aplicables, y para el caso de conflicto relacionado con la
        validez, interpretación, cumplimiento o ejecución del presente contrato,
        LAS PARTES se someten a la jurisdicción de los tribunales competentes de la
        ciudad de {{ $lugar }}, renunciando expresamente a cualquier otro fuero o
        jurisdicción que por razón de su domicilio presente o futuro pudiera
        corresponderles.
    </p>
    <p>
        Una vez leído el presente contrato por LAS PARTES y enteradas del
        contenido y alcance legal de todas y cada una de las cláusulas que lo
        componen y sus respectivos anexos, declaran que no existen vicios del
        consentimiento que pudieren invalidarlo o nulificarlo, y lo firman de
        conformidad el día {{ $fecha($detalle->fecha_firma) }} en la ciudad de
        {{ $lugar }}.
    </p>

    <table class="firmas">
        <tr>
            <td>
                {{-- Persona ajena a la empresa: recuadro vacío para su firma. --}}
                <table class="recuadro"><tr><td></td></tr></table>
                <div class="nombre-firma">{{ $proveedor['nombre'] }}</div>
                <div>CONTRATISTA</div>
            </td>

            <td>
                <table class="recuadro">
                    <tr>
                        <td>
                            @if (!empty($representante['firma']))
                                <img src="{{ $representante['firma'] }}" alt="">
                            @else
                                <span class="nombre-firma">{{ $representante['nombre'] }}</span>
                            @endif
                        </td>
                    </tr>
                </table>
                @if (!empty($representante['firma']))
                    <div class="nombre-firma">{{ $representante['nombre'] }}</div>
                @endif
                <div>{{ $empresa['nombre'] }}</div>
                <div>CONTRATANTE</div>
            </td>
        </tr>

        <tr>
            <td>
                {{-- Persona no registrada en el sistema: firma a mano. --}}
                <table class="recuadro"><tr><td></td></tr></table>
                <div>TESTIGO</div>
            </td>

            <td>
                {{-- Usuario del sistema: firma registrada o su nombre. --}}
                <table class="recuadro">
                    <tr>
                        <td>
                            @if (!empty($coordinador['firma']))
                                <img src="{{ $coordinador['firma'] }}" alt="">
                            @else
                                <span class="nombre-firma">{{ $coordinador['nombre'] }}</span>
                            @endif
                        </td>
                    </tr>
                </table>
                @if (!empty($coordinador['firma']))
                    <div class="nombre-firma">{{ $coordinador['nombre'] }}</div>
                @endif
                <div>Coordinador de Compras</div>
                <div>TESTIGO</div>
            </td>
        </tr>
    </table>

@endif

</body>
</html>
