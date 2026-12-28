<?php

namespace DarkPixel\Omnibus;

use Illuminate\Support\Number;
use InvalidArgumentException;

class Price
{
    /** Up to 15 digits every amount is exact, also when it is formatted. */
    protected const MaxDigits = 15;

    /**
     * @param  int  $amount  in the smallest unit of the currency: 1999 is 19.99 EUR
     * @param  bool  $reduced  whether you announce this price as a discount
     */
    public function __construct(
        public readonly int $amount,
        public readonly string $currency,
        public readonly bool $reduced = false,
    ) {
        if ($amount < 0 || strlen((string) $amount) > self::MaxDigits) {
            throw new InvalidArgumentException("A price cannot be negative or longer than 15 digits: {$amount}.");
        }
    }

    /**
     * The amount is read digit by digit, without float arithmetic. Half a unit rounds up.
     *
     * @param  string|int|float  $amount  with a dot and without spaces or a currency sign: "1299.90"
     */
    public static function fromDecimal(string|int|float $amount, string $currency, bool $reduced = false): self
    {
        $decimal = is_float($amount) ? self::floatToDecimal($amount) : trim((string) $amount);

        if (preg_match('/^(\d+)(?:\.(\d*))?$/D', $decimal, $parts) !== 1) {
            throw new InvalidArgumentException("This is not a price: \"{$decimal}\". Write it like 1299.90.");
        }

        $decimals = self::decimals($currency);
        $fraction = str_pad($parts[2] ?? '', $decimals + 1, '0');
        $digits = ltrim($parts[1].substr($fraction, 0, $decimals), '0');

        if (strlen($digits) > self::MaxDigits) {
            throw new InvalidArgumentException("This price is too large: {$decimal}.");
        }

        $roundsUp = $fraction[$decimals] >= '5';

        return new self((int) $digits + ($roundsUp ? 1 : 0), $currency, $reduced);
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

    /**
     * A float keeps 15 digits. The digits after them are noise: 1.005 is stored as 1.00499999999999989….
     */
    protected static function floatToDecimal(float $amount): string
    {
        if (! is_finite($amount) || abs($amount) >= 10 ** self::MaxDigits) {
            throw new InvalidArgumentException('This number is not a price, or it is too large.');
        }

        $integerDigits = strlen((string) (int) abs($amount));

        return sprintf('%.'.(self::MaxDigits - $integerDigits).'F', $amount);
    }

    protected static function decimals(string $currency): int
    {
        return config("omnibus.decimals.{$currency}", 2);
    }
}
