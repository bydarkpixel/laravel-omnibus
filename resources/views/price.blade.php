<div {{ $attributes->class('omnibus-price') }}>
    <span class="omnibus-price-current">{{ $price->format() }}</span>
    @if($reduction?->percentage())
        <span class="omnibus-price-discount">−{{ Number::percentage($reduction->percentage(), locale: app()->getLocale()) }}</span>
    @endif
    @if($reduction)
        <div class="omnibus-price-prior">{{ $reduction->label() }}</div>
    @endif
</div>
