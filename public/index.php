<?php
// public/index.php — vitrina pública (RF-4, H1; spec 02, RF-11 a RF-13):
// primeras 6 motos ordenadas por creación (más reciente primero), con
// búsqueda y filtros opcionales que llegan en la URL, y el resto entra con
// botón (PC) o scroll (celular) desde js/feed.js contra api/bikes.php.
// Cualquiera, con o sin sesión, puede verla.
//
// Rediseño 2026-11-26: título "Motos" + contador siempre arriba del layout,
// panel de 260 px y grilla de 3×2 que se estira al alto del panel. La
// paginación vive debajo del layout para no robarle altura a la grilla.

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';
session_start_secure();

// Selección de la vitrina (spec 02): los parámetros de la URL pasan por el
// parseo puro de filters.php; lo ausente o inválido queda en null y la
// vitrina se muestra completa — una URL con basura nunca rompe la pantalla
// (RF-12).
$filters = parse_feed_filters($_GET);

// Hay selección activa cuando al menos un parámetro quedó informado. Con ese
// mismo conteo se arma el badge del botón "Filtros" en celular ("Filtros (2)").
$activeCount = count(array_filter($filters, static fn ($value) => $value !== null));
$hasSelection = $activeCount > 0;

$db = db_connect();

// El listado: filtrado con la selección activa o, sin ella, el completo del
// RF-4 (mismo orden y primera tanda de a lo sumo 6 motos; las siguientes
// entran con botón en PC o con scroll en celular, ver js/feed.js).
$bikes = list_bikes_feed($db, $filters, 6, null);

// Contador de resultados (RF-13): ahora se calcula SIEMPRE, porque el
// rediseño muestra "N motos encontradas" al lado del título aun sin filtros.
$total = count_bikes_matching($db, $filters);

// Estado vacío con prioridad (RF-13): si el sitio no tiene ninguna moto
// publicada, manda el mensaje del RF-4 aunque la URL traiga filtros. La
// consulta sin filtros sólo se hace cuando la selección no devolvió nada.
$sitioVacio = $bikes === [] && ($hasSelection ? count_bikes_matching($db, []) === 0 : $total === 0);

// Centinela y botón del paginado (RNF-3): se emiten cuando la primera tanda
// vino llena (6), que es la única señal de que puede haber más. En PC se
// pagina con el botón y en celular con el scroll (matchMedia en feed.js); el
// botón nace oculto para no dejar un control muerto cuando no hay JavaScript.
$puedeCargarMas = count($bikes) === 6;

$pageTitle = 'Bike Center';
require __DIR__ . '/../views/header.php';
?>
<section class="feed">
    <!-- Título y contador arriba del layout: al vivir fuera de la grilla no
         empujan las tarjetas, así el borde superior de la primera fila
         coincide siempre con el borde superior del panel de filtros. -->
    <div class="feed-head">
        <h1 class="feed-title">Motos</h1>
        <p class="feed-count">
            <?= (int) $total ?> moto<?= (int) $total === 1 ? '' : 's' ?> encontrada<?= (int) $total === 1 ? '' : 's' ?>
        </p>
    </div>

    <!-- Layout de la vitrina: filtros de 260 px a la izquierda y catálogo a
         la derecha. Debajo de 1100 px se apila; entre 700 y 1099 px la grilla
         pasa a dos columnas con filas automáticas. En celular (< 700 px) el
         panel se pliega detrás del botón "Filtros" (ver js/filters.js). -->
    <div class="vitrina-layout">
        <div class="vitrina-sidebar">
            <!-- Botón desplegable de celular: abre/cierra el panel. El
                 chevron y el contador son decorativos; el estado ARIA lo
                 sincroniza js/filters.js. En escritorio se oculta por CSS y
                 el panel se muestra siempre. -->
            <button type="button" class="filters-toggle"
                    aria-expanded="false" aria-controls="filters-panel"<?= $activeCount > 0 ? ' aria-label="Filtros (' . $activeCount . ' activos)"' : '' ?>>
                <span class="filters-toggle-label">Filtros</span>
                <?php if ($activeCount > 0): ?>
                    <span class="filters-count" aria-hidden="true"><?= $activeCount ?></span>
                <?php endif; ?>
                <span class="filters-toggle-chevron" aria-hidden="true"></span>
            </button>

            <!-- Contenedor del panel: en celular colapsa (grid 0fr/1fr) y en
                 escritorio se estira para darle recorrido al sticky del
                 aside. El aside es el que se queda pegado al scrollear. -->
            <div id="filters-panel" class="filters-panel">
                <aside class="vitrina-filters" aria-label="Búsqueda y filtros">
                    <?php require __DIR__ . '/../views/filter_bar.php'; ?>
                </aside>
            </div>
        </div>

        <div class="vitrina-results">
            <?php if ($sitioVacio): ?>
                <!-- Estado vacío del RF-4: invita a publicar la primera. -->
                <p class="empty-state">
                    Todavía no hay motos publicadas.
                    <?php if (current_user_id() !== null): ?>
                        <a href="/publish.php">Publicá la primera</a>.
                    <?php else: ?>
                        <a href="/register.php">Creá tu cuenta</a> y publicá la primera.
                    <?php endif; ?>
                </p>
            <?php elseif ($hasSelection && $total === 0): ?>
                <!-- Estado vacío de búsqueda (RF-11): mensaje propio, distinto
                     del del RF-4, con salida: limpiar vuelve al listado
                     completo. -->
                <p class="empty-state">
                    No encontramos motos que coincidan con tu búsqueda.
                    <a href="/">Limpiar filtros</a>.
                </p>
            <?php else: ?>
                <!-- Grilla del catálogo: 3 columnas × 2 filas a partir de
                     1100 px, 2 columnas entre 700 y 1099, 1 debajo de 700.
                     La altura de las dos primeras filas la define el panel de
                     filtros (ver pages/home.css). -->
                <div id="bike-list"
                     data-last-id="<?= (int) $bikes[count($bikes) - 1]['id'] ?>"
                     data-has-more="<?= $puedeCargarMas ? '1' : '0' ?>">
                    <?php foreach ($bikes as $bike): ?>
                        <?php require __DIR__ . '/../views/bike_card.php'; ?>
                    <?php endforeach; ?>
                </div>

                <!-- Decide foto completa (cover) o recorte con fondo blanco
                     (contain + multiply) mirando las esquinas de cada imagen;
                     también engancha las tarjetas que agrega feed.js. -->
                <script src="/js/card-photo.js" defer></script>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($puedeCargarMas): ?>
        <!-- Paginado fuera del layout: si viviera dentro de la columna del
             catálogo le comería altura a la grilla y rompería la alineación
             con el panel. Queda debajo, alineado con la columna de motos. -->
        <div class="feed-pagination">
            <!-- El centinela marca el final de la lista: en celular, cuando
                 se ve en pantalla, feed.js pide la siguiente tanda al
                 endpoint JSON. El botón es la paginación de PC (feed.js lo
                 desoculta desde 700 px); con `hidden` de fábrica no queda un
                 control muerto sin JavaScript. -->
            <div id="feed-sentinel" aria-hidden="true"></div>
            <button type="button" id="feed-more" class="button" hidden>Cargar más motos</button>
            <p id="feed-status" class="muted" role="status"></p>
            <script src="/js/feed.js" defer></script>
        </div>
    <?php endif; ?>

    <!-- Sincroniza aria-checked del interruptor "Solo disponibles" con el
         checkbox real (sin JS el filtro sigue funcionando igual). -->
    <script src="/js/filters.js" defer></script>
</section>
<?php require __DIR__ . '/../views/footer.php';
