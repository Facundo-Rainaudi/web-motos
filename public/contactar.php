<?php
// public/contactar.php — ruta de contacto por WhatsApp (rediseño 2026-11-26).
//
// El botón "Hablar con el vendedor" apunta a /moto/{id}/contactar (ver
// router.php en desarrollo y public/.htaccess en Apache). Esta ruta busca la
// moto, obtiene el WhatsApp de su vendedor y responde con un redirect 302 a
// https://wa.me/{número}?text={mensaje}. Así el número NUNCA aparece en el
// HTML de la página ni en ninguna respuesta JSON.
//
// Casos:
// - id inválido o moto inexistente → 404.
// - moto vendida → 410 Gone (no se contacta).
// - vendedor sin número válido → 404 (nada que redirigir).
// - excede el rate limit (20/min por IP) → 429.
// - sin sesión → redirect a /login.php (REQUIRE_LOGIN_TO_CONTACT = true).

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';
session_start_secure();

// Decisión fácil de cambiar: ¿hace falta login para contactar? Por defecto
// sí (2026-12-01): el detalle ya pide login, así que contactar también.
const REQUIRE_LOGIN_TO_CONTACT = true;

// El número viaja en la redirección, no se cachea.
header('Cache-Control: no-store');

if (REQUIRE_LOGIN_TO_CONTACT && current_user_id() === null) {
    http_response_code(302);
    header('Location: /login.php');
    exit;
}

// Rate limit simple: 20 pedidos por minuto por IP (rediseño 2026-11-26).
if (!rate_limit_allow(client_ip(), 20, 60)) {
    http_response_code(429);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Demasiados intentos. Esperá un minuto y volvé a intentarlo.';
    exit;
}

$bikeId = (int) ($_GET['id'] ?? 0);

if ($bikeId <= 0) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Moto no encontrada.';
    exit;
}

$bike = find_bike_for_contact(db_connect(), $bikeId);

if ($bike === null) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Moto no encontrada.';
    exit;
}

if ($bike['status'] === 'sold') {
    http_response_code(410);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Esta moto ya fue vendida.';
    exit;
}

if (!has_valid_whatsapp($bike['seller_whatsapp'] ?? null)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'El vendedor todavía no cargó un contacto.';
    exit;
}

// Registro de métricas (opcional pero barato): fecha, moto y vendedor.
log_whatsapp_contact(db_connect(), (int) $bike['id'], (int) $bike['user_id']);

$location = 'https://wa.me/' . $bike['seller_whatsapp']
    . '?text=' . rawurlencode(whatsapp_contact_message($bike));

http_response_code(302);
header('Location: ' . $location);
exit;
