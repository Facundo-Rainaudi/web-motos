# Despliegue (Apache y Nginx)

El sitio usa URLs limpias para el contacto: el botón de WhatsApp apunta a
`/moto/{id}/contactar`, que en el servidor se reescribe a `contactar.php`
(que responde con el redirect a WhatsApp). En desarrollo lo resuelve
`router.php` (`php -S localhost:8000 -t public router.php`).

## Apache

Usa `public/.htaccess` (ya incluido):

```apache
RewriteEngine On
RewriteRule ^moto/([0-9]+)/contactar/?$ contactar.php?id=$1 [L,QSA]
```

Requiere `mod_rewrite` y `AllowOverride All` (o al menos `FileInfo`) sobre
`public/`.

## Nginx

```nginx
server {
    listen 80;
    server_name ejemplo.com;

    root /ruta/al/proyecto/public;
    index index.php;

    # /moto/{id}/contactar → contactar.php?id={id}
    location ~ ^/moto/([0-9]+)/contactar/?$ {
        rewrite ^ /contactar.php?id=$1 last;
    }

    # PHP
    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;   # ajustar versión/socket
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }

    # El resto (assets, css, js, uploads) lo sirve nginx directo.
    location / {
        try_files $uri $uri/ =404;
    }
}
```

## Configuración de dominio

`src/config.php` define `app_url` (sin barra final) con el dominio público.
El mensaje de WhatsApp arma la URL absoluta del detalle a partir de ese valor,
nunca del header `Host` de la petición.
