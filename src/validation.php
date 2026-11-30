<?php
// src/validation.php — reglas puras de datos (RF-1 y RF-3).
// Ninguna función toca la base ni las superglobals: reciben un string y
// devuelven ['ok' => bool, 'value' => mixed, 'error' => string|null].
// Si 'ok' es true, 'value' trae el valor normalizado listo para guardar;
// si es false, 'error' trae el mensaje para mostrarle al usuario (en español).

declare(strict_types=1);

/**
 * Normaliza y valida el correo: sin espacios y en minúsculas, de modo que
 * "Usuario@X.COM" y "usuario@x.com" sean la misma cuenta (RF-1).
 */
function normalize_email(string $email): array
{
    $email = mb_strtolower(trim($email));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'value' => null, 'error' => 'El correo no tiene un formato válido.'];
    }

    return ['ok' => true, 'value' => $email, 'error' => null];
}

/**
 * Valida la contraseña: al menos 8 caracteres y no puede ser solo espacios (RF-1).
 * Se cuentan caracteres, no bytes, y no se recorta: los espacios de adentro son
 * válidos, solo se rechaza una contraseña totalmente vacía.
 */
function validate_password(string $password): array
{
    if (trim($password) === '') {
        return ['ok' => false, 'value' => null, 'error' => 'La contraseña no puede estar vacía.'];
    }

    if (mb_strlen($password) < 8) {
        return ['ok' => false, 'value' => null, 'error' => 'La contraseña debe tener al menos 8 caracteres.'];
    }

    return ['ok' => true, 'value' => $password, 'error' => null];
}

/**
 * Valida el nombre completo: mínimo 3 caracteres una vez recortado (RF-1).
 */
function validate_full_name(string $fullName): array
{
    $fullName = trim($fullName);

    if (mb_strlen($fullName) < 3) {
        return ['ok' => false, 'value' => null, 'error' => 'El nombre completo debe tener al menos 3 caracteres.'];
    }

    return ['ok' => true, 'value' => $fullName, 'error' => null];
}

/**
 * Normaliza un número de WhatsApp argentino al formato internacional, o
 * devuelve null si no lo puede resolver sin ambigüedad.
 *
 * Reglas (Argentina): el resultado es "549" + código de área (sin 0) + número
 * (sin el "15" de celular), exactamente 13 dígitos. Se aceptan espacios,
 * guiones, paréntesis y el signo "+". Casos cubiertos:
 *   "+54 9 3576 41-4414" → 5493576414414
 *   "03576 15414414"     → 5493576414414
 *   "3576414414"         → 5493576414414
 *   "11 15 2345 6789"    → 5491123456789
 * Si no encaja en ninguna forma (longitud rara o "15" en más de una posición
 * posible), devuelve null para que se trate como número no cargado/ambiguo.
 */
function normalize_whatsapp(string $input): ?string
{
    // Sólo dígitos: se ignoran espacios, guiones, paréntesis y "+".
    $digits = preg_replace('/\D+/', '', $input);

    if ($digits === '') {
        return null;
    }

    // Prefijo internacional de llamada "00" (si viniera).
    while (str_starts_with($digits, '00')) {
        $digits = substr($digits, 2);
    }

    // Código de país "54". Si sigue un "9", es el indicador de celular del
    // formato internacional (549 + área + número): se quita también.
    if (str_starts_with($digits, '54')) {
        $digits = substr($digits, 2);

        if (str_starts_with($digits, '9')) {
            $digits = substr($digits, 1);
        }
    } elseif (str_starts_with($digits, '0')) {
        // Formato nacional con troncal 0 (0 + área + número, quizá con 15).
        $digits = substr($digits, 1);
    }

    // Si ya quedó "área + número" exacto (10 dígitos), listo.
    if (strlen($digits) === 10) {
        return '549' . $digits;
    }

    // Si quedaron 12 dígitos, el "15" de celular está entre el área y el
    // número. El "15" sólo es válido si queda entre un área de 2 a 4 dígitos
    // y el número (6 a 8 dígitos): así un "15" que en realidad es parte del
    // número (ej. al final) no se confunde con el prefijo de celular. Si no
    // hay UN único candidato válido, es ambiguo y se rechaza.
    if (strlen($digits) === 12) {
        $candidates = [];

        for ($i = 2; $i <= 4; $i++) {
            if (substr($digits, $i, 2) === '15') {
                $candidates[] = substr($digits, 0, $i) . substr($digits, $i + 2);
            }
        }

        $candidates = array_values(array_unique($candidates));

        if (count($candidates) === 1 && strlen($candidates[0]) === 10) {
            return '549' . $candidates[0];
        }
    }

    return null;
}

