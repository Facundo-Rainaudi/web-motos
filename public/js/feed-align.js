// public/js/feed-align.js — mete las 6 tarjetas iniciales en el alto del
// panel de filtros (decisión de diseño 2026-11-25).
//
// En PC la vitrina son dos columnas (panel de 250 px + catálogo). Con las
// fotos 4:3, las dos filas de tres tarjetas eran más altas que el panel y
// había que scrollear para ver la segunda fila. Este script mide el alto
// disponible (del tope del listado al pie de la caja blanca de filtros), lo
// reparte entre las filas que ocupan las 6 motos de la primera tanda y
// achica el alto de la foto de cada tarjeta: la imagen se recorta con
// object-fit: cover, sin deformarse, y el nombre, la marca, el precio y la
// etiqueta de estado se siguen viendo completos (el script sólo toca la
// foto). Todas las tarjetas quedan del mismo alto —también las que llegan
// con "Cargar más motos"— para que la grilla mantenga el mismo ritmo.
//
// Sólo achica, nunca agranda: el alto de la foto nunca supera su 4:3
// natural. En pantallas donde las 6 motos no son 2 filas angostas (2
// columnas) o donde la foto quedaría demasiado aplastada, no toca nada y
// queda el tamaño natural con scroll, como siempre. En celular (apilado) no
// hace nada. Se recalcula al redimensionar y cuando el panel cambia de alto
// (abrir o cerrar un grupo de filtros). Sin JavaScript la página queda como
// antes: fotos 4:3.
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
    // margin-bottom que no forma parte de la caja. Se mide el formulario
    // para que el borde que se compara sea el blanco, no el del margen.
    var box = panel.querySelector('.filter-bar') || panel;

    // Mismo breakpoint que el layout de dos columnas (ver style.css).
    var wide = window.matchMedia('(min-width: 768px)');

    var BATCH = 6; // Primer lote de la vitrina (index.php): 6 motos.
    var MIN_PHOTO = 140; // Piso de la foto: por debajo, se ve mal; no se achica.

    // Cantidad de columnas reales de la grilla: el CSS la resuelve a valores
    // en px, uno por columna, así que contarlos da 1, 2, 3 o 4.
    function columnCount() {
        return getComputedStyle(list).gridTemplateColumns.split(' ').length;
    }

    // Devuelve las fotos a su alto natural (4:3) antes de medir: si la
    // función corre de nuevo (resize, panel que cambia), el cálculo no
    // arrastra el achicamiento anterior.
    function resetPhotos() {
        var photos = list.querySelectorAll('.bike-photo');
        for (var i = 0; i < photos.length; i++) {
            photos[i].style.height = '';
        }
    }

    function align() {
        resetPhotos();

        if (!wide.matches) {
            return; // Celular: vitrina apilada, no hay dos columnas.
        }

        var cards = list.children; // Sólo hay <article class="bike-card">.
        if (cards.length === 0) {
            return; // Vitrina vacía.
        }

        var cols = columnCount();
        if (cols < 2) {
            return; // Una sola columna: no hay filas que meter en el alto.
        }

        // Filas que ocupan las motos de la primera tanda (o las que haya, si
        // son menos de 6).
        var visible = Math.min(cards.length, BATCH);
        var rows = Math.ceil(visible / cols);
        if (rows < 2) {
            return; // Una sola fila: ya entra sin achicar.
        }

        // Alto disponible: del tope del listado al pie de la caja de filtros.
        // El panel es sticky, así que su rect se mueve al scrollear: se usa
        // el layout (no sticky) más el alto de la caja, y el resultado no
        // depende de dónde esté el scroll.
        var available = layout.getBoundingClientRect().top + box.offsetHeight
            - list.getBoundingClientRect().top;

        // Espacio entre filas (16 o 24 px según el breakpoint, ver style.css).
        var gap = parseFloat(getComputedStyle(list).rowGap) || 0;

        // Alto que tiene que tener cada fila para que las `rows` filas
        // cierren dentro del panel.
        var rowHeight = (available - gap * (rows - 1)) / rows;

        // Alto no-foto de la tarjeta (padding + textos + etiqueta). Se toma
        // el mayor de la tanda y el alto natural de la foto para: (a) no
        // aplastar nunca un texto, y (b) no agrandar la foto más allá de su
        // 4:3.
        var fixed = 0;
        var naturalPhoto = 0;
        for (var i = 0; i < visible; i++) {
            var photo = cards[i].querySelector('.bike-photo');
            if (!photo) {
                continue; // Moto sin foto: no aporta medida.
            }
            var cardHeight = cards[i].getBoundingClientRect().height;
            var photoHeight = photo.getBoundingClientRect().height;
            fixed = Math.max(fixed, cardHeight - photoHeight);
            naturalPhoto = Math.max(naturalPhoto, photoHeight);
        }
        if (fixed <= 0 || naturalPhoto <= 0) {
            return; // Ninguna moto tiene foto: no hay nada que achicar.
        }

        var photoTarget = rowHeight - fixed;
        if (photoTarget > naturalPhoto) {
            photoTarget = naturalPhoto; // Nunca agranda: se queda en 4:3.
        }
        if (photoTarget < MIN_PHOTO) {
            return; // Quedaría aplastada (2 columnas): se deja natural.
        }

        // Todas las tarjetas al mismo alto de foto: las 6 iniciales entran
        // en el panel y las que llegan después mantienen el mismo ritmo.
        var photos = list.querySelectorAll('.bike-photo');
        for (var j = 0; j < photos.length; j++) {
            photos[j].style.height = photoTarget + 'px';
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
    // la altura del panel: si el navegador lo soporta, las tarjetas se
    // reacomodan solas. El observer no genera bucle: align() toca las fotos,
    // no el panel.
    if ('ResizeObserver' in window) {
        new ResizeObserver(schedule).observe(panel);
    }

    schedule();
})();
