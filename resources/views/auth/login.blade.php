@extends('layouts.app')

@section('content')
@vite('resources/css/pages/auth-login.css')

<div class="login-page">
    <div class="login-frame">
        <section class="login-intro" aria-label="About SmartDocs AI">
            <svg class="login-illustration" viewBox="0 0 220 250" fill="none" aria-hidden="true">
                <path d="M56 19h85l39 39v157a12 12 0 0 1-12 12H56a12 12 0 0 1-12-12V31a12 12 0 0 1 12-12Z" stroke="currentColor" stroke-width="3"/>
                <path d="M141 20v38h38M72 91h79M72 116h92M72 141h72" stroke="currentColor" stroke-width="4" stroke-linecap="round"/>
                <circle cx="151" cy="180" r="31" fill="currentColor" fill-opacity=".12" stroke="currentColor" stroke-width="3"/>
                <path d="m137 180 10 10 19-21" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <div class="login-brand">
                <img src="{{ asset('images/logo.png') }}" alt="PANELCO III logo">
                <span class="fw-bold">P-ARCHIVE<small>PANELCO III</small></span>

            </div>
            <div class="login-copy">
                <div class="login-eyebrow">Your cooperative, connected</div>
                <h1>Find the right record. Get a clear answer.</h1>
            </div>
        </section>

        <section class="login-form-panel">
            <div class="login-form-content">
                <div class="login-eyebrow" style="color:var(--brand-ink)">Welcome back</div>
                <h2>Employee login</h2>
                <p class="login-subtitle">Sign in with your PANELCO III account to continue.</p>
                @if ($errors->any())
                    <div class="alert alert-danger mb-3" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <strong>Sign-in failed.</strong>
                        @foreach($errors->all() as $msg)
                            <span class="d-block mt-1 small">{{ $msg }}</span>
                        @endforeach
                    </div>
                @endif
                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="employee_id" class="form-label">Employee ID</label>
                        <input id="employee_id" type="text" class="form-control @error('employee_id') is-invalid @enderror" name="employee_id" value="{{ old('employee_id') }}" required autocomplete="username" autofocus placeholder="00000" maxlength="5" pattern="[0-9]{5}" inputmode="numeric">
                        @error('employee_id')<span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" name="password" required autocomplete="current-password" placeholder="Enter your password">
                            <button type="button" class="btn btn-outline-secondary" id="pwToggle" aria-label="Show password" aria-controls="password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
                        </div>
                        @error('password')<span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>@enderror
                    </div>
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                            <label class="form-check-label small text-secondary" for="remember">Remember me</label>
                        </div>
                        <a class="small text-nowrap text-decoration-none" href="{{ route('password.reset.request') }}">Forgot your password? <i class="bi bi-envelope me-1"></i></a>
                    </div>
                    <button type="submit" class="btn login-submit w-100">Sign in <i class="bi bi-arrow-right ms-1"></i></button>
                </form>
                <div class="login-help"><i class="bi bi-info-circle me-1"></i> Need access? Contact your administrator.</div>
            </div>
        </section>
    </div>
</div>

@if(session('status') || session('warning'))
@php
    $loginStatusMsg = session('status') ?? session('warning') ?? '';
    $loginStatusLower = strtolower($loginStatusMsg);
    if (str_contains($loginStatusLower, 'submitted')) {
        $loginStatusTitle = 'Request Submitted';
        $loginStatusIcon = 'bi-send-check-fill';
        $loginStatusBg = 'var(--brand-soft)';
        $loginStatusColor = 'var(--brand)';
    } elseif (str_contains($loginStatusLower, 'approved')) {
        $loginStatusTitle = 'Request Approved';
        $loginStatusIcon = 'bi-check-circle-fill';
        $loginStatusBg = 'var(--brand-soft)';
        $loginStatusColor = 'var(--brand)';
    } elseif (str_contains($loginStatusLower, 'declined')) {
        $loginStatusTitle = 'Request Declined';
        $loginStatusIcon = 'bi-x-circle-fill';
        $loginStatusBg = 'var(--danger-soft)';
        $loginStatusColor = 'var(--danger)';
    } else {
        $loginStatusTitle = 'Notice';
        $loginStatusIcon = 'bi-info-circle-fill';
        $loginStatusBg = 'var(--info-soft)';
        $loginStatusColor = 'var(--info)';
    }
@endphp
<style>
    .login-status-toast {
        position: fixed;
        top: 1.25rem;
        left: 50%;
        transform: translateX(-50%) translateY(-120%);
        z-index: 1080;
        min-width: 300px;
        max-width: 460px;
        background: var(--surface);
        border: 1px solid var(--line);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-2);
        padding: .9rem 1.1rem;
        display: flex;
        align-items: flex-start;
        gap: .75rem;
        transition: transform .35s ease, opacity .35s ease;
        opacity: 0;
    }
    .login-status-toast.show {
        transform: translateX(-50%) translateY(0);
        opacity: 1;
    }
    .login-status-toast .lst-ico {
        width: 40px; height: 40px; flex: 0 0 40px; border-radius: var(--radius-lg);
        display: flex; align-items: center; justify-content: center; font-size: var(--fs-page);
        background: {{ $loginStatusBg }}; color: {{ $loginStatusColor }};
    }
    .login-status-toast .lst-body { flex: 1 1 auto; min-width: 0; }
    .login-status-toast .lst-title { font-weight: 700; font-size: var(--fs-body); color: var(--ink); margin: 0 0 .2rem; }
    .login-status-toast .lst-msg { font-size: var(--fs-table); color: var(--ink-2); line-height: 1.45; margin: 0; }
    .login-status-toast .lst-close {
        background: transparent; border: 0; color: var(--ink-3); font-size: var(--fs-section); cursor: pointer; padding: 0; line-height: 1;
    }
    .login-status-toast .lst-close:hover { color: var(--ink); }
    .login-status-toast .lst-pw {
        margin-top: .4rem; padding: .35rem .6rem; background: var(--canvas); border-radius: var(--radius);
        font-size: var(--fs-meta); color: var(--ink); font-weight: 600; display: inline-block;
    }
</style>
<div class="login-status-toast" id="loginStatusToast">
    <div class="lst-ico"><i class="bi {{ $loginStatusIcon }}"></i></div>
    <div class="lst-body">
        <div class="lst-title">{{ $loginStatusTitle }}</div>
        <div class="lst-msg">{{ $loginStatusMsg }}</div>
    </div>
    <button type="button" class="lst-close" id="loginStatusToastClose" aria-label="Close"><i class="bi bi-x-lg"></i></button>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var t = document.getElementById('loginStatusToast');
    if (!t) return;
    requestAnimationFrame(function () { t.classList.add('show'); });
    var close = document.getElementById('loginStatusToastClose');
    if (close) close.addEventListener('click', function () { t.classList.remove('show'); });
    setTimeout(function () { t.classList.remove('show'); }, 6000);
});
</script>
@endif
<script>
(function () {
    var toggle = document.getElementById('pwToggle');
    var password = document.getElementById('password');
    if (!toggle || !password) return;
    toggle.addEventListener('click', function () {
        var show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        toggle.innerHTML = show ? '<i class="bi bi-eye-slash" aria-hidden="true"></i>' : '<i class="bi bi-eye" aria-hidden="true"></i>';
        toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
    });
})();
</script>
@endsection



