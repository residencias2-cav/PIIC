/*
 * Campos que se calculan a partir de otros, pero siguen siendo editables.
 *
 * <input data-calculo="tipo" data-origen="idA,idB[,idC]">
 *   - suma:      A + B                        (total = precio + IVA)
 *   - pago:      A × B / 100; si B está deshabilitado (pago total), A
 *                (monto a pagar a partir del total, el porcentaje y el tipo de pago C)
 *   - vigencia:  texto a partir de dos fechas (ej. "6 meses")
 *   - dias:      días naturales entre dos fechas y horas, contando el
 *                día de inicio y el de término (oficio de comisión)
 *
 * Mientras el usuario no escriba en el campo, se actualiza al cambiar los
 * campos de origen. Si lo edita a mano, se respeta su valor; si lo deja
 * vacío, vuelve a calcularse.
 */
document.addEventListener('DOMContentLoaded', function () {

    function numero(campo) {
        const valor = parseFloat(campo.value);
        return Number.isFinite(valor) ? valor : null;
    }

    function fecha(campo) {
        if (!campo.value) {
            return null;
        }
        const [a, m, d] = campo.value.split('-').map(Number);
        return new Date(a, m - 1, d);
    }

    function sumarMeses(base, meses) {
        const resultado = new Date(base.getFullYear(), base.getMonth() + meses, base.getDate());
        // Si el día no existe en el mes destino (ej. 31), no es un mes exacto.
        return resultado.getDate() === base.getDate() ? resultado : null;
    }

    function mismoDia(a, b) {
        return a && b && a.getTime() === b.getTime();
    }

    function textoVigencia(inicio, fin) {
        if (!inicio || !fin || fin < inicio) {
            return null;
        }

        const diaAntes = new Date(fin.getFullYear(), fin.getMonth(), fin.getDate() + 1);

        // Meses exactos: el término cae en la misma fecha o el día anterior.
        for (let meses = 1; meses <= 120; meses++) {
            const objetivo = sumarMeses(inicio, meses);

            if (mismoDia(objetivo, fin) || mismoDia(objetivo, diaAntes)) {
                return meses === 1 ? '1 mes' : meses + ' meses';
            }
        }

        const dias = Math.round((fin - inicio) / 86400000) + 1;

        return dias === 1 ? '1 día natural' : dias + ' días naturales';
    }

    const calculos = {
        suma: function (a, b) {
            const x = numero(a);
            const y = numero(b);
            return x === null || y === null ? null : (x + y).toFixed(2);
        },
        pago: function (total, porcentaje) {
            const x = numero(total);

            if (x === null) {
                return null;
            }

            // Pago total: el porcentaje está oculto y deshabilitado.
            if (porcentaje.disabled) {
                return x.toFixed(2);
            }

            const y = numero(porcentaje);
            return y === null ? null : (x * y / 100).toFixed(2);
        },
        vigencia: function (a, b) {
            return textoVigencia(fecha(a), fecha(b));
        },
        dias: function (a, b) {
            // datetime-local: "AAAA-MM-DDTHH:MM"; solo cuenta la fecha.
            const inicio = fecha({ value: a.value.slice(0, 10) });
            const fin = fecha({ value: b.value.slice(0, 10) });

            if (!inicio || !fin || b.value < a.value) {
                return null;
            }

            return String(Math.round((fin - inicio) / 86400000) + 1);
        },
    };

    document.querySelectorAll('[data-calculo]').forEach(function (destino) {
        const calcular = calculos[destino.dataset.calculo];
        const origenes = (destino.dataset.origen || '')
            .split(',')
            .map(function (id) { return document.getElementById(id.trim()); });

        // Los dos primeros orígenes son los datos; los demás solo provocan
        // que se recalcule (por ejemplo, el tipo de pago).
        if (!calcular || origenes.length < 2 || origenes.includes(null)) {
            return;
        }

        const valorCalculado = function () {
            return calcular(origenes[0], origenes[1]);
        };

        // Al editar: si el valor guardado no coincide con el cálculo,
        // se considera capturado a mano y no se sobrescribe.
        const calculado = valorCalculado();
        destino.dataset.manual = destino.value !== ''
            && calculado !== null
            && destino.value !== calculado
            && parseFloat(destino.value).toFixed(2) !== calculado
            ? '1'
            : '0';

        destino.addEventListener('input', function () {
            destino.dataset.manual = destino.value === '' ? '0' : '1';
        });

        origenes.forEach(function (origen) {
            ['input', 'change'].forEach(function (evento) {
                origen.addEventListener(evento, function () {
                    const valor = valorCalculado();

                    if (destino.dataset.manual !== '1' && valor !== null) {
                        destino.value = valor;
                    }
                });
            });
        });
    });
});
