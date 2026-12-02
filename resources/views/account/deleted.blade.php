@extends('layouts.auth')

@section('title', 'Account deleted')

@section('content')
    <h1 style="font-size:1.35rem">Your account has been deleted</h1>
    <p class="muted">
        Your account and all its data have been permanently removed from {{ config('marketplace.brand') }}.
        You can sign up again at any time with the same mobile number.
    </p>
    <a class="btn btn-primary btn-block btn-lg" href="{{ route('client.home') }}">Back to home</a>
@endsection