/**
 * Valida el número de WhatsApp (rediseño 2026-11-26): usa normalize_whatsapp()
 * y exige que el resultado sea "549" + 10 dígitos. Devuelve el número
 * normalizado listo para guardar o un error en español.
 */
function validate_whatsapp(string $whatsapp): array
{
    $normalized = normalize_whatsapp($whatsapp);

    if ($normalized === null) {
        return [
            'ok' => false,
            'value' => null,
            'error' => 'El número de WhatsApp no es válido. Usá tu número sin 0 ni 15, por ejemplo: 3576 414414.',
        ];
    }

    return ['ok' => true, 'value' => $normalized, 'error' => null];
}

/**
 * Dice si un teléfono guardado ya es un WhatsApp válido ("549" + 10 dígitos).
 * Lo usan el detalle (para decidir botón vs. aviso) y los avisos de "completá
 * tu número" sin exponer el dato en la vista.
 */
function has_valid_whatsapp(?string $whatsapp): bool
{
    return $whatsapp !== null && preg_match('/^549[0-9]{10}$/', $whatsapp) === 1;
}

/**
 * Valida el precio (RF-3): número mayor a cero, con coma o punto como
 * separador decimal y hasta 2 decimales. No se admite el separador de miles,
 * así que "1,500.00" se rechaza y "1500" o "1500,50" pasan.
 * Se devuelve como string con 2 decimales para guardarlo exacto en el DECIMAL.
 */
function validate_price(string $price): array
{
    $price = trim($price);
    $error = 'El precio debe ser un número mayor a cero, con hasta 2 decimales y sin separador de miles.';

    // Formato permitido: dígitos enteros y opcionalmente un separador con 1 o 2 decimales.
    if (preg_match('/^[0-9]+([.,][0-9]{1,2})?$/', $price) !== 1) {
        return ['ok' => false, 'value' => null, 'error' => $error];
    }

    $normalized = str_replace(',', '.', $price);

    if ((float) $normalized <= 0) {
        return ['ok' => false, 'value' => null, 'error' => $error];
    }

    return ['ok' => true, 'value' => number_format((float) $normalized, 2, '.', ''), 'error' => null];
}

/**
 * Valida la marca (RF-3): texto libre obligatorio de hasta 60 caracteres,
 * el mismo límite de la columna brand de la base.
 */
function validate_brand(string $brand): array
{
    $brand = trim($brand);

    if ($brand === '') {
        return ['ok' => false, 'value' => null, 'error' => 'La marca no puede estar vacía.'];
    }

    if (mb_strlen($brand) > 60) {
        return ['ok' => false, 'value' => null, 'error' => 'La marca no puede superar los 60 caracteres.'];
    }

    return ['ok' => true, 'value' => $brand, 'error' => null];
}

/**
 * Valida el título (RF-3): no vacío y hasta 80 caracteres.
 */
function validate_title(string $title): array
{
    $title = trim($title);

    if ($title === '') {
        return ['ok' => false, 'value' => null, 'error' => 'El título no puede estar vacío.'];
    }

    if (mb_strlen($title) > 80) {
        return ['ok' => false, 'value' => null, 'error' => 'El título no puede superar los 80 caracteres.'];
    }

    return ['ok' => true, 'value' => $title, 'error' => null];
}

/**
 * Valida la descripción (RF-3): no vacía y hasta 2000 caracteres.
 */
function validate_description(string $description): array
{
    $description = trim($description);

    if ($description === '') {
        return ['ok' => false, 'value' => null, 'error' => 'La descripción no puede estar vacía.'];
    }

    if (mb_strlen($description) > 2000) {
        return ['ok' => false, 'value' => null, 'error' => 'La descripción no puede superar los 2000 caracteres.'];
    }

    return ['ok' => true, 'value' => $description, 'error' => null];
}

/**
 * Valida la moneda del precio (RNF-6): pesos o dólares, sin conversión.
 */
function validate_currency(string $currency): array
{
    $currency = strtoupper(trim($currency));

    if (!in_array($currency, ['ARS', 'USD'], true)) {
        return ['ok' => false, 'value' => null, 'error' => 'La moneda debe ser pesos (ARS) o dólares (USD).'];
    }

    return ['ok' => true, 'value' => $currency, 'error' => null];
}

/**
 * Valida el estado de la moto (RF-3): nueva o usada.
 */
function validate_condition(string $condition): array
{
    $condition = strtolower(trim($condition));

    if (!in_array($condition, ['new', 'used'], true)) {
        return ['ok' => false, 'value' => null, 'error' => 'El estado debe ser nueva (new) o usada (used).'];
    }

    return ['ok' => true, 'value' => $condition, 'error' => null];
}
