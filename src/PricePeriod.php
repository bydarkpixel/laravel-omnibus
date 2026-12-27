<?php

namespace DarkPixel\Omnibus;

use Carbon\CarbonImmutable;

class PricePeriod
{
    public function __construct(
        public readonly Price $price,
        public readonly CarbonImmutable $startsAt,
    ) {}
}
