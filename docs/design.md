# Design — Bike Center

Sistema de diseño del sitio. Lo aplica el CSS modular de `public/css/`
(`style.css` es la entrada con los `@import`; las capas son `base/`,
`layout/`, `components/` y `pages/`); cualquier cambio visual nuevo debe
salir de estas variables y registrarse acá.
Dirección elegida con el usuario: **"taller y ruta en frío"** (2026-10-19),
tras rechazar el acento ámbar cálido (no combinaba con la paleta y es,
además, uno de los "tales" de diseño genérico que marca la skill
`frontend-design`).

## Dirección visual (resumen en 3 líneas)
1. **Azul noche `#10243e` asume toda la acción**: header, botones,
   títulos y enlaces. Es la marca y no compite con nada.
2. **Un único acento petróleo `#0f6b70`** (tinta de manual de taller,
   frío, hermano del navy): reservado **solo** a precios, foco y hovers.
   Nada cálido en el sitio.
3. **Superficies planas**: blanco + borde hairline, sin sombras ni
   elevación de hover; la foto y el precio (petróleo, extra-bold) son lo
   único que grita. Mobile-first a 375 px.

## Tokens (`base/tokens.css`)
- **Paleta**: `--color-ink` (texto), `--color-ink-soft` (secundario),
  `--color-navy` / `--color-navy-soft` (marca, botones, títulos),
  `--color-accent` (petróleo: precios, foco, hovers),
  `--color-accent-strong` (petróleo oscuro: enlaces de acción),
  `--color-bg`, `--color-surface`, `--color-line`, `--color-ok`(+`-bg`),
  `--color-danger`(+`-bg`), `--focus-ring`.
- **Espaciado**: escala 4 / 8 / 16 / 24 / 32 → `--space-1` a `--space-5`.
- **Tipografía**: `--font-sans` (system-ui), `--text-sm/base/lg/price`;
  pesos 400 / 600 / 800.
- **Formas**: `--radius-sm/md/pill`. Sin tokens de sombra: no se usan.
- **Rediseño 2026-11-26** (nombres nuevos para no tocar los históricos):
  `--color-heading`, `--color-muted`, `--color-line-soft`,
  `--color-field-line`, `--color-teal`(+`-hover`), `--color-price`,
  `--color-media-bg`, `--color-placeholder`, `--radius-lg`, y las medidas
  `--page-max: 1600px`, `--page-pad: 20px`, `--sidebar-width: 260px`,
  `--layout-gap: 20px`.

## Decisiones de diseño
- **El ámbar se probó y se rechazó** (feedback del usuario, 2026-10-19):
  no combinaba con el navy claro del sitio. La guía `frontend-design`
  coincide: el acento cálido tipo terracota es señal de diseño generado.
  Reemplazo: petróleo frío, análogo del navy.
- **Botones navy, precios petróleo**: el acento no se gasta en botones
  (ahí alcanza con la marca); se gasta en el precio, que es lo que el
  comprador busca primero. Blanco sobre navy y sobre petróleo pasan AA
  sobradísimos.
- **Superficies planas (histórico)**: hasta 2026-11-26 las tarjetas no
  usaban `box-shadow` ni elevación. El rediseño de la vitrina (ver abajo)
  reemplazó esa regla sólo para `.bike-card`: sombra muy suave en reposo y
  `translateY(-2px)` en hover, porque la tarjeta ahora flota sobre el fondo
  gris. El resto del sitio mantiene borde hairline y superficies planas.
- **Errores de campo ≠ avisos de página**: abajo de cada input el error es
  texto rojo (`.error`); los mensajes por flash son banners (`.flash`,
  fondo suave + barra de color lateral).
- **Vendida se "apaga"**: además de la etiqueta roja, la foto de la
  tarjeta vendida se atenúa (`filter: grayscale(1) opacity(.6)`) usando la
  clase `.is-sold` que imprime la tarjeta; el cartel de estado no se apaga.
