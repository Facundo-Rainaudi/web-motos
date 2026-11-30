<?php
// public/profile.php — "Mi cuenta" (rediseño 2026-11-26).
//
// El vendedor ve su nombre y correo (sólo lectura) y edita su número de
// WhatsApp, que es el que reciben los compradores al tocar "Hablar con el
// vendedor". Misma validación que el registro (validate_whatsapp). Si un
// usuario viejo quedó sin número (o con uno dudoso), acá lo confirma.

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';
session_start_secure();
require_login_or_redirect();

$db = db_connect();
$userId = (int) current_user_id();
$user = find_user_by_id($db, $userId);

if ($user === null) {
    // Sesión huérfana: se pide volver a entrar.
    header('Location: /logout.php');
    exit;
}

$errors = [];
$whatsapp = (string) $user['phone'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null)) {
        $errors['_form'] = 'El formulario expiró o no era válido. Volvé a intentarlo.';
    } else {
        $whatsapp = (string) ($_POST['whatsapp'] ?? '');
        $result = update_user_whatsapp($db, $userId, $whatsapp);

        if ($result['ok']) {
            flash_set('notice', 'Tu número de WhatsApp quedó guardado.');
            header('Location: /profile.php');
            exit;
        }

        $errors = $result['errors'];
    }
}

$pageTitle = 'Mi cuenta — Bike Center';
require __DIR__ . '/../views/header.php';
?>
<section class="card">
    <h1>Mi cuenta</h1>

    <?php if (isset($errors['_form'])): ?>
        <p class="error"><?= htmlspecialchars($errors['_form']) ?></p>
    <?php endif; ?>

    <p class="muted">Nombre: <strong><?= htmlspecialchars($user['full_name']) ?></strong></p>
    <p class="muted">Correo: <strong><?= htmlspecialchars($user['email']) ?></strong></p>

    <form method="post" action="/profile.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">

        <label for="whatsapp">WhatsApp</label>
        <input type="tel" id="whatsapp" name="whatsapp" inputmode="tel" autocomplete="tel"
               value="<?= htmlspecialchars($whatsapp) ?>" required>
        <p class="field-hint">Con este número te van a contactar los compradores. Ej: 3576 414414 (sin 0 ni 15)</p>
        <p class="field-consent">Este número se usará para que los compradores te contacten por WhatsApp</p>
        <?php if (isset($errors['whatsapp'])): ?>
            <p class="error"><?= htmlspecialchars($errors['whatsapp']) ?></p>
        <?php endif; ?>

        <button type="submit" class="button">Guardar número</button>
    </form>
</section>
<?php require __DIR__ . '/../views/footer.php';
