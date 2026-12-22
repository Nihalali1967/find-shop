@extends('layouts.public')

@section('title', 'Browse building materials · '.config('marketplace.brand'))

@php
    $selectedColors = array_map('intval', (array) ($filters['colors'] ?? []));
    $subcategoryMap = [];
    $categoryNames = [];
    $subcategoryNames = [];
    foreach ($categories as $category) {
        $subcategoryMap[$category->id] = $category->subcategories->pluck('id')->all();
        $categoryNames[$category->id] = $category->name;
        foreach ($category->subcategories as $sub) {
            $subcategoryNames[$sub->id] = $sub->name;
        }
    }
    $colorNames = $colors->pluck('name', 'id')->all();
    $sortLabels = [
        'relevance' => 'Relevance',
        'newest' => 'Newest first',
        'oldest' => 'Oldest first',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
        'name_asc' => 'Name: A–Z',
    ];
    $correction = $parsed['correction'] ?? null;

    $query = request()->except('page');
    $without = function (string $key, $value = null) use ($query) {
        $q = $query;
        if ($value === null) {
            unset($q[$key]);
            if ($key === 'category_id') unset($q['subcategory_id']);
        } else {
            $q[$key] = array_values(array_diff((array) ($q[$key] ?? []), [(string) $value, (int) $value]));
        }
        return route('client.products.index', array_filter($q, fn ($v) => $v !== null && $v !== '' && $v !== []));
    };
    $with = fn (array $extra) => route('client.products.index', array_filter(array_merge($query, $extra), fn ($v) => $v !== null && $v !== '' && $v !== []));

    $applied = [];
    if (! empty($filters['q'])) $applied[] = ['Search: “'.$filters['q'].'”', $without('q')];
    if (! empty($filters['category_id']) && isset($categoryNames[(int) $filters['category_id']])) $applied[] = [$categoryNames[(int) $filters['category_id']], $without('category_id')];
    if (! empty($filters['subcategory_id']) && isset($subcategoryNames[(int) $filters['subcategory_id']])) $applied[] = [$subcategoryNames[(int) $filters['subcategory_id']], $without('subcategory_id')];
    foreach ($selectedColors as $cid) {
        if (isset($colorNames[$cid])) $applied[] = [$colorNames[$cid], $without('colors', $cid)];
    }
    if (request()->filled('min_price')) $applied[] = ['Min ₹'.request('min_price'), $without('min_price')];
    if (request()->filled('max_price')) $applied[] = ['Max ₹'.request('max_price'), $without('max_price')];

    $isLanding = empty($applied) && ! request()->filled('sort') && $products->currentPage() === 1;
    $activeCategory = (int) ($filters['category_id'] ?? 0);
    $pricePresets = [['Under ₹500', null, 500], ['₹500 – ₹2,000', 500, 2000], ['₹2,000 – ₹5,000', 2000, 5000], ['Over ₹5,000', 5000, null]];
@endphp

