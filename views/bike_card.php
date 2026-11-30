<?php
// views/bike_card.php — tarjeta resumida de una moto en la vitrina (RF-4, H1)
// con el aspecto del rediseño 2026-11-26: foto que manda, estado superpuesto,
// marca / modelo / condición / precio en ese orden.
//
// Recibe $bike (fila del feed, con el campo photo y condition) y siempre
// imprime con htmlspecialchars. public/js/feed.js arma una tarjeta idéntica
// para las motos que llegan con el paginado; los dos lados deben mantener la
// misma estructura de clases para que el CSS sea uno solo.
//
// Cómo funciona el layout de la tarjeta:
// - Es una columna flex. La zona de la foto (.bike-media) se lleva el alto
//   sobrante (flex: 1) y la imagen va absoluta adentro con object-fit, así
//   la tarjeta puede estirarse a la altura de la grilla sin deformar la foto.
// - Si no hay foto se dibuja un placeholder con ícono (el SVG vive en el CSS
//   como fondo decorativo) y el texto "Sin foto": nunca un bloque plano.
// - El estado se superpone sobre la foto. La clase is-sold permite atenuar
//   sólo la imagen y el precio sin apagar el cartel (que debe leerse siempre).

$sold = $bike['status'] === 'sold';
$brand = format_brand((string) ($bike['brand'] ?? ''));
$model = format_model((string) $bike['title'], (string) ($bike['brand'] ?? ''));

// Alt descriptivo para lectores de pantalla: la base no guarda color, así
// que la descripción es "Marca Modelo" (el texto visible de la tarjeta).
$alt = trim($brand . ' ' . $model);

// Accesibilidad del link estirado: debe anunciar "Marca Modelo". El texto
// visible ya es el modelo; si la marca no coincide con el modelo, se antepone
// como texto oculto (.sr-only) dentro del enlace para el lector de pantalla.
$srBrand = ($brand !== '' && $brand !== $model) ? $brand : '';

// La condición existe en la base ('new' / 'used'); si algún día faltara, la
// línea se omite entera para no dejar separadores sueltos.
$condition = $bike['condition'] === 'new' ? 'Nueva' : ($bike['condition'] === 'used' ? 'Usada' : '');
?>
<article class="bike-card<?= $sold ? ' is-sold' : '' ?>">
    <div class="bike-media">
        <?php if (!empty($bike['photo'])): ?>
            <img class="bike-photo" src="/uploads/<?= htmlspecialchars($bike['photo']) ?>"
                 alt="<?= htmlspecialchars($alt) ?>" loading="lazy">
        <?php else: ?>
            <!-- Placeholder para motos sin fotos: sólo puede pasar por datos
                 viejos o borrados; el ícono de moto es decorativo y el texto
                 lo lee el lector de pantalla. -->
            <div class="bike-media-empty">
                <span class="bike-empty-icon" aria-hidden="true"></span>
                <span>Sin foto</span>
            </div>
        <?php endif; ?>

        <!-- Cartel de estado SOBRE la foto: pastilla con punto de color. El
             punto es decorativo; el texto ("Disponible" / "Vendida") es lo
             que comunica el estado. -->
        <p class="badge <?= $sold ? 'badge-sold' : 'badge-available' ?>">
            <span class="badge-dot" aria-hidden="true"></span><?= $sold ? 'Vendida' : 'Disponible' ?>
        </p>
    </div>

    <div class="bike-body">
        <p class="bike-brand"><?= htmlspecialchars($brand) ?></p>
        <!-- Link estirado ("stretched link"): el único <a> de la tarjeta. Su
             ::after en el CSS cubre toda la tarjeta, así cualquier punto
             (foto, cartel, textos o huecos) dispara este mismo enlace. Es un
             link real: funciona clic del medio, Ctrl/Cmd+clic y menú
             contextual. La marca va como texto oculto para el lector. -->
        <h2 class="bike-title">
            <a class="card-link" href="/bike.php?id=<?= (int) $bike['id'] ?>">
                <?php if ($srBrand !== ''): ?><span class="sr-only"><?= htmlspecialchars($srBrand) ?> </span><?php endif; ?><?= htmlspecialchars($model) ?>
            </a>
        </h2>
        <?php if ($condition !== ''): ?>
            <p class="bike-condition"><?= $condition ?></p>
        <?php endif; ?>
        <p class="bike-price"><?= htmlspecialchars($bike['currency']) ?> <?= htmlspecialchars(format_price($bike['price'])) ?></p>
    </div>
</article>
