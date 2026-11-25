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

## Decisiones de diseño
- **El ámbar se probó y se rechazó** (feedback del usuario, 2026-10-19):
  no combinaba con el navy claro del sitio. La guía `frontend-design`
  coincide: el acento cálido tipo terracota es señal de diseño generado.
  Reemplazo: petróleo frío, análogo del navy.
- **Botones navy, precios petróleo**: el acento no se gasta en botones
  (ahí alcanza con la marca); se gasta en el precio, que es lo que el
  comprador busca primero. Blanco sobre navy y sobre petróleo pasan AA
  sobradísimos.
- **Superficies planas**: sin `box-shadow` y sin hover de elevación en las
  tarjetas (también señal de template genérico, según la skill). Borde
  hairline de 1px cumple el mismo rol estructural con menos ruido.
- **Errores de campo ≠ avisos de página**: abajo de cada input el error es
  texto rojo (`.error`); los mensajes por flash son banners (`.flash`,
  fondo suave + barra de color lateral).
- **Vendida se "apaga"**: además de la etiqueta roja, la foto de la
  tarjeta vendida se atenúa (`filter: grayscale` vía `:has`); sin `:has`,
  la etiqueta sola comunica el estado.
- **Header que se envuelve**: en celular la navegación pasa a segunda fila
  (regla base) y desde 640 px vuelve a una fila (mobile-first).
- **Marca con punto petróleo**: `brand::before` es el único guiño
  decorativo del sitio.
- **Foco visible global**: aro petróleo (`--focus-ring`) con
  `:focus-visible` en todo lo interactivo (accesibilidad con Teclado).
- **Movimiento solo como respuesta**: transiciones únicamente en botones
  (hover/press) y foco; nada que se mueva sin que el usuario actúe.
- **Panel de filtros tipo mercado** (spec 02, 2026-10-21, iteración 2 tras
  ver una referencia del usuario): la barra pasó a ser un panel con título
  "Filtros" y filas separadas por hairlines. Los grupos Condición, Moneda y
  Precio son `<details>` nativos (se pliegan sin JavaScript) que nacen
  **abiertos** cuando traen una opción activa, para que la selección se vea
  al recargar. "Solo disponibles" quedó como palanca (switch) hecha con CSS
  puro sobre un checkbox real: pista blanca con borde pizarra apagada y
  pista petróleo con perilla blanca encendida. Al fondo, "Aplicar filtros"
  como botón ancho completo (nuevo modificador `.button-block`) y "Limpiar
  filtros" como enlace centrado debajo. La grilla interna de 4 columnas se
  retiró: la disposición la maneja el layout de la vitrina (`pages/home.css`).
- **Layout de vitrina: filtros a la izquierda, catálogo a la derecha**
  (opción elegida por el usuario el 2026-10-21, tras probar la barra
  full-width arriba): en ≥ 768 px el panel vive en una columna izquierda de
  250 px con `position: sticky` (se queda a la vista mientras se hace
  scroll) y el listado a la derecha; en < 768 px se apila como antes. El
  `main` se ensancha a 1400 px sólo en la vitrina
  (`.site-main:has(.vitrina-layout)`), así el resto de las páginas mantiene
  sus 760 px. El catálogo crece por breakpoints como en los paneles de
  mercado de referencia: **2 tarjetas por fila desde 1024 px, 3 desde
  1280 px y 4 desde 1560 px** (recién ahí hay ancho para que cada tarjeta
  mida bien). Ver `pages/home.css`.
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
- **Contador `.feed-count` como subtítulo de página** (2026-10-21, iteración
  2): `--text-lg` en peso 400 y gris, justo bajo el título — informa "N motos
  encontradas" sin competir con el H1 ni con el precio petróleo.
- **"Limpiar filtros" es enlace, no botón** (2026-10-21): no compite con
  "Aplicar filtros"; usa el mismo petróleo oscuro de los enlaces de acción.
- **Paginado de la vitrina: botón en PC, scroll en celular** (2026-11-24):
  la primera tanda bajó de 20 a 6 motos y las siguientes entran de a 6. El
  modo lo decide `feed.js` con `matchMedia('(min-width: 768px)')`: en PC
  pagina con el botón `#feed-more` ("Cargar más motos", reutiliza `.button`
  y va centrado con margen `--space-5`, en `pages/home.css`) y en
  celular con el centinela de siempre; al cruzar el breakpoint en un resize
  alterna. El botón nace con `hidden` (la regla `#feed-more[hidden]`
  blinda contra `.button`, que fija `display`), así sin JavaScript no queda
  un control muerto en pantalla.
- **Primera fila del catálogo a la altura del pie del panel** (2026-11-25):
  en PC las dos filas de la primera tanda (6 motos) eran más altas que la
  caja de filtros y obligaban a scrollear. `js/feed-align.js` reparte el
  alto del panel entre las filas y achica la foto de cada tarjeta (recortada
  con `object-fit: cover`, sin deformarse); el nombre, la marca, el precio y
  la etiqueta se ven completos. Sólo achica (nunca agranda por encima del
  4:3 natural), todas las tarjetas quedan del mismo alto y no toca nada en
  celular ni cuando la foto quedaría demasiado baja (2 columnas). Además,
  el contador de resultados pasó a ser subtítulo arriba del layout, para no
  empujar el catálogo y mantener los bordes superiores alineados.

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
