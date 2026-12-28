<?php

use DarkPixel\Omnibus\PriorPriceRule;
use DarkPixel\Omnibus\Tests\Fixtures\Product;

test('the first discount is compared with the regular price', function () {
    $reduction = productWithPrices([
        '2026-01-01' => ['100'],
        '2026-03-01' => ['100', '80'],
    ])->priceReduction();

    expect($reduction->priorPrice->amount)->toBe(10000)
        ->and($reduction->percentage())->toBe(20)
        ->and($reduction->coversFullPeriod)->toBeTrue();
});

test('there is no reduction without a discount', function () {
    $product = productWithPrices(['2026-01-01' => ['100'], '2026-03-01' => ['80']]);

    expect($product->priceReduction())->toBeNull();
});

test('there is no reduction when no earlier price is known', function () {
    $product = productWithPrices(['2026-01-01' => ['100', '80']]);

    expect($product->priceReduction())->toBeNull();
});

test('a raised price before the sale does not make the discount larger', function () {
    $reduction = productWithPrices([
        '2026-01-01' => ['80'],
        '2026-02-20' => ['120'],
        '2026-03-01' => ['120', '79'],
    ])->priceReduction();

    expect($reduction->priorPrice->amount)->toBe(8000)
        ->and($reduction->percentage())->toBe(1);
});

test('a discount that is not real is 0 percent', function () {
    $reduction = productWithPrices([
        '2026-01-01' => ['80'],
        '2026-02-20' => ['120'],
        '2026-03-01' => ['120', '90'],
    ])->priceReduction();

    expect($reduction->priorPrice->amount)->toBe(8000)
        ->and($reduction->percentage())->toBe(0);
});

test('an earlier sale counts until its last day leaves the 30 days', function (string $saleEnds, int $priorPrice) {
    $reduction = productWithPrices([
        '2026-01-01' => ['100'],
        '2026-01-10' => ['100', '70'],
        $saleEnds => ['100'],
        '2026-03-31 12:00' => ['100', '80'],
    ])->priceReduction();

    expect($reduction->priorPrice->amount)->toBe($priorPrice);
})->with([
    // The 30 days before 31 March start on 1 March at 00:00 in Bratislava, 28 February 23:00 UTC.
    'ended one second before' => ['2026-02-28 22:59:59', 10000],
    'ended exactly at the start' => ['2026-02-28 23:00:00', 10000],
    'ended one second after' => ['2026-02-28 23:00:01', 7000],
]);

test('days start in the time zone of the customers', function (string $timezone, int $priorPrice) {
    config(['omnibus.timezone' => $timezone]);

    $reduction = productWithPrices([
        '2026-01-01' => ['100', '70'],
        '2026-06-01 02:00' => ['100'],
        '2026-07-01 12:00' => ['100', '80'],
    ])->priceReduction();

    expect($reduction->priorPrice->amount)->toBe($priorPrice);
})->with([
    'the sale price was valid on 1 June' => ['Europe/Bratislava', 7000],
    'it was still 31 May' => ['America/New_York', 10000],
]);

test('the prior price stays the same during a long sale', function () {
    $product = productWithPrices([
        '2026-01-01' => ['100'],
        '2026-03-01' => ['100', '80'],
    ]);

    $this->travelTo('2026-06-01');

    expect($product->fresh()->priceReduction()->priorPrice->amount)->toBe(10000);
});

test('a longer period can be set', function () {
    config(['omnibus.days' => 60]);

    $reduction = productWithPrices([
        '2025-12-01' => ['100'],
        '2026-01-10' => ['100', '70'],
        '2026-01-20' => ['100'],
        '2026-03-01' => ['100', '80'],
    ])->priceReduction();

    expect($reduction->priorPrice->amount)->toBe(7000)
        ->and($reduction->label())->toContain('60 days');
});

test('a period shorter than the law allows counts as 30 days', function () {
    config(['omnibus.days' => 7]);

    $reduction = productWithPrices([
        '2026-01-01' => ['100'],
        '2026-02-10' => ['100', '70'],
        '2026-02-12' => ['100'],
        '2026-03-01' => ['100', '80'],
    ])->priceReduction();

    expect($reduction->priorPrice->amount)->toBe(7000)
        ->and($reduction->label())->toContain('30 days');
});