@section('content')
    @if ($isLanding)
        <section class="hero">
            <div class="wrap hero-inner">
                <span class="eyebrow">Materials marketplace</span>
                <h1>Find the material, then talk to the shop directly.</h1>
                <p>Flooring, stone, sanitary ware, lighting and finishes from local shops. Every price shows the quantity it covers.</p>

                <form method="GET" action="{{ route('client.products.index') }}" role="search">
                    <div class="search-bar">
                        <label class="sr-only" for="q">Search materials</label>
                        <input id="q" type="search" name="q" placeholder="Try “floor marble white”…" autocomplete="off">
                        <button type="submit" class="btn btn-accent btn-lg">Search</button>
                    </div>
                </form>
                <div class="hero-points">
                    <span>Verified local shops</span>
                    <span>Chat with the seller</span>
                    <span>No cart, no middleman</span>
                </div>
            </div>
        </section>
    @endif

    <nav class="cat-strip" aria-label="Categories">
        <div class="wrap">
            <a href="{{ $with(['category_id' => null, 'subcategory_id' => null]) }}" class="{{ $activeCategory ? '' : 'is-on' }}">All</a>
            @foreach ($categories as $category)
                <a href="{{ $with(['category_id' => $category->id, 'subcategory_id' => null]) }}"
                   class="{{ $activeCategory === $category->id ? 'is-on' : '' }}"
                   @if ($activeCategory === $category->id) aria-current="true" @endif>{{ $category->name }}</a>
            @endforeach
        </div>
    </nav>

    <div class="wrap catalog-layout">
        <div class="filters-backdrop" data-filters-backdrop data-filters-close hidden></div>
        <aside class="filters" aria-label="Filters" data-filters>
            <form method="GET" action="{{ route('client.products.index') }}" data-filter-form>
                <input type="hidden" name="q" value="{{ $filters['q'] ?? '' }}">
                <input type="hidden" name="sort" value="{{ $filters['sort'] ?? '' }}">

                <div class="filters-head">
                    <h2>Filters</h2>
                    <span class="flex gap-1 center">
                        @if ($applied)
                            <a href="{{ route('client.products.index', array_filter(['q' => $filters['q'] ?? null])) }}">Clear all</a>
                        @endif
                        <button type="button" class="btn btn-sm btn-ghost filter-toggle" data-filters-close aria-label="Close filters">✕</button>
                    </span>
                </div>

                <details class="filter-group" open>
                    <summary>Category</summary>
                    <div class="fg-body">
                        <label class="sr-only" for="category_id">Category</label>
                        <select id="category_id" name="category_id" data-autosubmit data-category-select>
                            <option value="">All categories</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected($activeCategory === $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        <label class="sr-only" for="subcategory_id">Subcategory</label>
                        <select id="subcategory_id" name="subcategory_id" class="mt-1" data-autosubmit data-subcategory-select
                                data-map="{{ json_encode($subcategoryMap) }}">
                            <option value="">All subcategories</option>
                            @foreach ($categories as $category)
                                @foreach ($category->subcategories as $subcategory)
                                    <option value="{{ $subcategory->id }}" @selected((int) ($filters['subcategory_id'] ?? 0) === $subcategory->id)>{{ $subcategory->name }}</option>
                                @endforeach
                            @endforeach
                        </select>
                    </div>
                </details>

                <details class="filter-group" open>
                    <summary>
                        <span>Colour @if ($selectedColors)<span class="fg-count">{{ count($selectedColors) }}</span>@endif</span>
                    </summary>
                    <div class="fg-body">
                        <div class="chip-row">
                            @foreach ($colors as $color)
                                <label class="chip {{ in_array($color->id, $selectedColors, true) ? 'is-on' : '' }}">
                                    <input type="checkbox" name="colors[]" value="{{ $color->id }}" data-autosubmit
                                           @checked(in_array($color->id, $selectedColors, true))>
                                    <span class="swatch {{ $color->is_multicolor ? 'swatch-multicolor' : '' }}"
                                          style="{{ $color->is_multicolor ? '' : 'background:'.($color->hex ?: '#ddd') }}"
                                          aria-hidden="true"></span>
                                    <span>{{ $color->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </details>

                <details class="filter-group" open>
                    <summary>Price (₹)</summary>
                    <div class="fg-body">
                        <div class="form-grid" style="gap:0 10px">
                            <div class="field mb-0">
                                <label class="sr-only" for="min_price">Minimum price</label>
                                <input id="min_price" type="number" name="min_price" min="0" step="1" value="{{ request('min_price') }}" placeholder="Min">
                            </div>
                            <div class="field mb-0">
                                <label class="sr-only" for="max_price">Maximum price</label>
                                <input id="max_price" type="number" name="max_price" min="0" step="1" value="{{ request('max_price') }}" placeholder="Max">
                            </div>
                        </div>
                        <div class="price-presets">
                            @foreach ($pricePresets as [$label, $min, $max])
                                <a href="{{ $with(['min_price' => $min, 'max_price' => $max]) }}">{{ $label }}</a>
                            @endforeach
                        </div>
                        <p class="hint">Compares the offer price when one is set.</p>
                    </div>
                </details>

                <div class="filters-foot">
                    <button type="submit" class="btn btn-primary btn-sm">Apply</button>
                    <a href="{{ route('client.products.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                </div>
            </form>
        </aside>

        <section aria-label="Products">
            <div class="catalog-toolbar">
                <button type="button" class="btn btn-sm btn-ghost filter-toggle" data-filters-open>
                    ☰ Filters @if ($applied)<span class="fg-count">{{ count($applied) }}</span>@endif
                </button>
                <span class="count">
                    <strong>{{ number_format($products->total()) }}</strong> {{ \Illuminate\Support\Str::plural('result', $products->total()) }}
                    @if ($products->total() > 0)
                        · showing {{ $products->firstItem() }}–{{ $products->lastItem() }}
                    @endif
                </span>
                <form method="GET" action="{{ route('client.products.index') }}" class="sort-form">
                    @foreach (request()->except(['sort', 'page']) as $key => $value)
                        @foreach ((array) $value as $v)
                            <input type="hidden" name="{{ is_array($value) ? $key.'[]' : $key }}" value="{{ $v }}">
                        @endforeach
                    @endforeach
                    <label for="sort">Sort by</label>
                    <select id="sort" name="sort" onchange="this.form.submit()">
                        @foreach ($sortLabels as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['sort'] ?? 'relevance') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <noscript><button type="submit" class="btn btn-sm">Sort</button></noscript>
                </form>
            </div>

            @if ($applied)
                <div class="applied" aria-label="Applied filters">
                    @foreach ($applied as [$label, $url])
                        <a class="tag" href="{{ $url }}" aria-label="Remove filter {{ $label }}">{{ $label }} <span class="x" aria-hidden="true">✕</span></a>
                    @endforeach
                    <a class="clear" href="{{ route('client.products.index') }}">Clear all</a>
                </div>
            @endif

            @if ($correction)
                <div class="alert alert-info result-note">
                    <div>
                        Showing results for <strong>{{ $correction['to'] }}</strong> instead of “{{ $correction['from'] }}”.
                        <a href="{{ route('client.products.index', array_filter(['q' => $parsed['original_query']])) }}">Search the original word instead</a>.
                    </div>
                </div>
            @endif

            @if ($products->isEmpty())
                <div class="card">
                    <x-empty-state title="No materials matched" glyph="⌕"
                        message="Try a different word, widen the price range, or remove a filter above.">
                        <a href="{{ route('client.products.index') }}" class="btn btn-primary btn-sm mt-2">Clear all filters</a>
                    </x-empty-state>
                </div>
            @else
                <div class="product-grid">
                    @foreach ($products as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>

                {{ $products->links('components.pagination') }}
            @endif
        </section>
    </div>
@endsection
