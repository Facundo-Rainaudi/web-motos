// public/js/feed.js — paginado de la vitrina (RNF-3, H10).
//
// Carga la siguiente tanda a /api/bikes.php con el id de la última moto
// (paginado por clave, así nada se repite ni se pierde) y agrega las
// tarjetas al listado. El MODO de paginación depende del ancho de pantalla
// (matchMedia, sin sniff del navegador): en pantallas de 700 px o más se
// pagina con el botón "Cargar más motos" y debajo de 700 px con un centinela
// al final de la lista que dispara el pedido cuando entra en pantalla
// (IntersectionObserver). Los parámetros de la selección activa viajan en la
// propia URL de la página (RNF-7): se reenvían en cada petición para que sólo
// cargue motos que pasan los mismos filtros (RF-13, spec 02). Se usa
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

    // Misma normalización que format_brand()/format_model() en src/format.php.
    // Se duplica acá porque las tarjetas del paginado se arman en el
    // navegador; si cambia una regla, hay que cambiar la otra.
    var BRAND_ACRONYMS = { BMW: 'BMW', KTM: 'KTM', YCF: 'YCF', AKT: 'AKT', CFMOTO: 'CFMoto' };

    function formatBrand(brand) {
        var clean = String(brand || '').trim().replace(/\s+/g, ' ');
        var acronym = BRAND_ACRONYMS[clean.toUpperCase()];
        if (acronym) {
            return acronym;
        }
        return clean.toLowerCase().split(' ').map(function (word) {
            return word ? word.charAt(0).toUpperCase() + word.slice(1) : word;
        }).join(' ');
    }

    function formatModel(title, brand) {
        var cleanTitle = String(title || '').trim().replace(/\s+/g, ' ');
        var cleanBrand = String(brand || '').trim();
        if (cleanBrand !== '' && cleanTitle.toLowerCase().indexOf(cleanBrand.toLowerCase() + ' ') === 0) {
            cleanTitle = cleanTitle.slice(cleanBrand.length + 1).trim();
        }
        // Siglas de modelo en mayúscula, sólo si son una palabra completa
        // (misma lista que format_model() en src/format.php).
        var acronyms = ['XTZ', 'CB', 'SE', 'MT', 'RC', 'XR', 'CRF', 'NMAX', 'AX', 'NS', 'ZR', 'YBR', 'FZ', 'PCX', 'XMAX', 'ADV', 'NK', 'SR'];
        return cleanTitle.split(' ').map(function (word) {
            return acronyms.indexOf(word.toUpperCase()) !== -1 ? word.toUpperCase() : word;
        }).join(' ');
    }

    function conditionLabel(condition) {
        return condition === 'new' ? 'Nueva' : (condition === 'used' ? 'Usada' : '');
    }

    // Construye la misma tarjeta que imprime views/bike_card.php: media con
    // foto o placeholder + cartel de estado, y cuerpo con marca, modelo,
    // condición y precio.
    function buildCard(bike) {
        var sold = bike.status === 'sold';
        var brand = formatBrand(bike.brand);
        var model = formatModel(bike.title, bike.brand);

        var card = document.createElement('article');
        card.className = 'bike-card' + (sold ? ' is-sold' : '');

        var media = document.createElement('div');
        media.className = 'bike-media';

        // Foto principal: misma guarda que en PHP (si no hay, placeholder).
        if (bike.photo) {
            var img = document.createElement('img');
            img.className = 'bike-photo';
            img.src = '/uploads/' + bike.photo;
            img.alt = (brand + ' ' + model).trim(); // descriptivo para lectores
            img.loading = 'lazy';
            media.appendChild(img);
        } else {
            var empty = document.createElement('div');
            empty.className = 'bike-media-empty';
            var icon = document.createElement('span');
            icon.className = 'bike-empty-icon';
            icon.setAttribute('aria-hidden', 'true');
            var emptyText = document.createElement('span');
            emptyText.textContent = 'Sin foto';
            empty.appendChild(icon);
            empty.appendChild(emptyText);
            media.appendChild(empty);
        }

        // Cartel sobre la foto: pastilla con punto de color y texto.
        var badge = document.createElement('p');
        badge.className = 'badge ' + (sold ? 'badge-sold' : 'badge-available');
        var dot = document.createElement('span');
        dot.className = 'badge-dot';
        dot.setAttribute('aria-hidden', 'true');
        badge.appendChild(dot);
        badge.appendChild(document.createTextNode(sold ? 'Vendida' : 'Disponible'));
        media.appendChild(badge);

        var body = document.createElement('div');
        body.className = 'bike-body';

        var brandEl = document.createElement('p');
        brandEl.className = 'bike-brand';
        brandEl.textContent = brand;

        var title = document.createElement('h2');
        title.className = 'bike-title';
        var link = document.createElement('a');
        link.className = 'card-link';
        link.href = bike.url;
        // Mismo texto accesible que PHP: "Marca Modelo". La marca va oculta
        // (.sr-only) cuando no coincide con el modelo visible.
        if (brand !== '' && brand !== model) {
            var sr = document.createElement('span');
            sr.className = 'sr-only';
            sr.textContent = brand + ' ';
            link.appendChild(sr);
        }
        link.appendChild(document.createTextNode(model));
        title.appendChild(link);

        body.appendChild(brandEl);
        body.appendChild(title);

        // La base no tiene año, km ni cc: la línea de datos muestra la
        // condición real. Si faltara, se omite entera.
        var condition = conditionLabel(bike.condition);
        if (condition !== '') {
            var meta = document.createElement('p');
            meta.className = 'bike-condition';
            meta.textContent = condition;
            body.appendChild(meta);
        }

        var price = document.createElement('p');
        price.className = 'bike-price';
        price.textContent = bike.currency + ' ' + formatPrice(bike.price);
        body.appendChild(price);

        card.appendChild(media);
        card.appendChild(body);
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

    // --- Modo de paginación según el ancho (decisión de diseño 2026-11-26) ---
    // PC (≥ 700 px): el botón manda. Celular (< 700 px): manda el scroll
    // sobre el centinela. El breakpoint coincide con el de la grilla (1
    // columna debajo de 700) para que el control visible no cambie solo. Al
    // cruzar el breakpoint en un resize se alterna el modo; el botón también
    // se oculta solo cuando se agotó el listado.
    var wide = window.matchMedia('(min-width: 700px)');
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
