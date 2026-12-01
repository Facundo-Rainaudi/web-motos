# Changelog

## 2026-12-01

- **El detalle de moto vuelve a requerir login**. Un visitante sin sesión que
  hace click en una moto de la vitrina es redirigido a `login.php`
  (`require_login_or_redirect()` en `public/bike.php`). La ruta de contacto
  `/moto/{id}/contactar` también pide sesión (`REQUIRE_LOGIN_TO_CONTACT =
  true` + `session_start_secure()` en `public/contactar.php`), para no dejar
  una vía de contacto abierta sin cuenta.

- **Rediseño de login y registro**. Las dos pantallas pasaron de una card de
  760px a una tarjeta compacta centrada (`max-width: 400px`, radio 16, sombra
  suave) con el logo claro arriba, título centrado + subtítulo, campos de
  46px y botón teal a ancho completo. Estilos en `pages/auth.css`; marcado en
  `login.php` y `register.php`.

## 2026-11-30

- **Nuevo logo de Bike Center**. Se reemplazó el logo inline (cuadrado teal
  + moto) por la imagen `public/logo/logo-bike-center-blanco.svg` en el
  header (36 px escritorio, 32 px celular, y sólo el símbolo
  `simbolo-blanco.svg` por debajo de 420 px). Se agregaron el favicon
  (`favicon.svg` + `favicon-32.png`), `apple-touch-icon` y
  `theme-color #16233f` en el `<head>` común. Se eliminó el CSS viejo
  (`.brand-mark`, `.brand-name`). Login y registro no muestran logo propio
  (ya incluyen el header). `docs/design.md` documenta archivos, usos, colores
  de marca y tipografía.

- **Detalle y "Mis publicaciones" más compactos**. Fuera de la vitrina las
  fichas ya no ocupan todo el ancho: la página de detalle achicó su tarjeta a
  `max-width: 640px` (`.bike-detail`), limitó la foto a `max-height: 300px`
  (`object-fit: cover`) y ajustó los espacios para que entre en pantalla sin
  scrollear; y "Mis publicaciones" pasó de una columna a una grilla de 2
  columnas desde 700 px (1 en celular), envolviendo cada tarjeta con sus
  acciones en `.my-bike-item`, con los 3 botones en una fila (compactos,
  13 px). La vitrina no cambia.

## 2026-11-26

- **Rediseño de la vitrina (listado de motos)**. `public/index.php`,
  `views/filter_bar.php`, `views/bike_card.php`, `views/header.php` y el CSS
  modular se rehicieron siguiendo el pedido del usuario:
  - **Layout**: título "Motos" (30 px) + contador "N motos encontradas"
    (15 px, `--color-muted`) siempre visibles en `.feed-head`, arriba del
    layout. Panel de filtros de 260 px a la izquierda y grilla de **3
    columnas × 2 filas** (`repeat(3, minmax(0,1fr))` / `repeat(2,
    minmax(0,1fr))`) a la derecha, con `align-items: stretch` y `gap: 20px`.
    La altura la define el panel: `.vitrina-results` es flex column y la
    grilla se estira con `flex: 1`, así los bordes superior e inferior de
    las 2 filas coinciden con los del panel. A 1440 px el precio más largo
    ("ARS 12.000.000") entra en una línea.
  - **Tarjetas**: blanco, borde `#e1e5ee`, radio 16 y sombra muy suave (más
    marcada + `translateY(-2px)` en hover). La foto se lleva el alto sobrante
    (`flex: 1 1 0; min-height: 150px`) con la imagen absoluta en
    `object-fit: cover; object-position: center 60%`; sin foto, placeholder
    con ícono de moto y "Sin foto". Estado superpuesto (pastilla con punto).
    Marca y modelo se normalizan (`format_brand` / `format_model` en
    `src/format.php`): Title Case y sin el prefijo de marca; la línea de
    datos muestra la **condición** ("Nueva"/"Usada") porque la base no
    guarda año/km/cc.
  - **Panel de filtros**: plano y siempre visible (sin `<details>`), labels
    de 14 px, inputs/selects de 46 px con chevron de 18 px, precio con dos
    inputs (Mín./Máx.), "Solo disponibles" como `role="switch"` de 48×28 px
    sobre un checkbox real, "Aplicar filtros" navy de 48 px y "Limpiar
    filtros" centrado. Sin `position: sticky`.
  - **Header**: contenido centrado a 1600 px (`.site-header-inner`), 72 px
    de alto con borde inferior sutil; logo de cuadrado teal 36×36 con ícono
    de moto y "Bike Center" en 20 px bold; para invitados, "Iniciar sesión"
    como botón de contorno (píldora) y "Crear cuenta" relleno teal `#2b808b`,
    con 10 px entre ambos. Con sesión iniciada: "Publicar" es el CTA teal,
    "Mis publicaciones" y "Mi cuenta" son enlaces secundarios (`.nav-link`)
    y "Cerrar sesión" un botón de contorno.
  - **Foco**: aro `:focus-visible` de 2 px `#2b808b` en botones, inputs,
    selects y enlaces.
  - **Responsive**: 3 columnas desde 1100 px (alineadas con el panel),
    2 columnas con filas automáticas entre 700 y 1099 px, 1 columna debajo
    de 700 px; en esos dos rangos las fotos vuelven a `aspect-ratio: 4/3` y
    no se fuerza ninguna altura.
  - **JS**: `feed.js` arma la misma tarjeta (con condición) y cambia su
    breakpoint a 700 px; `js/card-photo.js` (nuevo) detecta recortes de
    fondo blanco y aplica `contain` + `multiply`; `js/filters.js` (nuevo)
    sincroniza `aria-checked` del switch. Se **elimina** `js/feed-align.js`
    (la altura ahora es CSS puro). `api/bikes.php` agrega `condition` al
    JSON.
  - Tests actualizados (Vitrina, Feed, Format): **139 tests / 366
    aserciones** en verde; `docs/design.md` registra las decisiones.

