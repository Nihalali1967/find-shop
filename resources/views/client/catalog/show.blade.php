@extends('layouts.public')

@section('title', $product->name.' · '.config('marketplace.brand'))
@section('body-class', 'has-mobile-cta')

@php
    $cover = $product->images->first();
    $effective = $product->offer_price_paise ?? $product->price_paise;
    $unitLabel = $product->unitLabel();
    $qty = \App\Support\Money::quantity($product->unit_count);
    $unitText = $qty.' '.\Illuminate\Support\Str::plural($unitLabel, (float) $qty === 1.0 ? 1 : 2);
    $isOwnShop = auth()->check() && $product->shop?->owner_id === auth()->id();
    $pct = $product->hasOffer() ? (int) round((1 - $effective / max(1, $product->price_paise)) * 100) : 0;
    $category = $product->subcategory?->category;
    $priceText = $effective !== null ? '₹'.\App\Support\Money::format($effective, false) : 'Price on request';
@endphp

@push('head')
    <meta name="description" content="{{ \Illuminate\Support\Str::limit($product->title ?: $product->description, 155) }}">
    <meta property="og:title" content="{{ $product->name }}">
    @if ($cover)<meta property="og:image" content="{{ $cover->url() }}">@endif
@endpush

@section('content')
    <div class="wrap pdp-crumbs">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('client.home') }}">Home</a>
            <span aria-hidden="true">›</span>
            @if ($category)
                <a href="{{ route('client.products.index', ['category_id' => $category->id]) }}">{{ $category->name }}</a>
                <span aria-hidden="true">›</span>
            @endif
            @if ($product->subcategory)
                <a href="{{ route('client.products.index', ['category_id' => $category?->id, 'subcategory_id' => $product->subcategory->id]) }}">{{ $product->subcategory->name }}</a>
                <span aria-hidden="true">›</span>
            @endif
            <span aria-current="page">{{ \Illuminate\Support\Str::limit($product->name, 40) }}</span>
        </nav>
    </div>

    <div class="wrap detail-layout">
        <div class="pdp-gallery">
            <div class="gallery-main">
                @if ($pct > 0)
                    <span class="badge badge-offer">{{ $pct }}% off</span>
                @endif
                @if ($cover)
                    <img data-gallery-main src="{{ $cover->url() }}" alt="{{ $product->name }} — main image" width="1200" height="900">
                @else
                    <div class="empty"><div class="glyph" aria-hidden="true">▢</div><h3>No images yet</h3></div>
                @endif
            </div>

            @if ($product->images->count() > 1)
                <div class="gallery-thumbs">
                    @foreach ($product->images as $index => $image)
                        <button type="button" class="{{ $index === 0 ? 'is-on' : '' }}"
                                data-gallery-thumb="{{ $image->url() }}"
                                aria-label="Show image {{ $index + 1 }} of {{ $product->images->count() }}">
                            <img src="{{ $image->thumbUrl() }}" alt="" loading="lazy">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="pdp-info">
            <span class="pdp-cat">{{ $category?->name }} · {{ $product->subcategory?->name }}</span>
            <h1>{{ $product->name }}</h1>
            @if ($product->title)
                <p class="muted">{{ $product->title }}</p>
            @endif

            <div class="detail-price-block">
                <div class="flex center wrap-gap gap-2">
                    <span class="big">{{ $priceText }}</span>
                    @if ($product->hasOffer())
                        <span class="price-was">₹{{ \App\Support\Money::format($product->price_paise, false) }}</span>
                        @if ($pct > 0)<span class="badge badge-off">Save {{ $pct }}%</span>@endif
                    @endif
                </div>
                <div class="unit-note mt-1">Price for {{ $unitText }} · confirm final rate with the shop</div>
            </div>

            @if ($product->colors->isNotEmpty())
                <div>
                    <div class="label">Available colours</div>
                    <div class="chip-row" style="gap:6px">
                        @foreach ($product->colors as $color)
                            <span class="chip" style="cursor:default">
                                <span class="swatch {{ $color->is_multicolor ? 'swatch-multicolor' : '' }}"
                                      style="{{ $color->is_multicolor ? '' : 'background:'.($color->hex ?: '#ddd') }}"
                                      aria-hidden="true"></span>
                                {{ $color->name }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="pdp-cta">
                @if ($isOwnShop)
                    <span class="alert alert-info" style="flex:1 1 100%">This is your own listing — manage it in the shop panel.</span>
                    <a href="{{ route('shop.products.edit', $product) }}" class="btn btn-primary btn-lg">Edit in shop panel</a>
                @else
                    <a href="{{ route('client.chat.start', $product) }}" class="btn btn-primary btn-lg">💬 Chat with shop</a>
                @endif
                <button type="button" class="btn btn-ghost btn-lg" data-share>Share</button>
            </div>
            @guest
                @unless ($isOwnShop)
                    <p class="hint">You'll verify your mobile number with an OTP, then come straight back here.</p>
                @endunless
            @endguest

            <ul class="trust-list">
                <li><strong>Direct from shop</strong>No middleman pricing</li>
                <li><strong>Ask anything</strong>Stock, delivery, samples</li>
                <li><strong>No payment here</strong>Pay the shop directly</li>
            </ul>

            <div class="shop-card">
                <span class="avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($product->shop->name, 0, 1)) }}</span>
                <div style="min-width:0">
                    <span class="eyebrow-soft">Sold by</span><br>
                    <strong>{{ $product->shop->name }}</strong>
                    <div class="muted" style="font-size:.85rem">📍 {{ $product->shop->locality }}, {{ $product->shop->pincode }}</div>
                </div>
                @if ($product->shop->status !== 'active')
                    <span class="badge badge-{{ $product->shop->status }}" style="margin-left:auto">{{ ucfirst($product->shop->status) }}</span>
                @endif
            </div>

            <section class="pdp-section">
                <h2>Specifications</h2>
                <table class="spec-table">
                    <tr><th scope="row">Category</th><td>{{ $category?->name }}</td></tr>
                    <tr><th scope="row">Type</th><td>{{ $product->subcategory?->name }}</td></tr>
                    <tr><th scope="row">Sold as</th><td>{{ $unitText }}</td></tr>
                    <tr><th scope="row">Colours</th><td>{{ $product->colors->pluck('name')->join(', ') ?: 'Not specified' }}</td></tr>
                    <tr><th scope="row">Listed on</th><td>{{ ($product->published_at ?? $product->created_at)->format('d M Y') }}</td></tr>
                </table>
            </section>

            @if ($product->description)
                <section class="pdp-section">
                    <h2>Description</h2>
                    <p class="mb-0" style="white-space:pre-wrap">{{ $product->description }}</p>
                </section>
            @endif
        </div>
    </div>

    @if ($suggestions->isNotEmpty())
        <div class="wrap" style="padding-bottom:40px">
            <div class="flex between center wrap-gap">
                <h2>Similar in {{ $product->subcategory->name }}</h2>
                <a href="{{ route('client.products.index', ['subcategory_id' => $product->subcategory->id, 'category_id' => $category?->id]) }}">View all ›</a>
            </div>
            <div class="product-grid mt-2">
                @foreach ($suggestions as $suggestion)
                    <x-product-card :product="$suggestion" />
                @endforeach
            </div>
        </div>
    @endif

    @unless ($isOwnShop)
        <div class="mobile-cta">
            <div>
                <div class="price">{{ $priceText }}</div>
                <div class="unit-note">for {{ $unitText }}</div>
            </div>
            <a href="{{ route('client.chat.start', $product) }}" class="btn btn-primary">💬 Chat with shop</a>
        </div>
    @endunless
@endsection
