<?php
// router.php — router del servidor de desarrollo de PHP.
//
// Uso (desde la raíz del proyecto):
//   php -S localhost:8000 -t public router.php
//
// Sólo hace falta para la ruta /moto/{id}/contactar: el resto lo sirve el
// propio servidor embebido desde public/ (al devolver false). La ruta se
// reescribe a public/contactar.php pasando el id por $_GET.
//
// En producción Apache usa public/.htaccess y Nginx la regla de docs/deploy.md.

$path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);

if (preg_match('#^/moto/([0-9]+)/contactar$#', (string) $path, $matches) === 1) {
    $_GET['id'] = $matches[1];
    require __DIR__ . '/public/contactar.php';
    return true;
}

return false; // el servidor sirve el resto desde public/
