<?php

namespace DarkPixel\Omnibus;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $amount
 * @property string $currency
 * @property bool $reduced
 * @property CarbonImmutable $starts_at
 */
class PriceChange extends Model
{
    public $timestamps = false;

    protected $table = 'omnibus_price_changes';

    protected $guarded = [];

    protected $casts = [
        'amount' => 'integer',
        'reduced' => 'boolean',
    ];

    /**
     * @return MorphTo<Model, $this>
     */
    public function priced(): MorphTo
    {
        return $this->morphTo();
    }

    public function price(): Price
    {
        return new Price($this->amount, $this->currency, $this->reduced);
    }

    /**
     * Eloquent would save a date from another time zone without converting it.
     *
     * @return Attribute<CarbonImmutable, DateTimeInterface|string>
     */
    protected function startsAt(): Attribute
    {
        return Attribute::make(
            get: fn (string $value) => CarbonImmutable::parse($value, config('app.timezone')),
            set: fn (DateTimeInterface|string $value) => CarbonImmutable::parse($value, config('app.timezone'))
                ->setTimezone(config('app.timezone'))
                ->format('Y-m-d H:i:s'),
        );
    }
}
