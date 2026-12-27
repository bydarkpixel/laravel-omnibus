<?php

use DarkPixel\Omnibus\Price;

test('decimal prices become exact amounts', function (string|float|int $decimal, int $amount) {
    expect(Price::fromDecimal($decimal, 'EUR')->amount)->toBe($amount);
})->with([
    ['19.99', 1999],
    [19.99, 1999],
    [0.29, 29],
    ['1.1', 110],
    [4.35, 435],
    [20, 2000],
    ['1234567.89', 123456789],
]);

test('a currency can have no decimals', function () {
    $price = Price::fromDecimal(1990, 'ISK');

    expect($price->amount)->toBe(1990)
        ->and($price->format())->toContain('1,990')->not->toContain('.00');
});

test('prices follow the language of the page', function () {
    $price = new Price(123450, 'EUR');

    expect($price->format())->toBe('€1,234.50');

    app()->setLocale('sk');

    expect(preg_replace('/\s/u', ' ', $price->format()))->toBe('1 234,50 €');
});
