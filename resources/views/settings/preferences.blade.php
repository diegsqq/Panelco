@extends('layouts.settings')

@section('settings-content')
@php
    $me = auth()->user();
    $s = $settings ?? [];
    $val = fn (string $key, string $default = '') => $s[$key] ?? $default;
    $on = fn (string $key, string $default = '1') => $val($key, $default) === '1';
@endphp
<div class="p3-page-title cfg-page-title">Appearance</div>
<div class="cfg-page-sub">How P-ARCHIVE looks for you and which emails you get.</div>

<div class="row g-4 mb-1">
<div class="col-lg-6">
<div class="card card-p3 p-4 h-100">
<div class="d-flex align-items-center gap-2 mb-3">
<span class="stat-icon" style="background:var(--brand-soft);color:var(--p3-navy)"><i class="bi bi-palette"></i></span>
<div><div class="fw-semibold">{{ __('settings.appearance') }}</div><small class="text-muted">Light or dark theme — applies to your account only.</small></div>
</div>
<div class="d-flex gap-3">
<form method="POST" action="{{ route('settings.theme') }}" class="flex-fill d-flex">
@csrf
<input type="hidden" name="theme" value="light">
<button type="submit" class="p3-theme-tile w-100 {{ $me->theme !== 'dark' ? 'on' : '' }}">
<i class="bi bi-sun-fill"></i><span>{{ __('settings.light') }}</span>
@if($me->theme !== 'dark')<i class="bi bi-check-circle-fill ms-auto" style="font-size:var(--fs-section)"></i>@endif
</button>
</form>
<form method="POST" action="{{ route('settings.theme') }}" class="flex-fill d-flex">
@csrf
<input type="hidden" name="theme" value="dark">
<button type="submit" class="p3-theme-tile w-100 {{ $me->theme === 'dark' ? 'on' : '' }}">
<i class="bi bi-moon-stars-fill"></i><span>{{ __('settings.dark') }}</span>
@if($me->theme === 'dark')<i class="bi bi-check-circle-fill ms-auto" style="font-size:var(--fs-section)"></i>@endif
</button>
</form>
</div>
</div>
</div>

<div class="col-lg-6">
<div class="card card-p3 p-4 h-100">
<div class="d-flex align-items-center gap-2 mb-3">
<span class="stat-icon" style="background:var(--brand-soft);color:var(--p3-navy)"><i class="bi bi-translate"></i></span>
<div><div class="fw-semibold">{{ __('settings.language') }}</div><small class="text-muted">Interface language for menus and settings.</small></div>
</div>
<form method="POST" action="{{ route('settings.locale') }}" class="d-flex gap-2 flex-wrap">
@csrf
<div class="input-group flex-grow-1" style="min-width:200px">
<span class="input-group-text"><i class="bi bi-globe2"></i></span>
<select id="settingsLocale" name="locale" class="form-select" aria-label="Interface language">
<option value="en" {{ ($me->locale ?? 'en') === 'en' ? 'selected' : '' }}>English</option>
<option value="tl" {{ ($me->locale ?? 'en') === 'tl' ? 'selected' : '' }}>Tagalog / Filipino</option>
</select>
</div>
<button class="btn btn-outline-success px-4"><i class="bi bi-check-lg me-1"></i>{{ __('settings.save') }}</button>
</form>
</div>
</div>
</div>

<div class="row g-4 mb-1">
<div class="col-12">
<div class="card card-p3 p-4">
<div class="d-flex align-items-center gap-2 mb-3">
<span class="stat-icon" style="background:var(--brand-soft);color:var(--p3-navy)"><i class="bi bi-bell"></i></span>
<div><div class="fw-semibold">{{ __('settings.notifications') }}</div><small class="text-muted">Choose which emails P-ARCHIVE sends you.</small></div>
</div>
<form method="POST" action="{{ route('settings.notifications') }}">
@csrf
<div class="row g-3">
<div class="col-lg-4">
<label class="p3-notif-row w-100 h-100 mb-0" style="cursor:pointer">
<i class="bi bi-check2-circle"></i>
<span class="flex-grow-1">
<span class="fw-semibold small d-block">{{ __('settings.notify_done') }}</span>
<small class="text-muted">A short email when text extraction finishes.</small>
</span>
<span class="form-check form-switch m-0" style="flex:0 0 auto"><input type="checkbox" class="form-check-input" role="switch" name="notify_doc_done" value="1" {{ $me->notify_doc_done ? 'checked' : '' }} style="cursor:pointer"></span>
</label>
</div>
<div class="col-lg-4">
<label class="p3-notif-row w-100 h-100 mb-0" style="cursor:pointer">
<i class="bi bi-x-octagon"></i>
<span class="flex-grow-1">
<span class="fw-semibold small d-block">{{ __('settings.notify_failed') }}</span>
<small class="text-muted">Get told right away when processing fails.</small>
</span>
<span class="form-check form-switch m-0" style="flex:0 0 auto"><input type="checkbox" class="form-check-input" role="switch" name="notify_doc_failed" value="1" {{ $me->notify_doc_failed ? 'checked' : '' }} style="cursor:pointer"></span>
</label>
</div>
<div class="col-lg-4">
<label class="p3-notif-row w-100 h-100 mb-0" style="cursor:pointer">
<i class="bi bi-clipboard-check"></i>
<span class="flex-grow-1">
<span class="fw-semibold small d-block">Approval decisions</span>
<small class="text-muted">An email when your document is approved or rejected.</small>
</span>
<span class="form-check form-switch m-0" style="flex:0 0 auto"><input type="checkbox" class="form-check-input" role="switch" name="notify_doc_approval" value="1" {{ $me->notify_doc_approval ? 'checked' : '' }} style="cursor:pointer"></span>
</label>
</div>
<div class="col-lg-4">
<label class="p3-notif-row w-100 h-100 mb-0" style="cursor:pointer">
<i class="bi bi-fingerprint"></i>
<span class="flex-grow-1">
<span class="fw-semibold small d-block">{{ __('settings.notify_login') }}</span>
<small class="text-muted">Security alert for every new sign-in.</small>
</span>
<span class="form-check form-switch m-0" style="flex:0 0 auto"><input type="checkbox" class="form-check-input" role="switch" name="notify_login_alert" value="1" {{ $me->notify_login_alert ? 'checked' : '' }} style="cursor:pointer"></span>
</label>
</div>
</div>
<div class="d-flex align-items-center gap-3 mt-3 flex-wrap">
<button class="btn btn-outline-success px-4"><i class="bi bi-check-lg me-1"></i>{{ __('settings.save_prefs') }}</button>
<small class="text-muted"><i class="bi bi-envelope-paper me-1"></i>Emails go to <b>{{ $me->email }}</b></small>
</div>
</form>
</div>
</div>
</div>

@endsection



