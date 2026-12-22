<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign in') · {{ config('marketplace.brand') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/logo.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/marketplace.css').'?v='.@filemtime(public_path('assets/marketplace.css')) }}">
</head>
<body>
<div class="auth-shell">
    <div class="auth-card">
        <a class="brand" href="{{ route('client.home') }}">
            <img class="mark" src="{{ asset('assets/logo.png') }}" alt="" aria-hidden="true">
            <span>{{ config('marketplace.brand') }}</span>
        </a>
        <span class="portal-tag">{{ request()->routeIs('shop.*') ? 'Shop owner' : (request()->routeIs('admin.*') ? 'Admin' : 'Customer') }}</span>

        @if (session('status'))
            <div class="alert alert-success mb-2" role="status">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger mb-2" role="alert">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger mb-2" role="alert">
                <div>
                    <ul style="margin:0;padding-left:18px">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @yield('content')

        <p class="hint mt-3">
            <a href="{{ route('client.home') }}">← Back to catalog</a>
            <span aria-hidden="true">·</span>
            <a href="{{ route('shop.login') }}">Shop panel</a>
            <span aria-hidden="true">·</span>
            <a href="{{ route('admin.login') }}">Admin</a>
            <span aria-hidden="true">·</span>
            @if (request()->routeIs('shop.*'))
                <a href="{{ route('legal.privacy.show', 'shop-owner') }}">Privacy</a>
            @elseif (request()->routeIs('admin.*'))
                <a href="{{ route('legal.privacy.show', 'admin') }}">Privacy</a>
            @else
                <a href="{{ route('legal.privacy.show', 'user') }}">Privacy</a>
            @endif
        </p>
    </div>
</div>
<script src="{{ asset('assets/marketplace.js').'?v='.@filemtime(public_path('assets/marketplace.js')) }}" defer></script>
</body>
</html>
