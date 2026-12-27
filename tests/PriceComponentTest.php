<?php

use DarkPixel\Omnibus\PriorPriceRule;
use DarkPixel\Omnibus\Tests\Fixtures\Product;
use Illuminate\Support\Facades\Blade;

function priceBlock(Product $product, string $attributes = ''): string
{
    $html = Blade::render("<x-omnibus-price :product=\"\$product\" {$attributes} />", ['product' => $product]);

    return trim(preg_replace('/\s+/u', ' ', strip_tags($html)));
}

test('the block speaks five languages', function (string $locale, string $text) {
    app()->setLocale($locale);

    $product = productWithPrices([
        '2026-01-01' => ['100'],
        '2026-03-01' => ['100', '80'],
    ]);

    expect(priceBlock($product))->toBe($text);
})->with([
    ['en', '€80.00 −20% Lowest price in the 30 days before the discount: €100.00'],
    ['sk', '80,00 € −20 % Najnižšia cena za 30 dní pred zľavou: 100,00 €'],
    ['cs', '80,00 € −20 % Nejnižší cena za 30 dní před slevou: 100,00 €'],
    ['pl', '80,00 € −20% Najniższa cena z 30 dni przed obniżką: 100,00 €'],
    ['de', '80,00 € −20 % Niedrigster Preis der letzten 30 Tage vor der Preisermäßigung: 100,00 €'],
]);

test('every language has the same texts', function (string $locale) {
    $english = require __DIR__.'/../lang/en/prices.php';
    $translated = require __DIR__."/../lang/{$locale}/prices.php";

    expect(array_keys($translated))->toBe(array_keys($english));
})->with(['sk', 'cs', 'pl', 'de']);

test('without a discount only the price is shown', function () {
    expect(priceBlock(productWithPrices(['2026-01-01' => ['100']])))->toBe('€100.00');
});

test('a discount that is not real gets no percentage', function () {
    $product = productWithPrices([
        '2026-01-01' => ['80'],
        '2026-03-01' => ['120'],
        '2026-03-02' => ['120', '90'],
    ]);

    expect(priceBlock($product))
        ->toBe('€90.00 Lowest price in the 30 days before the discount: €80.00');
});

test('currency and rule can be chosen', function () {
    $product = productWithPrices([
        '2026-01-01' => ['100'],
        '2026-03-01' => ['100', '80'],
        '2026-03-02' => ['100', '60'],
    ]);
    $product->update(['price_czk' => '250']);

    expect(priceBlock($product, 'currency="CZK"'))->toBe('CZK 250.00')
        ->and(priceBlock($product, ':rule="'.PriorPriceRule::class.'::LastPriceBeforeFirstReduction"'))
        ->toBe('€60.00 −40% Price before the first discount: €100.00');
});

test('a product without a price renders nothing', function () {
    expect(priceBlock(Product::create()))->toBe('');
});

test('the block accepts your own classes', function () {
    $html = Blade::render('<x-omnibus-price :product="$product" class="text-lg" />', [
        'product' => Product::create(['price' => '100']),
    ]);

    expect($html)->toContain('class="omnibus-price text-lg"');
});