test('a discount on a discount depends on the rule', function (PriorPriceRule $rule, int $priorPrice, int $percentage) {
    $reduction = productWithPrices([
        '2026-01-01' => ['90'],
        '2026-02-20' => ['100'],
        '2026-03-01' => ['100', '80'],
        '2026-03-10' => ['100', '60'],
    ])->priceReduction(rule: $rule);

    expect($reduction->priorPrice->amount)->toBe($priorPrice)
        ->and($reduction->percentage())->toBe($percentage);
})->with([
    [PriorPriceRule::EveryReduction, 8000, 25],
    [PriorPriceRule::FirstReduction, 9000, 33],
    [PriorPriceRule::LastPriceBeforeFirstReduction, 10000, 40],
]);

test('a price increase or a break starts a new row of reductions', function (array $between) {
    $reduction = productWithPrices([
        '2026-01-01' => ['100'],
        '2026-03-01' => ['100', '70'],
        '2026-03-05' => $between,
        '2026-03-10' => ['100', '60'],
    ])->priceReduction(rule: PriorPriceRule::FirstReduction);

    expect($reduction->priorPrice->amount)->toBe(7000);
})->with([
    'increase' => [['100', '80']],
    'break' => [['100']],
]);

test('a price increase during a sale does not hide the lower price', function () {
    $reduction = productWithPrices([
        '2026-01-01' => ['100'],
        '2026-03-01' => ['100', '70'],
        '2026-03-05' => ['100', '80'],
    ])->priceReduction();

    expect($reduction->percentage())->toBe(0);
});

test('a history shorter than 30 days is not presented as 30 days', function (string $firstPrice, bool $covers) {
    $reduction = productWithPrices([
        $firstPrice => ['100'],
        '2026-03-31 12:00' => ['100', '80'],
    ])->priceReduction();

    expect($reduction->coversFullPeriod)->toBe($covers)
        ->and(str_contains($reduction->label(), '30 days'))->toBe($covers);
})->with([
    'exactly 30 days' => ['2026-03-01 12:00:00', true],
    'one second less' => ['2026-03-01 12:00:01', false],
]);

test('only the last of several changes in the same second counts', function () {
    $product = productWithPrices(['2026-01-01' => ['100']]);

    $this->travelTo('2026-02-20');
    $product->update(['price' => '1']);
    $product->update(['price' => '100']);

    $this->travelTo('2026-03-01');
    $product->update(['sale_price' => '80']);

    expect($product->priceReduction()->priorPrice->amount)->toBe(10000);
});

test('a planned sale works before its price is recorded', function () {
    $product = productWithPrices(['2026-01-01' => ['100']]);
    $product->update(['sale_price' => '80', 'sale_starts_at' => '2026-03-01']);

    expect($product->priceReduction())->toBeNull();

    $this->travelTo('2026-03-01 00:00:01');

    expect($product->priceReduction()->percentage())->toBe(20);
});

test('currencies are not mixed', function () {
    $product = productWithPrices(['2026-01-01' => ['100']]);
    $product->update(['price_czk' => '5']);

    $this->travelTo('2026-03-01');
    $product->update(['sale_price' => '80']);

    expect($product->priceReduction('EUR')->priorPrice->amount)->toBe(10000)
        ->and($product->priceReduction('CZK'))->toBeNull()
        ->and($product->priceReduction('PLN'))->toBeNull();
});

test('the percentage is rounded down', function () {
    $reduction = productWithPrices([
        '2026-01-01' => ['30'],
        '2026-03-01' => ['30', '20.01'],
    ])->priceReduction();

    expect($reduction->percentage())->toBe(33);

    $reduction = productWithPrices([
        '2026-01-01' => ['100'],
        '2026-03-01' => ['100', '80.01'],
    ])->priceReduction();

    expect($reduction->percentage())->toBe(19);
});

test('loaded histories need no more queries', function () {
    Product::create(['price' => '100'])->update(['sale_price' => '80']);
    Product::create(['price' => '50'])->update(['sale_price' => '40']);

    $products = Product::with('priceHistory')->get();

    $this->expectsDatabaseQueryCount(0);

    $products->each->priceReduction();
});
