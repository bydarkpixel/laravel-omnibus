<?php

namespace DarkPixel\Omnibus;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class PriceTimeline
{
    /** @var list<PricePeriod> from the oldest to the current one, without repeats */
    protected array $periods = [];

    /**
     * @param  Collection<int, PriceChange>  $history
     */
    public function __construct(Collection $history, Price $currentPrice)
    {
        $history
            ->where('currency', $currentPrice->currency)
            // Several changes in the same second: customers have only seen the last one.
            ->keyBy(fn (PriceChange $change) => $change->starts_at->getTimestamp())
            ->each(fn (PriceChange $change) => $this->add($change->price(), $change->starts_at));

        // A planned sale may have started before its price was recorded.
        $this->add($currentPrice, CarbonImmutable::now());
    }

    protected function add(Price $price, CarbonImmutable $startsAt): void
    {
        $latest = end($this->periods);

        if ($latest && $latest->price->equals($price)) {
            return;
        }

        $this->periods[] = new PricePeriod($price, $startsAt);
    }

    public function reduction(PriorPriceRule $rule): ?PriceReduction
    {
        $latest = count($this->periods) - 1;

        if ($latest < 1 || ! $this->periods[$latest]->price->reduced) {
            return null;
        }

        $index = $rule === PriorPriceRule::EveryReduction
            ? $latest
            : $this->firstReductionBefore($latest);

        if ($index < 1) {
            return null;
        }

        return new PriceReduction(
            price: $this->periods[$latest]->price,
            priorPrice: $rule === PriorPriceRule::LastPriceBeforeFirstReduction
                ? $this->periods[$index - 1]->price
                : $this->lowestPriceBefore($index),
            rule: $rule,
            coversFullPeriod: $this->periods[0]->startsAt <= $this->periods[$index]->startsAt->subDays(self::days()),
        );
    }

    /**
     * Walk back through the reductions in a row. A price increase or a break ends the row.
     *
     * @param  int<0, max>  $index
     * @return int<0, max>
     */
    protected function firstReductionBefore(int $index): int
    {
        while ($index > 0) {
            $previous = $this->periods[$index - 1]->price;

            if (! $previous->reduced || $previous->amount < $this->periods[$index]->price->amount) {
                break;
            }

            $index--;
        }

        return $index;
    }

    /**
     * @param  int<1, max>  $index
     */
    protected function lowestPriceBefore(int $index): Price
    {
        $windowStart = $this->periods[$index]->startsAt
            ->setTimezone(config('omnibus.timezone'))
            ->startOfDay()
            ->subDays(self::days());

        $lowest = $this->periods[--$index]->price;

        // The price that was already valid when the window opened also counts.
        while ($index > 0 && $this->periods[$index]->startsAt > $windowStart) {
            $price = $this->periods[--$index]->price;

            if ($price->amount < $lowest->amount) {
                $lowest = $price;
            }
        }

        return $lowest;
    }

    /** The law does not allow a shorter period. */
    public static function days(): int
    {
        return max(30, config('omnibus.days'));
    }
}
