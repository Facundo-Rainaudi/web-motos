<?php
// tests/Integration/VitrinaTest.php
// Spec 02, etapa 1 (RF-11 a RF-13): la pantalla de la vitrina con selección
// activa. Incluye public/index.php con $_GET puesto (mismo patrón que
// call_feed_api) y revisa el HTML renderizado: barra de filtros siempre
// presente, contador con singular/plural solo con selección activa, mensajes
// propios de "sin resultados" (priorizando el del RF-4 si el sitio está
// vacío), basura en la URL ignorada, valores re-poblados como texto literal
// y paginado (centinela del scroll y botón de PC) sólo cuando queda listado
// por cargar.

declare(strict_types=1);

/**
 * Dueño de prueba de la vitrina. Idempotente: si el usuario del test ya se
 * creó (beforeEach vacía las tablas entre tests, no dentro), devuelve el id
 * existente en vez de re-registrar el mismo correo.
 */
function vitrina_owner_id(): int
{
    $pdo = test_db();
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email');
    $stmt->execute(['email' => 'vitrina-owner@x.com']);
    $existing = $stmt->fetchColumn();

    if ($existing !== false) {
        return (int) $existing;
    }

    return (int) register_user($pdo, 'Owner Vitrina', 'vitrina-owner@x.com', 'moto2026', '1155555555')['user_id'];
}

/**
 * Crea UNA moto para la vitrina. $order define la fecha de creación
 * (0 = la más vieja), así cada test controla el orden del listado.
 */
function vitrina_seed_bike(
    PDO $pdo,
    int $order,
    string $title = 'Moto de prueba',
    string $brand = 'Marca',
    string $condition = 'used',
    float $price = 1000.0,
    string $currency = 'USD',
    string $status = 'available'
): int {
    $stmt = $pdo->prepare(
        'INSERT INTO bikes (user_id, title, brand, `condition`, price, currency, description, status, created_at)
         VALUES (:user_id, :title, :brand, :condition, :price, :currency, "Moto de prueba de vitrina.", :status, :created_at)'
    );
    $stmt->execute([
        'user_id' => vitrina_owner_id(),
        'title' => $title,
        'brand' => $brand,
        'condition' => $condition,
        'price' => number_format($price, 2, '.', ''),
        'currency' => $currency,
        'status' => $status,
        'created_at' => date('Y-m-d H:i:s', strtotime('2026-09-01 00:00:00') + $order * 60),
    ]);

    return (int) $pdo->lastInsertId();
}

/**
 * Renderiza la vitrina como la vería un visitante: apunta la página a la base
 * de tests, pone $_GET con los parámetros recibidos y devuelve su HTML.
 */
function call_vitrina(array $get): string
{
    putenv('BIKE_CENTER_DB=bike_center_test');
    $_GET = $get;
    ob_start();
    include dirname(__DIR__, 2) . '/public/index.php';
    $html = ob_get_clean();
    putenv('BIKE_CENTER_DB');

    return $html;
}

