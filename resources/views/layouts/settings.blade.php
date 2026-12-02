@extends('layouts.app')

@section('full-screen', 'col-12')

@section('content')

<div class="cfg-shell" id="settingsShell">

    {{-- ── Left nav ── --}}
    <nav class="cfg-nav" aria-label="Settings navigation">
        <div class="cfg-nav-title">Settings</div>

        <div class="cfg-search">
            <i class="bi bi-search cfg-search-ico"></i>
            <input type="text" id="cfgSearch" placeholder="Search settings" aria-label="Search settings">
        </div>

        <div class="cfg-nav-section">Account</div>
        <a class="cfg-nav-item {{ request()->routeIs('settings.index') ? 'active' : '' }}" href="{{ route('settings.index') }}">
            <i class="bi bi-person-circle"></i> My Account
        </a>
        <a class="cfg-nav-item {{ request()->routeIs('settings.security') ? 'active' : '' }}" href="{{ route('settings.security') }}">
            <i class="bi bi-shield-lock"></i> Privacy and security
        </a>
        <a class="cfg-nav-item {{ request()->routeIs('settings.preferences') ? 'active' : '' }}" href="{{ route('settings.preferences') }}">
            <i class="bi bi-palette"></i> Appearance
        </a>

        @can('admin')
        <hr class="cfg-nav-divider">
        <div class="cfg-nav-section">Administration</div>
        <a class="cfg-nav-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
            <i class="bi bi-people"></i> Users
        </a>
        <a class="cfg-nav-item {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}" href="{{ route('admin.categories.index') }}">
            <i class="bi bi-tags"></i> Categories
        </a>
        <a class="cfg-nav-item {{ request()->routeIs('admin.departments.*') ? 'active' : '' }}" href="{{ route('admin.departments.index') }}">
            <i class="bi bi-diagram-3"></i> Departments
        </a>
        <a class="cfg-nav-item {{ request()->routeIs('admin.system-health.*') ? 'active' : '' }}" href="{{ route('admin.system-health.index') }}">
            <i class="bi bi-heart-pulse"></i> System health
        </a>
        <a class="cfg-nav-item {{ request()->routeIs('admin.audit-logs.*') ? 'active' : '' }}" href="{{ route('admin.audit-logs.index') }}">
            <i class="bi bi-journal-text"></i> Audit logs
        </a>
        @endcan
        <hr class="cfg-nav-divider">
        <a class="cfg-nav-item cfg-nav-bottom" href="{{ route('dashboard') }}">
            <i class="bi bi-grid-1x2-fill"></i> Back to dashboard
        </a>
    </nav>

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



