@extends('layouts.app')

@section('content')
@vite('resources/css/pages/auth-passwords-email.css')

<div class="password-page">
    <div class="password-frame">
        <div class="password-header">
            <div class="password-brand">
                <img src="{{ asset('images/logo.png') }}" alt="PANELCO III logo">
                <span>P-ARCHIVE<small>PANELCO III</small></span>
            </div>
            <h1 class="password-title">Reset your password</h1>
            <p class="password-subtitle">Enter your email address and we’ll send you a secure reset link.</p>
        </div>

        <div class="password-form">
            @if (session('status'))
                <div class="alert alert-success" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <strong>Something went wrong.</strong>
                    @foreach($errors->all() as $msg)
                        <span class="d-block mt-1 small">{{ $msg }}</span>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <div class="mb-3">
                    <label for="email" class="form-label">Email address</label>
                    <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus placeholder="you@panelco3.local">
                    @error('email')
                        <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>
                <button type="submit" class="btn password-submit">Send reset link <i class="bi bi-envelope ms-1"></i></button>
            </form>

            <a href="{{ route('login') }}" class="password-back"><i class="bi bi-arrow-left me-1"></i>Back to sign in</a>
        </div>

        <div class="password-help">
            <i class="bi bi-info-circle me-1"></i> Can’t sign in? Contact your administrator at <strong>admin@panelco3.local</strong>.
        </div>
    </div>
</div>
@endsection