- **Panel de filtros sticky y desplegable en celular** (2026-11-26). Dos
  mejoras de la vitrina:
  - **Sticky en escritorio (≥ 700 px)**: el `<aside>` pasó a vivir dentro de
    `.vitrina-sidebar` (columna que se estira con `align-items: stretch`) y
    `.filters-panel` (rellena la columna), y usa `position: sticky;
    top: calc(var(--header-h) + 20px)`, con `max-height: calc(100vh -
    var(--header-h) - 40px)` + `overflow-y: auto` para pantallas bajas. Con
    30 motos el panel queda quieto mientras el catálogo scrollea; con 6, la
    alineación arriba/abajo no cambia. `--header-h` vale 0 (header no
    sticky).
  - **Filtros desplegables en celular (< 700 px)**: botón "Filtros" de ancho
    completo con chevron y contador de filtros activos; el panel se pliega
    con una transición de altura (`grid-template-rows: 0fr → 1fr`). Mejora
    progresiva: `views/header.php` marca el `<html>` con `.js` y el panel se
    esconde sólo bajo `html.js`, así sin JS queda abierto. `js/filters.js`
    alterna `aria-expanded`, aplica `inert` al panel cerrado y cierra +
    scrollea suave al aplicar/limpiar filtros.
  - Tests nuevos del botón y la clase `.js`: **141 tests / 375 aserciones**
    en verde.

- **Tarjeta de moto entera clicable (stretched link)** (2026-11-26). El único
  `<a class="card-link">` de la tarjeta (el título) se expande con
  `::after { inset: 0; z-index: 1 }` sobre `.bike-card` (`position:
  relative; cursor: pointer`), así tocar cualquier punto (foto, cartel de
  estado, marca, modelo, datos, precio o huecos) abre el detalle. Es un link
  real (clic del medio, Ctrl/Cmd+clic y menú contextual), sin `<a>`/`<button>`
  anidados ni JS de navegación. Foco con teclado: `.bike-card:focus-within`
  dibuja el aro teal de 2 px alrededor de toda la tarjeta (una sola parada
  por tarjeta) y se apaga el outline propio del link; en hover el modelo se
  subraya. La marca se agrega como `.sr-only` dentro del link para anunciar
  "Marca Modelo". Mismo comportamiento en `views/bike_card.php` y
  `public/js/feed.js`; las vendidas también son clicables.

- **Contacto por WhatsApp + detalle público** (2026-11-26). El vendedor ahora
  se contacta por WhatsApp:
  - **Registro/perfil**: el campo de teléfono pasó a ser "WhatsApp", validado
    con `validate_whatsapp()` y guardado en `users.phone` en formato `549…`
    (13 dígitos). `normalize_whatsapp()` acepta `+54 9 3576 41-4414`,
    `03576 15414414`, `3576414414` y `11 15 2345 6789` → `549…`; lo ambiguo
    se rechaza. Nueva página `public/profile.php` ("Mi cuenta") para editar el
    número y aviso en publicar/editar si falta.
  - **Botón en el detalle**: `views/whatsapp_contact.php` renderiza
    "Hablar con el vendedor" (verde `#25d366`, 52 px) junto al precio y, en
    celular, en una barra fija inferior con el precio. Casos: vendida →
    deshabilitado; dueño → "Editar publicación"; sin número → texto. El
    detalle (`bike.php`) dejó de exigir login.
  - **Ruta sin exponer el número**: el `<a>` apunta a `/moto/{id}/contactar`,
    que `public/contactar.php` resuelve con 302 a `wa.me/{n}?text={mensaje}`
    (marca, modelo, precio y URL absoluta). `Cache-Control: no-store`, rate
    limit 20/min por IP, 404/410/429 según el caso y log en
    `whatsapp_contacts`. `REQUIRE_LOGIN_TO_CONTACT = false` (constante).
  - **Infra**: `router.php` (dev), `public/.htaccess` (Apache),
    `docs/deploy.md` (Nginx), `public/robots.txt` (Disallow
    `/moto/*/contactar`), `src/url.php` (`app_base_url()` lee `app_url` de
    `config.php`, nunca el `Host`), `src/rate_limit.php` y `bin/migrate.php`
    (backup reversible de `users.phone` en `users_phone_backup`).
  - Tests: `validate_whatsapp`/`normalize_whatsapp`, registro y
    `ContactTest` (find/log/mensaje). **144 tests / 398 aserciones**.

## 2026-11-25

- **CSS modular: `style.css` partido en base / layout / components / pages**.
  El archivo único de 1.032 líneas pasó a 15 módulos: `base/` (tokens y base
  global), `layout/` (header y marco de página), `components/` (card,
  bike-card, badges, buttons, forms y flash) y `pages/` (home, auth,
  bike-detail, bike-form y my-bikes). `public/css/style.css` queda como
  manifiesto de `@import` en orden de cascada, para no tocar el único
  `<link>` de `views/header.php`. Regla: una regla usada en más de una
  página va en `base/`, `layout/` o `components/`, nunca en `pages/`. Fue un
  movimiento puro: el verificador comparó selector por selector contra el
  original y dio **143 reglas idénticas** (mismas declaraciones y `@media`);
  **137 tests / 350 aserciones** en verde y los 16 archivos responden 200.
  `docs/design.md` actualiza sus punteros y la tarea D de
  `docs/maintenance.md` queda cerrada.

