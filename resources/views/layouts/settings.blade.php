@extends('layouts.app')

@section('content')

<div class="cfg-shell" id="settingsShell">

    {{-- ── Left nav ── --}}
    @unless(auth()->user()->must_change_password)
    <nav class="cfg-nav" aria-label="Settings navigation">
        <div class="cfg-nav-title">Settings</div>

        <div class="cfg-search">
            <i class="bi bi-search cfg-search-ico"></i>
            <input type="text" id="cfgSearch" placeholder="Search settings" aria-label="Search settings">
        </div>

        <div class="cfg-nav-section">Personal</div>
        <a class="cfg-nav-item {{ request()->routeIs('settings.index') ? 'active' : '' }}" href="{{ route('settings.index') }}">
            <i class="bi bi-person-circle"></i> My account
        </a>
        <a class="cfg-nav-item {{ request()->routeIs('settings.security') ? 'active' : '' }}" href="{{ route('settings.security') }}">
            <i class="bi bi-shield-lock"></i> Privacy and security
        </a>
        <a class="cfg-nav-item {{ request()->routeIs('settings.preferences') ? 'active' : '' }}" href="{{ route('settings.preferences') }}">
            <i class="bi bi-palette"></i> Appearance
        </a>
        @if(auth()->user()->isAdmin())
        <div class="cfg-nav-section">Admin</div>
        <a class="cfg-nav-item {{ request()->routeIs('settings.system') ? 'active' : '' }}" href="{{ route('settings.system') }}">
            <i class="bi bi-sliders"></i> System
        </a>
        @endif

    </nav>
    @endunless

    {{-- ── Right content ── --}}
    <div class="cfg-content">
        @yield('settings-content')
    </div>

</div>

<script>
(function () {
    var input = document.getElementById('cfgSearch');
    if (!input) return;
    input.addEventListener('input', function () {
        var q = input.value.trim().toLowerCase();
        document.querySelectorAll('.cfg-nav-item').forEach(function (el) {
            el.style.display = (!q || el.textContent.trim().toLowerCase().includes(q)) ? '' : 'none';
        });
    });
})();
</script>
@endsection



