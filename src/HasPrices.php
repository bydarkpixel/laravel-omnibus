<?php

namespace DarkPixel\Omnibus;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * @phpstan-require-extends Model
 */
interface HasPrices
{
    /**
     * The prices that customers see now, one for each currency. The first one is the default.
     *
     * @return array<int, Price>
     */
    public function currentPrices(): array;

    public function currentPrice(?string $currency = null): ?Price;

    public function priceReduction(?string $currency = null, ?PriorPriceRule $rule = null): ?PriceReduction;

    public function recordPrices(): void;

    /**
     * @return MorphMany<PriceChange, covariant Model>
     */
    public function priceHistory(): MorphMany;
}