- **Las 6 motos iniciales entran en el alto de la caja de filtros**.
  `public/js/feed-align.js` (cargado desde `public/index.php` cuando hay
  listado) pasa a achicar en vez de estirar: mide el alto disponible (del
  tope del listado al pie de la caja blanca de filtros), lo reparte entre
  las filas que ocupan las 6 motos de la primera tanda y baja el alto de la
  foto de cada tarjeta. La foto se recorta con `object-fit: cover` y el
  nombre, la marca, el precio y la etiqueta quedan completos (el script sólo
  toca la imagen). Sólo achica (nunca agranda por encima del 4:3 natural),
  todas las tarjetas quedan del mismo alto y no hace nada en celular ni
  cuando la foto quedaría por debajo del piso de 140 px (caso de 2 columnas:
  se mantiene el tamaño natural con scroll). En `style.css` (≥ 1024 px) las
  filas quedan con `row-gap` de `--space-3` y las tarjetas de la vitrina con
  12 px de relleno. También se movió el contador de resultados arriba del
  layout (`index.php`), como subtítulo de página, para que no empuje el
  catálogo: los bordes superiores de filtros y tarjetas quedan alineados.
  Tests: `VitrinaTest` verifica el script y el orden del contador: **137
  tests / 350 aserciones** en verde.

## 2026-11-24

- **Vitrina: 6 motos al inicio, botón "Cargar más motos" en PC y scroll
  en celular**. La primera tanda pasó de 20 a 6 (`public/index.php`) y el
  API entrega tandas de 6 (pide 7 filas y corta a 6; el lote sigue siendo
  de código, ningún parámetro del usuario lo controla). `feed.js` decide
  el modo con `matchMedia('(min-width: 768px)')`: en PC desoculta el
  botón y pagina con click; en celular usa el IntersectionObserver del
  centinela de siempre; al cruzar el breakpoint en un resize alterna entre
  ambos; y sin más listado oculta botón y centinela. El botón nace con
  `hidden` para no dejar un control muerto sin JavaScript (regla
  `#feed-more[hidden]` en la sección 12 de `style.css`, porque `.button`
  fija `display`). Tests: `FeedTest` ajustado al lote de 6 (primera
  tanda, cursor y paginado filtrado recorrido entero en tandas) y
  `VitrinaTest` con test nuevo del botón: **135 tests / 346 aserciones**
  en verde, `php -l` y `node --check` limpios, verificación por curl con
  la app corriendo (6 tarjetas, botón oculto, API de a 6 con cursor
  correcto). Nota: las specs congeladas (RNF-3/RNF-7) mencionan tandas de
  20; el cambio queda registrado acá por la decisión de congelamiento del
  2026-11-19.

## 2026-11-19

- **Spec 02 cerrada: búsqueda y filtros de la vitrina (etapa 3)**. Recorrido
  de aceptación automatizado con curl contra `php -S localhost:8000` y la
  base de desarrollo (30 motos): **83 checks en verde, 0 en rojo**.
  RF-11: búsqueda sin distinguir mayúsculas y acentos (contador = SQL),
  espacios y comodines `%`/`_` que no seleccionan, recorte a 80, estado
  "sin resultados" propio con salida y `<script>` devuelto escapado.
  RF-12: los 5 filtros solos y combinados contra el SQL (22 usadas, 13
  usadas+USD, 28 disponibles, 1 Honda nueva+ARS = 0 con estado vacío),
  basura (`banana`, `abc`, negativo, 3 decimales, rango invertido)
  siempre ignorada sin romper la pantalla, coma decimal idéntica al punto
  y tarjeta filtrada idéntica a la del RF-4. RF-13: contador singular y
  plural, "Limpiar filtros", URL compartible re-poblada completa (precios
  normalizados, `<details>` abiertos), centinela emitido con selección y
  tanda llena y ausente en resultado corto o vacío. Scroll/API: tandas
  de 20 + cursor `before` con 22 ids sin repetir ni perder, ids exactos
  del SQL y `limit`/`offset` ignorados (RNF-7). RNF-8: `' OR 1=1--` e
  inyecciones responden 200 sin volcar nada, valores atados por PDO.
  RNF-9: los 4 índices en `sql/schema.sql`, EXPLAIN sobre
  `idx_bikes_condition,idx_bikes_price` y tanda filtrada en 0.002 s
  (tope 2 s). Cierre técnico: `php -l` en los 43 archivos PHP sin
  errores y `composer test` en verde con **134 tests / 336 aserciones**.
  Detalle del recorrido en `specs/02-search-filters/tasks.md` (3.1).
  Quedan para el usuario el recorrido visual a 375/1280 px y el scroll
  en navegador real (ya anotados en 1.4 y 2.2).

- **Proceso congelado y README de entrega (decisión del usuario)**: tras
  cerrar la spec 02, la documentación de proceso deja de actualizarse con
  cada cambio. `AGENTS.md` ahora pide registro en el changelog sólo para
  cambios relevantes, aclara que no hay spec activa y habilita que los
  arreglos menores vayan directo al código; el punto 2 de la constitución
  suma esa misma excepción y `docs/maintenance.md` registra que los 4
  refactors no se ejecutan antes de la entrega (mejoras futuras). Nuevo
  `README.md` (estaba vacío) con funcionalidades, cómo levantar el sitio,
  tests, estructura e índice de documentación; `src/config.example.php`
  pasó a `root/root` para calzar con `docker-compose.yml` de fábrica.

## 2026-10-21

- **Spec 02, etapa 1: la vitrina ya busca y filtra** (tests primero). Nuevo
  `views/filter_bar.php`: formulario GET a `/` con los seis campos del
  contrato (buscar, condición, moneda, precio mín/máx y "solo disponibles"),
  "Aplicar filtros" como submit normal (funciona sin JS) y "Limpiar filtros"
  como link. `public/index.php` lee `$_GET` con `parse_feed_filters()`, pide
  el listado filtrado y el contador, y renderiza: barra siempre visible,
  contador "N motos encontradas" (sólo con selección activa), estado propio
  de "sin resultados" con salida (priorizando el del RF-4 si el sitio está
  vacío) y centinela del scroll sólo en el listado completo con más páginas.
  Estilo en la sección 10 de `style.css` (grilla mobile-first reutilizando
  `.card` y los campos existentes; primer checkbox del sitio con
  `accent-color`), decisiones registradas en `docs/design.md`. Nuevos tests
  `tests/Integration/VitrinaTest.php` (11 tests que incluyen `index.php` con
  `$_GET` y revisan el HTML: contador y singular/plural, estados vacíos,
  basura ignorada, valor de `q` escapado literal, re-poblado y centinela).
  Recorrido con curl sobre la base de desarrollo en verde (checklist de casos
  límite en `tasks.md`). Suite completa: 130 tests / 311 aserciones.
  `php -l` limpio. Pendiente del usuario: vista visual a 375/1280 px.

