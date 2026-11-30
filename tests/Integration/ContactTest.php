<?php
// tests/Integration/ContactTest.php
// Ruta de contacto /moto/{id}/contactar: lógica del modelo y del mensaje.
// No se levanta el servidor web; se prueban las piezas puras que usa
// public/contactar.php (find_bike_for_contact, log_whatsapp_contact y
// whatsapp_contact_message).

declare(strict_types=1);

/**
 * Crea un vendedor con WhatsApp y una moto suya; devuelve [userId, bikeId].
 */
function contact_seed(): array
{
    $pdo = test_db();
    $userId = (int) register_user($pdo, 'Ana Torres', 'ana@x.com', 'moto2026', '3576 414414')['user_id'];
    $bikeId = create_bike($pdo, $userId, [
        'title' => 'Yamaha XTZ 250',
        'brand' => 'Yamaha',
        'condition' => 'used',
        'price' => '3600.00',
        'currency' => 'USD',
        'description' => 'Moto de prueba para el contacto.',
    ], []);

    return [$userId, $bikeId];
}

describe('find_bike_for_contact (rediseño 2026-11-26)', function () {
    it('devuelve el WhatsApp del vendedor y los datos del mensaje', function () {
        [$userId, $bikeId] = contact_seed();

        $bike = find_bike_for_contact(test_db(), $bikeId);

        expect($bike)->not->toBeNull()
            ->and($bike['seller_whatsapp'])->toBe('5493576414414')
            ->and($bike['status'])->toBe('available')
            ->and((int) $bike['user_id'])->toBe($userId);
    });

    it('devuelve null para una moto inexistente', function () {
        expect(find_bike_for_contact(test_db(), 99999))->toBeNull();
    });
});

describe('log_whatsapp_contact (rediseño 2026-11-26)', function () {
    it('registra un intento de contacto con moto y vendedor', function () {
        [$userId, $bikeId] = contact_seed();

        log_whatsapp_contact(test_db(), $bikeId, $userId);

        $count = (int) test_db()->query('SELECT COUNT(*) FROM whatsapp_contacts')->fetchColumn();
        expect($count)->toBe(1);

        $row = test_db()->query('SELECT bike_id, seller_id FROM whatsapp_contacts')->fetch();
        expect((int) $row['bike_id'])->toBe($bikeId)
            ->and((int) $row['seller_id'])->toBe($userId);
    });
});

describe('whatsapp_contact_message (rediseño 2026-11-26)', function () {
    it('arma el mensaje con marca, modelo, precio y URL del detalle', function () {
        [, $bikeId] = contact_seed();
        $bike = find_bike_for_contact(test_db(), $bikeId);

        $message = whatsapp_contact_message($bike);

        expect($message)->toContain('Hola! Vi tu Yamaha XTZ 250')
            ->toContain('USD 3.600')
            ->toContain('¿Sigue disponible?')
            ->and(str_ends_with($message, '/bike.php?id=' . $bikeId))->toBeTrue();
    });
});
