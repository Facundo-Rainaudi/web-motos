<?php
// views/filter_bar.php — panel de filtros de la vitrina (spec 02, RF-11,
// RF-12 y RNF-7) con el aspecto del rediseño 2026-11-26: campos visibles,
// sin acordeones, todo a la vista en una tarjeta blanca.
//
// Cómo funciona:
// - Sigue siendo un formulario GET hacia "/": con JavaScript apagado todo
//   funciona; "Aplicar filtros" es un submit normal del navegador.
// - Cada campo conserva su label visible (14 px, semibold) y su name/id
//   históricos: búsqueda, condición, moneda, precio y estado. Los valores
//   salen del array YA parseado por filters.php (lista blanca) y se imprimen
//   siempre con htmlspecialchars: literal, nunca etiquetas ejecutables.
// - Condición y Moneda son <select> nativos con la opción "Todas" (vacía) y
//   un chevron dibujado por CSS; no hay <details> que oculten la selección.
// - Precio son dos inputs con una raya en el medio (Mín. / Máx.), con
//   inputmode decimal para aceptar coma o punto como en publicar (RF-3).
// - "Solo disponibles" es un checkbox REAL: envía status=available sin JS.
//   Lleva role="switch" y aria-checked (sincronizado por js/filters.js) para
//   que el lector de pantalla lo anuncie como interruptor; la palanca de
//   48×28 px es su cara visual, hecha con CSS.
//
// Recibe $filters (resultado de parse_feed_filters) desde index.php.

// El estado inicial del switch, también para cuando no hay JavaScript.
$statusChecked = $filters['status'] === 'available';
?>
<form class="filter-bar card" method="get" action="/">
    <h2 class="filter-bar-title">Filtros</h2>

    <div class="filter-field">
        <label for="filter-q">Buscar</label>
        <!-- type=search + maxlength: teclado cómodo en celular y el tope de
             80 caracteres del RF-11 ya en el campo. -->
        <input type="search" id="filter-q" name="q" maxlength="80"
               value="<?= htmlspecialchars($filters['q'] ?? '') ?>"
               placeholder="Marca o modelo">
    </div>

    <div class="filter-field">
        <label for="filter-condition">Condición</label>
        <!-- Select nativo: el chevron es sólo pintura (CSS), así el control
             sigue abriendo el menú del sistema sin JavaScript. -->
        <select id="filter-condition" name="condition">
            <option value="">Todas</option>
            <option value="new"<?= $filters['condition'] === 'new' ? ' selected' : '' ?>>Nueva</option>
            <option value="used"<?= $filters['condition'] === 'used' ? ' selected' : '' ?>>Usada</option>
        </select>
    </div>

    <div class="filter-field">
        <label for="filter-currency">Moneda</label>
        <select id="filter-currency" name="currency">
            <option value="">Todas</option>
            <option value="ARS"<?= $filters['currency'] === 'ARS' ? ' selected' : '' ?>>Pesos (ARS)</option>
            <option value="USD"<?= $filters['currency'] === 'USD' ? ' selected' : '' ?>>Dólares (USD)</option>
        </select>
    </div>

    <fieldset class="filter-field filter-price">
        <legend class="filter-price-legend">Precio</legend>
        <div class="filter-price-inputs">
            <!-- text + inputmode decimal: acepta coma o punto como al
                 publicar (RF-3); type="number" rechazaría la coma. El label
                 visible es la leyenda "Precio"; cada input suma su nombre
                 accesible con aria-label. -->
            <input type="text" inputmode="decimal" id="filter-min" name="min"
                   value="<?= htmlspecialchars($filters['min'] ?? '') ?>"
                   placeholder="Mín." aria-label="Precio mínimo">
            <span class="filter-price-dash" aria-hidden="true">–</span>
            <input type="text" inputmode="decimal" id="filter-max" name="max"
                   value="<?= htmlspecialchars($filters['max'] ?? '') ?>"
                   placeholder="Máx." aria-label="Precio máximo">
        </div>
    </fieldset>

    <!-- Separador + interruptor: el checkbox real queda visualmente oculto
         pero enfocable (el foco se dibuja en la palanca); si está marcado,
         la URL lleva status=available. Sin marcar se muestran todas (RF-4). -->
    <div class="filter-field filter-status-field">
        <label class="filter-status" for="filter-status">
            <span>Solo disponibles</span>
            <input type="checkbox" id="filter-status" name="status" value="available"<?= $statusChecked ? ' checked' : '' ?>
                   role="switch" aria-checked="<?= $statusChecked ? 'true' : 'false' ?>">
            <span class="filter-switch" aria-hidden="true"></span>
        </label>
    </div>

    <div class="filter-actions">
        <button type="submit" class="button button-block">Aplicar filtros</button>
        <!-- Limpiar siempre vuelve al listado completo del RF-4 y limpia la
             URL (RF-13). -->
        <a class="filter-clear" href="/">Limpiar filtros</a>
    </div>
</form>
