<?php

use Carbon\CarbonImmutable;
use DarkPixel\Omnibus\Price;
use DarkPixel\Omnibus\PriceChange;
use DarkPixel\Omnibus\PriceTimeline;
use DarkPixel\Omnibus\PriorPriceRule;

/**
 * The lowest price in force between two moments, found in the simplest possible way.
 *
 * @param  list<array{int, int, bool}>  $rows  [timestamp, amount, reduced], from the oldest
 */
function lowestAmountBetween(array $rows, int $from, int $until): ?int
{
    $amounts = [];

    foreach ($rows as $index => [$startsAt, $amount]) {
        $endsAt = $rows[$index + 1][0] ?? PHP_INT_MAX;

        if ($startsAt < $until && $endsAt > $from) {
            $amounts[] = $amount;
        }
    }

    return $amounts === [] ? null : min($amounts);
}

test('the prior price is right for a thousand random histories', function () {
    mt_srand(2026);
    $timezone = new DateTimeZone('Europe/Bratislava');
    $different = [];
    $discounts = 0;

    for ($run = 0; $run < 1000; $run++) {
        $now = CarbonImmutable::parse('2026-01-01 12:00', 'UTC')->addMinutes(mt_rand(0, 365 * 1440));
        $this->travelTo($now);

        $times = [$now->setTimezone($timezone)->startOfDay()->subDays(mt_rand(0, 40))->addSeconds(mt_rand(-1, 1))->getTimestamp()];

        for ($count = mt_rand(1, 9); $count > 0; $count--) {
            $times[] = $now->getTimestamp() - mt_rand(1, 70 * 86400);
        }

        $times = array_values(array_unique($times));
        sort($times);

        $rows = array_map(fn (int $time) => [$time, mt_rand(1, 8) * 1000, (bool) mt_rand(0, 1)], $times);
        [, $amount, $reduced] = end($rows);

        // The current price started with the first row that repeats it without a break.
        $start = count($rows) - 1;

        while ($start > 0 && array_slice($rows[$start - 1], 1) === [$amount, $reduced]) {
            $start--;
        }

        $windowStart = (new DateTimeImmutable("@{$rows[$start][0]}"))
            ->setTimezone($timezone)
            ->setTime(0, 0)
            ->modify('-30 days')
            ->getTimestamp();

        $expected = $reduced ? lowestAmountBetween($rows, $windowStart, $rows[$start][0]) : null;

        $history = collect($rows)->map(fn (array $row) => new PriceChange([
            'amount' => $row[1],
            'currency' => 'EUR',
            'reduced' => $row[2],
            'starts_at' => CarbonImmutable::createFromTimestamp($row[0]),
        ]));

        $reduction = (new PriceTimeline($history, new Price($amount, 'EUR', $reduced)))
            ->reduction(PriorPriceRule::EveryReduction);

        $discounts += $expected === null ? 0 : 1;

        if ($reduction?->priorPrice->amount !== $expected) {
            $different[] = $rows;
        }
    }

    expect($different)->toBe([])->and($discounts)->toBeGreaterThan(300);
});
