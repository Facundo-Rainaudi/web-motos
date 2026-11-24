// public/js/feed.js — paginado de la vitrina (RNF-3, H10).
//
// Carga la siguiente tanda a /api/bikes.php con el id de la última moto
// (paginado por clave, así nada se repite ni se pierde) y agrega las
// tarjetas al listado. El MODO de paginación depende del ancho de pantalla
// (matchMedia, sin sniff del navegador): en PC (≥ 768 px) se pagina con el
// botón "Cargar más motos" y en celular (< 768 px) con un centinela al
// final de la lista que dispara el pedido cuando entra en pantalla
// (IntersectionObserver). Los parámetros de la selección activa viajan en
// la propia URL de la página (RNF-7): se reenvían en cada petición para que
// sólo cargue motos que pasan los mismos filtros (RF-13, spec 02). Se usa
// textContent y createElement, nunca innerHTML: un título o una marca con
// etiquetas HTML se muestra como texto literal.
(function () {
    'use strict';

    var list = document.getElementById('bike-list');
    if (!list) {
        return; // Página sin vitrina (o vacía): no hay nada que cargar.
    }

    var sentinel = document.getElementById('feed-sentinel');
    var moreBtn = document.getElementById('feed-more'); // botón de PC (hidden de fábrica)
    var status = document.getElementById('feed-status');
    var lastId = parseInt(list.getAttribute('data-last-id'), 10);
    var hasMore = list.getAttribute('data-has-more') === '1';
    var loading = false;

    // Mismo formato de precio que src/format.php en PHP: punto de miles y
    // dos decimales solo cuando el precio tiene fracción.
    function formatPrice(price) {
        var value = parseFloat(price);
        var decimals = value % 1 === 0 ? 0 : 2;
        return value.toLocaleString('es-AR', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
        });
    }

    // Construye la misma tarjeta que imprime views/bike_card.php.
    function buildCard(bike) {
        var card = document.createElement('article');
        card.className = 'bike-card';

        // Foto principal: misma guarda que en PHP (si no hay, tarjeta sin imagen).
        if (bike.photo) {
            var img = document.createElement('img');
            img.className = 'bike-photo';
            img.src = '/uploads/' + bike.photo;
            img.alt = ''; // decorativa: el título de abajo identifica la moto
            img.loading = 'lazy';
            card.appendChild(img);
        }

        var title = document.createElement('h2');
        var link = document.createElement('a');
        link.href = bike.url;
        link.textContent = bike.title;
        title.appendChild(link);

        var brand = document.createElement('p');
        brand.className = 'bike-brand';
        brand.textContent = bike.brand;

        var price = document.createElement('p');
        price.className = 'bike-price';
        price.textContent = bike.currency + ' ' + formatPrice(bike.price);

        var sold = bike.status === 'sold';
        var badge = document.createElement('p');
        badge.className = 'badge ' + (sold ? 'badge-sold' : 'badge-available');
        badge.textContent = sold ? 'Vendida' : 'Disponible';

        card.appendChild(title);
        card.appendChild(brand);
        card.appendChild(price);
        card.appendChild(badge);
        return card;
    }

    function setMessage(text) {
        if (status) {
            status.textContent = text;
        }
    }

    function loadMore() {
        if (loading || !hasMore || isNaN(lastId)) {
            return;
        }

        loading = true;
        setMessage('Cargando más motos…');

        // Los parámetros de la selección activa (buscar, condition, currency,
        // min_price, max_price, solo_disponibles) se copian tal cual desde la
        // URL de la página y sólo se agrega el cursor "before": así la tanda
        // siguiente trae motos de la MISMA selección (RF-13) y "Limpiar
        // filtros" (un link a /) sigue funcionando.
        var params = new URLSearchParams(window.location.search);
        params.set('before', String(lastId));

        fetch('/api/bikes.php?' + params.toString())
            .then(function (response) {
                return response.json();
            })
            .then(function (data) {
                data.bikes.forEach(function (bike) {
                    list.appendChild(buildCard(bike));
                });

                if (data.bikes.length > 0) {
                    lastId = data.bikes[data.bikes.length - 1].id;
                }
                hasMore = data.has_more === true;
                setMessage(hasMore ? '' : 'No hay más motos por ver.');
                renderMode(); // oculta el botón si no queda listado
            })
            .catch(function () {
                setMessage('No se pudieron cargar más motos. Probá recargar la página.');
            })
            .finally(function () {
                loading = false; // Libera para la próxima tanda.
            });
    }

    // --- Modo de paginación según el ancho (decisión de diseño 2026-11-24) ---
    // PC (≥ 768 px): el botón manda. Celular (< 768 px): manda el scroll
    // sobre el centinela. Al cruzar el breakpoint en un resize se alterna el
    // modo; el botón también se oculta solo cuando se agotó el listado.
    var wide = window.matchMedia('(min-width: 768px)');
    var observer = null;

    function startObserver() {
        if (observer || !sentinel || !('IntersectionObserver' in window)) {
            return;
        }
        // Cada vez que el centinela entra en pantalla se pide otra tanda.
        observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    loadMore();
                }
            });
        });
        observer.observe(sentinel);
    }

    function stopObserver() {
        if (observer) {
            observer.disconnect();
            observer = null;
        }
    }

    function renderMode() {
        var desktop = wide.matches;
        if (moreBtn) {
            // El botón sólo se muestra en PC y si queda listado por cargar.
            moreBtn.hidden = !desktop || !hasMore;
        }
        if (desktop) {
            stopObserver(); // en PC no se pagina solo, sólo con el click
        } else {
            startObserver(); // en celular el scroll sigue cargando tandas
        }
    }

    if (moreBtn) {
        moreBtn.addEventListener('click', function () {
            loadMore();
        });
    }

    // Reacciona al resize que cruza el breakpoint (addEventListener es el
    // estándar; addListener es el alias viejo de Safari).
    if (wide.addEventListener) {
        wide.addEventListener('change', renderMode);
    } else if (wide.addListener) {
        wide.addListener(renderMode);
    }

    renderMode();
})();
