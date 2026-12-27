<?php

namespace DarkPixel\Omnibus;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Arr;

/**
 * @property-read Collection<int, PriceChange> $priceHistory
 *
 * @phpstan-require-extends Model
 *
 * @phpstan-require-implements HasPrices
 */
trait KeepsPriceHistory
{
    public static function bootKeepsPriceHistory(): void
    {
        static::saved(function (self $model) {
            $model->recordPrices();
        });
    }

    /**
     * @return MorphMany<PriceChange, $this>
     */
    public function priceHistory(): MorphMany
    {
        return $this->morphMany(PriceChange::class, 'priced')
            ->orderBy('starts_at')
            ->orderBy('id');
    }

    public function currentPrice(?string $currency = null): ?Price
    {
        return Arr::first(
            $this->currentPrices(),
            fn (Price $price) => $currency === null || $price->currency === $currency,
        );
    }

    public function priceReduction(?string $currency = null, ?PriorPriceRule $rule = null): ?PriceReduction
    {
        $price = $this->currentPrice($currency);

        if (! $price) {
            return null;
        }

        $timeline = new PriceTimeline($this->priceHistory, $price);

        return $timeline->reduction($rule ?? config('omnibus.rule'));
    }

    public function recordPrices(): void
    {
        foreach ($this->currentPrices() as $price) {
            $this->recordPrice($price);
        }

        $this->unsetRelation('priceHistory');
    }

    protected function recordPrice(Price $price): void
    {
        $latest = $this->priceHistory()
            ->where('currency', $price->currency)
            ->reorder()
            ->latest('starts_at')
            ->latest('id')
            ->first();

        if ($latest?->price()->equals($price)) {
            return;
        }

        $this->priceHistory()->create([
            'amount' => $price->amount,
            'currency' => $price->currency,
            'reduced' => $price->reduced,
            'starts_at' => now(),
        ]);
    }
}
