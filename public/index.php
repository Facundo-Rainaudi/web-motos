<?php
// public/index.php — vitrina pública (RF-4, H1; spec 02, RF-11 a RF-13):
// primeras 6 motos ordenadas por creación (más reciente primero), con
// búsqueda y filtros opcionales que llegan en la URL, y el resto entra con
// botón (PC) o scroll (celular) desde js/feed.js contra api/bikes.php.
// Cualquiera, con o sin sesión, puede verla.

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';
session_start_secure();

// Selección de la vitrina (spec 02): los parámetros de la URL pasan por el
// parseo puro de filters.php; lo ausente o inválido queda en null y la
// vitrina se muestra completa — una URL con basura nunca rompe la pantalla
// (RF-12).
$filters = parse_feed_filters($_GET);

// Hay selección activa cuando al menos un parámetro quedó informado; sólo
// entonces se muestra el contador de resultados (RF-13).
$hasSelection = array_filter($filters, static fn ($value) => $value !== null) !== [];

$db = db_connect();

// El listado: filtrado con la selección activa o, sin ella, el completo del
// RF-4 (mismo orden y primera tanda de a lo sumo 6 motos; las siguientes
// entran con botón en PC o con scroll en celular, ver js/feed.js).
$bikes = list_bikes_feed($db, $filters, 6, null);

// Contador de resultados (RF-13): sólo se calcula con selección activa, así
// la vitrina de siempre no paga la consulta de más.
$total = $hasSelection ? count_bikes_matching($db, $filters) : null;

// Estado vacío con prioridad (RF-13): si el sitio no tiene ninguna moto
// publicada, manda el mensaje del RF-4 aunque la URL traiga filtros. La
// consulta sin filtros sólo se hace cuando la selección no devolvió nada.
$sitioVacio = $bikes === [] && (!$hasSelection || count_bikes_matching($db, []) === 0);

// Centinela y botón del paginado (RNF-3): se emiten cuando la primera tanda
// vino llena (6), que es la única señal de que puede haber más. Con selección
// activa también desde la etapa 2 de la spec 02 (RF-13): feed.js reenvía los
// parámetros de la URL al pedir la tanda. En PC se pagina con el botón y en
// celular con el scroll (matchMedia en feed.js); el botón nace oculto para no
// dejar un control muerto cuando no hay JavaScript.
$puedeCargarMas = count($bikes) === 6;

$pageTitle = 'Bike Center';
require __DIR__ . '/../views/header.php';
?>
<section>
    <!-- Contador de resultados (RF-13): va como subtítulo de página, arriba
         del layout, para que no empuje el catálogo: así los filtros y la
         primera fila de tarjetas arrancan a la misma altura (borde superior
         alineado) aunque haya una selección activa. -->
    <?php if ($hasSelection && !$sitioVacio && $total > 0): ?>
        <p class="feed-count">
            <?= (int) $total ?> moto<?= (int) $total === 1 ? '' : 's' ?> encontrada<?= (int) $total === 1 ? '' : 's' ?>
        </p>
    <?php endif; ?>

    <!-- Layout de la vitrina (decisión visual del usuario): filtros en la
         columna izquierda y motos a la derecha; en celular (<768 px) se
         apila y la barra queda arriba, como siempre. -->
    <div class="vitrina-layout">
        <aside class="vitrina-filters" aria-label="Búsqueda y filtros">
            <?php require __DIR__ . '/../views/filter_bar.php'; ?>
        </aside>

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
                <!-- El listado es una grilla de catálogo: una tarjeta por fila
                     en celular, dos a partir de 1024 px (ver style.css). -->
                <div id="bike-list"
                     data-last-id="<?= (int) $bikes[count($bikes) - 1]['id'] ?>"
                     data-has-more="<?= $puedeCargarMas ? '1' : '0' ?>">
                    <?php foreach ($bikes as $bike): ?>
                        <?php require __DIR__ . '/../views/bike_card.php'; ?>
                    <?php endforeach; ?>
                </div>

                <!-- Ajusta las fotos para que las 6 motos de la primera
                     tanda entren en el alto de la caja de filtros en PC (ver
                     js/feed-align.js). Va fuera del bloque de paginado:
                     aplica también cuando ya se ve todo el listado. Sin JS,
                     las fotos quedan 4:3 como siempre. -->
                <script src="/js/feed-align.js" defer></script>

                <?php if ($puedeCargarMas): ?>
                    <!-- El centinela marca el final de la lista: en celular,
                         cuando se ve en pantalla, feed.js pide la siguiente
                         tanda al endpoint JSON. El botón es la paginación de
                         PC (feed.js lo desoculta sólo en pantallas ≥ 768 px);
                         con `hidden` de fábrica no queda un control muerto
                         sin JavaScript. -->
                    <div id="feed-sentinel" aria-hidden="true"></div>
                    <button type="button" id="feed-more" class="button" hidden>Cargar más motos</button>
                    <p id="feed-status" class="muted" role="status"></p>
                    <script src="/js/feed.js" defer></script>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../views/footer.php';
