<?php
// tests/Unit/FormatTest.php
// Formato de salida del precio para el usuario (RF-4 y RF-5): punto de miles
// y dos decimales solo cuando hace falta; la vitrina en JS repite estas reglas.

declare(strict_types=1);

describe('format_price (RF-4, RF-5)', function () {
    it('sin decimales cuando el precio es entero', function () {
        expect(format_price('2500.00'))->toBe('2.500')
            ->and(format_price('900.00'))->toBe('900')
            ->and(format_price('2000000.00'))->toBe('2.000.000');
    });

    it('con dos decimales cuando tiene fracción', function () {
        expect(format_price('2500.50'))->toBe('2.500,50')
            ->and(format_price('1234.10'))->toBe('1.234,10');
    });
});

describe('format_brand y format_model (rediseño 2026-11-26)', function () {
    it('pasa la marca a Title Case respetando las siglas conocidas', function () {
        expect(format_brand('yamaha'))->toBe('Yamaha')
            ->and(format_brand('KAWASAKI'))->toBe('Kawasaki')
            ->and(format_brand('  royal   enfield '))->toBe('Royal Enfield')
            ->and(format_brand('KTM'))->toBe('KTM')
            ->and(format_brand('BMW'))->toBe('BMW');
    });

    it('quita el prefijo de la marca del título sin tocar el resto', function () {
        expect(format_model('Yamaha FZ 2.0', 'Yamaha'))->toBe('FZ 2.0')
            ->and(format_model('KAWASAKI Ninja 300', 'kawasaki'))->toBe('Ninja 300')
            // Siglas sueltas se devuelven en mayúscula aunque vengan en minúscula.
            ->and(format_model('yamaha xtz 250', 'yamaha'))->toBe('XTZ 250')
            // Si el título no repite la marca, queda tal cual.
            ->and(format_model('FZ Mono', 'Yamaha'))->toBe('FZ Mono')
            // Un título que es sólo la marca no se vacía.
            ->and(format_model('Yamaha', 'Yamaha'))->toBe('Yamaha')
            // Siglas y sufijos pegados se respetan (no se insertan espacios).
            ->and(format_model('Kawasaki Ninja 500SE', 'Kawasaki'))->toBe('Ninja 500SE');
    });
});
