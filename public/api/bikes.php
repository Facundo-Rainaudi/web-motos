<?php
// public/api/bikes.php — salida JSON del paginado de la vitrina (RNF-3, H10).
//
// GET /api/bikes.php[?filtros...&before=<id>] devuelve hasta 6 motos más
// viejas que el cursor y un flag `has_more` para que el navegador sepa si
// pide otra tanda (en PC lo pide el botón "Cargar más motos" y en celular
// el scroll; ver js/feed.js). Acepta los MISMOS parámetros de filtro que la
// vitrina (buscar, condition, currency, min_price, max_price,
// solo_disponibles, ver specs/02-search-filters/plan.md): al cargar la
// siguiente tanda, feed.js los reenvía en la URL, así sólo trae motos que
// pasan la misma selección (RF-13, RNF-7). No requiere sesión: la vitrina
// es pública. El paginado por clave (id menor al último de la tanda) evita
// repetir o perder motos aunque se publiquen nuevas mientras se baja.

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$before = isset($_GET['before']) ? (int) $_GET['before'] : null;

try {
    // Los mismos filtros de la página: parse_feed_filters() ignora "before"
    // por lista blanca, así que el cursor y la selección conviven sin pisarse.
    $filters = parse_feed_filters($_GET);
    // Se pide una fila de más: si llega 7 es que aún queda listado. El lote
    // es 6 de código (mismo número que la primera tanda de la página).
    $rows = list_bikes_feed(db_connect(), $filters, 7, $before);
    $hasMore = count($rows) > 6;
    $rows = array_slice($rows, 0, 6);

    $bikes = array_map(static fn (array $bike): array => [
        'id' => (int) $bike['id'],
        'title' => $bike['title'],
        'brand' => $bike['brand'],
        // La tarjeta muestra "Nueva"/"Usada" en su línea de datos 
        'condition' => $bike['condition'],
        'price' => $bike['price'],
        'currency' => $bike['currency'],
        'status' => $bike['status'],
        'photo' => $bike['photo'], // nombre de archivo o null si no hay fotos
        'url' => '/bike.php?id=' . (int) $bike['id'],
    ], $rows);

    echo json_encode(['bikes' => $bikes, 'has_more' => $hasMore], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    // El navegador muestra el mensaje de error; el detalle se queda en el log.
    error_log('api/bikes.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['bikes' => [], 'has_more' => false, 'error' => 'No se pudo cargar el listado.'], JSON_UNESCAPED_UNICODE);
}
