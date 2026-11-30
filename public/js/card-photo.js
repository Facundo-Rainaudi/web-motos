// public/js/card-photo.js — decide cómo encaja la foto de cada tarjeta.
//
// Las fotos de las motos son de dos tipos y la base no las distingue:
// - Recortes de estudio con fondo blanco: se ven mejor con object-fit
//   contain y mix-blend-mode multiply, así el blanco se funde con el gris
//   de la tarjeta y la moto no se recorta.
// - Fotos completas (una moto en la calle, por ejemplo): van con object-fit
//   cover y object-position center 60%, llenando la tarjeta.
//
// Este script mira las CUATRO ESQUINAS de cada imagen en un canvas chiquito:
// si todas son casi blancas (o transparentes), marca la imagen con
// is-cutout y el CSS aplica contain + multiply. Si el canvas falla por
// cualquier motivo (imagen tachada, navegador viejo), no hace nada y queda el
// cover por defecto: la tarjeta nunca se rompe.
//
// También observa #bike-list para revisar las tarjetas que agrega feed.js
// después del "Cargar más motos" o del scroll.
(function () {
    'use strict';

    var list = document.getElementById('bike-list');
    if (!list) {
        return; // Página sin vitrina.
    }

    var WHITE = 240; // canal mínimo para considerar un píxel "casi blanco"

    // Revisa si los cuatro píxeles de las esquinas son blancos/transparentes.
    function cornersAreWhite(img) {
        var canvas = document.createElement('canvas');
        canvas.width = 10;
        canvas.height = 10;
        var ctx = canvas.getContext('2d');
        if (!ctx) {
            return false;
        }

        // Se dibuja la imagen COMPLETA en 10×10: cada esquina del canvas
        // representa la esquina de la foto, sin importar su tamaño real.
        ctx.drawImage(img, 0, 0, 10, 10);
        var data = ctx.getImageData(0, 0, 10, 10).data;

        var corners = [[0, 0], [9, 0], [0, 9], [9, 9]];
        return corners.every(function (point) {
            var index = (point[1] * 10 + point[0]) * 4;
            var r = data[index];
            var g = data[index + 1];
            var b = data[index + 2];
            var a = data[index + 3];

            var transparent = a < 10;
            var white = a >= 200 && r >= WHITE && g >= WHITE && b >= WHITE;
            return transparent || white;
        });
    }

    // Analiza una imagen una sola vez. Si todavía no cargó, espera al load.
    function inspect(img) {
        if (img.dataset.photoChecked === '1') {
            return;
        }

        function run() {
            if (img.dataset.photoChecked === '1') {
                return;
            }
            img.dataset.photoChecked = '1';

            try {
                if (cornersAreWhite(img)) {
                    img.classList.add('is-cutout');
                }
            } catch (error) {
                // getImageData puede fallar (imagen de otro origen): se deja
                // el cover por defecto y no se interrumpe el listado.
            }
        }

        if (img.complete && img.naturalWidth > 0) {
            run();
        } else {
            img.addEventListener('load', run, { once: true });
        }
    }

    // Engancha todas las imágenes que ya están en el listado.
    function inspectAll(root) {
        var images = root.querySelectorAll ? root.querySelectorAll('img.bike-photo') : [];
        images.forEach(inspect);
        if (root.matches && root.matches('img.bike-photo')) {
            inspect(root);
        }
    }

    inspectAll(list);

    // Las tandas del paginado se agregan después: se revisan al vuelo.
    if ('MutationObserver' in window) {
        var observer = new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
                mutation.addedNodes.forEach(function (node) {
                    if (node.nodeType === 1) { // sólo elementos
                        inspectAll(node);
                    }
                });
            });
        });
        observer.observe(list, { childList: true });
    }
})();
