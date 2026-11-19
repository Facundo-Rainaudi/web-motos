<?php
// views/filter_bar.php — panel de filtros de la vitrina
// (spec 02, RF-11, RF-12 y RNF-7), con el aspecto pedido por el usuario
// (2026-10-21, inspirado en paneles de mercado tipo AutoMarket): título
// "Filtros", filas separadas por hairlines, grupos plegables y el botón de
// aplicar al fondo, ancho completo.
//
// Cómo funciona:
// - Sigue siendo un formulario GET hacia "/": con el JavaScript apagado todo
//   funciona; "Aplicar filtros" es un submit normal del navegador.
// - Los grupos (Condición, Moneda, Precio) son <details> nativos: sin JS.
//   Si el grupo trae una opción activa de la URL, nace abierto (open), así
//   al recargar se ve la selección re-poblada (RF-13).
// - Cada campo conserva su label visible con for/id: el <summary> nombra la
//   categoría y el label de adentro nombra el campo (no se pisan los textos
//   porque usan palabras distintas).
// - "Solo disponibles" es un checkbox REAL (envía status=available en la
//   URL); la palanca es sólo su cara visual, hecha con CSS puro.
// - Los valores salen del array YA parseado por filters.php (lista blanca)
//   y el texto se imprime siempre con htmlspecialchars: literal, nunca
//   etiquetas ejecutables (RF-11, seguridad de la constitución).
//
// Recibe $filters (resultado de parse_feed_filters) desde index.php.

?>
<form class="filter-bar card" method="get" action="/">
    <h2 class="filter-bar-title">Filtros</h2>

    <div class="filter-row">
        <label for="filter-q">Buscar</label>
        <!-- type=search + maxlength: teclado cómodo en celular y el tope de
             80 caracteres del RF-11 ya en el campo. -->
        <input type="search" id="filter-q" name="q" maxlength="80"
               value="<?= htmlspecialchars($filters['q'] ?? '') ?>"
               placeholder="Marca o modelo, por ejemplo: Yamaha">
    </div>

    <div class="filter-row">
        <!-- Grupo plegable: abierto de fábrica si trae una opción activa,
             para que la selección se vea al recargar la URL. -->
        <details class="filter-group"<?= $filters['condition'] !== null ? ' open' : '' ?>>
            <summary class="filter-group-title">Condición</summary>
            <label for="filter-condition">Nueva o usada</label>
            <select id="filter-condition" name="condition">
                <option value="">Todas</option>
                <option value="new"<?= $filters['condition'] === 'new' ? ' selected' : '' ?>>Nueva</option>
                <option value="used"<?= $filters['condition'] === 'used' ? ' selected' : '' ?>>Usada</option>
            </select>
        </details>
    </div>

    <div class="filter-row">
        <details class="filter-group"<?= $filters['currency'] !== null ? ' open' : '' ?>>
            <summary class="filter-group-title">Moneda</summary>
            <label for="filter-currency">Pesos o dólares</label>
            <select id="filter-currency" name="currency">
                <option value="">Todas</option>
                <option value="ARS"<?= $filters['currency'] === 'ARS' ? ' selected' : '' ?>>Pesos (ARS)</option>
                <option value="USD"<?= $filters['currency'] === 'USD' ? ' selected' : '' ?>>Dólares (USD)</option>
            </select>
        </details>
    </div>

    <div class="filter-row">
        <details class="filter-group"<?= ($filters['min'] !== null || $filters['max'] !== null) ? ' open' : '' ?>>
            <summary class="filter-group-title">Precio</summary>
            <!-- text + inputmode decimal: acepta coma o punto como al
                 publicar (RF-3); type="number" rechazaría la coma. -->
            <label for="filter-min">Precio mínimo</label>
            <input type="text" inputmode="decimal" id="filter-min" name="min"
                   value="<?= htmlspecialchars($filters['min'] ?? '') ?>"
                   placeholder="0">
            <label for="filter-max">Precio máximo</label>
            <input type="text" inputmode="decimal" id="filter-max" name="max"
                   value="<?= htmlspecialchars($filters['max'] ?? '') ?>"
                   placeholder="Sin tope">
        </details>
    </div>

    <div class="filter-row">
        <!-- Checkbox real + palanca de CSS: el input queda visualmente oculto
             pero enfocable (el foco visible se dibuja en la palanca); si está
             marcado, la URL lleva status=available. Sin marcar (por defecto)
             se muestran todas, como hasta ahora (RF-4 intacto). -->
        <label class="filter-check" for="filter-status">
            Solo disponibles
            <input type="checkbox" id="filter-status" name="status" value="available"<?= $filters['status'] === 'available' ? ' checked' : '' ?>>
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
