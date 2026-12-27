<?php

namespace DarkPixel\Omnibus;

use Illuminate\Support\Number;

class Price
{
    /**
     * @param  int  $amount  in the smallest unit of the currency: 1999 is 19.99 EUR
     * @param  bool  $reduced  whether you announce this price as a discount
     */
    public function __construct(
        public readonly int $amount,
        public readonly string $currency,
        public readonly bool $reduced = false,
    ) {}

    public static function fromDecimal(string|int|float $amount, string $currency, bool $reduced = false): self
    {
        return new self(
            (int) round((float) $amount * 10 ** self::decimals($currency)),
            $currency,
            $reduced,
        );
    }

    public function equals(self $price): bool
    {
        return $this->amount === $price->amount
            && $this->currency === $price->currency
            && $this->reduced === $price->reduced;
    }

    public function format(): string
    {
        $decimals = self::decimals($this->currency);

        return (string) Number::currency(
            $this->amount / 10 ** $decimals,
            $this->currency,
            app()->getLocale(),
            $decimals,
        );
    }

    protected static function decimals(string $currency): int
    {
        return config("omnibus.decimals.{$currency}", 2);
    }
}
