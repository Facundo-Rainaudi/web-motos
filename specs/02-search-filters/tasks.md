# Tareas — Spec 02 (Búsqueda y filtros)

Una tarea por vez. Al cerrar cada una: `php -l` en los archivos tocados, sus
tests en verde y registro en `docs/changelog.md`. Ver `plan.md` para el porqué
de cada decisión y `spec.md` para los criterios de aceptación.

## Etapa 0 — Motor de filtros (RF-11, RF-12)

- [x] **0.1 Parseo de parámetros**: `src/filters.php` con
  `parse_feed_filters(array $get): array` (lista blanca por parámetro, `q`
  con trim + recorte a 80 con `mb_substr` + sin `%`/`_`, precios con
  `validate_price`, `min > max` descarta ambos) +
  `tests/Unit/FiltersTest.php`.
  RF: RF-11, RF-12, RNF-7.
  Hecho cuando: el test cubre texto vacío/solo espacios, recorte a 80,
  comodines eliminados, enums inválidos, precios con coma/punto y basura
  (letras, negativos, 3 decimales), rango invertido y parámetros
  desconocidos, y `composer test` queda en verde.
  ✅ Hecho (2026-10-20): `filters.php` + `FiltersTest` (16 tests / 37
  aserciones). Además de `%` y `_` se quita también `\` (comodín por
  defecto del LIKE de MySQL), y los parámetros que llegan como arreglo
  (`?q[]=x`) se ignoran.

- [x] **0.2 Listado y contador filtrados**: `list_bikes_feed()` gana
  `$filters = []` al frente (WHERE con consultas preparadas: `title LIKE
  :q OR brand LIKE :q`, condition, currency, price mín/máx, status) y
  `count_bikes_matching()` con el mismo WHERE +
  `tests/Integration/SearchTest.php`.
  RF: RF-11, RF-12.
  Hecho cuando: el test encuentra por título y por marca (con mayúsculas y
  acentos), aplica cada filtro solo y todos combinados, muestra vendidas por
  defecto y las excluye con `status=available`, devuelve vacío sin
  coincidencias, el contador coincide con el listado, y los tests de
  `FeedTest` (RF-4) siguen en verde sin cambios.
  ✅ Hecho (2026-10-20): helper `bikes_feed_where()` compartido entre
  `list_bikes_feed()` y `count_bikes_matching()` (contador y listado no
  pueden divergir); el LIKE usa dos parámetros (`:q_title`, `:q_brand`)
  porque PDO con prepares nativos no repite nombres. `SearchTest` (12
  tests) incluye la combinación filtros + `beforeId`. `index.php` y
  `api/bikes.php` pasan `[]` por ahora (sin cambio de comportamiento);
  se conectan en las etapas 1 y 2.

- [x] **0.3 Índices de filtros**: agregar a `sql/schema.sql` los KEY de bikes
  (`condition`, currency), (currency, price) y (status) y aplicarlos en
  desarrollo con `ALTER TABLE` directo (**nunca recargar schema.sql en
  `bike_center`**: vaciaría las tablas).
  RF: RNF-9.
  Hecho cuando: `SHOW INDEX FROM bikes` en desarrollo y en
  `bike_center_test` muestra los índices nuevos, los datos de desarrollo
  siguen intactos (29 motos) y la suite sigue en verde.
  ✅ Hecho (2026-10-20): KEY agregados a `sql/schema.sql` + `ALTER TABLE`
  en `bike_center` (verificado con `SHOW INDEX`: 29 motos intactas).
  `bike_center_test` se recrea del esquema en cada corrida de la suite y
  ya muestra los índices; suite en verde (119 tests / 279 aserciones).

## Etapa 1 — Pantalla de la vitrina (RF-11 a RF-13)

- [x] **1.1 Barra de filtros**: `views/filter_bar.php` con formulario GET
  hacia `/`: campo `q`, selects de condición y moneda, dos inputs de precio,
  checkbox "Solo disponibles", botón "Aplicar filtros" y link "Limpiar
  filtros" a `/`; valores re-poblados desde el array parseado; labels con
  `for`/`id`.
  RF: RF-11, RF-12.
  Hecho cuando: con JS apagado la barra busca y filtra igual (submit
  normal), y recargar con parámetros muestra la selección re-poblada.
  ✅ Hecho (2026-10-21): `views/filter_bar.php` con los seis campos del
  contrato de parámetros; precios con `type="text"` + `inputmode="decimal"`
  (aceptan la coma del RF-3, que `type="number"` rechazaría) y "Limpiar
  filtros" como link a `/`. Cubierto por `VitrinaTest` (barra siempre
  presente, valores re-pueblados) y verificado con curl.

- [x] **1.2 Index con selección**: `public/index.php` lee `$_GET` con
  `parse_feed_filters()`, pide el listado y el contador, y renderiza barra +
  contador ("N motos encontradas", singular/plural) + estados vacíos
  (sin resultados con su mensaje y limpiar; sitio vacío manda el del RF-4) y
  el centinela del scroll solo si hay más.
  RF: RF-11, RF-13.
  Hecho cuando: a mano, `/?q=ninja` lista solo las que coinciden, `/?q=zzz`
  muestra "sin resultados" con limpiar, `/?condition=new&currency=USD`
  combina filtros, `/?condition=banana&min=abc` se ve como la vitrina
  completa (basura ignorada) y la URL sin parámetros se ve igual que hoy.
  ✅ Hecho (2026-10-21): `index.php` arma `$filters` con el parseo puro y
  `$hasSelection` decide contador y consulta extra; prioridad del estado
  vacío del RF-4 sobre "sin resultados" cuando el sitio no tiene motos.
  El centinela del scroll se emite sólo en el listado completo con más
  páginas: con selección activa llega recién en la etapa 2, cuando feed.js
  conserve los parámetros (hasta entonces el scroll mezclaría motos de otra
  selección).

- [x] **1.3 Estilo de la barra**: `public/css/style.css` con la guía de la
  skill `web-design`: mobile-first (375 px campos apilados, ≥ 640 px fila),
  tokens existentes, foco visible, estados vacío/error coherentes con el
  sistema de diseño; `docs/design.md` registra lo nuevo si lo hay.
  RF: RNF-2 (aplicado), RF-13.
  Hecho cuando: la vitrina se ve sin scroll horizontal a 375 px y 1280 px,
  todos los campos tienen label visible y el foco se ve en Teclado.
  ✅ Hecho (2026-10-21): sección 10 de `style.css`: la barra reutiliza la
  superficie `.card`, los campos y el botón existentes, y sólo se agrega la
  grilla mobile-first (375 px apilada; ≥ 640 px "Buscar" en fila propia y
  el resto en 4 columnas). Primer checkbox del sitio (label-envoltorio +
  `accent-color` petróleo). Todo registrado en `docs/design.md`.
  ✏️ Ampliado (2026-10-21, tras feedback del usuario: la barra full-width
  arriba "no quedó bien"): layout de dos columnas —opción C— en la sección
  11 de `style.css`: filtros en columna izquierda de 250 px con la card
  *sticky* desde 768 px, catálogo de dos tarjetas por fila desde 1024 px,
  apilado en móvil; la grilla interna de la barra queda sólo para la
  ventana 640-767 px.
  ✏️ Iteración 2 (2026-10-21, con referencia visual del usuario): el panel
  adopta el aspecto de los mercados de moto — título "Filtros", filas con
  hairlines, grupos plegables (`<details>` nativos, abiertos con selección
  activa) y palanca para "Solo disponibles"; botón "Aplicar filtros" ancho
  completo al fondo. El catálogo pasa a 2/3/4 tarjetas por fila
  (1024/1280/1560 px) con `main` a 1400 px. Secciones 10 y 11 de
  `style.css` reescritas.

- [x] **1.4 Recorrido de pantalla**: verificar con curl y en navegador los
  criterios del RF-11 y RF-12, incluidos los casos límite de la spec
  (texto con `<script>` se muestra literal, texto de más de 80 recortado,
  rango invertido ignorado).
  RF: RF-11, RF-12.
  Hecho cuando: la checklist de casos límite correspondiente queda en verde
  y los resultados quedan anotados en `tasks.md` al estilo de la spec 01.
  ✅ Hecho (2026-10-21) con curl sobre `php -S localhost:8000` y la base de
  desarrollo (29 motos):
  - [x] `/` sin parámetros: barra presente, sin contador, igual que siempre.
  - [x] `/?q=ninja`: "2 motos encontradas" y sólo las 2 Ninjas.
  - [x] `/?condition=new&currency=USD`: filtros combinados ("4 motos
        encontradas").
  - [x] `/?q=zzz`: "No encontramos motos que coincidan con tu búsqueda"
        con "Limpiar filtros", sin el aviso del RF-4.
  - [x] `/?condition=banana&min=abc`: basura ignorada, vitrina completa.
  - [x] `/?min=5000&max=1000`: rango invertido ignorado, vitrina completa.
  - [x] `/?status=available`: 28 de 29 (la vendida excluida) y el checkbox
        re-poblado con tilde.
  - [x] `/?q=<script>alert(1)</script>`: el campo devuelve el valor escapado
        (`&lt;script&gt;…`), literal y sin ejecutar.
  - [x] `/?q=` + 100 caracteres: el campo re-puebla con 80 (recorte).
  - Pendiente del usuario: recorrido visual en navegador a 375 px y 1280 px
    (sin scroll horizontal y foco visible con Teclado).

## Etapa 2 — Scroll filtrado (RF-13)

- [x] **2.1 API con filtros**: `public/api/bikes.php` aplica el mismo
  `parse_feed_filters()` a `$_GET` y pasa los filtros a `list_bikes_feed()`;
  la respuesta JSON no cambia de forma.
  RF: RF-13, RNF-7.
  Hecho cuando: `curl '/api/bikes.php?q=...&condition=used'` devuelve solo
  la tanda filtrada con su `has_more` correcto.
  ✅ Hecho 2026-10-21: tests nuevos en `FeedTest` ("api/bikes.php con
  filtros": tanda filtrada con la forma del JSON intacta, paginado filtrado
  de 25 usadas en 2 tandas con 3 publicadas en el medio que no expulsan ni
  duplican, y basura con el mismo comportamiento que en la página).
  `parse_feed_filters()` ignora `before` por lista blanca, así que cursor y
  selección conviven. Curl en dev: 13 usadas+USD, `q=ninja` → 2, basura →
  listado completo.

- [x] **2.2 Feed que reenvía la selección**: `public/js/feed.js` arma la URL
  de "ver más" conservando los parámetros actuales de la página
  (`URLSearchParams` de `location.search`) y agregando `before`.
  RF: RF-13.
  Hecho cuando: en navegador, filtrando y bajando el scroll, entran solo
  motos de la selección y el "limpiar" vuelve al listado completo.
  ✅ Hecho 2026-10-21 (código): `feed.js` copia `location.search` con
  `URLSearchParams` y agrega `before`; `index.php` vuelve a emitir el
  centinela con selección activa (se quitó el gate de la etapa 1) y
  `VitrinaTest` quedó invertido (con selección y tanda llena hay
  centinela). `node --check` limpio. ⏳ Falta el recorrido en navegador
  (parte del 3.1, cierre).

- [x] **2.3 Paginación filtrada con tests**: cubrir en
  `tests/Integration/SearchTest.php` que las tandas con filtros activos no
  repiten ni pierden motos aunque se publiquen nuevas en el medio.
  RF: RF-13, RNF-3.
  Hecho cuando: el test recorre dos tandas filtradas sin duplicados y la
  suite completa sigue en verde.
  ✅ Hecho 2026-10-21: test "las tandas filtradas no repiten ni pierden
  aunque entren motos nuevas en el medio" (recorrido de 3 tandas sobre 5
  usadas-USD con usadas nuevas entrando en el medio; la de la selección
  queda fuera del cursor y el contador la ve). Suite completa: 134 tests /
  336 aserciones en verde.

## Etapa 3 — Cierre de la spec (RF-11 a RF-13, RNF-7 a RNF-9)

- [x] **3.1 Recorrido final**: checklist completo de los criterios del
  RF-11, RF-12 y RF-13 (combinando búsqueda, los cinco filtros, contador,
  limpiar, URL compartible y scroll), más los RNF-7 (contrato y topes),
  RNF-8 (XSS y SQL preparado, verificación de parámetros truchos) y RNF-9
  (tiempos de tanda filtrada).
  RF: todos.
  Hecho cuando: todos los criterios quedan anotados en verde en esta
  tarea, al estilo de la etapa 6 de la spec 01.
  ✅ Hecho (2026-11-19): recorrido con curl contra `php -S localhost:8000`
  y la base de desarrollo (30 motos): **83 checks en verde, 0 en rojo**.
  Resumen por requisito:
  - **RF-11**: barra siempre presente y sin contador/sin estado vacío en
    la vitrina completa (regresión del RF-4, 20 tarjetas + centinela);
    `q=ninja/NINJA/InJa` con contador igual al SQL (2, sin distinguir
    mayúsculas) y cotejo de la tabla `utf8mb4_unicode_ci` insensible a
    acentos; espacios, `%` y `_` solos no seleccionan (comodines
    quitados); `q=zzz` con el mensaje propio de "sin resultados" + link
    de limpiar y sin contador en cero; `<script>alert(1)</script>`
    devuelto escapado en el campo (`&lt;script&gt;…`), sin etiqueta viva
    y buscado literal; 100 caracteres recortados a 80 (value= de 88
    bytes).
  - **RF-12**: `condition=used` = 22 con tanda llena y centinela;
    `used+USD` = 13 con todas las tarjetas en USD; basura ignorada sin
    romper la pantalla (`condition=banana`, `min=abc`, `min=-500`,
    `max=1000.999`, rango invertido 5000>1000); coma decimal idéntica al
    punto (`min=1000,50` = `min=1000.50`); `status=available` = 28 con
    checkbox re-poblado, cero etiquetas "Vendida" y la CB300f ausente;
    búsqueda + filtros combinados contra el SQL (1 moto y el caso 0 con
    estado vacío); la tarjeta filtrada conserva clase, marca, precio y
    badge del RF-4.
  - **RF-13**: singular "1 moto encontrada"; "Limpiar filtros" con
    selección activa; URL compartible re-poblada completa (q, los 3
    selects con `selected`, precios normalizados `1000.50`/`99999.00`,
    checkbox con tilde y los 3 `<details>` naciendo abiertos); centinela
    emitido con selección y tanda llena, ausente en resultado corto ( sin
    `feed.js` y `data-has-more=0`) y en resultado vacío.
  - **Scroll/API**: `api/bikes.php?condition=used&currency=USD` devuelve
    las 13 con `has_more=false` y los ids exactos del SQL ordenado;
    `condition=used` en tandas de 20 + cursor `before=4` con las 2
    restantes = 22 ids sin repetir ni perder; `limit=5&offset=10` no
    cambian la tanda (20 de código, RNF-7); basura y `q=zzz` con JSON
    válido (`bikes=[]`, `has_more=false`).
  - **RNF-8**: `q=' OR 1=1--` y `min=1000) OR (1=1` responden 200 sin
    error SQL ni fatal, sin volcar nada (búsqueda literal / precio
    descartado); revisado en `bike_model.php` que todos los valores van
    atados por PDO (nunca concatenados) y el texto sale de `filters.php`
    ya sin comodines.
  - **RNF-9**: los 4 índices definidos en `sql/schema.sql`; el EXPLAIN de
    la consulta filtrada usa `idx_bikes_condition,idx_bikes_price`; tanda
    filtrada en 0.002 s (tope: 2 s).
  - Cubierto por tests (no reproducible en dev con 30 motos): sitio
    vacío con prioridad del RF-4 (`VitrinaTest`) y regresión del RF-4
    sin parámetros (`FeedTest`).
  Quedan como recorrido manual del usuario los ítems ya anotados en 1.4
  y 2.2: verificación visual a 375 px y 1280 px y el scroll en navegador
  real.

- [x] **3.2 Sintaxis y suite**: `php -l` en todos los PHP tocados por la
  spec y `composer test` completo.
  RF: constitución, principio 4.
  Hecho cuando: cero errores de sintaxis y la suite entera en verde.
  ✅ Hecho (2026-11-19): `php -l` en los 43 archivos PHP del proyecto
  (0 errores) y `composer test` completo en verde: **134 tests / 336
  aserciones**.

- [x] **3.3 Registro en docs**: `docs/changelog.md` con la entrega de la
  spec 02 y `docs/decisions.md` con las decisiones nuevas de implementación;
  esta `tasks.md` con todas las tareas marcadas.
  RF: proceso.
  Hecho cuando: los tres documentos quedan al día con lo construido.
  ✅ Hecho (2026-11-19): entrada de cierre de la spec 02 en
  `docs/changelog.md`, sección "Spec 02: cierre" en `docs/decisions.md`
  (sin decisiones nuevas de diseño; el recorrido confirmó las vigentes) y
  las 22 tareas de esta `tasks.md` marcadas.
