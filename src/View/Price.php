<?php

namespace DarkPixel\Omnibus\View;

use DarkPixel\Omnibus\HasPrices;
use DarkPixel\Omnibus\Price as PriceValue;
use DarkPixel\Omnibus\PriceReduction;
use DarkPixel\Omnibus\PriorPriceRule;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Price extends Component
{
    public ?PriceValue $price;

    public ?PriceReduction $reduction;

    public function __construct(HasPrices $product, ?string $currency = null, ?PriorPriceRule $rule = null)
    {
        $this->price = $product->currentPrice($currency);
        $this->reduction = $product->priceReduction($currency, $rule);
    }

    public function shouldRender(): bool
    {
        return $this->price !== null;
    }

    public function render(): View
    {
        return view('omnibus::price'); // @phpstan-ignore argument.type
    }
}
