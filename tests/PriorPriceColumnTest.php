<?php

use DarkPixel\Omnibus\Tests\Fixtures\Product;
use DarkPixel\Omnibus\Tests\Fixtures\ProductsTable;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

test('the column shows the prior price and the discount', function () {
    productWithPrices([
        '2026-01-01' => ['100'],
        '2026-03-01' => ['100', '80'],
    ]);

    Livewire::test(ProductsTable::class)
        ->assertSee('Prior price')
        ->assertSee('€100.00')
        ->assertSee('−20%');
});

test('the column loads all histories at once', function () {
    Product::create(['price' => '100']);
    Product::create(['price' => '200']);
    Product::create(['price' => '300']);

    DB::enableQueryLog();

    Livewire::test(ProductsTable::class);

    expect(collect(DB::getQueryLog())->filter(
        fn (array $query) => str_contains($query['query'], 'omnibus_price_changes'),
    ))->toHaveCount(1);
});
