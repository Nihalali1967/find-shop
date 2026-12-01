@extends('layouts.public')

@section('title', 'Privacy policy · '.config('marketplace.brand'))

@php
    $blurbs = [
        'user' => 'For customers who browse the catalog, sign in with their phone number and chat with shops.',
        'shop-owner' => 'For shop owners who register a shop, list products and reply to customer enquiries.',
        'admin' => 'For platform administrators who use the admin console.',
    ];
@endphp

@section('content')
<div class="wrap legal-page">
    <div class="legal-prose">
        <h1>Privacy policy</h1>
        <p class="legal-meta">
            {{ config('marketplace.brand') }} ·
            Last updated {{ \Illuminate\Support\Carbon::parse(config('marketplace.legal.privacy_updated_at'))->format('j F Y') }}
        </p>
        <p>
            We handle different information depending on how you use {{ config('marketplace.brand') }}.
            Choose the policy that applies to you.
        </p>
    </div>

    <div class="legal-index">
        @foreach ($policies as $slug => $title)
            <a class="card card-pad legal-index-item" href="{{ route('legal.privacy.show', $slug) }}">
                <strong>{{ $title }}</strong>
                <span>{{ $blurbs[$slug] ?? '' }}</span>
                <span class="legal-index-link">{{ route('legal.privacy.show', $slug) }}</span>
            </a>
        @endforeach
    </div>
</div>
@endsection
