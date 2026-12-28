<?php

use DarkPixel\Omnibus\Price;
use DarkPixel\Omnibus\Tests\Fixtures\Product;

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
    ['0', 0],
    ['0.00', 0],
    ['007.50', 750],
    ['5.', 500],
    [' 19.99 ', 1999],
    ['9999999999999.99', 999999999999999],
]);

test('half a cent rounds up, also where a float is a little too small', function (string|float $decimal, int $amount) {
    expect(Price::fromDecimal($decimal, 'EUR')->amount)->toBe($amount);
})->with([
    ['1.004', 100],
    ['1.0049999999999999999999', 100],
    ['1.005', 101],
    [1.005, 101],
    ['0.145', 15],
    [0.145, 15],
    ['8.325', 833],
    [8.325, 833],
    [1.1 * 1.15, 127],
    [0.1 + 0.2, 30],
    ['0.004', 0],
    ['0.005', 1],
    ['0.995', 100],
    ['99.995', 10000],
    [0.00001, 0],
]);

test('every cent up to a thousand survives as text and as a float', function () {
    $wrong = [];

    for ($amount = 0; $amount <= 100_000; $amount++) {
        $decimal = intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);

        if (Price::fromDecimal($decimal, 'EUR')->amount !== $amount
            || Price::fromDecimal((float) $decimal, 'EUR')->amount !== $amount) {
            $wrong[] = $decimal;
        }
    }

    expect($wrong)->toBe([]);
});

test('text that is not a plain price is refused', function (string|int|float $amount) {
    Price::fromDecimal($amount, 'EUR');
})->throws(InvalidArgumentException::class)->with([
    'comma' => '19,99',
    'spaces' => '1 299.00',
    'thousands' => '1,299.00',
    'two dots' => '1.299.00',
    'currency' => '€19.99',
    'text' => 'free',
    'empty' => '',
    'only a dot' => '.',
    'exponent' => '1e3',
    'line break inside' => "19\n99",
    'negative text' => '-5.00',
    'negative number' => -5,
    'negative float' => -0.01,
    'not a number' => NAN,
    'infinite' => INF,
    'too large' => '10000000000000.00',
    'too large after rounding' => '9999999999999.995',
    'too large float' => 1e15,
]);

test('an amount below zero is refused', function () {
    new Price(-1, 'EUR');
})->throws(InvalidArgumentException::class);

test('a product with a wrong price does not get a wrong history', function () {
    $product = new Product(['price' => '19,99']);

    expect(fn () => $product->currentPrices())->toThrow(InvalidArgumentException::class);
});

test('the largest price is still shown exactly', function () {
    expect((new Price(999999999999999, 'EUR'))->format())->toBe('€9,999,999,999,999.99');
});

test('a currency can have no decimals', function () {
    $price = Price::fromDecimal(1990, 'ISK');

    expect($price->amount)->toBe(1990)
        ->and($price->format())->toContain('1,990')->not->toContain('.00');
});

test('a currency can have three decimals', function () {
    config(['omnibus.decimals.KWD' => 3]);

    $price = Price::fromDecimal('1.2345', 'KWD');

    expect($price->amount)->toBe(1235)
        ->and($price->format())->toContain('1.235');
});

test('prices follow the language of the page', function () {
    $price = new Price(123450, 'EUR');

    expect($price->format())->toBe('€1,234.50');

    app()->setLocale('sk');

    expect(preg_replace('/\s/u', ' ', $price->format()))->toBe('1 234,50 €');
});
