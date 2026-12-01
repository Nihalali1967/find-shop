@extends('layouts.public')

@section('title', $policyTitle.' · '.config('marketplace.brand'))

@section('content')
<div class="wrap legal-page">
    <nav class="legal-tabs" aria-label="Privacy policies">
        <a href="{{ route('legal.privacy') }}">All policies</a>
        @foreach ($policies as $slug => $title)
            <a href="{{ route('legal.privacy.show', $slug) }}"
               @if ($slug === $audience) class="is-active" aria-current="page" @endif>{{ $title }}</a>
        @endforeach
    </nav>

    <article class="card card-pad legal-prose">
        <h1>{{ $policyTitle }}</h1>
        <p class="legal-meta">
            {{ config('marketplace.brand') }} ·
            Last updated {{ \Illuminate\Support\Carbon::parse(config('marketplace.legal.privacy_updated_at'))->format('j F Y') }}
        </p>

        @include("legal.privacy.{$audience}")

        @include('legal.privacy.common')
    </article>
</div>
@endsection
