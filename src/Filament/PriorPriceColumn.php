<?php

namespace DarkPixel\Omnibus\Filament;

use Closure;
use DarkPixel\Omnibus\HasPrices;
use DarkPixel\Omnibus\PriceReduction;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Number;

class PriorPriceColumn extends TextColumn
{
    protected string|Closure|null $currency = null;

    public static function getDefaultName(): ?string
    {
        return 'prior_price';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(fn () => __('omnibus::prices.column'));
        $this->placeholder('–');
        $this->state(fn (HasPrices $record) => $this->reductionOf($record)?->priorPrice->format());
        $this->description(fn (HasPrices $record) => $this->discountOf($record));
    }

    public function currency(string|Closure|null $currency): static
    {
        $this->currency = $currency;

        return $this;
    }

    /**
     * @param  Builder<Model>|Relation<Model, Model, mixed>  $query
     * @return Builder<Model>|Relation<Model, Model, mixed>
     */
    public function applyEagerLoading(Builder|Relation $query): Builder|Relation
    {
        return $query->with('priceHistory');
    }

    protected function reductionOf(HasPrices $record): ?PriceReduction
    {
        return $record->priceReduction($this->evaluate($this->currency));
    }

    protected function discountOf(HasPrices $record): ?string
    {
        $percentage = $this->reductionOf($record)?->percentage();

        if ($percentage === null) {
            return null;
        }

        return ($percentage > 0 ? '−' : '').Number::percentage($percentage, locale: app()->getLocale());
    }
}
