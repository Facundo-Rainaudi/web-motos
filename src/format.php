<?php
// src/format.php — formato de salida para el usuario.
// Reglas: punto de miles y dos decimales solo cuando el precio tiene fracción
// (2500.00 → "2.500", 2500.50 → "2.500,50"). La vitrina repite estas mismas
// reglas en public/js/feed.js para que las tarjetas cargadas por scroll
// coincidan con las que pinta PHP.

declare(strict_types=1);

/**
 * Formatea un precio para mostrarlo en pantalla (RF-4 y RF-5).
 * Acepta el decimal tal cual viene de la base ("2500.00").
 */
function format_price(string|float|int $price): string
{
    $value = (float) $price;
    $decimals = $value == (int) $value ? 0 : 2;

    return number_format($value, $decimals, ',', '.');
}

/**
 * Normaliza la marca para mostrarla en la tarjeta (decisión 2026-11-26).
 * La base guarda lo que escribió el vendedor ("yamaha", "KAWASAKI"), así que
 * se pasa a Title Case al imprimir. Las siglas conocidas se respetan tal
 * cual: Title Case convertiría "KTM" en "Ktm" y "BMW" en "Bmw".
 * No toca la base: el dato original queda intacto para editar.
 */
function format_brand(string $brand): string
{
    $clean = trim(preg_replace('/\s+/u', ' ', $brand) ?? $brand);

    // Siglas de fábrica: se comparan sin importar cómo las escribió el
    // vendedor y se devuelven con su forma correcta.
    $acronyms = [
        'BMW' => 'BMW',
        'KTM' => 'KTM',
        'YCF' => 'YCF',
        'AKT' => 'AKT',
        'CFMOTO' => 'CFMoto',
    ];

    $upper = mb_strtoupper($clean, 'UTF-8');
    if (isset($acronyms[$upper])) {
        return $acronyms[$upper];
    }

    return mb_convert_case(mb_strtolower($clean, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
}

/**
 * Devuelve el modelo solo, sin el prefijo de la marca (decisión 2026-11-26).
 * Los títulos actuales ya incluyen la marca ("Yamaha FZ 2.0"), así que la
 * tarjeta mostraría "Yamaha" dos veces si se imprimiera el título completo
 * debajo de la marca. Se quita el prefijo sólo cuando coincide con la marca
 * seguida de un espacio; si el título no la repite, se devuelve tal cual.
 * Ejemplos: ("Yamaha FZ 2.0", "Yamaha") → "FZ 2.0"; ("FZ Mono", "Yamaha")
 * → "FZ Mono". No se toca nada más del nombre (siglas como XTZ, CB o SE
 * quedan como las escribió el usuario).
 */
function format_model(string $title, string $brand): string
{
    $cleanTitle = trim(preg_replace('/\s+/u', ' ', $title) ?? $title);
    $cleanBrand = trim(preg_replace('/\s+/u', ' ', $brand) ?? $brand);

    // "Marca " al principio, sin distinguir mayúsculas (la marca de la base
    // puede ser "yamaha" y el título "Yamaha ...").
    if ($cleanBrand !== '' && mb_stripos($cleanTitle, $cleanBrand . ' ') === 0) {
        $cleanTitle = trim(mb_substr($cleanTitle, mb_strlen($cleanBrand, 'UTF-8'), null, 'UTF-8'));
    }

    // Siglas de modelo escritas en minúscula ("xtz 250") se devuelven en
    // mayúscula; sólo se tocan palabras completas, así "CB300f" y "500se"
    // quedan como los escribió el usuario (no se inventan espacios).
    $acronyms = ['XTZ', 'CB', 'SE', 'MT', 'RC', 'XR', 'CRF', 'NMAX', 'AX', 'NS', 'ZR', 'YBR', 'FZ', 'PCX', 'XMAX', 'ADV', 'NK', 'SR'];
    $words = explode(' ', $cleanTitle);

    foreach ($words as $index => $word) {
        $upper = mb_strtoupper($word, 'UTF-8');
        if (in_array($upper, $acronyms, true)) {
            $words[$index] = $upper;
        }
    }

    return implode(' ', $words);
}
