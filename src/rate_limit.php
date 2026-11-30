<?php
// src/rate_limit.php — límite simple de pedidos por IP (sin dependencias).
//
// Como PHP es stateless entre pedidos, el contador vive en un archivo por IP
// en el directorio temporal del sistema (sys_get_temp_dir). No es un
// limitador de producción de alta concurrencia, pero alcanza para frenar el
// abuso básico de la ruta de contacto (rediseño 2026-11-26): como máximo
// $limit pedidos en $windowSeconds por IP.

declare(strict_types=1);

/**
 * IP del cliente, de REMOTE_ADDR. En desarrollo con el servidor embebido es
 * siempre 127.0.0.1; detrás de un proxy se usaría X-Forwarded-For (no acá:
 * confiar en ese header sin saneado es un riesgo).
 */
function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
}

/**
 * Dice si el pedido actual (identificado por $key, normalmente la IP) está
 * dentro del límite: true si se permite, false si excedió. Se registra cada
 * llamada, así que "permitir" consume uno de los $limit.
 */
function rate_limit_allow(string $key, int $limit, int $windowSeconds): bool
{
    $file = sys_get_temp_dir() . '/bike-center-rl-' . hash('sha256', $key) . '.json';

    $hits = [];
    if (is_file($file)) {
        $raw = file_get_contents($file);
        $hits = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($hits)) {
            $hits = [];
        }
    }

    $now = time();
    // Se descartan los pedidos más viejos que la ventana.
    $hits = array_values(array_filter(
        $hits,
        static fn ($hit): bool => is_int($hit) && $hit > $now - $windowSeconds
    ));

    $allowed = count($hits) < $limit;

    $hits[] = $now;

    // Best-effort: si no se puede escribir, se permite (no bloquear por error).
    @file_put_contents($file, json_encode($hits), LOCK_EX);

    return $allowed;
}
