'use strict';

// Muestra el stock estimado antes de guardar un movimiento.
const formularioMovimiento = document.querySelector('#movement-form');

function previewMovement() {
    if (!formularioMovimiento) {
        return;
    }
    const producto = formularioMovimiento.elements.id_producto;
    const cantidad = formularioMovimiento.elements.cantidad;
    const opcion = producto.options[producto.selectedIndex];
    const disponible = document.querySelector('#available');
    const resultado = document.querySelector('#movement-preview');
    cantidad.setCustomValidity('');

    if (!opcion || opcion.dataset.stock === undefined) {
        disponible.textContent = 'Selecciona un producto para consultar su stock.';
        resultado.textContent = '';
        return;
    }

    const stock = Number(opcion.dataset.stock);
    const unidades = Number(cantidad.value);
    disponible.textContent = 'Stock disponible: ' + stock + ' unidades.';
    if (!Number.isInteger(unidades) || unidades < 1) {
        resultado.textContent = 'Ingresa una cantidad entera positiva.';
        return;
    }

    let nuevoStock;
    if (formularioMovimiento.elements.tipo.value === 'salida') {
        nuevoStock = stock - unidades;
    } else {
        nuevoStock = stock + unidades;
    }
    if (nuevoStock < 0) {
        cantidad.setCustomValidity('La salida supera el stock disponible.');
        resultado.textContent = 'Stock insuficiente.';
    } else if (nuevoStock > 2147483647) {
        cantidad.setCustomValidity('La entrada supera el máximo de stock.');
        resultado.textContent = 'La entrada supera el máximo de stock.';
    } else {
        resultado.textContent = 'Stock estimado después del movimiento: ' + nuevoStock + ' unidades.';
    }
}

if (formularioMovimiento) {
    formularioMovimiento.addEventListener('input', previewMovement);
    formularioMovimiento.addEventListener('change', previewMovement);
    previewMovement();
}

// Valida los formularios antes de enviarlos. PHP vuelve a comprobar los datos.
const formularios = document.querySelectorAll('form.validate');
for (const formulario of formularios) {
    formulario.addEventListener('submit', function(evento) {
        for (const mensaje of formulario.querySelectorAll('.field-error')) {
            mensaje.remove();
        }
        for (const campo of formulario.querySelectorAll('[aria-invalid]')) {
            campo.removeAttribute('aria-invalid');
        }
        for (const campo of formulario.querySelectorAll('input[required]:not([type=password])')) {
            if (campo.type === 'text') {
                campo.value = campo.value.trim();
            }
        }
        previewMovement();
        const precio = formulario.elements.precio;
        if (precio) {
            precio.setCustomValidity('');
            if (!/^\d{1,10}(\.\d{1,2})?$/.test(precio.value)) {
                precio.setCustomValidity('Usa un precio no negativo con hasta dos decimales.');
            }
        }
        if (!formulario.checkValidity()) {
            evento.preventDefault();
            const invalidos = formulario.querySelectorAll('input:invalid, select:invalid, textarea:invalid');
            for (const campo of invalidos) {
                campo.setAttribute('aria-invalid', 'true');
                const mensaje = document.createElement('div');
                mensaje.className = 'field-error';
                mensaje.textContent = campo.validationMessage;
                campo.insertAdjacentElement('afterend', mensaje);
            }
            formulario.classList.add('was-validated');
            if (invalidos.length > 0) {
                invalidos[0].focus();
            }
        }
    });
}

// Solicita confirmación para operaciones de desactivación.
for (const formulario of document.querySelectorAll('form[data-confirm]')) {
    formulario.addEventListener('submit', function(evento) {
        if (!window.confirm(formulario.dataset.confirm)) {
            evento.preventDefault();
        }
    });
}
