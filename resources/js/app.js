import './bootstrap';
import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

// Vite copia los logos al compilar para poder usarlos con Vite::asset().
import.meta.glob('../img/**');

// Avisos de éxito: visibles desde el servidor, se ocultan solos.
document.querySelectorAll('.toast').forEach((aviso) => bootstrap.Toast.getOrCreateInstance(aviso).show());

// Un PDF de más de 10 MB se avisa antes de enviarlo (mismo límite que valida el servidor).
const MAXIMO_MB = 10;
const pesaDemasiado = (campo) => (campo.files[0]?.size ?? 0) > MAXIMO_MB * 1024 * 1024;

document.querySelectorAll('input[type="file"]').forEach((campo) => {
    campo.addEventListener('change', () => {
        campo.parentElement.querySelectorAll('.invalid-feedback').forEach((aviso) => aviso.remove());
        campo.classList.toggle('is-invalid', pesaDemasiado(campo));
        if (!pesaDemasiado(campo)) return;

        const peso = (Math.ceil((campo.files[0].size / 1024 / 1024) * 10) / 10).toLocaleString('es-PE');
        const aviso = document.createElement('div');
        aviso.className = 'invalid-feedback mb-2';
        aviso.setAttribute('role', 'alert');
        aviso.textContent = `Este archivo pesa ${peso} MB y el máximo es ${MAXIMO_MB} MB. Elija uno más liviano.`;
        campo.after(aviso);
    });
});

document.addEventListener('submit', (evento) => {
    const campo = Array.from(evento.target.querySelectorAll('input[type="file"]')).find(pesaDemasiado);
    if (!campo) return;
    evento.preventDefault();
    campo.focus();
});

// Al enviar un formulario, su botón muestra que se está procesando.
document.addEventListener('submit', (evento) => {
    if (evento.defaultPrevented) return;
    const boton = evento.submitter ?? evento.target.querySelector('[type="submit"]');
    boton?.classList.add('cargando');
    boton?.setAttribute('aria-busy', 'true');
});

// Al volver con «Atrás», el navegador puede conservar la página: se quita el indicador.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('.cargando').forEach((boton) => {
        boton.classList.remove('cargando');
        boton.removeAttribute('aria-busy');
    });
});
