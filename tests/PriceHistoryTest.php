<?php

use Carbon\CarbonImmutable;
use DarkPixel\Omnibus\PriceChange;
use DarkPixel\Omnibus\Tests\Fixtures\Product;
use Illuminate\Support\Facades\DB;

test('every price change is saved once', function () {
    $product = productWithPrices([
        '2026-01-01' => ['100'],
        '2026-01-02' => ['100'],
        '2026-01-03' => ['100', '80'],
        '2026-01-04' => ['100'],
    ]);

    expect($product->priceHistory->map(fn (PriceChange $change) => [
        $change->starts_at->toDateString(), $change->amount, $change->reduced,
    ])->all())->toBe([
        ['2026-01-01', 10000, false],
        ['2026-01-03', 8000, true],
        ['2026-01-04', 10000, false],
    ]);
});

test('each currency has its own history', function () {
    $product = Product::create(['price' => '10', 'price_czk' => '250']);
    $product->update(['price_czk' => '240']);

    expect($product->priceHistory->countBy('currency')->all())->toBe(['EUR' => 1, 'CZK' => 2]);
});

test('a product without a price has no history', function () {
    $product = Product::create();

    expect($product->priceHistory)->toBeEmpty()
        ->and($product->currentPrice())->toBeNull()
        ->and($product->priceReduction())->toBeNull();
});

test('a rolled back price is not in the history', function () {
    $product = Product::create(['price' => '100']);

    DB::beginTransaction();
    $product->update(['price' => '50']);
    DB::rollBack();

    expect($product->priceHistory()->pluck('amount')->all())->toBe([10000]);
});

test('an object that was loaded before a price change does not bring the old price back', function () {
    $product = productWithPrices(['2026-01-01' => ['100']]);
    $loadedEarlier = Product::find($product->id);

    test()->travelTo('2026-03-01');
    $product->update(['sale_price' => '80']);

    test()->travelTo('2026-03-02');
    $loadedEarlier->update(['price_czk' => '5']);

    expect(PriceChange::orderBy('id')->get()->map(fn (PriceChange $change) => [
        $change->currency, $change->amount, $change->reduced,
    ])->all())->toBe([['EUR', 10000, false], ['EUR', 8000, true], ['CZK', 500, false]])
        ->and(Product::find($product->id)->priceReduction()?->percentage())->toBe(20);
});

test('a product that was deleted in the meantime gets no new history', function () {
    $product = Product::create(['price' => '100']);
    Product::whereKey($product->id)->delete();

    $product->price = '50';
    $product->recordPrices();

    expect(PriceChange::pluck('amount')->all())->toBe([10000]);
});

test('imported dates are converted to the time zone of the app', function () {
    $product = Product::create();

    $change = $product->priceHistory()->create([
        'amount' => 10000,
        'currency' => 'EUR',
        'starts_at' => CarbonImmutable::parse('2026-01-01 00:30', 'Europe/Bratislava'),
    ]);

    expect($change->fresh()->starts_at->toDateTimeString())->toBe('2025-12-31 23:30:00');
});

test('the command saves the prices of records that already exist', function () {
    Product::withoutEvents(fn () => Product::create(['price' => '100']));

    $this->artisan('omnibus:record-prices', ['models' => [Product::class]])->assertSuccessful();
    $this->artisan('omnibus:record-prices', ['models' => [Product::class]])->assertSuccessful();

    expect(PriceChange::pluck('amount')->all())->toBe([10000]);
});

test('the command refuses a class without prices', function () {
    $this->artisan('omnibus:record-prices', ['models' => [PriceChange::class]])->assertFailed();
});
