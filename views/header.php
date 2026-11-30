<?php
// views/header.php — abre el HTML de cada página y arma la navegación según
// el estado de la sesión (RF-2). Las páginas pueden pasar $pageTitle.
// Toda salida pasa por htmlspecialchars(): los datos de usuario nunca se
// imprimen crudos (constitución, seguridad).

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle ?? 'Bike Center') ?></title>
    <link rel="stylesheet" href="/css/style.css">
    <!-- Favicon (pin) y metadatos de marca: SVG para navegadores modernos,
         PNG 32x32 de respaldo y el ícono de iOS para "Agregar a inicio". -->
    <link rel="icon" href="/logo/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="/logo/favicon-32.png" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="/logo/apple-touch-icon.png">
    <meta name="theme-color" content="#16233f">
    <!-- Marca el <html> con la clase .js apenas se parsea (mejora
         progresiva): el panel de filtros de la vitrina se esconde por
         defecto SÓLO cuando hay JavaScript. Sin JS, ese panel queda abierto
         y todo sigue funcionando. -->
    <script>document.documentElement.classList.add('js');</script>
</head>
<body>
<header class="site-header">
    <!-- El contenido del header se centra a 1600 px igual que el main; la
         barra navy sigue ocupando todo el ancho de la ventana. -->
    <div class="site-header-inner">
        <!-- Logo: imagen completa en el header azul; en pantallas muy
             angostas (< 420 px) se muestra sólo el símbolo (pin) para que
             quepa junto a los botones. El alt "Bike Center" es el nombre
             accesible del enlace (una sola lectura). -->
        <a class="brand" href="/">
            <picture>
                <source media="(max-width: 419px)" srcset="/logo/simbolo-blanco.svg">
                <img src="/logo/logo-bike-center-blanco.svg" alt="Bike Center" width="169" height="36">
            </picture>
        </a>
        <nav class="site-nav">
            <?php if (current_user_id() !== null): ?>
                <!-- Sesión iniciada: "Publicar" es el CTA teal; los accesos
                     secundarios van como enlaces y "Cerrar sesión" como
                     botón de contorno (rediseño 2026-11-26). -->
                <a class="nav-cta" href="/publish.php">Publicar</a>
                <a class="nav-link" href="/my-bikes.php">Mis publicaciones</a>
                <a class="nav-link" href="/profile.php">Mi cuenta</a>
                <form method="post" action="/logout.php">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
                    <button type="submit" class="link-button">Cerrar sesión</button>
                </form>
            <?php else: ?>
                <!-- Invitado: "Iniciar sesión" de contorno y "Crear cuenta"
                     relleno teal, separados por 10 px (rediseño 2026-11-26). -->
                <a class="nav-login" href="/login.php">Iniciar sesión</a>
                <a class="nav-cta" href="/register.php">Crear cuenta</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<?php require __DIR__ . '/flash.php'; ?>
<main class="site-main">
