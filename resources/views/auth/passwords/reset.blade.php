@extends('layouts.app')

@section('content')
@vite('resources/css/pages/auth-passwords-reset.css')

<div class="password-page">
    <div class="password-frame">
        <div class="password-header">
            <div class="password-brand">
                <img src="{{ asset('images/logo.png') }}" alt="PANELCO III logo">
                <span>P-ARCHIVE<small>PANELCO III</small></span>
            </div>
            <h1 class="password-title">Create a new password</h1>
            <p class="password-subtitle">Set a new password for your SmartDocs account.</p>
        </div>

        <div class="password-form">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <strong>Password reset failed.</strong>
                    @foreach($errors->all() as $msg)
                        <span class="d-block mt-1 small">{{ $msg }}</span>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="mb-3">
                    <label for="password" class="form-label">New password</label>
                    @php $pwHasError = $errors->has('password'); $pwDescribedBy = 'passwordHelp' . ($pwHasError ? ' passwordError' : '') @endphp
                    <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" name="password" required autocomplete="new-password" placeholder="••••••••" aria-describedby="{{ $pwDescribedBy }}" @if($pwHasError) aria-invalid="true" @endif>
                    @error('password')
                        <span class="invalid-feedback d-block" role="alert" id="passwordError"><strong>{{ $message }}</strong></span>
                    @enderror
                    <div id="passwordHelp" class="form-text password-rules">
                        <i class="bi bi-shield-lock"></i>
                        Use at least 12 characters with uppercase and lowercase letters, a number, and a symbol.
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password-confirm" class="form-label">Confirm new password</label>
                    <input id="password-confirm" type="password" class="form-control @error('password_confirmation') is-invalid @enderror" name="password_confirmation" required autocomplete="new-password" placeholder="••••••••">
                    @error('password_confirmation')
                        <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>

                <button type="submit" class="btn password-submit">Reset password <i class="bi bi-lock-fill ms-1"></i></button>
            </form>

            <a href="{{ route('login') }}" class="password-back"><i class="bi bi-arrow-left me-1"></i>Back to sign in</a>
        </div>

        <div class="password-help">
            <i class="bi bi-info-circle me-1"></i> Still can’t sign in? Contact your administrator at <strong>admin@panelco3.local</strong>.
        </div>
    </div>
</div>
@endsection