- **Header con contenido a 1600 px** (rediseño 2026-11-26): la barra azul
  oscuro `#16233f` ocupa todo el ancho con 72 px de alto y un borde inferior
  `rgba(255,255,255,.08)`; su contenido se centra a 1600 px con 20 px
  laterales (`.site-header-inner`). El logo es la imagen
  `logo-bike-center-blanco.svg` (36 px en escritorio, 32 px en celular, y sólo
  el símbolo `simbolo-blanco.svg` por debajo de 420 px). Para invitados,
  "Iniciar sesión" es un botón de contorno (píldora) y "Crear cuenta" uno
  relleno teal, con 10 px entre ambos. Con sesión iniciada se repite la misma
  jerarquía: "Publicar" es el CTA teal, "Mis publicaciones" y "Mi cuenta" son
  enlaces secundarios (`.nav-link`, hover sutil) y "Cerrar sesión" es un botón
  de contorno (`.link-button`), hermano de "Iniciar sesión". En celular la
  navegación se envuelve a una segunda fila; desde 640 px vuelve a una fila y
  el header queda en 72 px.
- **Logo (imagen SVG, 2026-11-30)**: los archivos viven en `public/logo/` y se
  usan tal cual (no se redibujan):
  - `logo-bike-center-blanco.svg` — logo completo para el header azul `#16233f`.
  - `logo-bike-center.svg` — logo completo para fondos claros.
  - `simbolo-blanco.svg` / `simbolo.svg` — sólo el pin (el blanco se usa en el
    header por debajo de 420 px).
  - `favicon.svg`, `favicon-32.png`, `favicon-180.png`,
    `apple-touch-icon.png` e `icono-512.png` — favicon e íconos de iOS.
  Colores de marca: `#16233f` navy, `#2b808b` teal, `#4fb3bf` teal claro,
  `#1f5f68` teal oscuro. Tipografía del logo: Space Grotesk 700/500, ya
  convertida a trazos en el SVG (no hace falta cargar la fuente).