describe('index.php con selección (RF-11 a RF-13)', function () {
    it('muestra la barra de filtros y el título con contador siempre', function () {
        $html = call_vitrina([]);

        // Los seis campos del contrato (RNF-7) y el envío GET a la raíz,
        // dentro del layout de dos columnas (filtros a la izquierda).
        expect($html)->toContain('class="vitrina-layout"')
            ->toContain('class="vitrina-filters"')
            ->toContain('<form class="filter-bar card" method="get" action="/">')
            ->toContain('name="q"')
            ->toContain('name="condition"')
            ->toContain('name="currency"')
            ->toContain('name="min"')
            ->toContain('name="max"')
            ->toContain('name="status"')
            ->toContain('Aplicar filtros')
            ->toContain('Limpiar filtros')
            // El rediseño 2026-11-26 muestra el título y el contador siempre,
            // también sin selección (con 0 motos si el sitio está vacío).
            ->toContain('<h1 class="feed-title">Motos</h1>')
            ->toContain('0 motos encontradas');
    });

    it('lista solo las coincidencias y muestra el contador en plural', function () {
        vitrina_seed_bike(test_db(), 0, 'Yamaha FZ 25', 'Yamaha');
        vitrina_seed_bike(test_db(), 1, 'FZ Mono', 'Yamaha');
        vitrina_seed_bike(test_db(), 2, 'Honda CB 190', 'Honda');

        $html = call_vitrina(['q' => 'fz']);

        // La tarjeta separa marca y modelo y normaliza la marca; el título
        // completo queda partido ("Yamaha" arriba y "FZ 25" abajo, con la
        // marca en versalitas por CSS).
        expect($html)->toContain('2 motos encontradas')
            ->toContain('>Yamaha<')
            ->toContain('FZ 25')
            ->toContain('FZ Mono')
            ->not->toContain('Honda CB 190');
    });

    it('usa el singular cuando coincide una sola moto', function () {
        vitrina_seed_bike(test_db(), 0, 'Yamaha FZ 25', 'Yamaha');

        expect(call_vitrina(['q' => 'fz']))->toContain('1 moto encontrada');
    });

    it('pone el contador arriba del layout, como subtítulo de página', function () {
        vitrina_seed_bike(test_db(), 0, 'Yamaha FZ 25', 'Yamaha');

        $html = call_vitrina(['q' => 'fz']);

        // El contador vive antes del layout y del catálogo: así no empuja las
        // tarjetas hacia abajo y los bordes superiores de filtros y catálogo
        // quedan alineados (decisión 2026-11-25).
        expect(strpos($html, 'feed-count'))->toBeLessThan(strpos($html, 'vitrina-layout'))
            ->and(strpos($html, 'feed-count'))->toBeLessThan(strpos($html, 'bike-card'));
    });

    it('sin resultados muestra el mensaje propio con opción de limpiar', function () {
        vitrina_seed_bike(test_db(), 0, 'Yamaha FZ 25', 'Yamaha');

        $html = call_vitrina(['q' => 'zzz']);

        expect($html)->toContain('No encontramos motos')
            ->toContain('Limpiar filtros')
            // El aviso del RF-4 (sin publicaciones) es otro estado.
            ->not->toContain('Todavía no hay motos publicadas');
    });

    it('con el sitio vacío manda el mensaje del RF-4 aunque haya filtros', function () {
        $html = call_vitrina(['q' => 'zzz']);

        expect($html)->toContain('Todavía no hay motos publicadas')
            ->not->toContain('No encontramos motos');
    });

    it('ignora los parámetros con basura y muestra la vitrina completa', function () {
        vitrina_seed_bike(test_db(), 0, 'Moto A', 'Alpha');
        vitrina_seed_bike(test_db(), 1, 'Moto B', 'Beta');

        $html = call_vitrina(['condition' => 'banana', 'min' => 'abc', 'status' => 'sold']);

        // La URL inválida no filtra: se ven las dos y el contador las cuenta.
        expect($html)->toContain('2 motos encontradas')
            ->toContain('Moto A')
            ->toContain('Moto B');
    });

    it('devuelve el texto de búsqueda al campo como literal, sin etiquetas', function () {
        vitrina_seed_bike(test_db(), 0, 'Moto A', 'Alpha');

        $html = call_vitrina(['q' => '<script>alert(1)</script>']);

        // El valor viaja escapado en el input; el navegador lo muestra como
        // texto y nunca lo ejecuta (RF-11, seguridad de la constitución).
        expect($html)->toContain('value="&lt;script&gt;alert(1)&lt;/script&gt;"')
            ->not->toContain('<script>alert(1)');
    });

    it('re-puebla los selects, los precios y la palanca con la selección activa', function () {
        vitrina_seed_bike(test_db(), 0, 'Moto A', 'Alpha');

        $html = call_vitrina([
            'condition' => 'used',
            'currency' => 'USD',
            'min' => '1.5',
            'status' => 'available',
        ]);

        expect($html)->toContain('value="used" selected')
            ->toContain('value="USD" selected')
            ->toContain('value="available" checked')
            ->toContain('value="1.50"')
            // El switch accesible anuncia el estado real; sin selección, false.
            ->toContain('role="switch" aria-checked="true"')
            ->and(call_vitrina([]))->toContain('role="switch" aria-checked="false"')
            // El rediseño eliminó los acordeones: todo el panel está visible.
            ->and($html)->not->toContain('<details');
    });

    it('no emite el centinela de scroll cuando no queda listado por cargar', function () {
        vitrina_seed_bike(test_db(), 0, 'Moto A', 'Alpha');

        // Menos de 6 motos: la página mostró todo, no hay "ver más".
        expect(call_vitrina([]))->not->toContain('id="feed-sentinel"');
    });

    it('emite el centinela en el listado sin selección que sigue creciendo', function () {
        for ($i = 0; $i < 20; $i++) {
            vitrina_seed_bike(test_db(), $i, 'Moto ' . $i, 'Alpha');
        }

        expect(call_vitrina([]))->toContain('id="feed-sentinel"');
    });

    it('con selección activa emite el centinela para seguir dentro de la misma selección', function () {
        for ($i = 0; $i < 20; $i++) {
            vitrina_seed_bike(test_db(), $i, 'FZ ' . $i, 'Yamaha');
        }

        // Etapa 2 (RF-13): feed.js reenvía los parámetros de la URL al pedir
        // la tanda, así que el scroll con selección ya es seguro: se emite
        // el centinela igual que en el listado completo.
        expect(call_vitrina(['q' => 'fz']))
            ->toContain('id="feed-sentinel"')
            ->toContain('data-has-more="1"');
    });

    it('emite el botón de cargar más, oculto de fábrica, sólo cuando queda listado', function () {
        vitrina_seed_bike(test_db(), 0, 'Moto A', 'Alpha');

        // Con menos de una tanda llena no hay nada que cargar: ni centinela
        // ni botón.
        expect(call_vitrina([]))
            ->not->toContain('id="feed-sentinel"')
            ->not->toContain('id="feed-more"');

        for ($i = 1; $i <= 6; $i++) {
            vitrina_seed_bike(test_db(), $i, 'Moto ' . $i, 'Alpha');
        }

        // Con más listado llega el botón de PC con `hidden`: feed.js lo
        // desoculta sólo en pantallas ≥ 768 px con JavaScript, así que sin
        // JS no queda un control muerto en pantalla (decisión 2026-11-24).
        expect(call_vitrina([]))
            ->toContain('id="feed-sentinel"')
            ->toContain('id="feed-more"')
            ->toContain('hidden>Cargar más motos</button>');
    });

    it('emite el detector de fotos sólo cuando hay listado y ya no el de alineación', function () {
        // Sin motos no hay grilla ni fotos que revisar.
        expect(call_vitrina([]))
            ->not->toContain('/js/card-photo.js')
            ->not->toContain('/js/feed-align.js');

        vitrina_seed_bike(test_db(), 0, 'Moto A', 'Alpha');

        // La altura ahora la resuelve el CSS (grilla 2×1fr + flex), así que
        // feed-align.js se eliminó; card-photo.js sólo decide el encaje.
        expect(call_vitrina([]))
            ->toContain('/js/card-photo.js')
            ->not->toContain('/js/feed-align.js');
    });

    it('emite el botón desplegable "Filtros" con su estado ARIA y la clase js', function () {
        $html = call_vitrina([]);

        // Botón de celular: cerrado de fábrica y apuntando al panel, dentro
        // del contenedor de columna que habilita el sticky en escritorio.
        expect($html)->toContain('class="filters-toggle"')
            ->toContain('aria-expanded="false"')
            ->toContain('aria-controls="filters-panel"')
            ->toContain('id="filters-panel"')
            ->toContain('class="vitrina-sidebar"')
            // La clase .js se pone en el <html> por JS (mejora progresiva):
            // sin ella el panel queda abierto.
            ->toContain("document.documentElement.classList.add('js')");
    });

    it('muestra el contador en el botón de filtros cuando hay selección activa', function () {
        vitrina_seed_bike(test_db(), 0, 'Moto A', 'Alpha');

        // Un parámetro informado → "Filtros (1)" (dos si también hay status).
        expect(call_vitrina(['condition' => 'used']))->toContain('Filtros (1 activos)');

        // Sin selección no hay contador ni aria-label extra en el botón.
        expect(call_vitrina([]))->not->toContain('aria-label="Filtros');
    });
});