- **Rediseño del layout de la vitrina (feedback del usuario)**: la card de
  filtros a todo el ancho arriba no gustó. Ahora, en ≥ 768 px, los filtros
  van en una columna izquierda de 250 px con la card *sticky* (visible
  mientras se hace scroll) y el catálogo a la derecha con las tarjetas de a
  dos por fila desde 1024 px; en < 768 px sigue como antes (filtros arriba,
  una columna de motos). El `main` de la vitrina se ensancha a 1040 px sólo
  cuando tiene el layout nuevo (`.site-main:has(...)`) y la grilla interna
  de la barra quedó acotada a 640-767 px. Nueva sección 11 de `style.css`,
  `VitrinaTest` actualizado con la estructura, `docs/design.md` y
  `docs/decisions.md` al día. Suite: 130 tests / 313 aserciones.

- **Panel de filtros tipo mercado (iteración 2 del diseño, por feedback
  del usuario con una referencia visual)**: `views/filter_bar.php` pasó de
  barra a panel con título "Filtros", filas separadas por hairlines, grupos
  Condición/Moneda/Precio plegables con `<details>` nativos (sin JS) que
  nacen abiertos cuando traen la selección activa, y "Solo disponibles"
  como palanca de CSS sobre un checkbox real (el foco de Teclado se dibuja
  en la palanca). "Aplicar filtros" quedó como botón ancho completo al
  fondo con "Limpiar filtros" debajo. El catálogo crece por breakpoints:
  2 tarjetas por fila desde 1024 px, 3 desde 1280 px y 4 desde 1560 px, con
  el `main` de la vitrina en 1400 px. Secciones 10 y 11 reescritas de
  `style.css`; `VitrinaTest` ampliado (grupos abiertos con selección y
  plegados sin ella). Suite: 130 tests / 315 aserciones. Recorrido curl en
  verde (panel, grupos abiertos, contador, basura ignorada, XSS escapado).

- **Nuevo `docs/maintenance.md` con la checklist de refactor diferido**
  (pedido del usuario): tras auditar la estructura del proyecto se acordó
  dejar por escrito 4 tareas de mantenimiento **sin historia de usuario**
  (por eso no van en `specs/`): A) partir `bike_model.php` en feed vs.
  dueño, B) extraer las 215 líneas de manejo de POST de `edit-bike.php` a
  `src/` con tests primero, C) arranque de página estándar
  (`page_start()`), y D) partir `style.css` (1.006 líneas) en 5 archivos CSS
  sin build. Se ejecutan **después de cerrar la spec 02**, una por vez con
  la política de la constitución.

- **Spec 02, etapa 2: el scroll sigue la selección** (RF-13):
  `public/api/bikes.php` aplica el mismo `parse_feed_filters()` a `$_GET`
  (ignora `before` por lista blanca, así cursor y selección conviven) y
  pasa los filtros a `list_bikes_feed()`, con la respuesta JSON intacta;
  `public/js/feed.js` arma la URL del "ver más" con `URLSearchParams` de
  `location.search` y agrega `before`: cada tanda siguiente sólo trae motos
  de la misma selección. `index.php` vuelve a emitir el centinela con
  selección activa (se quitó el gate transitorio de la etapa 1). Tests
  nuevos: sección "api/bikes.php con filtros" en `FeedTest` (tanda filtrada
  con la forma del JSON, paginado de 25 usadas en 2 tandas con 3
  publicadas en el medio que no expulsan ni duplican, y basura con el
  mismo comportamiento que en la página), `VitrinaTest` invertido (con
  selección y tanda llena hay centinela) y "las tandas filtradas no
  repiten ni pierden aunque entren motos nuevas en el medio" en
  `SearchTest`. `node --check` limpio; curl en dev: 13 usadas+USD,
  `q=ninja` → 2 Ninjas, basura → listado completo. Suite: 134 tests /
  336 aserciones. Queda el recorrido en navegador (cierre, 3.1).

## 2026-10-20
- **Spec 02 aprobada y con plan técnico**: el usuario aprobó el borrador de
  `specs/02-search-filters/spec.md` y se generó `plan.md` (contrato de
  parámetros por URL, `src/filters.php` con parseo puro, `list_bikes_feed`
  ampliada con filtros opcionales más `count_bikes_matching`, barra de filtros
  en `views/filter_bar.php`, scroll filtrado en `api/bikes.php` + `feed.js` e
  índices en bikes). Se completó también `tasks.md` con las 4 etapas (motor
  de filtros → pantalla → scroll filtrado → cierre), todas pendientes.
  Sin código todavía (constitución: primero la spec aprobada).

- **Etapas 0 de la spec 02 implementada: el motor de filtros** (tests
  primero). Nuevo `src/filters.php` con `parse_feed_filters()`: parseo puro
  de la URL con lista blanca por parámetro (`q` recortado a 80 sin comodines,
  `condition`/`currency`/`status` solo con sus valores válidos, precios con
  `validate_price` y rango invertido que descarta ambos lados). Nuevo
  `tests/Unit/FiltersTest.php` (16 tests). `list_bikes_feed()` acepta
  `$filters = []` opcional y comparte su WHERE con la nueva
  `count_bikes_matching()` vía `bikes_feed_where()`; `index.php` y
  `api/bikes.php` pasan `[]` por ahora (sin cambio de comportamiento, el
  RF-4 sigue cubierto por `FeedTest`). Nuevo `tests/Integration/SearchTest.php`
  (12 tests: título/marca con mayúsculas y acentos, cada filtro solo y todos
  combinados, vendidas por defecto vs `status=available`, contador y paginado
  con filtros). Índices de filtros agregados a `sql/schema.sql` y aplicados
  en desarrollo con `ALTER TABLE` (29 motos intactas). Suite completa en
  verde: 119 tests / 279 aserciones. `php -l` limpio en todos los archivos
  tocados. La etapa 1 (barra de filtros con la skill `web-design`) sigue
  pendiente.

