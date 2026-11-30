# Bike Center

Sitio web de compraventa de motos: cualquier usuario registrado puede
publicar motos nuevas o usadas, y cualquier visitante puede recorrer la
vitrina pública buscando y filtrando. PHP puro + MySQL + HTML/CSS/JS,
sin frameworks ni librerías en producción.

## Funcionalidades

- **Cuentas**: registro con validaciones (correo, clave ≥ 8 caracteres,
  WhatsApp normalizado a `549…`), login/logout con sesión segura (cookie
  httponly) y token CSRF en todos los formularios.
- **Publicar**: alta de motos (título, marca, descripción, precio con
  coma o punto, condición nueva/usada, moneda) con hasta 4 fotos.
- **Vitrina**: listado público ordenado por fecha (más reciente
  primero), carga por scroll infinito y tarjetas con foto principal,
  precio y etiqueta de disponibilidad.
- **Búsqueda y filtros**: buscar por título o marca sin distinguir
  mayúsculas ni acentos; filtrar por condición, moneda, rango de precio
  y disponibilidad; contador de resultados, "Limpiar filtros" de un
  click y selección compartible por URL. El scroll infinito respeta la
  selección activa.
- **Gestión del dueño**: editar publicación (datos y fotos), vender o
  reactivar, borrar; "Mis publicaciones" muestra sólo las propias.
- **Detalle de moto**: ficha pública con fotos y datos del vendedor.
- **Contacto por WhatsApp**: botón "Hablar con el vendedor" en el detalle
  (redirect a `wa.me` por la ruta `/moto/{id}/contactar`, sin exponer el
  número en el HTML) y "Mi cuenta" para editar el propio número.

## Cómo levantarlo

Requisitos: PHP 8.5+ con PDO MySQL y Docker.

```bash
# 1. Base de datos (crea la base bike_center en Docker, puerto 3307)
docker compose up -d

# 2. Configuración (una sola vez)
cp src/config.example.php src/config.php   # en Docker: root / root

# 3. Cargar el esquema (users, bikes, photos, whatsapp_contacts)
docker compose exec -T db mysql -uroot -proot bike_center < sql/schema.sql

# 4. (opcional) datos de prueba
docker compose exec -T db mysql -uroot -proot bike_center < sql/seed.sql

# 5. Migraciones (normaliza users.phone a WhatsApp y crea whatsapp_contacts)
php bin/migrate.php

# 6. Servidor de desarrollo
php -S localhost:8000 -t public router.php
```

Sitio en http://localhost:8000 · phpMyAdmin en http://localhost:8080
(root / root).

## Tests

```bash
composer install   # una vez, sólo para desarrollo (Pest)
composer test      # 134 tests / 336 aserciones
```

La suite recrea `bike_center_test` desde `sql/schema.sql` antes de cada
tanda y los tests corren sin servidor web. También pasa `php -l` en los
43 archivos PHP del proyecto.

## Estructura

| Ruta | Qué hay |
|---|---|
| `public/` | páginas accesibles por URL, `api/`, `css/`, `js/`, `uploads/` |
| `src/` | lógica: auth, sesión, CSRF, validaciones, filtros y `models/` (nunca accesible por URL) |
| `views/` | plantillas repetidas: header, footer, tarjetas, formularios |
| `sql/schema.sql` | esquema de la base (`users`, `bikes`, `photos`) |
| `tests/` | Pest: `Unit/` e `Integration/` |
| `specs/` | specs 01 y 02 (cerradas), cada una con `spec`, `plan` y `tasks` |
| `docs/` | constitución, changelog, decisiones, diseño y mantenimiento |

## Documentación

- `docs/constitution.md` — principios del proyecto: stack, spec→código,
  lógica separada de la vista, tests con Pest, persistencia e idioma.
- `specs/01-bike-center/spec.md` — sitio completo (RF-1 a RF-10).
- `specs/02-search-filters/spec.md` — búsqueda y filtros (RF-11 a RF-13).
- `docs/decisions.md` — decisiones de diseño, por fecha.
- `docs/changelog.md` — qué cambió y por qué, por fecha.
