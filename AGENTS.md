# AGENTS.md — bike-center

## Proyecto
Sitio web de compraventa de motos. Cualquier usuario registrado puede
publicar motos nuevas o usadas y ver las de otros usuarios con filtros
de búsqueda. El comprador contacta al vendedor por un botón de WhatsApp.
Stack obligatorio: PHP (back), MySQL, HTML y CSS (front), JavaScript.

## Estructura
- `public/`: páginas accesibles por URL, css/, js/, uploads/
- `src/`: config, conexión PDO, auth y models/ (no accesible por URL)
- `views/`: partes repetidas (header, footer)
- `sql/schema.sql`: script de la base de datos
- `docs/`: constitution.md
- `docker-compose.yml`: MySQL y phpMyAdmin para desarrollo

## Entorno y comandos
- PHP 8.5 local.
- Base de datos: MySQL 8.4 en Docker, accesible en 127.0.0.1:3307.
- Levantar base: `docker compose up -d` / apagar: `docker compose stop`
- phpMyAdmin: http://localhost:8080 (root / root)
- Ejecutar el sitio: `php -S localhost:8000 -t public router.php`
- Revisar sintaxis: `php -l <archivo>`
- Credenciales reales en `src/config.php` (no se sube a Git); el modelo
  es `src/config.example.php`.

## Estilo
- Sin frameworks ni Composer.
- Identificadores en inglés (código y base de datos); textos para el
  usuario en español.
- Un archivo = una responsabilidad; nada de SQL dentro de las vistas.
- Todos los nombres de archivos y carpetas en inglés (por ejemplo
  `docs/requirements.md`, `docs/decisions.md`, `01-register-login.md`).
  El contenido de los documentos y los textos para el usuario van en español.

## Seguridad (obligatorio)
- Toda consulta SQL con PDO y consultas preparadas, nunca concatenar.
- Contraseñas con `password_hash()` / `password_verify()`.
- Todo dato de usuario que se imprima en HTML va con `htmlspecialchars()`.
- Verificar en el servidor que el usuario sea dueño de la moto antes
  de editar o borrar.
- Subida de archivos: validar tipo real de imagen y tamaño, y renombrar
  el archivo con un nombre generado por el servidor.

## Estado del proyecto (2026-11-19)
- Specs 01 y 02 **cerradas**: la documentación de `specs/` y `docs/` está
  congelada y ya no se actualiza con cada cambio.
- Modo mantenimiento/entrega: los cambios menores (bugs, ajustes
  visuales, retoques) van directo al código, sin spec nueva. Un feature
  real sí vuelve a merecer una spec (borrador en `specs/NN-nombre/`).

## Reglas
- Leé `docs/constitution.md` antes de tocar código. No hay spec activa:
  las specs 01 y 02 están cerradas.
- Podés redactar specs nuevas como borrador, pero no modifiques una spec
  ya aprobada sin pedido explícito.
- No agregues dependencias ni cambies el esquema de la base sin actualizar
  antes la spec y `sql/schema.sql`.
- Trabajá una tarea por vez, chica y verificable.
- Y comenta todo el codigo que escribas, explicando como funciona y para que.
- Para cualquier cambio visual, cargá la skill frontend-design

## Al terminar cualquier tarea
- Corré `php -l` en los archivos que tocaste; `composer test` si tocó lógica.
- Registrá en `docs/changelog.md` sólo los cambios relevantes (feature,
  arreglo visible o decisión); los retoques menores no necesitan registro
  ni decisión en `docs/decisions.md`.