## 2026-10-19
- **Bug corregido: la foto elegida no se guardaba al apretar "Guardar
  cambios" en la edición** (reportado por el usuario): la página tenía dos
  formularios (fotos y datos) y los archivos de los recuadros viajaban en uno
  distinto del botón "Guardar cambios", que además no procesaba `$_FILES` —
  la foto se descartaba en silencio. Arreglo: **un solo `<form>`** con un
  único "Guardar cambios" que guarda datos y fotos juntos (cupo de 4, hash,
  tipo/peso/medidas, rechazos por flash, igual que al publicar). ✕ y
  "Reemplazar" pasaron a ser botones con `name` dentro de ese mismo form (sin
  formularios anidados); también se aplica el reemplazo elegido en el
  recuadros de foto única si se guarda sin apretar "Reemplazar". Se eliminó
  el botón "Agregar fotos" (un solo modelo mental) y `views/bike_form.php`
  ganó `$inlineForm` (sólo campos, sin `<form>` ni csrf, cuando la página ya
  abrió el form). Verificado: `php -l` limpio; 12 flujos por curl en verde
  (incluye datos inválidos que no guardan nada, repetidas, CSRF y cupo de 4);
  suite **91 tests /219 aserciones**; la base de desarrollo quedó como estaba
  (29 motos, 6 archivos en uploads — las motos descartables de la
  verificación se borraron con la propia app). Decisión en `docs/decisions.md`
  (la de "dos formularios" de la etapa 4 queda superada). La regresión queda
  cubierta por este checklist curl, porque la suite no tiene arnés HTTP.
- **Acento ámbar rechazado y reemplazado por petróleo** (feedback del
  usuario; guía de la skill `frontend-design`): el ámbar cálido no
  combinaba con la paleta fría del sitio (y es, además, un "tell" de
  diseño genérico). Ahora el navy `#10243e` es el color de acción completo
  (header, botones, títulos, enlaces) y el único acento es el **petróleo
  `#0f6b70`**, reservado a precios, foco y hovers.
- **Superficies planas**: se quitaron las sombras de `.card`/`.bike-card`
  y el hover de elevación de las tarjetas (más señales de template
  genérico); ahora es blanco + borde hairline y sólo el enlace de la
  tarjeta reacciona al mouse. Movimiento solo como respuesta de botones.
  Sin tocar HTML ni lógica. Verificado: llaves balanceadas, cero variables
  sin definir (ni sobrantes), las 5 pantallas renderizando con la semilla
  (20 tarjetas en la vitrina). Sistema actualizado en `docs/design.md`.
- **Skill `frontend-design` instalada** (npx skills add desde
  `anthropics/skills`): guía de dirección estética intencional; queda en
  `.agents/skills/frontend-design/` junto con `skills-lock.json`.

## 2026-10-17
- **Base del rediseño visual ("showroom deportivo", pedido del usuario con
  la skill web-design)**: `public/css/style.css` reescrito con **sistema de
  diseño propio** —tokens en `:root` (paleta, escala de espaciado 4/8/16/24/
  32, tipografía única con pesos 400/700/800, radios y sombras)— y
  mobile-first (reglas base a 375 px, ampliaciones en `@media (min-width)`).
  Sin tocar lógica: mismo HTML y mismas clases; solo `views/flash.php`
  cambió para que los mensajes de página sean **banners** (`.flash-error` /
  `.flash-notice`, fondo suave + barra lateral) en vez de texto suelto.
  - Acento ámbar en dos pasos (puro para precios grandes, oscuro para
    botones/enlaces con blanco) por contraste AA; header azul noche con
    punto ámbar en la marca; tarjetas con borde, sombra al hover y precio
    protagonista; tarjetas **vendidas** con la foto atenuada (`:has`);
    campos con foco ámbar visible; botones con variantes semánticas
    (secundario/peligro) y estados hover/active.
  - Verificado: `php -l views/flash.php` limpio, llaves del CSS balanceadas
    (98/98), los 5 selectores funcionales del carrusel/recuadros intactos,
    las 5 pantallas en 200 y el flash renderizando como banner.
  - Sistema documentado en `docs/design.md` (tokens, decisiones y reglas
    para estilos nuevos).
- **Etapa 6 — Cierre: recorrido final de RF-1 a RF-10, todo en verde**.
  `php -l` sobre los **38 archivos PHP** del proyecto sin errores y suite en
  verde (**91 tests, 219 aserciones**). Recorrido por curl punto por punto
  sobre la app con la semilla: registro (teléfono `+54 11` + 10 dígitos,
  duplicado en otro formato de mayúsculas y los 5 inválidos con su aviso),
  sesión (mensaje genérico de login, logout, acción sin sesión, cookie sin
  expiración y dos dispositivos sin pisarse), publicar (datos inválidos sin
  guardar nada; fotos repetida/no-imagen/3 MB/100×100 rechazadas con motivo
  por flash y cupo de 4), vitrina (20 tarjetas en orden
  `created_at DESC, id DESC`, etiqueta vendida, vacía en la base de tests y
  moneda sin convertir), detalle (completo con sesión, 302 sin sesión,
  "no disponible" borrada), editar (sin mover la moto, mismas validaciones,
  fotos entre 1 y 4, reemplazo de la única, vendida editable), borrar
  (cascada de filas y archivos), vender (reversible), mis publicaciones
  (solo propias y estado vacío) y la regla de propiedad (toda acción directa
  sobre moto ajena con CSRF válido no produce ningún cambio). RNF-4 en
  pantalla: ni teléfono ni contraseña aparecen en ninguna vista. Detalle del
  recorrido en `specs/01-bike-center/tasks.md` (6.1).
  - **Incidente 1 (datos, corregido)**: la descripción de la moto 1 quedó
    doble-codificada por un `UPDATE` de restauración hecho con el cliente
    mysql sin `--default-character-set=utf8mb4`; el sitio estaba sano (las
    motos intactas mostraban sus acentos bien). Restaurado con el charset
    correcto.
  - **Incidente 2 (datos, corregido)**: faltaba `public/uploads/seed_01.jpg`
    (12 filas de la semilla apuntaban a él); regenerado desde
    `tests/fixtures/valid_200x200.jpg` y la moto 1 devuelta a su estado
    exacto de semilla (seed_01 + seed_02).
  - **Incidente 3 (dato del usuario, NO recuperable)**: durante un chequeo
    borré por error dos archivos referenciados; uno era mi foto de prueba en
    la moto 1 (ya restaurada a la semilla) y el otro era **la foto de la
    "Ninja 500se" del usuario**, cuyo contenido no se puede regenerar (los
    nombres de archivo son aleatorios, no hay snapshots ni está en git).
    Pedirle que la reemplace con un click en la foto desde su edición.
