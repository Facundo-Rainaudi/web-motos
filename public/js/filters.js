// public/js/filters.js — panel de filtros de la vitrina: accesibilidad del
// interruptor "Solo disponibles" y despliegue del panel en celular.
//
// Dos tareas, ambas sin romper nada si el JS no carga:
// 1. El interruptor "Solo disponibles" es un checkbox real (envía
//    status=available sin JS) con role="switch" y aria-checked; el navegador
//    no actualiza aria-checked solo, así que este script lo sincroniza.
// 2. En celular (< 700 px) el panel se pliega detrás del botón "Filtros".
//    El botón alterna aria-expanded, la clase .is-open (para la transición
//    de altura del CSS) y el atributo `inert` del panel: cerrado, su
//    contenido no es enfocable con Tab. En escritorio el botón se oculta y
//    el panel queda siempre visible e interactivo.
(function () {
    'use strict';

    // --- 1. Interruptor "Solo disponibles" (role=switch) ---
    var statusToggle = document.getElementById('filter-status');
    if (statusToggle) {
        function syncSwitch() {
            statusToggle.setAttribute('aria-checked', statusToggle.checked ? 'true' : 'false');
        }
        statusToggle.addEventListener('change', syncSwitch);
        syncSwitch();
    }

    // --- 2. Despliegue del panel en celular ---
    var button = document.querySelector('.filters-toggle');
    var panel = document.getElementById('filters-panel');
    var sidebar = document.querySelector('.vitrina-sidebar');
    if (!button || !panel || !sidebar) {
        return; // Sin toggle (página sin vitrina o sin estructura nueva).
    }

    // El breakpoint coincide con el de la grilla (1 columna debajo de 700).
    var desktop = window.matchMedia('(min-width: 700px)');
    var form = document.querySelector('.filter-bar');
    var clear = document.querySelector('.filter-clear');
    var results = document.querySelector('.vitrina-results');

    function isDesktop() {
        return desktop.matches;
    }

    // Aplica el estado abierto/cerrado: clase para el CSS, ARIA para el botón
    // e `inert` para que el contenido cerrado no se enfoque con Tab.
    function setOpen(open) {
        sidebar.classList.toggle('is-open', open);
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        // En escritorio el panel siempre está usable (sin inert).
        panel.inert = isDesktop() ? false : !open;
    }

    function togglePanel() {
        setOpen(!sidebar.classList.contains('is-open'));
    }

    // Al aplicar o limpiar filtros el panel se cierra y, tras la recarga, se
    // baja suave hasta las tarjetas (la URL navega de nuevo).
    function onApplyOrClear() {
        if (isDesktop()) {
            return;
        }
        setOpen(false);
        try {
            sessionStorage.setItem('filters-applied', '1');
        } catch (error) {
            // sessionStorage puede fallar (modo privado): no es crítico.
        }
    }

    function syncViewport() {
        // En escritorio el estado abierto/cerrado se ignora: panel visible.
        setOpen(isDesktop() ? true : false);
    }

    button.addEventListener('click', togglePanel);
    if (form) {
        form.addEventListener('submit', onApplyOrClear);
    }
    if (clear) {
        clear.addEventListener('click', onApplyOrClear);
    }

    // Reacciona al cruzar el breakpoint (cambio de orientación, resize).
    if (desktop.addEventListener) {
        desktop.addEventListener('change', syncViewport);
    } else if (desktop.addListener) {
        desktop.addListener(syncViewport);
    }

    syncViewport();

    // Si venimos de aplicar/limpiar filtros, bajamos suave hasta las motos
    // (mobile) y limpiamos la marca para no repetirlo al recargar.
    try {
        if (!isDesktop() && sessionStorage.getItem('filters-applied') === '1') {
            sessionStorage.removeItem('filters-applied');
            if (results) {
                results.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }
    } catch (error) {
        // Sin sessionStorage no hay scroll automático; no pasa nada.
    }
})();
