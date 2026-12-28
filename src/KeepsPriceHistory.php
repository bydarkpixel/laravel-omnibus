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
        // After the listeners of the model itself, which may still correct a price.
        static::whenBooted(function () {
            // A price that is not a number has to stop the save before anything is written.
            static::creating(fn (self $model) => $model->ensurePricesAreValid());
            static::updating(fn (self $model) => $model->ensurePricesAreValid());
        });

        static::saved(fn (self $model) => $model->recordPrices());

        // increment() and decrement() do not fire "saved".
        static::updated(fn (self $model) => $model->recordPrices());
    }

    protected function ensurePricesAreValid(): void
    {
        $this->currentPrices();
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
        if ($this->unrecordedPrices() !== []) {
            $this->getConnection()->transaction(fn () => $this->recordSavedPrices());
        }

        $this->unsetRelation('priceHistory');
    }

    /**
     * This object may be older than the row in the database: another request can have changed the
     * price since it was loaded. So the prices are read again, from a row that nobody else can change.
     */
    protected function recordSavedPrices(): void
    {
        $saved = $this->newQueryWithoutScopes()->whereKey($this->getKey())->lockForUpdate()->first();

        foreach ($saved?->unrecordedPrices() ?? [] as $price) {
            $saved->priceHistory()->create([
                'amount' => $price->amount,
                'currency' => $price->currency,
                'reduced' => $price->reduced,
                'starts_at' => now(),
            ]);
        }
    }

    /**
     * @return array<int, Price>
     */
    protected function unrecordedPrices(): array
    {
        return array_values(array_filter(
            $this->currentPrices(),
            fn (Price $price) => ! $this->latestPriceChange($price->currency)?->price()->equals($price),
        ));
    }

    protected function latestPriceChange(string $currency): ?PriceChange
    {
        return $this->priceHistory()
            ->where('currency', $currency)
            ->reorder()
            ->latest('starts_at')
            ->latest('id')
            ->first();
    }
}