- **Etapa 5 — No funcionales (RNF-2, RNF-3, RF-2)**: responsive y checklist
  manual.
  - *Responsive (solo CSS)*: el sitio ya era fluido (grillas con `1fr`,
    imágenes al 100% con `object-fit`, main con padding); la etapa 5 cerró
    los huecos de celular: los campos heredan la tipografía del sitio (evita
    el zoom automático de iOS al enfocar), la navegación del encabezado se
    envuelve a una segunda fila hasta 480px, el ✕ de quitar foto crece a
    2.5rem para el dedo, los textos largos sin espacios (títulos, URLs en la
    descripción) se parten con `overflow-wrap` en vez de desbordar la
    pantalla, y el pie por fin tiene estilo propio.
  - *Checklist manual*: la segunda tanda del scroll infinito mide 0.003 s
    contra `/api/bikes.php` (límite: 2 s); las pantallas privadas mandan
    `Cache-Control: no-store` —nuevo header en
    `require_login_or_redirect()`— para que el botón "atrás" después de
    cerrar sesión vuelva a pedirlas al servidor y caiga en el guard de
    login; la cookie de sesión no tiene Expires ni Max-Age, así que cerrar
    la aplicación del navegador la corta; y dos sesiones independientes no
    se pisan (logout en un dispositivo deja al otro en pie, verificado con
    dos cookies jars). Los puntos de "atrás" y "cerrar la app" se
    completan a mano en el navegador del usuario.
  - Suite en verde: **91 tests, 219 aserciones**.
- **Recuadros de fotos en publicar y editar** (pedido del usuario tras probar
  la etapa 4; tarea 4.6): donde antes había una sola línea de input con el
  atributo `multiple` (que Chrome escondía y Safari no soporta), ahora hay
  **4 recuadros clicables con borde punteado, uno por foto**, cada uno con su
  propio input de una sola foto: se comportan igual en todos los
  navegadores.
  - Nuevo `public/js/photos.js`: vista previa de la foto elegida en el
    recuadro (mejora progresiva: sin JS el recuadro igual selecciona y envía).
  - Nuevo `replace_photo_of_bike()` en el modelo de fotos, con test; el
    reemplazo valida tipo/peso/medidas y rechaza repetidas contra las otras
    fotos de la publicación.
- **Edición de fotos rediseñada con una sola grilla de 4 recuadros**
  (segundo pedido del usuario): donde antes había una sección "Fotos
  actuales" (miniaturas con su botón) separada de los recuadros vacíos del
  formulario de datos, ahora la edición muestra **los 4 recuadros juntos**:
  los que ya tienen foto se ven **rellenos** con la foto publicada y su
  control —**✕** para quitar (con 2 o más fotos), o campo + botón
  **"Reemplazar"** cuando es la única—, y los vacíos son los pickers para
  agregar fotos (con vista previa).
  - La página tiene ahora **dos formularios** que apuntan al mismo URL y se
    distinguen por el botón presionado: fotos (`remove_photo_id`,
    `replace_photo_id`, o agregar `photos[]`) y datos (`save_data`), todos
    con un único chequeo de CSRF al entrar.
  - Nuevo helper `next_photo_position()` en el modelo de fotos (la posición
    más alta + 1), compartido por agregar fotos y `update_bike_with_photos()`.
  - Verificado con curl: moto de 2 fotos → 2 rellenos con ✕ + 2 vacíos;
    de 1 foto → 1 relleno con Reemplazar + 3 vacíos; de 4 → 4 rellenos sin
    botón de agregar; agregar/quitar/reemplazar/guardar datos OK; sin CSRF
    ningún cambio. Suite en verde: **91 tests, 219 aserciones**.
- **Reemplazar la única foto con un click en la imagen** (tercer pedido del
  usuario, ajuste del rediseño): el recuadros de la foto única ya no muestra
  el archivo nativo ("Seleccionar archivo") ni el botón a la vista; el
  recuadros entero es un `<label>` del archivo oculto, así que al hacer
  click se abre el selector y `photos.js` envía el reemplazo apenas se elige
  (apretando el botón "Reemplazar" del mismo formulario, que en ese caso
  queda escondido). Al pasar el mouse (o al llegar con Tab) aparece una
  pista "🔄 Cambiar foto" sobre la imagen. **Sin JavaScript** se ve el
  archivo chiquito y el botón "Reemplazar" de antes: el mismo envío, sólo
  que manual — la clase `.js` en `<html>` la agrega `photos.js`, como hace
  el carrusel. Verificado con curl: el HTML trae el label, el archivo oculto
  y el botón de reserva (ningún "Seleccionar archivo" a la vista) y el
  reemplazo funciona (foto nueva, archivo viejo borrado). Suite en verde:
  **91 tests, 219 aserciones**.
