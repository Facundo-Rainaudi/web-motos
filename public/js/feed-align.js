// public/js/feed-align.js — alinea la primera fila del catálogo con el pie
// de la caja de filtros (decisión de diseño 2026-11-24).
//
// En PC la vitrina son dos columnas (panel de 250 px + catálogo). El panel
// mide lo que mide su contenido y la primera fila mide lo que mide la foto
// 4:3, así que los dos bordes inferiores no cerraban juntos. Este script
// mide cuánto le falta a la primera fila para llegar al pie del panel y se
// lo suma al alto de la foto de cada tarjeta de esa fila: la imagen crece
// (recortada por object-fit: cover, sin deformarse) y el borde de la fila
// queda a la altura de la caja. Sólo crece, nunca achica. En celular no hace
// nada porque el layout está apilado. Se recalcula al cargar, al
// redimensionar y cuando cambia la altura del panel (abrir o cerrar un grupo
// de filtros). Sin JavaScript la vitrina queda como siempre: fotos 4:3 y el
// panel a su propio alto.
(function () {
    'use strict';

    var layout = document.querySelector('.vitrina-layout');
    var panel = document.querySelector('.vitrina-filters');
    var list = document.getElementById('bike-list');
    if (!layout || !panel || !list) {
        return; // Página sin la vitrina de dos columnas: nada que alinear.
    }

    // La caja blanca visible es el formulario .filter-bar; el <aside> que lo
    // envuelve no tiene relleno propio, pero el formulario arrastra un
    // margin-bottom que no es parte de la caja. Se mide el formulario para
    // que el borde que se alinea sea el blanco, no el del margen.
    var box = panel.querySelector('.filter-bar') || panel;

    // Mismo breakpoint que el layout de dos columnas (ver style.css).
    var wide = window.matchMedia('(min-width: 768px)');

    // Cantidad de columnas reales de la grilla: el CSS la resuelve a valores
    // en px, uno por columna, así que contarlos da 1, 2, 3 o 4.
    function columnCount() {
        return getComputedStyle(list).gridTemplateColumns.split(' ').length;
    }

    // Devuelve las fotos a su alto natural (4:3) antes de medir: si la
    // función corre de nuevo (resize, panel que cambia), el cálculo no se
    // acumula ni arrastra el estiramiento anterior.
    function resetPhotos() {
        var photos = list.querySelectorAll('.bike-photo');
        for (var i = 0; i < photos.length; i++) {
            photos[i].style.height = '';
        }
    }

    function align() {
        resetPhotos();

        if (!wide.matches) {
            return; // Celular: vitrina apilada, no hay columnas que alinear.
        }

        var cards = list.children; // Sólo hay <article class="bike-card">.
        if (cards.length === 0) {
            return; // Vitrina vacía.
        }
        var cols = columnCount();
        if (cols > cards.length) {
            cols = cards.length; // Menos motos que columnas: la fila es parcial.
        }

        // El panel y el catálogo arrancan a la misma altura (misma fila de
        // grid, align-items: start), pero el panel es sticky: su
        // getBoundingClientRect se mueve al scrollear. Por eso el pie del
        // panel se calcula desde el layout (que no es sticky) más el alto de
        // la caja blanca: el resultado no depende de dónde esté el scroll.
        var panelBottom = layout.getBoundingClientRect().top + box.offsetHeight;
        var listTop = list.getBoundingClientRect().top;
        var target = panelBottom - listTop;

        // Las tarjetas de una fila tienen todas el mismo alto (la grilla las
        // estira), así que alcanza con medir la primera.
        var rowHeight = cards[0].getBoundingClientRect().height;
        var extra = target - rowHeight;
        if (extra <= 0.5) {
            return; // La fila ya llega al panel (o lo pasa): no se achica.
        }

        // Todas las fotos de la primera fila crecen lo mismo: la fila gana
        // exactamente ese alto y su borde inferior cae en el pie del panel.
        for (var i = 0; i < cols; i++) {
            var photo = cards[i].querySelector('.bike-photo');
            if (photo) {
                photo.style.height = (photo.getBoundingClientRect().height + extra) + 'px';
            }
        }
    }

    // Un solo recálculo por cuadro aunque lleguen varios eventos juntos
    // (resize dispara en ráfaga; ResizeObserver puede repetir).
    var frame = null;
    function schedule() {
        if (frame !== null) {
            return;
        }
        frame = window.requestAnimationFrame(function () {
            frame = null;
            align();
        });
    }

    window.addEventListener('resize', schedule);

    // Abrir o cerrar un grupo de filtros (Condición, Moneda, Precio) cambia
    // la altura del panel: si el navegador lo soporta, la fila se reacomoda
    // sola. El observer no genera bucle: align() toca las fotos, no el panel.
    if ('ResizeObserver' in window) {
        new ResizeObserver(schedule).observe(panel);
    }

    schedule();
})();
