<?php
return [
    'host' => '127.0.0.1',
    'port' => 3307,
    'dbname' => 'bike_center',
    'user' => 'root',
    'password' => 'root', // coincide con MYSQL_ROOT_PASSWORD de docker-compose.yml
    // Dominio público del sitio, usado para armar links absolutos (ej: el
    // mensaje de WhatsApp). Sin barra final. En producción va el dominio real.
    'app_url' => 'http://localhost:8000',
];