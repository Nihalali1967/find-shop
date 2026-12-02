@extends('layouts.auth')

@section('title', 'Delete your account')

@section('content')
    <h1 style="font-size:1.35rem">Delete your account</h1>

    @if (! $state)
        <p class="muted">
            Enter the mobile number you use with {{ config('marketplace.brand') }}. We will send a one-time code
            to confirm it is you.
        </p>

        <div class="alert alert-danger mb-2" role="note">
            <div>
                Deleting your account permanently removes your profile, chats and notifications.
                If you own a shop, the shop and all its products and photos are deleted too.
                <strong>This cannot be undone.</strong>
            </div>
        </div>

        <form method="POST" action="{{ route('account.delete.otp') }}">
            @csrf
            <div class="field">
                <label for="phone">Mobile number</label>
                <div class="input-group">
                    <span class="prefix">+91</span>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}"
                           inputmode="numeric" autocomplete="tel" required autofocus
                           placeholder="98765 43210" class="@error('phone') is-invalid @enderror">
                </div>
                <x-field-error name="phone" />
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg">Send one-time code</button>
        </form>
    @else
        <p class="muted">We sent a code to <strong>{{ $state['phone'] }}</strong>. It expires in five minutes.</p>

        @if (config('services.sms.driver') === 'fake')
            @php $devOtp = \App\Services\Sms\FakeSmsGateway::last(); @endphp
            <div class="dev-note mb-2">
                <strong>Local development mode.</strong>
                @if ($devOtp)
                    Your code is <span class="mono">{{ $devOtp['code'] }}</span>.
                @endif
                Production uses a real SMS provider and never exposes the code.
            </div>
        @endif

        <form method="POST" action="{{ route('account.delete.confirm') }}">
            @csrf
            <div class="field">
                <label for="code">One-time code</label>
                <input id="code" class="otp-input @error('code') is-invalid @enderror" type="text"
                       name="code" inputmode="numeric" autocomplete="one-time-code"
                       maxlength="6" required autofocus>
                <x-field-error name="code" />
            </div>

            <div class="field">
                <label for="reason">Reason (optional)</label>
                <textarea id="reason" name="reason" rows="2" maxlength="500"
                          placeholder="Tell us why you are leaving">{{ old('reason') }}</textarea>
                <x-field-error name="reason" />
            </div>

            <div class="field">
                <label style="display:flex;gap:8px;align-items:flex-start;font-weight:400">
                    <input type="checkbox" name="confirm" value="1" required style="margin-top:4px">
                    <span>I understand my account and all its data will be permanently deleted.</span>
                </label>
                <x-field-error name="confirm" />
            </div>

            <button type="submit" class="btn btn-danger btn-block btn-lg">Delete my account permanently</button>
        </form>

        <form method="POST" action="{{ route('account.delete.resend') }}" class="mt-2">
            @csrf
            <button type="submit" class="btn btn-ghost btn-block">Resend code</button>
        </form>

        <form method="POST" action="{{ route('account.delete.cancel') }}" class="mt-2">
            @csrf
            <button type="submit" class="btn btn-ghost btn-block">Use a different number</button>
        </form>

        <p class="hint mt-2">You can request a new code after {{ $resendIn }} seconds. Only the newest code is valid.</p>
    @endif
@endsection
