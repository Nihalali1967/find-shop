@props(['product'])

@php
    $cover = $product->relationLoaded('images') ? $product->images->first() : null;
    $effective = $product->offer_price_paise ?? $product->price_paise;
    $unitLabel = $product->unitLabel();
    $qty = \App\Support\Money::quantity($product->unit_count);
    $pct = $product->hasOffer() ? (int) round((1 - $effective / max(1, $product->price_paise)) * 100) : 0;
@endphp

<article class="product-card">
    <div class="thumb">
        @if ($cover)
            <img src="{{ $cover->thumbUrl() }}" alt="" loading="lazy" width="480" height="360">
        @else
            <span class="placeholder">No image yet</span>
        @endif
        @if ($pct > 0)
            <span class="badge badge-offer flag">{{ $pct }}% off</span>
        @elseif ($product->hasOffer())
            <span class="badge badge-offer flag">Offer</span>
        @endif
    </div>

    <div class="body">
        <span class="cat">{{ $product->subcategory?->name ?? $product->subcategory?->category?->name }}</span>

        <h3><a href="{{ route('client.products.show', $product) }}">{{ $product->name }}</a></h3>

        @if ($product->relationLoaded('colors') && $product->colors->isNotEmpty())
            <div class="card-meta">
                @foreach ($product->colors->take(5) as $color)
                    <span class="swatch {{ $color->is_multicolor ? 'swatch-multicolor' : '' }}"
                          style="{{ $color->is_multicolor ? '' : 'background:'.($color->hex ?: '#ddd') }}"
                          title="{{ $color->name }}" aria-label="{{ $color->name }}"></span>
                @endforeach
                @if ($product->colors->count() > 5)
                    <span>+{{ $product->colors->count() - 5 }}</span>
                @endif
            </div>
        @endif

        <div class="price-line">
            @if ($effective !== null)
                <span class="price">₹{{ \App\Support\Money::format($effective, false) }}</span>
            @else
                <span class="price">Price on request</span>
            @endif
            @if ($product->hasOffer())
                <span class="price-was">₹{{ \App\Support\Money::format($product->price_paise, false) }}</span>
            @endif
        </div>
        <span class="unit-note">for {{ $qty }} {{ \Illuminate\Support\Str::plural($unitLabel, (float) $qty === 1.0 ? 1 : 2) }}</span>

        <div class="shop-line">
            <span aria-hidden="true">⌂</span>
            <strong>{{ $product->shop?->name }}</strong>
            <span>· {{ $product->shop?->locality }}</span>
        </div>
    </div>
</article>
