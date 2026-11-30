<?php
// src/url.php — construcción de URLs y del mensaje de WhatsApp.
// El dominio público sale de la configuración (app_url), NUNCA del header
// Host de la petición: así el link absoluto es estable y no se puede
// envenenar con un Host falso (Host header injection).

declare(strict_types=1);

/**
 * Dominio público del sitio, sin barra final. Lee 'app_url' de src/config.php.
 */
function app_base_url(): string
{
    static $base = null;

    if ($base === null) {
        $config = require __DIR__ . '/config.php';
        $base = rtrim((string) ($config['app_url'] ?? ''), '/');
    }

    return $base;
}

/**
 * Mensaje prellenado del chat de WhatsApp (rediseño 2026-11-26):
 * "Hola! Vi tu {Marca} {Modelo} publicada en Bike Center a {Precio} y me
 * interesa. ¿Sigue disponible? {URL absoluta del detalle}".
 * El precio usa el mismo formato que en pantalla (format_price) y la URL es
 * absoluta con app_base_url() para que el vendedor sepa qué publicación es.
 *
 * $bike trae: brand, title, price, currency, id.
 */
function whatsapp_contact_message(array $bike): string
{
    $brand = format_brand((string) ($bike['brand'] ?? ''));
    $model = format_model((string) ($bike['title'] ?? ''), (string) ($bike['brand'] ?? ''));
    $price = (string) ($bike['currency'] ?? '') . ' ' . format_price($bike['price'] ?? '0');
    $url = app_base_url() . '/bike.php?id=' . (int) ($bike['id'] ?? 0);

    return "Hola! Vi tu {$brand} {$model} publicada en Bike Center a {$price} y me interesa. ¿Sigue disponible? {$url}";
}
