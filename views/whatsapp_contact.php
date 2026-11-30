<?php
// views/whatsapp_contact.php — control de contacto por WhatsApp del detalle.
//
// Renderiza, según el caso, el botón "Hablar con el vendedor", el estado
// "Moto vendida", el aviso de vendedor sin número o el acceso "Editar
// publicación" para el dueño. Recibe $bike (fila de find_bike_with_owner),
// $isOwner, $sold y $hasWhatsapp.
//
// El href apunta a la ruta propia /moto/{id}/contactar (nunca lleva el número
// en el HTML): es un <a> real, con target=_blank y rel="noopener noreferrer",
// así funcionan el clic del medio, Ctrl/Cmd+clic y el menú contextual.
?>
<?php if ($isOwner): ?>
    <!-- El dueño ve su propio aviso: en vez de contactarse, edita. -->
    <a class="button button-secondary contact-owner" href="/edit-bike.php?id=<?= (int) $bike['id'] ?>">Editar publicación</a>
<?php elseif ($sold): ?>
    <!-- Vendida: el botón se muestra apagado y no enlaza a nada. -->
    <span class="contact-btn is-disabled" aria-disabled="true">Moto vendida</span>
<?php elseif ($hasWhatsapp): ?>
    <a class="contact-btn" href="/moto/<?= (int) $bike['id'] ?>/contactar" target="_blank" rel="noopener noreferrer">
        <!-- Ícono decorativo: el texto del botón es el nombre accesible. -->
        <svg class="contact-btn-icon" viewBox="0 0 24 24" aria-hidden="true" fill="currentColor">
            <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38c1.45.79 3.08 1.21 4.79 1.21 5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2zM12.05 20.15c-1.48 0-2.93-.4-4.2-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.26 8.26 0 0 1-1.26-4.38c0-4.54 3.7-8.24 8.25-8.24 4.54 0 8.24 3.7 8.24 8.24 0 4.54-3.7 8.24-8.24 8.24zM17.36 14.18c-.29-.15-1.73-.85-2-.95-.27-.1-.46-.15-.66.15-.2.29-.76.95-.93 1.14-.17.2-.34.22-.63.07-.29-.15-1.24-.46-2.36-1.46-.87-.78-1.46-1.74-1.63-2.03-.17-.29-.02-.45.13-.59.13-.13.29-.34.44-.51.15-.17.2-.29.29-.49.1-.2.05-.37-.02-.51-.07-.15-.66-1.59-.9-2.18-.24-.57-.48-.5-.66-.5h-.57c-.2 0-.51.07-.78.37-.27.29-1.03 1-1.03 2.45s1.06 2.84 1.21 3.04c.15.2 2.09 3.19 5.06 4.47.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.09 1.73-.71 1.97-1.39.24-.68.24-1.27.17-1.39-.07-.12-.27-.2-.56-.34z"/>
        </svg>
        Hablar con el vendedor
    </a>
<?php else: ?>
    <!-- Vendedor sin número cargado: nunca un botón roto. -->
    <p class="contact-missing">El vendedor todavía no cargó un contacto.</p>
<?php endif; ?>
