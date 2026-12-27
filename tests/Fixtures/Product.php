<?php

namespace DarkPixel\Omnibus\Tests\Fixtures;

use DarkPixel\Omnibus\HasPrices;
use DarkPixel\Omnibus\KeepsPriceHistory;
use DarkPixel\Omnibus\Price;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string|null $price
 * @property string|null $sale_price
 * @property string|null $price_czk
 * @property Carbon|null $sale_starts_at
 */
class Product extends Model implements HasPrices
{
    use KeepsPriceHistory;

    protected $guarded = [];

    protected $casts = [
        'sale_starts_at' => 'datetime',
    ];

    public function currentPrices(): array
    {
        $onSale = $this->sale_price !== null && ! $this->sale_starts_at?->isFuture();

        $prices = [];

        if ($this->price !== null) {
            $prices[] = Price::fromDecimal($onSale ? $this->sale_price : $this->price, 'EUR', reduced: $onSale);
        }

        if ($this->price_czk !== null) {
            $prices[] = Price::fromDecimal($this->price_czk, 'CZK');
        }

        return $prices;
    }
}
