<?php

use DarkPixel\Omnibus\Tests\Fixtures\Product;
use DarkPixel\Omnibus\Tests\TestCase;

pest()->extend(TestCase::class)->in(__DIR__);

/**
 * Change the price of a product on the given days, as a shop would.
 *
 * @param  array<string, array{0: string, 1?: string|null}>  $prices  date => [regular price, sale price]
 */
function productWithPrices(array $prices): Product
{
    $product = new Product;

    foreach ($prices as $date => $price) {
        test()->travelTo($date);

        $product->fill(['price' => $price[0], 'sale_price' => $price[1] ?? null])->save();
    }

    return $product;
}
