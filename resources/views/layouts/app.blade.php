<!doctype html>
@php $p3Dark = auth()->user()?->theme === 'dark'; @endphp
<html lang="{{ app()->getLocale() }}" data-theme="{{ $p3Dark ? 'dark' : 'light' }}" data-bs-theme="{{ $p3Dark ? 'dark' : 'light' }}">
<head>
    <meta charset="utf-8">
    <script>
    /* Keep localStorage in sync with the server-rendered theme. No delayed
       swap: navigating should render the correct theme immediately. */
    (function () {
        try { localStorage.setItem('p3-theme', document.documentElement.getAttribute('data-theme')); } catch (e) {}
    })();
    </script>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'P-ARCHIVE') }}</title>
    <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@500&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite('resources/css/p3.css')
    <style>
        @hasSection('full-screen')
            body.p3-full-screen-body { overflow: hidden; }
        @endif
    </style>
</head>
<body class="{{ trim(\Illuminate\Support\Facades\View::yieldContent('body-class')) ?: '' }}{{ View::hasSection('full-screen') ? ' p3-full-screen-body' : '' }}">
<div class="container-fluid @hasSection('full-screen') p-0 @endif">
    <div class="row g-0" style="min-height:100vh;align-items:stretch;">
        @auth
        <a class="p3-skip-link" href="#main-content">Skip to main content</a>
        @unless(View::hasSection('full-screen'))
        <aside class="col-md-3 col-lg-2 d-none d-md-flex p3-sidebar p-3 flex-column" id="p3Sidebar" aria-label="Primary navigation">
            <div class="d-flex align-items-center gap-2 mb-1 px-1">
                <img src="{{ asset('images/logo.png') }}" alt="PANELCO III" style="width:44px;height:44px;object-fit:contain;flex:0 0 44px">
                <div class="text-white lh-sm" style="min-width:0">
                    <div class="fw-bold fs-5 text-nowrap">P-ARCHIVE</div>
                </div>
            </div>
            <nav class="nav flex-column gap-1 flex-grow-1" id="p3Nav">
                <a class="nav-link {{ request()->routeIs('dashboard','home') ? 'active' : '' }}" aria-current="{{ request()->routeIs('dashboard','home') ? 'page' : 'false' }}" href="{{ route('dashboard') }}"><span class="nav-ico"><i class="bi bi-grid-1x2-fill"></i></span>{{ __('nav.dashboard') }}</a>
                <a class="nav-link {{ request()->routeIs('documents.upload') ? 'active' : '' }}" aria-current="{{ request()->routeIs('documents.upload') ? 'page' : 'false' }}" href="{{ route('documents.upload') }}"><span class="nav-ico"><i class="bi bi-cloud-arrow-up-fill"></i></span>{{ __('nav.upload') }}</a>
                <a class="nav-link {{ request()->routeIs('documents.library') ? 'active' : '' }}" aria-current="{{ request()->routeIs('documents.library') ? 'page' : 'false' }}" href="{{ route('documents.library') }}"><span class="nav-ico"><i class="bi bi-folder-fill"></i></span>{{ __('nav.library') }}</a>
                @if(auth()->user()->isAdmin())
                
                @endif
                <a class="nav-link {{ request()->routeIs('chat.*') ? 'active' : '' }}" aria-current="{{ request()->routeIs('chat.*') ? 'page' : 'false' }}" href="{{ route('chat.index') }}"><span class="nav-ico"><i class="bi bi-lightning-charge-fill"></i></span>{{ __('nav.lightning') }}</a>
            </nav>
            <div class="mt-auto pt-3">
                <a class="nav-link {{ request()->routeIs('help') ? 'active' : '' }}" aria-current="{{ request()->routeIs('help') ? 'page' : 'false' }}" href="{{ route('help') }}"><span class="nav-ico"><i class="bi bi-question-circle-fill"></i></span>Help</a>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
            </div>
        </aside>
        @endunless
        <div class="modal fade" id="logoutModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
            <div class="modal-dialog modal-dialog-centered" style="max-width:380px;width:calc(100% - 2rem)">
                <div class="modal-content p3-modal">
                    <div class="text-center pt-4 px-4">
                        <div class="p3-meow"><img src="{{ asset('images/meow.gif') }}" alt="meow" style="width:110px;height:110px;object-fit:contain"></div>
                        <h5 class="fw-bold mt-3 mb-0">Leaving so soon?</h5>
                        <p class="text-muted mb-0 mt-2" style="font-size:.85rem">You can always log back in anytime. Your documents will be waiting.</p>
                    </div>
                    <div class="p3-modal-actions">
                        <button type="button" class="btn btn-outline-secondary px-4 flex-fill" data-bs-dismiss="modal">Stay</button>
                        <button type="submit" form="logout-form" class="btn btn-outline-success px-4 flex-fill">Logout</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="p-0 d-flex flex-column @hasSection('full-screen') @yield('full-screen-col') @else col-md-9 col-lg-10 @endif" style="@hasSection('full-screen') width:100vw;height:100vh;overflow:hidden; @else height:100vh;overflow-y:auto;overflow-x:hidden; @endif">
            @hasSection('full-screen')
            @yield('content')
            @else
            <div class="p3-topbar px-3 px-md-4 py-2 d-flex justify-content-between align-items-center sticky-top">
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm d-md-none" id="sidebarToggle" aria-label="Open menu" aria-controls="p3Sidebar" aria-expanded="false" style="border:1px solid var(--brand-line)"><i class="bi bi-list" aria-hidden="true"></i></button>
                    @if(request()->routeIs('documents.edit-content'))
                    <a href="{{ route('documents.library') }}" class="small text-decoration-none fw-semibold" style="color:var(--brand)"><i class="bi bi-arrow-left me-1"></i>Back to library</a>
                    @endif
                    <span id="p3DateTime" class="small fw-semibold text-muted d-none d-sm-inline" style="white-space:nowrap"></span>
                </div>
                <div class="d-flex align-items-center gap-1">
                    {{-- Theme: Light --}}
                    <form method="POST" action="{{ route('settings.theme') }}" class="d-inline">
                        @csrf
                        <input type="hidden" name="theme" value="light">
                        <button type="submit" class="p3-topbar-btn{{ auth()->user()->theme !== 'dark' ? ' active' : '' }}" title="Light mode" aria-label="Switch to light mode">
                            <i class="bi bi-sun-fill"></i>
                        </button>
                    </form>
                    {{-- Theme: Dark --}}
                    <form method="POST" action="{{ route('settings.theme') }}" class="d-inline">
                        @csrf
                        <input type="hidden" name="theme" value="dark">
                        <button type="submit" class="p3-topbar-btn{{ auth()->user()->theme === 'dark' ? ' active' : '' }}" title="Dark mode" aria-label="Switch to dark mode">
                            <i class="bi bi-moon-fill"></i>
                        </button>
                    </form>
                    {{-- Notifications bell --}}
                    @php
                        $notifications = auth()->user()->unreadNotifications()->take(10)->get();
                        $unreadCount = (int) auth()->user()->unreadNotifications()->count();
                    @endphp
                    <div class="dropdown">
                        <button type="button" class="p3-topbar-btn position-relative" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">
                            <i class="bi bi-bell-fill"></i>
                            @if($unreadCount > 0)
                                <span class="badge bg-danger position-absolute" style="top:2px;right:2px;font-size:.6rem;width:16px;height:16px;display:flex;align-items:center;justify-content:center;padding:0;line-height:1;">{{ $unreadCount }}</span>
                            @endif
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end p-0" style="min-width:340px;max-height:440px;overflow-y:auto;">
                            <li class="px-3 py-2 border-bottom">
                                <div class="fw-semibold" style="font-size:.88rem;">Notifications</div>
                                <div class="text-muted small">{{ $unreadCount }} unread</div>
                            </li>
                            @forelse($notifications as $n)
                            <li>
                                @if($n->type === 'password_reset_request' && isset($n->metadata['password_reset_request_id']))
                                <a href="{{ route('admin.password-reset-requests.show', ['passwordResetRequest' => $n->metadata['password_reset_request_id']]) }}" class="dropdown-item py-2 d-flex align-items-start gap-2 notification-item{{ !$n->is_read ? ' fw-bold bg-light' : ' text-muted' }}" data-notification-id="{{ $n->id }}" data-notification-read="{{ $n->is_read ? '1' : '0' }}">
                                    <div style="flex:0 0 26px;width:26px;height:26px;border-radius:6px;display:flex;align-items:center;justify-content:center;background:<?php echo !$n->is_read ? 'var(--brand)' : '#dce6df'; ?>;color:white;">
                                        <i class="bi bi-key-fill" style="font-size:.85rem;"></i>
                                    </div>
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="fw-semibold" style="font-size:.82rem;">{{ $n->title }}</div>
                                        <div class="text-muted small" style="white-space:normal;overflow-wrap:anywhere;">{{ $n->message }}</div>
                                        <div class="text-muted" style="font-size:.68rem;">{{ $n->created_at?->diffForHumans() }}</div>
                                        <div class="text-primary small mt-1" style="font-size:.7rem;"><i class="bi bi-arrow-right me-1"></i>Click to review</div>
                                    </div>
                                </a>
                                @else
                                <a href="#" class="dropdown-item py-2 d-flex align-items-start gap-2 notification-item text-reset" data-notification-id="{{ $n->id }}" data-notification-read="1">
                                    <div style="flex:0 0 26px;width:26px;height:26px;border-radius:6px;display:flex;align-items:center;justify-content:center;background:var(--surface-2);color:var(--ink-3);border:1px solid #dee2e6;">
                                        <i class="bi bi-bell" style="font-size:.85rem;color:var(--ink-3);"></i>
                                    </div>
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="fw-semibold" style="font-size:.82rem;color:var(--ink-3);">{{ $n->title }}</div>
                                        <div class="text-muted small" style="white-space:normal;overflow-wrap:anywhere;font-size:.8rem;color:var(--ink-3);">{{ $n->message }}</div>
                                        <div class="text-muted" style="font-size:.68rem;color:var(--ink-3);">
                                            {{ Str::limit($n->created_at->diffForHumans(), 35) }}
                                        </div>
                                    </div>
                                </a>
                                @endif
                            </li>
                            @empty
                            <li><div class="dropdown-item py-2 text-muted small text-center">No notifications</div></li>
                            @endforelse
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <a href="#" class="dropdown-item py-2 text-center text-decoration-none text-muted small" id="markAllRead">
                                    <i class="bi bi-check-lg me-1"></i>Mark all as read
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('notifications.index') }}" class="dropdown-item py-2 text-center text-decoration-none text-primary small">
                                    <i class="bi bi-journal-text me-1"></i>View all notifications
                                </a>
                            </li>
                        </ul>
                    </div>
                    {{-- User avatar dropdown --}}
                    <div class="dropdown">
                        <button class="p3-topbar-btn p3-topbar-avatar-btn d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="User menu">
                            <span class="p3-avatar-sm" style="width:28px;height:28px;">
                                @if(auth()->user()->avatar_path)
                                    <img src="{{ route('profile.avatar') }}?v={{ auth()->user()->updated_at?->timestamp }}" alt="{{ auth()->user()->name }}" style="width:100%;height:100%;object-fit:cover;border-radius:50%;">
                                @else
                                    <span class="fw-bold" style="font-size:.7rem;">{{ auth()->user()->initials() }}</span>
                                @endif
                            </span>
                            <i class="bi bi-chevron-down" style="font-size:.65rem;"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="min-width:200px;border-radius:.85rem;padding:.4rem;">
                            <li class="px-3 py-2">
                                <div class="fw-semibold" style="font-size:.88rem;">{{ auth()->user()->name }}</div>
                                <div class="text-muted" style="font-size:.75rem;">{{ auth()->user()->employee_id }}</div>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li><a class="dropdown-item rounded-2" href="#" data-bs-toggle="modal" data-bs-target="#settingsModal"><i class="bi bi-gear me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <button type="button" class="dropdown-item rounded-2 text-danger" data-bs-toggle="modal" data-bs-target="#logoutModal">
                                    <i class="bi bi-power me-2"></i>Logout
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <main class="p-3" id="main-content" tabindex="-1">
                @if (session('status'))<div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 py-3 shadow-sm" role="alert" id="flashOk" style="border:1px solid #c3e6cb;border-radius:.75rem"><span class="stat-icon" style="width:34px;height:34px;background:var(--ok-soft);color:var(--ok)"><i class="bi bi-check-circle-fill"></i></span><span class="fw-semibold text-success">{{ session('status') }}</span><button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button></div>@endif
                @if (session('warning'))<div class="alert alert-warning alert-dismissible fade show" role="alert">{{ session('warning') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>@endif
                @if ($errors->any())<div class="alert alert-danger alert-dismissible fade show" role="alert"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>@endif
                @yield('content')
            </main>
        @endif
        </div>
        @else
        <main class="col-12 p-0">
            @yield('content')
        </main>
        @endauth
    </div>
</div>

@auth
{{-- ══════════════════════════════════════════════
     SETTINGS MODAL — Chrome-style popup
     Available on every page via the topbar dropdown
     ══════════════════════════════════════════════ --}}
<div class="modal fade" id="settingsModal" tabindex="-1" aria-label="Settings" aria-modal="true" role="dialog">
    <div class="modal-dialog modal-xl modal-dialog-centered" style="max-width:900px;height:90vh;margin:auto;">
        <div class="modal-content" style="height:90vh;border-radius:1.25rem;overflow:hidden;border:none;box-shadow:0 24px 64px rgba(0,0,0,.18);">

            {{-- Header --}}
            <div class="d-flex align-items-center justify-content-between px-4 py-3" style="border-bottom:1px solid var(--line-soft);flex:0 0 auto;">
                <div class="fw-bold" style="font-size:1.1rem;color:#111">Settings</div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            {{-- Body: left nav + right panel --}}
            <div class="d-flex" style="flex:1 1 auto;min-height:0;overflow:hidden;">

                {{-- Left nav --}}
                <div style="width:220px;flex:0 0 220px;border-right:1px solid var(--line-soft);padding:1rem .75rem;overflow-y:auto;background:var(--surface-2);">

                    {{-- Search --}}
                    <div class="position-relative mb-3">
                        <i class="bi bi-search position-absolute" style="left:.75rem;top:50%;transform:translateY(-50%);color:#bbb;font-size:.8rem;pointer-events:none"></i>
                        <input id="sModalSearch" type="text" class="form-control form-control-sm" placeholder="Search settings" style="padding-left:2.1rem;border-radius:2rem;border-color:var(--line);font-size:.8rem;" aria-label="Search settings">
                    </div>

                    <div class="smn-section">Account</div>
                    <button class="smn-item active" data-panel="account"><i class="bi bi-person-circle"></i> My Account</button>
                    <button class="smn-item" data-panel="security"><i class="bi bi-shield-lock"></i> Privacy &amp; Security</button>
                    <button class="smn-item" data-panel="appearance"><i class="bi bi-palette"></i> Appearance</button>
                    <button class="smn-item" data-panel="notifications"><i class="bi bi-bell"></i> Notifications</button>
                    @can('admin')
                    <hr style="border-color:var(--line-soft);margin:.5rem 0">
                    <div class="smn-section">Administration</div>
                    <a class="smn-item text-decoration-none" href="{{ route('admin.users.index') }}" onclick="bootstrap.Modal.getOrCreateInstance(document.getElementById('settingsModal')).hide()"><i class="bi bi-people"></i> Users</a>
                    <a class="smn-item text-decoration-none" href="{{ route('admin.categories.index') }}" onclick="bootstrap.Modal.getOrCreateInstance(document.getElementById('settingsModal')).hide()"><i class="bi bi-tags"></i> Categories</a>
                    <a class="smn-item text-decoration-none" href="{{ route('admin.departments.index') }}" onclick="bootstrap.Modal.getOrCreateInstance(document.getElementById('settingsModal')).hide()"><i class="bi bi-diagram-3"></i> Departments</a>
                    <a class="smn-item text-decoration-none" href="{{ route('admin.system-health.index') }}" onclick="bootstrap.Modal.getOrCreateInstance(document.getElementById('settingsModal')).hide()"><i class="bi bi-heart-pulse"></i> System health</a>
                    <a class="smn-item text-decoration-none" href="{{ route('admin.audit-logs.index') }}" onclick="bootstrap.Modal.getOrCreateInstance(document.getElementById('settingsModal')).hide()"><i class="bi bi-journal-text"></i> Audit logs</a>
                    @endcan
                </div>

                {{-- Right panels --}}
                <div style="flex:1 1 auto;overflow-y:auto;padding:1.5rem 2rem;">

                    {{-- ── Account panel ── --}}
                    <div class="s-panel" id="sPanel-account">
                        <div class="s-panel-title">My Account</div>
                        <div class="s-panel-sub">Profile picture and personal details.</div>

                        {{-- Avatar + name hero --}}
                        <div class="s-group mb-3" style="padding:1.25rem">
                            <div class="d-flex align-items-center gap-3">
                                <div class="p3-avatar-lg" style="width:64px;height:64px;">
                                    <div class="p3-avatar-inner">
                                        @if(auth()->user()->avatar_path)
                                            <img src="{{ route('profile.avatar') }}?v={{ auth()->user()->updated_at?->timestamp }}" alt="{{ auth()->user()->name }}">
                                        @else
                                            <span class="fw-bold" style="color:var(--brand-ink);font-size:1.4rem">{{ auth()->user()->initials() }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div>
                                    <div class="fw-bold" style="font-size:1rem">{{ auth()->user()->name }}</div>
                                    @if(auth()->user()->job_title)<div class="small" style="color:var(--brand)">{{ auth()->user()->job_title }}</div>@endif
                                    <div class="small text-muted">{{ auth()->user()->email }}</div>
                                </div>
                                <a href="{{ route('settings.index') }}" class="btn btn-sm ms-auto" style="border:1px solid var(--brand-line);color:var(--brand-ink);border-radius:.65rem;font-size:.8rem" onclick="bootstrap.Modal.getOrCreateInstance(document.getElementById('settingsModal')).hide()">
                                    <i class="bi bi-pencil me-1"></i>Edit profile
                                </a>
                            </div>
                        </div>

                        <div class="s-section-lbl">Account details</div>
                        <div class="s-group">
                            <div class="s-row">
                                <div class="s-row-ico green"><i class="bi bi-person"></i></div>
                                <div class="s-row-body"><div class="s-row-label">Full name</div><div class="s-row-sub">{{ auth()->user()->name }}</div></div>
                                <a href="{{ route('settings.index') }}" class="s-row-action" onclick="bootstrap.Modal.getOrCreateInstance(document.getElementById('settingsModal')).hide()"><i class="bi bi-chevron-right"></i></a>
                            </div>
                            <div class="s-row">
                                <div class="s-row-ico green"><i class="bi bi-envelope"></i></div>
                                <div class="s-row-body"><div class="s-row-label">ID number</div><div class="s-row-sub">{{ auth()->user()->employee_id }}</div></div>
                                <a href="{{ route('settings.index') }}" class="s-row-action" onclick="bootstrap.Modal.getOrCreateInstance(document.getElementById('settingsModal')).hide()"><i class="bi bi-chevron-right"></i></a>
                            </div>
                            @if(auth()->user()->phone)
                            <div class="s-row">
                                <div class="s-row-ico green"><i class="bi bi-phone"></i></div>
                                <div class="s-row-body"><div class="s-row-label">Phone</div><div class="s-row-sub">{{ auth()->user()->phone }}</div></div>
                                <a href="{{ route('settings.index') }}" class="s-row-action" onclick="bootstrap.Modal.getOrCreateInstance(document.getElementById('settingsModal')).hide()"><i class="bi bi-chevron-right"></i></a>
                            </div>
                            @endif
                            <div class="s-row">
                                <div class="s-row-ico green"><i class="bi bi-building"></i></div>
                                <div class="s-row-body"><div class="s-row-label">Department</div><div class="s-row-sub">{{ auth()->user()->department?->name ?? 'Not assigned' }}</div></div>
                            </div>
                        </div>
                    </div>

                    {{-- ── Security panel ── --}}
                    <div class="s-panel d-none" id="sPanel-security">
                        <div class="s-panel-title">Privacy &amp; Security</div>
                        <div class="s-panel-sub">Manage your password and two-factor authentication.</div>

                        <div class="s-section-lbl">Sign-in</div>
                        <div class="s-group">
                            <div class="s-row">
                                <div class="s-row-ico green"><i class="bi bi-key"></i></div>
                                <div class="s-row-body"><div class="s-row-label">Password</div><div class="s-row-sub">Change your account password</div></div>
                                <a href="{{ route('settings.security') }}" class="s-row-action" onclick="bootstrap.Modal.getOrCreateInstance(document.getElementById('settingsModal')).hide()"><i class="bi bi-chevron-right"></i></a>
                            </div>
                        </div>

                        <div class="s-section-lbl">Activity</div>
                        <div class="s-group">
                            <div class="s-row">
                                <div class="s-row-ico"><i class="bi bi-clock-history"></i></div>
                                <div class="s-row-body"><div class="s-row-label">Sign-in history</div><div class="s-row-sub">View your recent sign-in events</div></div>
                                <a href="{{ route('settings.security') }}" class="s-row-action" onclick="bootstrap.Modal.getOrCreateInstance(document.getElementById('settingsModal')).hide()"><i class="bi bi-chevron-right"></i></a>
                            </div>
                        </div>
                    </div>

                    {{-- ── Appearance panel ── --}}
                    <div class="s-panel d-none" id="sPanel-appearance">
                        <div class="s-panel-title">Appearance</div>
                        <div class="s-panel-sub">Choose how SmartDocs looks for you.</div>

                        <div class="s-section-lbl">Theme</div>
                        <div class="s-group">
                            <div class="s-row">
                                <div class="s-row-ico green"><i class="bi bi-sun-fill"></i></div>
                                <div class="s-row-body"><div class="s-row-label">Light</div><div class="s-row-sub">Bright white interface</div></div>
                                <form method="POST" action="{{ route('settings.theme') }}">
                                    @csrf<input type="hidden" name="theme" value="light">
                                    <button type="submit" class="btn btn-sm" style="border-radius:.55rem;border:1px solid {{ auth()->user()->theme !== 'dark' ? 'var(--brand)' : 'var(--line)' }};color:{{ auth()->user()->theme !== 'dark' ? 'var(--brand-ink)' : '#888' }};font-size:.78rem;font-weight:600;background:{{ auth()->user()->theme !== 'dark' ? 'var(--brand-soft)' : '#fff' }}">
                                        {{ auth()->user()->theme !== 'dark' ? '✓ Active' : 'Set' }}
                                    </button>
                                </form>
                            </div>
                            <div class="s-row">
                                <div class="s-row-ico" style="background:var(--surface-2)"><i class="bi bi-moon-fill" style="color:var(--brand-ink)"></i></div>
                                <div class="s-row-body"><div class="s-row-label">Dark</div><div class="s-row-sub">Easy on the eyes at night</div></div>
                                <form method="POST" action="{{ route('settings.theme') }}">
                                    @csrf<input type="hidden" name="theme" value="dark">
                                    <button type="submit" class="btn btn-sm" style="border-radius:.55rem;border:1px solid {{ auth()->user()->theme === 'dark' ? 'var(--brand)' : 'var(--line)' }};color:{{ auth()->user()->theme === 'dark' ? 'var(--brand-ink)' : '#888' }};font-size:.78rem;font-weight:600;background:{{ auth()->user()->theme === 'dark' ? 'var(--brand-soft)' : '#fff' }}">
                                        {{ auth()->user()->theme === 'dark' ? '✓ Active' : 'Set' }}
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div class="s-section-lbl">Language</div>
                        <div class="s-group">
                            <div class="s-row">
                                <div class="s-row-ico green"><i class="bi bi-globe2"></i></div>
                                <div class="s-row-body"><div class="s-row-label">Interface language</div><div class="s-row-sub">{{ (auth()->user()->locale ?? 'en') === 'tl' ? 'Tagalog / Filipino' : 'English' }}</div></div>
                                <a href="{{ route('settings.preferences') }}" class="s-row-action" onclick="bootstrap.Modal.getOrCreateInstance(document.getElementById('settingsModal')).hide()"><i class="bi bi-chevron-right"></i></a>
                            </div>
                        </div>
                    </div>

                    {{-- ── Notifications panel ── --}}
                    <div class="s-panel d-none" id="sPanel-notifications">
                        <div class="s-panel-title bg-light border-bottom border-secondary" style="padding:1rem 1.25rem;">
                            <h5 class="mb-0 fw-normal small text-uppercase text-secondary">Notifications</h5>
                        </div>
                        <div class="s-panel-sub small text-secondary" style="padding:0 1.25rem 1rem;">
                            Choose which emails SmartDocs sends you.
                        </div>

                        <div class="p-3" style="max-height:400px;overflow-y:auto;">
                            <form method="POST" action="{{ route('settings.notifications') }}" class="notification-form">
                                @csrf

                                {{-- Summary line --}}
                                <div class="mb-3 small text-secondary">
                                    <strong>{{ __('settings.notifications') }}</strong>
                                </div>

                                {{-- Document processed --}}
                                <div class="card border-0 mb-3" style="border-left:3px solid var(--brand-soft);">
                                    <div class="card-body p-3">
                                        <div class="d-flex align-items-start gap-3">
                                            <div class="s-row-ico green w-8 h-8">
                                                <i class="bi bi-check2-circle"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1 fw-normal small">Document processed</h6>
                                                <p class="mb-0 text-caption text-secondary small">Email when text extraction finishes</p>
                                            </div>
                                        </div>
                                        <div class="form-check form-switch ms-auto">
                                            <input type="checkbox" class="form-check-input s-notif-toggle" role="switch" name="notify_doc_done" value="1" {{ auth()->user()->notify_doc_done ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                </div>

                                {{-- Processing failed --}}
                                <div class="card border-0 mb-3" style="border-left:3px solid var(--danger-soft);">
                                    <div class="card-body p-3">
                                        <div class="d-flex align-items-start gap-3">
                                            <div class="s-row-ico green w-8 h-8">
                                                <i class="bi bi-x-octagon"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1 fw-normal small">Processing failed</h6>
                                                <p class="mb-0 text-caption text-secondary small">Get notified when processing fails</p>
                                            </div>
                                        </div>
                                        <div class="form-check form-switch ms-auto">
                                            <input type="checkbox" class="form-check-input s-notif-toggle" role="switch" name="notify_doc_failed" value="1" {{ auth()->user()->notify_doc_failed ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                </div>

                                {{-- Approval decisions --}}
                                <div class="card border-0 mb-3" style="border-left:3px solid #fd7e14;">
                                    <div class="card-body p-3">
                                        <div class="d-flex align-items-start gap-3">
                                            <div class="s-row-ico green w-8 h-8">
                                                <i class="bi bi-clipboard-check"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1 fw-normal small">Approval decisions</h6>
                                                <p class="mb-0 text-caption text-secondary small">Email when your document is approved or rejected</p>
                                            </div>
                                        </div>
                                        <div class="form-check form-switch ms-auto">
                                            <input type="checkbox" class="form-check-input s-notif-toggle" role="switch" name="notify_doc_approval" value="1" {{ auth()->user()->notify_doc_approval ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                </div>

                                {{-- Sign-in alerts --}}
                                <div class="card border-0 mb-3" style="border-left:3px solid var(--ink-3);">
                                    <div class="card-body p-3">
                                        <div class="d-flex align-items-start gap-3">
                                            <div class="s-row-ico green w-8 h-8">
                                                <i class="bi bi-fingerprint"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1 fw-normal small">Sign-in alerts</h6>
                                                <p class="mb-0 text-caption text-secondary small">Security alert for every new sign-in</p>
                                            </div>
                                        </div>
                                        <div class="form-check form-switch ms-auto">
                                            <input type="checkbox" class="form-check-input s-notif-toggle" role="switch" name="notify_login_alert" value="1" {{ auth()->user()->notify_login_alert ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                </div>

                                {{-- Save button --}}
                                <div class="pt-3 border-top border-secondary" style="padding-left:1.25rem;">
                                    <button type="submit" class="btn btn-sm btn-primary w-100" style="background:var(--brand-soft);border-color:var(--brand-soft);color:var(--brand-ink);font-weight:600;">
                                        <i class="bi bi-check-lg me-1"></i>Save notification preferences
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                </div>{{-- /right panels --}}
            </div>{{-- /body --}}
        </div>{{-- /modal-content --}}
    </div>{{-- /modal-dialog --}}
</div>{{-- /settingsModal --}}

<style>
    /* ── Settings modal nav ── */
    .smn-section { font-size:.67rem;font-weight:700;color:#bbb;letter-spacing:.55px;padding:.5rem .5rem .2rem; }
    .smn-item { display:flex;align-items:center;gap:.6rem;width:100%;padding:.48rem .7rem;border:none;background:transparent;border-radius:.6rem;font-size:.83rem;font-weight:500;color:#333;cursor:pointer;text-align:left;transition:background .12s ease,color .12s ease;white-space:nowrap; }
    .smn-item:hover:not(.active) { background:var(--line-soft);color:#111; }
    .smn-item.active { background:var(--brand-soft);color:var(--brand-ink);font-weight:600; }
    .smn-item i { width:16px;text-align:center;font-size:.95rem;flex:0 0 16px; }
    [data-theme="dark"] .smn-item { color:var(--ink-2); }
    [data-theme="dark"] .smn-item:hover:not(.active) { background:var(--surface-2);color:var(--ink); }
    [data-theme="dark"] .smn-item.active { background:var(--brand-soft);color:var(--brand-ink); }
    /* ── Settings modal panels ── */
    .s-panel-title { font-size:1.3rem;font-weight:800;color:#111;margin-bottom:.15rem; }
    .s-panel-sub   { font-size:.82rem;color:#888;margin-bottom:1.25rem; }
    [data-theme="dark"] .s-panel-title { color:#fff; }
    [data-theme="dark"] .s-panel-sub   { color:var(--ink-3); }
    .s-section-lbl { font-size:.73rem;font-weight:700;color:#888;letter-spacing:.45px;margin:.1rem 0 .4rem; }
    .s-group { border:1px solid var(--line-soft);border-radius:.85rem;overflow:hidden;margin-bottom:1.1rem;background:#fff; }
    [data-theme="dark"] .s-group { background:var(--surface);border-color:var(--line); }
    .s-row { display:flex;align-items:center;gap:.85rem;padding:.75rem 1rem;border-bottom:1px solid var(--canvas);transition:background .1s; }
    .s-row:last-child { border-bottom:0; }
    .s-row:hover { background:var(--surface-2); }
    [data-theme="dark"] .s-row { border-color:var(--surface-2); }
    [data-theme="dark"] .s-row:hover { background:var(--surface-2); }
    .s-row-ico { width:32px;height:32px;border-radius:50%;background:var(--line-soft);display:flex;align-items:center;justify-content:center;font-size:.9rem;color:#666;flex:0 0 32px; }
    .s-row-ico.green { background:var(--brand-soft);color:var(--brand); }
    [data-theme="dark"] .s-row-ico { background:var(--surface-2);color:#fff; }
    [data-theme="dark"] .s-row-ico.green { color:#fff; }
    .s-row-body { flex:1 1 auto;min-width:0; }
    .s-row-label { font-size:.85rem;font-weight:600;color:#111; }
    .s-row-sub   { font-size:.74rem;color:#888; }
    [data-theme="dark"] .s-row-label { color:var(--ink); }
    [data-theme="dark"] .s-row-sub   { color:var(--ink-3); }
    .s-row-action { color:#ccc;font-size:.85rem;text-decoration:none;flex:0 0 auto;transition:color .12s; }
    .s-row-action:hover { color:var(--brand); }
    /* modal dark bg */
    [data-theme="dark"] #settingsModal .modal-content { background:var(--surface); }
    [data-theme="dark"] #settingsModal .modal-content > div:first-child { border-color:var(--line)!important; }
    [data-theme="dark"] #settingsModal > .modal-dialog > .modal-content > .d-flex > div:first-child { background:var(--canvas)!important;border-color:var(--line)!important; }
    [data-theme="dark"] .smn-section { color:#4a5e54; }
    [data-theme="dark"] #settingsModal .modal-content > .d-flex > div:first-child { background:var(--canvas); }
</style>
<script>
(function () {
    /* ── Settings modal: tab switching ── */
    var modal = document.getElementById('settingsModal');
    if (!modal) return;

    function switchPanel(name) {
        modal.querySelectorAll('.s-panel').forEach(function(p){ p.classList.add('d-none'); });
        modal.querySelectorAll('.smn-item[data-panel]').forEach(function(b){ b.classList.remove('active'); });
        var panel = modal.querySelector('#sPanel-' + name);
        var btn   = modal.querySelector('.smn-item[data-panel="' + name + '"]');
        if (panel) panel.classList.remove('d-none');
        if (btn)   btn.classList.add('active');
    }

    modal.querySelectorAll('.smn-item[data-panel]').forEach(function(btn) {
        btn.addEventListener('click', function(){ switchPanel(btn.dataset.panel); });
    });

    /* Open to correct panel when triggered from specific URL hash */
    modal.addEventListener('show.bs.modal', function(e) {
        var trigger = e.relatedTarget;
        var panel = trigger ? (trigger.dataset.panel || 'account') : 'account';
        switchPanel(panel);
    });

    /* ── Notification toggles: auto-submit on change ── */
    modal.querySelectorAll('.s-notif-toggle').forEach(function(toggle) {
        toggle.addEventListener('change', function() {
            toggle.closest('form').requestSubmit();
        });
    });

    /* ── Nav search ── */
    var search = document.getElementById('sModalSearch');
    if (search) {
        search.addEventListener('input', function() {
            var q = search.value.trim().toLowerCase();
            modal.querySelectorAll('.smn-item').forEach(function(el) {
                el.style.display = (!q || el.textContent.trim().toLowerCase().includes(q)) ? '' : 'none';
            });
        });
    }
})();
</script>
@endauth
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    var ok = document.getElementById('flashOk');
    if (ok) setTimeout(function () {
        try { bootstrap.Alert.getOrCreateInstance(ok).close(); } catch (e) { ok.remove(); }
    }, 5000);
})();
(function () {
    function mark(sel) {
        sel.classList.toggle('p3-chosen', !!sel.value);
    }
    document.querySelectorAll('.form-select').forEach(function (s) {
        mark(s);
        s.addEventListener('change', function () { mark(s); });
    });
})();
(function () {
    var sidebar = document.getElementById('p3Sidebar');
    var toggle = document.getElementById('sidebarToggle');
    if (!sidebar || !toggle) return;
    var mobileNav = window.matchMedia('(max-width: 767.98px)');
    var backdrop = document.createElement('div');
    backdrop.className = 'sidebar-backdrop';
    document.body.appendChild(backdrop);

    function syncState() {
        var open = mobileNav.matches && sidebar.classList.contains('open');
        sidebar.inert = mobileNav.matches && !open;
        if (mobileNav.matches && !open) {
            sidebar.setAttribute('aria-hidden', 'true');
        } else {
            sidebar.removeAttribute('aria-hidden');
        }
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
        backdrop.classList.toggle('show', open);
    }

    function close(returnFocus) {
        sidebar.classList.remove('open');
        syncState();
        if (returnFocus && mobileNav.matches) toggle.focus();
    }

    toggle.addEventListener('click', function () {
        if (sidebar.classList.contains('open')) {
            close(false);
            return;
        }
        sidebar.classList.add('open');
        syncState();
        var firstLink = Array.prototype.slice.call(sidebar.querySelectorAll('.nav-link'))
            .find(function (link) { return link.getClientRects().length > 0; });
        if (firstLink) firstLink.focus();
    });
    backdrop.addEventListener('click', function () { close(true); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && sidebar.classList.contains('open')) close(true);
    });
    mobileNav.addEventListener('change', function () {
        sidebar.classList.remove('open');
        syncState();
    });
    syncState();
})();
</script>
<script>
(function () {
    var el = document.getElementById('p3DateTime');
    if (!el) return;
    function tick() {
        var d = new Date();
        var date = d.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: '2-digit', year: 'numeric' });
        var time = d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        el.textContent = date + ' - ' + time;
    }
    tick();
    setInterval(tick, 1000);
})();
</script>
<script>
(function () {
    var bellBtn = document.querySelector('.p3-topbar-btn[data-bs-toggle="dropdown"]');
    if (!bellBtn) return;
    var dropdownEl = bellBtn.closest('.dropdown');
    var menu = dropdownEl.querySelector('.dropdown-menu');
    var countBadge = document.getElementById('notificationCount');
    var markAllRead = document.getElementById('markAllRead');
    var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    async function markRead(id) {
        try {
            await fetch('/notifications/' + id + '/read', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                credentials: 'same-origin',
            });
        } catch (e) {}
    }

    function refreshCount() {
        var n = document.querySelectorAll('.notification-item[data-notification-read="0"]').length;
        if (countBadge) {
            countBadge.textContent = n;
            countBadge.style.display = n > 0 ? '' : 'none';
        }
        var ub = dropdownEl.querySelector('.s-panel-sub, .text-muted.small');
        // update the "N unread" line if present
        var unreadLine = dropdownEl.querySelector('li .text-muted.small');
        if (unreadLine && /unread/.test(unreadLine.textContent)) {
            unreadLine.textContent = n + ' unread';
        }
    }

    // ── Notification ringtone (Web Audio API beep, no audio file needed) ──
    var audioCtx = null;
    window.playNotifSound = function () {
        if (!audioCtx) {
            try { audioCtx = new (window.AudioContext || window.webkitAudioContext)(); } catch (e) { return; }
        }
        if (audioCtx.state === 'suspended') audioCtx.resume();
        var t = audioCtx.currentTime;
        var osc = audioCtx.createOscillator();
        var gain = audioCtx.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(880, t);
        osc.frequency.exponentialRampToValueAtTime(1320, t + 0.12);
        gain.gain.setValueAtTime(0.15, t);
        gain.gain.exponentialRampToValueAtTime(0.001, t + 0.25);
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start(t);
        osc.stop(t + 0.25);
    };

    menu.addEventListener('click', function (e) {
        var item = e.target.closest('.notification-item');
        if (!item) return;
        e.preventDefault();
        var id = item.getAttribute('data-notification-id');
        if (item.getAttribute('data-notification-read') === '0') {
            markRead(id).then(function () {
                item.classList.remove('fw-bold', 'bg-light');
                item.classList.add('text-muted');
                item.setAttribute('data-notification-read', '1');
                refreshCount();
                playNotifSound();
            });
        }
    });

    if (markAllRead) {
        markAllRead.addEventListener('click', function (e) {
            e.preventDefault();
            fetch('/notifications/read-all', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                credentials: 'same-origin',
            }).then(function () {
                document.querySelectorAll('.notification-item').forEach(function (it) {
                    it.classList.remove('fw-bold', 'bg-light');
                    it.classList.add('text-muted');
                    it.setAttribute('data-notification-read', '1');
                });
                refreshCount();
            });
        });
    }
})();
</script>
</body>
</html>



