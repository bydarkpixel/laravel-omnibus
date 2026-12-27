<?php

namespace DarkPixel\Omnibus;

class PriceReduction
{
    /**
     * @param  bool  $coversFullPeriod  false when the price history is shorter than 30 days
     */
    public function __construct(
        public readonly Price $price,
        public readonly Price $priorPrice,
        public readonly PriorPriceRule $rule,
        public readonly bool $coversFullPeriod,
    ) {}

    /**
     * Rounded down, so the announced discount is never larger than the real one.
     */
    public function percentage(): int
    {
        if ($this->price->amount >= $this->priorPrice->amount) {
            return 0;
        }

        return intdiv(($this->priorPrice->amount - $this->price->amount) * 100, $this->priorPrice->amount);
    }

    public function label(): string
    {
        return __("omnibus::prices.{$this->labelKey()}", [
            'days' => config('omnibus.days'),
            'price' => $this->priorPrice->format(),
        ]);
    }

    protected function labelKey(): string
    {
        if ($this->rule === PriorPriceRule::LastPriceBeforeFirstReduction) {
            return 'last_price';
        }

        return $this->coversFullPeriod ? 'lowest_price_in_days' : 'lowest_price';
    }
}