- **Guard contra sesiones huérfanas** (bug encontrado al probar la etapa 4):
  al restaurar la base de desarrollo se borraron cuentas de prueba y quedaron
  sesiones apuntando a usuarios inexistentes; publicar entonces fallaba con
  el confuso "No se pudo guardar la publicación..." (el INSERT chocaba con
  la clave foránea de `user_id`). Ahora `require_login_or_redirect()` comprueba
  con `user_exists()` que la cuenta siga existiendo: si no, cierra la sesión
  y manda al login. Tests: `UserTest` cubre `user_exists()` (91 tests, 219
  aserciones). Verificado con curl: la sesión huérfana recibe 302 a
  /login.php en las pantallas protegidas y una sesión válida sigue en 200.

## 2026-10-16
- **Etapa 4 completa — Gestión del dueño (RF-6 a RF-10)** en la rama
  `feature/etapa-4-gestion-dueño`:
  - **4.1 Mis publicaciones** (`public/my-bikes.php` + `list_bikes_by_user()`):
    el dueño ve solo sus motos con foto principal, badge Disponible/Vendida y
    las acciones Editar / Borrar / Marcar como vendida; estado vacío que
    invita a publicar; sin sesión → 302 a /login.php. Enlace "Mis
    publicaciones" en el header de los logueados.
  - **4.2 Editar** (`public/edit-bike.php?id=`): reutiliza `views/bike_form.php`
    con los mismos validadores que publicar; quitar fotos de a una con botón
    por foto (bloqueado al ser la última), agregar fotos nuevas con cupo 4 en
    total y rechazo de repetidas contra las ya guardadas por hash
    (`photo_batch()` con `$existingHashes`). `update_bike()` no toca
    created_at ni status: la moto no se mueve en el feed y una vendida se
    puede editar.
  - **4.3 y 4.4 Borrar y vender** (`public/bike_actions.php`): solo POST con
    CSRF y redirect PRG a Mis publicaciones; `delete_bike_as_owner()` borra
    la moto (cascada en la base) y después sus archivos del disco;
    `toggle_bike_status_as_owner()` alterna disponible ↔ vendida de forma
    reversible. La verificación de dueño vive en el modelo, con el id sacado
    de la base, nunca del formulario (RF-10).
  - **4.5 CSRF completo**: registro, publicar, editar, quitar foto, borrar y
    vender chequean el token; verificado con curl que un POST sin token a
    ninguna de las cinco acciones produce cambio.
- Tests: +18 (`tests/Integration/OwnerTest.php` con 17 y uno nuevo en
  `StorageTest`): lista del dueño, editar sin mover el feed ni el estado,
  edición de vendida, transacción de editar con fotos (y su rollback), quitar
  foto (máximo, mínimo y foto ajena), borrar con archivos (dueño, ajeno,
  inexistente) y alternar vendida (reversibilidad, doble marca, ajeno).
  Suite en verde: **88 tests, 211 aserciones**.
- **Bug encontrado y corregido durante la verificación**: al agregar fotos en
  la edición, la posición se calculaba con `count()` y tras quitar una foto
  (quedan huecos en la numeración) la nueva colisionaba con una existente.
  Ahora es `MAX(position) + 1`, con test de regresión.
- Verificación manual con curl de la etapa completa: editar (propia y ajena),
  quitar foto (una, la última y ajena), agregar foto (aceptada y repetida),
  borrar (dueño con archivos y ajeno sin cambio), vender dos veces, y las
  cinco acciones sin CSRF. Base de desarrollo restaurada a la semilla
  prístina (4 usuarios, 27 motos, 54 fotos, uploads completos).

