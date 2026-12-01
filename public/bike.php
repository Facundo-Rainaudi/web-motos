<?php
// public/bike.php — detalle de una moto (RF-5, H5).
//
// Requiere sesión: un visitante que no inició sesión es redirigido al login.
// Con sesión se ve: título, marca, estado, precio con moneda, descripción
// literal, sus fotos en carrusel, el nombre del vendedor y la fecha de
// publicación. Moto inexistente o borrada → mensaje de "no disponible" sin
// datos. Nunca se muestra el teléfono/WhatsApp del vendedor (RNF-4): el
// contacto va por la ruta /moto/{id}/contactar.

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';
session_start_secure();
require_login_or_redirect();

$bikeId = (int) ($_GET['id'] ?? 0);
$bike = $bikeId > 0 ? find_bike_with_owner(db_connect(), $bikeId) : null;

// Datos para el control de contacto (views/whatsapp_contact.php). El WhatsApp
// del vendedor se usa sólo para decidir si hay número válido, jamás se imprime.
$viewerId = current_user_id();
$isOwner = $bike !== null && $viewerId !== null && (int) $bike['user_id'] === $viewerId;
$sold = $bike !== null && $bike['status'] === 'sold';
$hasWhatsapp = $bike !== null && has_valid_whatsapp($bike['seller_whatsapp'] ?? null);

$pageTitle = $bike === null
    ? 'Moto no disponible — Bike Center'
    : $bike['title'] . ' — Bike Center';
require __DIR__ . '/../views/header.php';
?>
<section class="card bike-detail">
<?php if ($bike === null): ?>
    <h1>Moto no disponible</h1>
    <p class="muted">Esta moto no existe o fue borrada por su dueño.</p>
    <p><a href="/index.php">Volver a la vitrina</a></p>
<?php else: ?>
    <?php
    $photos = list_photos(db_connect(), (int) $bike['id']);
    ?>
    <h1><?= htmlspecialchars($bike['title']) ?></h1>
    <p class="bike-brand">
        <?= htmlspecialchars($bike['brand']) ?> ·
        <?= $bike['condition'] === 'new' ? 'Nueva' : 'Usada' ?>
    </p>
    <p class="bike-price bike-price-big">
        <?= htmlspecialchars($bike['currency']) ?> <?= htmlspecialchars(format_price($bike['price'])) ?>
    </p>
    <p class="badge <?= $sold ? 'badge-sold' : 'badge-available' ?>"><?= $sold ? 'Vendida' : 'Disponible' ?></p>

    <!-- Control de contacto junto al precio (escritorio; en celular se
         oculta y aparece en la barra fija de abajo). -->
    <div class="contact-inline">
        <?php require __DIR__ . '/../views/whatsapp_contact.php'; ?>
    </div>

    <?php if ($photos !== []): ?>
        <!-- Carrusel de fotos (RF-5): se ve una por vez con botones ◀ ▶ y
             contador. Sin JS el contenedor no recibe la clase .js y quedan
             todas las fotos visibles apiladas: nada se pierde sin JavaScript.
             Los botones solo existen si hay más de una foto. -->
        <div class="gallery" data-total="<?= count($photos) ?>">
            <?php foreach ($photos as $index => $photo): ?>
                <img class="gallery-photo<?= $index === 0 ? ' is-active' : '' ?>"
                     src="/uploads/<?= htmlspecialchars($photo['filename']) ?>"
                     alt="Foto <?= $index + 1 ?> de <?= htmlspecialchars($bike['title']) ?>"
                     <?= $index === 0 ? '' : 'loading="lazy"' ?>>
            <?php endforeach; ?>

            <?php if (count($photos) > 1): ?>
                <button type="button" class="gallery-nav gallery-prev" aria-label="Foto anterior">◀</button>
                <button type="button" class="gallery-nav gallery-next" aria-label="Foto siguiente">▶</button>
                <p class="gallery-status muted" role="status">Foto <span data-gallery-current>1</span> de <?= count($photos) ?></p>
                <script src="/js/gallery.js" defer></script>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <h2>Descripción</h2>
    <!-- htmlspecialchars: si la descripción contiene <script> u otra etiqueta,
         se muestra como texto literal y no se ejecuta (RF-5). -->
    <p class="bike-description"><?= htmlspecialchars($bike['description']) ?></p>

    <dl class="bike-meta">
        <dt>Vendedor</dt>
        <dd><?= htmlspecialchars($bike['seller_name']) ?></dd>
        <dt>Publicada el</dt>
        <dd><?= date('d/m/Y H:i', strtotime($bike['created_at'])) ?></dd>
    </dl>

    <!-- Barra fija inferior (sólo celular): precio a la izquierda y el control
         de contacto a la derecha, siempre a mano. En escritorio está oculta. -->
    <div class="detail-sticky-bar">
        <span class="detail-sticky-price"><?= htmlspecialchars($bike['currency']) ?> <?= htmlspecialchars(format_price($bike['price'])) ?></span>
        <?php require __DIR__ . '/../views/whatsapp_contact.php'; ?>
    </div>

    <p><a href="/index.php">Volver a la vitrina</a></p>
<?php endif; ?>
</section>
<?php require __DIR__ . '/../views/footer.php';