- **Login y registro (tarjeta de auth)** (2026-12-01): pantallas compactas y
  centradas. La tarjeta se angosta a `max-width: 400px` con radio 16 y una
  sombra suave (excepción puntual a las superficies planas), el logo claro
  `logo-bike-center.svg` va centrado arriba (40px), título centrado +
  subtítulo gris, campos de 46px (igual que el panel de filtros) y botón
  teal a ancho completo. El enlace alternativo ("crear cuenta"/"iniciar
  sesión") va centrado abajo, en teal. Todo en `pages/auth.css`.
- **Foco visible global**: aro de 2 px `--color-teal` con
  `:focus-visible` en botones, inputs, selects, textareas y enlaces
  (accesibilidad con Teclado, rediseño 2026-11-26).
- **Movimiento solo como respuesta**: transiciones en botones (hover/press),
  foco y la elevación de `.bike-card` en hover; nada que se mueva sin que el
  usuario actúe. La elevación respeta `prefers-reduced-motion`.
- **Panel de filtros tipo mercado** (2026-10-21 → **rediseñado 2026-11-26**):
  la primera versión usaba filas separadas por hairlines y grupos
  `<details>` plegables. El rediseño lo dejó plano y siempre visible: título
  "Filtros" (20 px bold), secciones separadas por `gap: 20px`, labels
  visibles de 14 px semibold, inputs/selects de 46 px con borde
  `--color-field-line` y radio 10, selects con chevron propio de 18 px, y
  "Precio" como dos inputs (Mín. / Máx.) con una raya en el medio. "Solo
  disponibles" es un `role="switch"` de 48×28 px sobre un checkbox real
  (separador arriba), "Aplicar filtros" un botón navy de 48 px y "Limpiar
  filtros" un enlace centrado de 14 px. El panel no usa `position: sticky`.
- **Layout de vitrina: filtros a la izquierda, catálogo a la derecha**
  (rediseño 2026-11-26): el `main` se ensancha a 1600 px con 20 px laterales
  sólo en la vitrina (`.site-main:has(.vitrina-layout)`). Desde 700 px el
  panel vive en una columna izquierda de 260 px (`--sidebar-width`) con
  `gap: 20px`; debajo de 700 px todo se apila. La grilla es de 3 columnas
  exactas (`repeat(3, minmax(0,1fr))`) con `gap: 16px` y 2 filas de 1fr a
  partir de 1100 px: `.vitrina-results` es flex column y la grilla se estira
  (`flex: 1`), así la altura la define el panel y los bordes superior e
  inferior de las 2 filas coinciden con los del panel. Entre 700 y 1099 px
  la grilla pasa a 2 columnas con filas automáticas (fotos 4:3) y debajo de
  700 px a 1 columna. Ver `pages/home.css`.
- **Panel de filtros sticky en escritorio** (2026-11-26): el `<aside>` ya no
  es el ítem directo de la grilla (si se estira, no tiene recorrido para
  pegarse); ahora vive dentro de `.vitrina-sidebar` (columna flex que se
  estira con `align-items: stretch`) y `.filters-panel` (que rellena la
  columna). El aside usa `position: sticky; top: calc(var(--header-h) + 20px)`
  con `align-self: flex-start`, así al scrollear el catálogo el panel queda
  quieto. En pantallas bajas, `max-height: calc(100vh - var(--header-h) -
  40px)` + `overflow-y: auto` dejan alcanzar "Aplicar filtros" y "Limpiar
  filtros". `--header-h` vale 0 (el header no es sticky); si se fijara, pasa
  a 72 px.
- **Filtros desplegables en celular** (2026-11-26): debajo de 700 px el
  panel no se muestra abierto; se pliega detrás de un botón "Filtros" de
  ancho completo (48 px, borde `--color-field-line`, radio 12, 16 px
  semibold) con chevron que rota y un contador de filtros activos. Al tocarlo
  se despliega con una transición de altura (`grid-template-rows: 0fr →
  1fr`) y empuja las tarjetas. Sólo se esconde con JS: `views/header.php`
  marca el `<html>` con `.js` y el CSS colapsa el panel únicamente bajo
  `html.js`, así sin JavaScript el panel queda abierto y todo funciona. El
  botón lleva `aria-expanded`/`aria-controls` y `js/filters.js` aplica
  `inert` al panel cerrado (no es enfocable con Tab); al aplicar/limpiar
  filtros cierra y scrollea suave hasta las tarjetas. En ≥ 700 px el botón se
  oculta y el panel se muestra siempre.
- **Tarjetas de moto** (rediseño 2026-11-26): blanco, borde
  `--color-line-soft`, radio 16 y sombra muy suave (más marcada en hover).
  La tarjeta es una columna flex: `.bike-media` se lleva el alto sobrante
  (`flex: 1 1 0; min-height: 150px`) y la imagen va absoluta con
  `object-fit: cover; object-position: center 60%`; si el recorte tiene
  fondo blanco (lo detecta `js/card-photo.js` mirando las esquinas) pasa a
  `contain` + `mix-blend-mode: multiply`. Sin foto, placeholder con ícono de
  moto (SVG de líneas) y "Sin foto". El estado es una pastilla sobre la foto
  (esquina superior izquierda) con punto de color. El cuerpo va marca
  (versalitas 12 px), modelo (19 px), condición (13 px, porque la base no
  guarda año/km/cc) y precio `clamp(18px, 2vw, 21px)` en `nowrap`, que nunca
  se recorta. Marca y modelo se normalizan al mostrar (`format_brand` /
  `format_model` en `src/format.php`): la marca a Title Case y el modelo sin
  el prefijo de marca, con siglas sueltas en mayúscula.
- **Tarjeta entera clicable (stretched link)** (2026-11-26): el título de la
  tarjeta tiene el único `<a class="card-link">` al detalle, y su `::after`
  (`position: absolute; inset: 0; z-index: 1`) cubre toda la `.bike-card`
  (que es `position: relative; cursor: pointer`), así cualquier punto (foto,
  cartel, textos o huecos) abre el detalle. Es un link real: funciona clic
  del medio, Ctrl/Cmd+clic y menú contextual; no hay `<a>`/`<button>`
  anidados. El foco de teclado rodea toda la tarjeta con
  `.bike-card:focus-within` (outline teal 2 px, offset 2 px, radio de la
  tarjeta) y se apaga el aro propio del link, para que Tab pase una sola vez
  por tarjeta. En hover el modelo se subraya. La marca va como `.sr-only`
  dentro del link para anunciar "Marca Modelo" a los lectores.
- **Detalle y "Mis publicaciones" más compactos** (2026-11-30): fuera de la
  vitrina, las fichas ya no ocupan todo el ancho. La página de detalle
  (`bike.php`) achicó su tarjeta a `max-width: 640px` (`.bike-detail`), limitó
  la foto a `max-height: 300px` con `object-fit: cover` y ajustó los espacios
  (galería, contacto y "Descripción" más pegados) para que la ficha entre en
  pantalla sin scrollear. "Mis publicaciones" (`my-bikes.php`) pasó de una
  lista de una columna a una grilla de 2 columnas desde 700 px (1 en celular),
  envolviendo cada tarjeta con sus acciones en `.my-bike-item`; las tarjetas
  quedan de ~330 px y las acciones (Editar/Borrar/Vender) van pegadas debajo,
  en una sola fila (botones compactos de 13 px). La vitrina (inicio) no cambia.
- **Detector de foto recorte/foto** (2026-11-26): `js/card-photo.js` dibuja
  cada imagen en un canvas de 10×10 y revisa sus cuatro esquinas; si son
  casi blancas (o transparentes) marca `is-cutout` y el CSS aplica `contain`
  + `multiply`. Si el canvas falla, queda `cover`. También observa
  `#bike-list` para revisar las tarjetas que agrega `feed.js`.
- **Botón de contacto por WhatsApp** (2026-11-26): en el detalle, junto al
  precio, un `<a>` real "Hablar con el vendedor" (verde `#25d366` con texto
  `#0b3d1e`, 52 px, radio 12) con ícono decorativo `aria-hidden`; en celular
  vive en una barra fija inferior con el precio a la izquierda. El `href`
  apunta a `/moto/{id}/contactar` (el número nunca está en el HTML) y el
  servidor responde 302 a `wa.me`. Estados: vendida → botón apagado
  (`#8a93a8`); dueño → "Editar publicación"; sin número → texto informativo.
  Foco con `outline` teal 2 px y `padding-bottom` en celular para que la barra
  no tape el contenido.
- **Fuera de alcance de la imagen de referencia**: el selector de orden
  ("Newest First") y el alternador grilla/lista de la captura no se
  implementan — la spec 02 fija un único orden (más nuevo) y el alternador
  exigiría JS nuevo fuera del alcance.
- **Primer checkbox del sitio convertido en palanca** (2026-10-21): el input
  sigue siendo un `checkbox` real (envía `status=available` en la URL) pero
  queda visualmente oculto (patrón 1 px + `clip-path`) y su cara visible es
  `.filter-switch`, una palanca de CSS; el foco de Teclado se dibuja sobre
  la palanca (`:focus-visible + .filter-switch`) para no perder accesibilidad.
- **Precios de filtro con `type="text"` + `inputmode="decimal"`** (2026-10-21):
  `type="number"` rechazaría la coma decimal que el sitio acepta al
  publicar (RF-3); con el teclado numérico del celular alcanza.
- **Contador `.feed-count` junto al título** (2026-11-26): "N motos
  encontradas" en 15 px gris (`--color-muted`), al lado del `<h1>Motos</h1>`
  (30 px bold), siempre visible. Viven en `.feed-head`, arriba del layout,
  para no empujar las tarjetas: los bordes superiores de filtros y catálogo
  quedan alineados.
- **"Limpiar filtros" es enlace, no botón** (2026-10-21): no compite con
  "Aplicar filtros"; usa el mismo petróleo oscuro de los enlaces de acción.
- **Paginado de la vitrina: botón en PC, scroll en celular** (2026-11-24,
  breakpoint actualizado 2026-11-26): la primera tanda baja de 20 a 6 motos
  y las siguientes entran de a 6. El modo lo decide `feed.js` con
  `matchMedia('(min-width: 700px)')`: en PC pagina con el botón
  `#feed-more` ("Cargar más motos") y en celular con el centinela. El
  paginado vive en `.feed-pagination`, debajo del layout y alineado con la
  columna de motos, para no robarle altura a la grilla. El botón nace con
  `hidden` (la regla `#feed-more[hidden]` blinda contra `.button`).
- **Alineación de la primera fila sin JavaScript** (2026-11-25 →
  **superado 2026-11-26**): `js/feed-align.js` achicaba la foto para que las
  6 motos entraran en el alto del panel. El rediseño lo eliminó: la altura
  ahora la resuelve el CSS (grilla 2×`1fr` + `.bike-media` con `flex: 1`),
  que alinea los bordes sin medir nada y sin `style` inline.

## Reglas para estilos nuevos
- Nada de colores o espaciados sueltos: usar variables (agregar en `:root`
  si falta una).
- Un estilo por componente: si ya existe `.button`, `.card`, `.bike-card`
  o `.badge`, reutilizarlo con sus modificadores (`-secondary`, `-danger`,
  `-sold`, `-available`).
- Verificar siempre a 375 px y 1280 px sin scroll horizontal.
- Estados a cubrir en cada componente nuevo: normal, foco, hover (si hay
  mouse), vacío, error y vendida cuando aplique.
- Antes de agregar una sombra, un degradado o una transición de entrada,
  preguntarse si es una decisión o el default del template (guía de la
  skill `frontend-design`).