## 2026-10-15
- Carrusel de fotos en el detalle (`bike.php`, pedido del usuario): en lugar
  de apilar las fotos, se muestra una por vez con botones ◀ ▶ (navegación ida
  y vuelta) y contador "Foto N de M". Actualiza RF-5 ("todas sus fotos, una a
  la vez, con botones") y la tarea 3.5. Nuevo `public/js/gallery.js` con
  degradación sin JavaScript (todas las fotos quedan visibles apiladas y los
  botones ocultos hasta que el JS agrega la clase `.js`), botones y script
  solo cuando hay más de una foto, y estilos `.gallery` en el CSS. Verificado
  con curl: 2 fotos → 2 imgs + 2 botones + contador; 1 foto → sin botones ni
  script; suite en verde: 70 tests, 160 aserciones.
- Se corrigió un test intermitente de la etapa 0: `CsrfTest` alteraba el token
  fijando la primera letra en 'a' y, al ser hexadecimal, 1 de cada 16 veces
  el "alterado" era idéntico al original y el chequeo legítimamente devolvía
  true. Ahora el primer carácter se cambia por uno garantizadamente distinto;
  8 corridas seguidas de la suite en verde (70 tests, 160 aserciones).
- Se actualizó el RF-4 (y H1) por pedido explícito del usuario: la vitrina
  muestra la **foto principal** en cada tarjeta, no solo en el detalle. La spec,
  la tarea 3.3 y su criterio de "Hecho cuando" quedan reflejados. Cambio:
  `list_bikes_feed()` suma la foto de posición 0 por subconsulta (índice
  `photos(bike_id, position)`), `api/bikes.php` la expone como `photo`,
  `views/bike_card.php` y `feed.js` la pintan igual (con guarda si no hay
  fotos) y el CSS nueva clase `.bike-photo` (4:3 con `object-fit: cover`).
  Tests nuevos en `FeedTest` (foto correcta, moto sin fotos y campo en el
  JSON): suite en verde con 70 tests, 160 aserciones; verificado a mano con
  curl (20 tarjetas con `<img>`, API con `photo` y archivos sirviendo 200).
- Etapa 3 de `specs/01-bike-center/tasks.md` completada: vitrina y detalle
  (H1, H5, H10; RF-4, RF-5, RNF-3). `list_bikes_feed()` entrega motos de 20 en
  20 con paginado por clave (`created_at DESC, id DESC`, cursor por id) y
  `tests/Integration/FeedTest.php` prueba 3 tandas sin repetir ni perder motos
  aunque se publiquen nuevas en el medio, que editar no cambia la posición, y
  el endpoint JSON. La portada `public/index.php` reemplaza el placeholder con
  `views/bike_card.php` (título, marca, precio con moneda, etiqueta de estado
  y estado vacío) y `public/js/feed.js` + `public/api/bikes.php` (JSON con
  `has_more`) cargan el resto por scroll infinito con `IntersectionObserver`,
  agregando tarjetas con `textContent` (HTML literal). `public/bike.php?id=`
  muestra el detalle completo solo con sesión (fotos, vendedor, fecha;
  descripción como texto literal; sin teléfono: RNF-4) y "no disponible" para
  inexistentes o borradas. Nuevos: `src/format.php` (`format_price` con test),
  `sql/seed.sql` (4 usuarios, 27 motos, una vendida, 54 fotos), fixture
  `valid_400x400.jpg` y enlace "Publicar" en el encabezado. La publicación
  ahora redirige al detalle de la moto creada (decisión de la etapa 2).
  Suite en verde: 67 tests, 155 aserciones; flujo verificado a mano con curl
  (vitrina ordenada con etiqueta vendida, endpoint 20+7 sin repetidos, detalle
  con y sin sesión, HTML literal, estado vacío y fotos de la semilla con 200).
- Se corrigió la carga de `sql/seed.sql`: el cliente `mysql` se conecta en
  latin1 por defecto y doble-codificaba los acentos; el archivo ahora incluye
  `SET NAMES utf8mb4;`.
- `db_connect()` acepta la variable de entorno `BIKE_CENTER_DB` para que los
  tests de páginas y endpoints usen `bike_center_test`.
- Etapa 2 de `specs/01-bike-center/tasks.md` completada: publicación de motos
  (H4, RF-3). `src/storage.php` valida las fotos por tipo real (`finfo`),
  peso (≤ 2 MB), medidas (≥ 200×200), máximo de 4 y repetidas por hash `sha1`,
  y las guarda con nombre generado por el servidor; `create_bike()` crea la
  moto con sus fotos en una transacción (o todo o nada) y `public/publish.php`
  + `views/bike_form.php` ofrecen el formulario con CSRF y patrón PRG.
  Se agregó `validate_brand()` (marca obligatoria de hasta 60 caracteres),
  los helpers `require_login_or_redirect()`, `flash_set()`/`flash_pull()` con
  `views/flash.php` (los avisos post-redirect se ven una sola vez) y tests de
  `save_photo`/`delete_photo_file`. Suite en verde: 60 tests, 127 aserciones;
  flujo verificado a mano con curl: visitante mandado al login, datos
  inválidos o sin fotos no guardan nada, token CSRF inválido no guarda nada,
  publicación válida con flash de éxito, fotos repetidas o fuera de medida se
  rechazan con aviso y la moto se publica con las válidas.
- Se corrigió un bug de la etapa 2 detectado en la verificación manual:
  `save_photo()` usaba la extensión como clave del mapa MIME→extensión y
  rechazaba toda foto en el navegador; ahora toma la extensión que devuelve
  `photo_extension()`. Cubierto con tests nuevos de guardado y borrado.

## 2026-10-14
- Etapa 1 de `specs/01-bike-center/tasks.md` completada: registro con
  persistencia (`src/auth.php` + `tests/Integration/UserTest.php`), pantallas
  de registro, login y logout con CSRF y patrón PRG, encabezado y pie en
  `views/`, estilos mínimos y una portada placeholder que confirma la sesión.
  Suite en verde: 41 tests, 78 aserciones; flujo completo verificado a mano
  con el servidor local (registro inválido/válido, correo duplicado, login
  genérico, logout y que el GET al logout no cierra sesión).
- Etapa 0 de `specs/01-bike-center/tasks.md` completada: Composer con Pest 4
  (solo dev-dependencias), `sql/schema.sql` con las 3 tablas cargadas en
  `bike_center`, `tests/Pest.php` que recrea `bike_center_test` antes de cada
  tanda, conexión PDO en `src/db.php`, validaciones puras en
  `src/validation.php`, sesión en `src/session.php` y token CSRF en
  `src/csrf.php`. Suite en verde: 35 tests, 61 aserciones.
- Se creó `specs/01-bike-center/spec.md`, la spec de la primera funcionalidad
  (registro, publicación de motos y vitrina pública), con 9 requisitos
  funcionales en notación EARS, casos límite y criterios de finalización.
- Se resolvieron todas las dudas abiertas de la spec: búsqueda y filtros
  pospuestos, moneda por publicación sin conversión, teléfono de 10 dígitos en
  el registro y listado de 20 motos con scroll infinito.
- Revisión de QA sobre la spec 01 (37 hallazgos): se agregaron el panel "Mis
  publicaciones" (RF-9), reglas de longitud y formato de todos los campos, el
  teléfono guardado como +54 11 seguido de los 10 dígitos para el contacto
  futuro, el borrado de fotos junto con su publicación, el texto HTML mostrado
  como literal y la verificación manual de los requisitos visuales y de
  rendimiento.
- Se ajustaron los principios 4 y 5 de la constitución: lo visual y de
  rendimiento se verifica con recorrido manual, y las fotos son archivos en
  disco con su referencia en la base.
- Se creó `specs/01-bike-center/plan.md`: plan de implementación con estructura
  de carpetas, esquema de MySQL, módulos de `src/`, pantallas, política de
  tests, semilla de prueba y orden de trabajo en 6 etapas.
- Se creó `specs/01-bike-center/tasks.md`: 26 tareas chicas en orden de
  dependencia, cada una con sus RF y su criterio "Hecho cuando".
- Se creó `docs/constitution.md` con los 6 principios innegociables del proyecto: stack simple, spec → código, lógica separada de la interfaz, tests con Pest, persistencia en MySQL y política de idioma.
