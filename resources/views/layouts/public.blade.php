<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0b0b0c">
    <title>@yield('title', config('marketplace.brand'))</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/logo.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/marketplace.css').'?v='.@filemtime(public_path('assets/marketplace.css')) }}">
    @stack('head')
</head>
<body class="@yield('body-class')">
<a class="skip-link" href="#main">Skip to content</a>

<header class="public-nav">
    <div class="wrap">
        <a class="brand" href="{{ route('client.home') }}" aria-label="{{ config('marketplace.brand') }} home">
            <img class="mark" src="{{ asset('assets/logo.png') }}" alt="" aria-hidden="true">
            <span class="brand-text">
                <span>{{ config('marketplace.brand') }}</span>
                <span class="brand-sub">Materials near you</span>
            </span>
        </a>

        <form class="header-search" method="GET" action="{{ route('client.products.index') }}" role="search">
            <label class="sr-only" for="header-q">Search materials</label>
            <input id="header-q" type="search" name="q" value="{{ request('q') }}"
                   placeholder="Search tiles, marble, taps, lights…" autocomplete="off">
            <button type="submit">Search</button>
        </form>

        <nav aria-label="Primary">
            <a href="{{ route('client.home') }}" class="{{ request()->routeIs('client.home', 'client.products.*') ? 'is-active' : '' }}">Browse</a>
            @auth
                <a href="{{ route('client.chat.index') }}" class="{{ request()->routeIs('client.chat.*') ? 'is-active' : '' }}">My chats</a>
                <a href="{{ route('client.notifications.index') }}" class="{{ request()->routeIs('client.notifications.*') ? 'is-active' : '' }}">Notifications</a>
                <form method="POST" action="{{ route('client.logout') }}" class="nowrap">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-ghost" style="--btn-fg:#fff;--btn-bd:rgba(255,255,255,.35);--btn-bg:transparent">Log out</button>
                </form>
            @else
                <a href="{{ route('client.login') }}" class="btn btn-sm btn-accent">Sign in</a>
            @endauth
        </nav>
    </div>
</header>

@if (session('status'))
    <div class="wrap mt-2">
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    </div>
@endif

@if ($errors->any() && ! request()->routeIs('*.otp.*'))
    <div class="wrap mt-2">
        <div class="alert alert-danger" role="alert">
            <div>
                <strong>Please check the following:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endif

<main id="main">
    @yield('content')
</main>

<footer class="site-footer">
    <div class="wrap">
        <div>
            <a class="brand" href="{{ route('client.home') }}">
                <img class="mark" src="{{ asset('assets/logo.png') }}" alt="" aria-hidden="true">
                <span>{{ config('marketplace.brand') }}</span>
            </a>
            <p>Find building materials from local shops and talk to the seller directly. No cart, no middleman.</p>
        </div>
        <div>
            <h4>For customers</h4>
            <a href="{{ route('client.products.index') }}">Browse materials</a>
            @auth
                <a href="{{ route('client.chat.index') }}">My chats</a>
            @else
                <a href="{{ route('client.login') }}">Sign in</a>
            @endauth
            <a href="{{ route('legal.privacy') }}">Privacy policy</a>
            <a href="{{ route('account.delete') }}">Delete account</a>
        </div>
        <div>
            <h4>For business</h4>
            <a href="{{ route('shop.dashboard') }}">Shop owner panel</a>
            <a href="{{ route('admin.dashboard') }}">Admin console</a>
        </div>
    </div>
    <div class="legal">© {{ date('Y') }} {{ config('marketplace.brand') }} — product discovery and direct shop enquiry.</div>
</footer>

@include('partials.flash-data')
<script src="{{ asset('assets/marketplace.js').'?v='.@filemtime(public_path('assets/marketplace.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
