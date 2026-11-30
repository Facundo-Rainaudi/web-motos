<?php
// bin/migrate.php — migraciones de la base de datos (CLI, desarrollo).
//
// Uso:  php bin/migrate.php
//
// Hace dos cosas, ambas idempotentes (se puede correr de nuevo sin romper):
// 1) Aplica los archivos de sql/migrations/ que todavía no se hayan corrido
//    (los registra en la tabla schema_migrations).
// 2) Normaliza users.phone al formato WhatsApp "549…" (rediseño 2026-11-26):
//    antes de tocar nada guarda el valor original en users_phone_backup, así
//    la migración es reversible. Sólo convierte los números que se resuelven
//    SIN ambigüedad; los dudosos quedan vacíos ("sin contacto cargado") y el
//    vendedor los confirma desde su perfil.
//
// Revertir el paso 2 (si hiciera falta):
//   UPDATE users u JOIN users_phone_backup b ON b.id = u.id
//   SET u.phone = b.phone_original;

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

$pdo = db_connect(); // base de desarrollo (src/config.php)

// --- 1. Migraciones de esquema -------------------------------------------------
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS schema_migrations (
        migration  VARCHAR(255) NOT NULL,
        applied_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (migration)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
);

$migrationDir = __DIR__ . '/../sql/migrations';
$files = is_dir($migrationDir) ? glob($migrationDir . '/*.sql') : [];

foreach ($files as $file) {
    $name = basename($file);

    $stmt = $pdo->prepare('SELECT 1 FROM schema_migrations WHERE migration = :m');
    $stmt->execute(['m' => $name]);

    if ($stmt->fetchColumn() !== false) {
        continue; // ya aplicada
    }

    db_execute_schema($pdo, $file);

    $insert = $pdo->prepare('INSERT INTO schema_migrations (migration) VALUES (:m)');
    $insert->execute(['m' => $name]);

    echo "migración aplicada: {$name}\n";
}

// --- 2. Normalización de users.phone a WhatsApp ---------------------------------
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS users_phone_backup (
        id             INT UNSIGNED NOT NULL,
        phone_original VARCHAR(20)  NOT NULL,
        migrated_to    VARCHAR(20)  NULL,
        migrated_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
);

// Respaldo del valor original de cada usuario (sólo de los que faltan).
$pdo->exec(
    'INSERT IGNORE INTO users_phone_backup (id, phone_original)
     SELECT id, phone FROM users'
);

$users = $pdo->query('SELECT id, phone FROM users')->fetchAll();

foreach ($users as $user) {
    $id = (int) $user['id'];
    $phone = (string) $user['phone'];

    // normalize_whatsapp devuelve "549…" o null si es ambiguo/no encaja.
    $normalized = normalize_whatsapp($phone);
    $newPhone = $normalized ?? ''; // ambiguo → "sin contacto cargado"

    // Idempotente: si ya está en formato válido no se toca nada.
    if ($phone === $newPhone) {
        continue;
    }

    $update = $pdo->prepare('UPDATE users SET phone = :phone WHERE id = :id');
    $update->execute(['phone' => $newPhone, 'id' => $id]);

    $mark = $pdo->prepare('UPDATE users_phone_backup SET migrated_to = :m WHERE id = :id');
    $mark->execute(['m' => $newPhone, 'id' => $id]);

    echo "usuario {$id}: {$phone} → " . ($newPhone === '' ? '(sin contacto)' : $newPhone) . "\n";
}

echo "listo.\n";
