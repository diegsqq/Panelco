@extends('layouts.app')

@section('content')
@vite('resources/css/pages/help-index.css')

<div class="hp-page">
    <div class="hp-hero">
        <div class="hp-hero-inner">
            <div class="hp-hero-ico"><i class="bi bi-question-circle-fill"></i></div>
            <div>
                <h1 class="hp-hero-title">Help &amp; Support</h1>
                <p class="hp-hero-sub">Find answers, manage your account, and get the most out of P-ARCHIVE.</p>
            </div>
        </div>
        <div class="hp-hero-chips">
            <span class="hp-chip"><i class="bi bi-person"></i> Account</span>
            <span class="hp-chip"><i class="bi bi-file-earmark-text"></i> Documents</span>
            <span class="hp-chip"><i class="bi bi-bell"></i> Notifications</span>
            <span class="hp-chip"><i class="bi bi-lightning-charge-fill"></i> Lightning AI</span>
        </div>
    </div>

    <div class="hp-section">
        <div class="hp-section-head">
            <div>
                <h2 class="hp-section-title"><i class="bi bi-compass-fill"></i>Quick links</h2>
                <p class="hp-section-sub">Jump to the most common tasks and pages.</p>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-6 col-lg-4">
                <div class="hp-card">
                    <div class="hp-card-head">
                        <div class="hp-card-ico account"><i class="bi bi-person"></i></div>
                        <div>
                            <h3 class="hp-card-title">Account</h3>
                            <p class="hp-card-sub">Profile, password &amp; preferences</p>
                        </div>
                    </div>
                    <ul class="hp-link-list">
                        <li><a class="hp-link" href="{{ route('settings.index') }}"><i class="bi bi-person-circle"></i>Profile and personal details<span class="hp-link-arrow"><i class="bi bi-arrow-right"></i></span></a></li>
                        <li><a class="hp-link" href="{{ route('settings.security') }}"><i class="bi bi-shield-lock"></i>Password and security<span class="hp-link-arrow"><i class="bi bi-arrow-right"></i></span></a></li>
                        <li><a class="hp-link" href="{{ route('settings.preferences') }}"><i class="bi bi-palette"></i>Appearance and theme<span class="hp-link-arrow"><i class="bi bi-arrow-right"></i></span></a></li>
                    </ul>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="hp-card">
                    <div class="hp-card-head">
                        <div class="hp-card-ico documents"><i class="bi bi-file-earmark-text"></i></div>
                        <div>
                            <h3 class="hp-card-title">Documents</h3>
                            <p class="hp-card-sub">Upload, organize &amp; manage</p>
                        </div>
                    </div>
                    <ul class="hp-link-list">
                        <li><a class="hp-link" href="{{ route('documents.upload') }}"><i class="bi bi-cloud-arrow-up-fill"></i>Upload a document<span class="hp-link-arrow"><i class="bi bi-arrow-right"></i></span></a></li>
                        <li><a class="hp-link" href="{{ route('documents.library') }}"><i class="bi bi-folder-fill"></i>Browse document library<span class="hp-link-arrow"><i class="bi bi-arrow-right"></i></span></a></li>
                        <li><a class="hp-link" href="{{ route('documents.trash') }}"><i class="bi bi-trash3"></i>Recycle bin<span class="hp-link-arrow"><i class="bi bi-arrow-right"></i></span></a></li>
                    </ul>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="hp-card">
                    <div class="hp-card-head">
                        <div class="hp-card-ico notifications"><i class="bi bi-bell"></i></div>
                        <div>
                            <h3 class="hp-card-title">Notifications</h3>
                            <p class="hp-card-sub">Alerts, updates &amp; activity</p>
                        </div>
                    </div>
                    <ul class="hp-link-list">
                        <li><a class="hp-link" href="{{ route('notifications.index') }}"><i class="bi bi-bell-fill"></i>View all notifications<span class="hp-link-arrow"><i class="bi bi-arrow-right"></i></span></a></li>
                        <li><a class="hp-link" href="{{ route('notifications.index') }}"><i class="bi bi-bag-check"></i>Password reset requests<span class="hp-link-arrow"><i class="bi bi-arrow-right"></i></span></a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    @can('admin')
    <div class="hp-section">
        <div class="hp-section-head">
            <div>
                <h2 class="hp-section-title"><i class="bi bi-shield-lock-fill"></i>Administration</h2>
                <p class="hp-section-sub">Admin-only tools for managing the system.</p>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-md-6 col-lg-4">
                <div class="hp-card">
                    <div class="hp-card-head">
                        <div class="hp-card-ico admin"><i class="bi bi-people"></i></div>
                        <div>
                            <h3 class="hp-card-title">Users</h3>
                            <p class="hp-card-sub">Manage accounts &amp; roles</p>
                        </div>
                    </div>
                    <ul class="hp-link-list">
                        <li><a class="hp-link" href="{{ route('admin.users.index') }}"><i class="bi bi-people"></i>Manage users<span class="hp-link-arrow"><i class="bi bi-arrow-right"></i></span></a></li>
                        <li><a class="hp-link" href="{{ route('notifications.index') }}"><i class="bi bi-bag-check"></i>Password reset requests<span class="hp-link-arrow"><i class="bi bi-arrow-right"></i></span></a></li>
                    </ul>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="hp-card">
                    <div class="hp-card-head">
                        <div class="hp-card-ico admin"><i class="bi bi-journal-text"></i></div>
                        <div>
                            <h3 class="hp-card-title">Audit &amp; Logs</h3>
                            <p class="hp-card-sub">Track system activity</p>
                        </div>
                    </div>
                    <ul class="hp-link-list">
                        <li><a class="hp-link" href="{{ route('admin.audit-logs.index') }}"><i class="bi bi-journal-text"></i>Audit logs<span class="hp-link-arrow"><i class="bi bi-arrow-right"></i></span></a></li>
                        <li><a class="hp-link" href="{{ route('admin.system-health.index') }}"><i class="bi bi-heart-pulse"></i>System health<span class="hp-link-arrow"><i class="bi bi-arrow-right"></i></span></a></li>
                    </ul>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="hp-card">
                    <div class="hp-card-head">
                        <div class="hp-card-ico admin"><i class="bi bi-gear"></i></div>
                        <div>
                            <h3 class="hp-card-title">Configuration</h3>
                            <p class="hp-card-sub">Categories, departments &amp; retention</p>
                        </div>
                    </div>
                    <ul class="hp-link-list">
                        <li><a class="hp-link" href="{{ route('admin.categories.index') }}"><i class="bi bi-tags"></i>Categories<span class="hp-link-arrow"><i class="bi bi-arrow-right"></i></span></a></li>
                        <li><a class="hp-link" href="{{ route('admin.departments.index') }}"><i class="bi bi-diagram-3"></i>Departments<span class="hp-link-arrow"><i class="bi bi-arrow-right"></i></span></a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    @endcan

    <div class="hp-cta">
        <div class="hp-cta-ico"><i class="bi bi-chat-right-text"></i></div>
        <h5>Still need help?</h5>
        <p>Contact your system administrator or ask Lightning AI for instant answers about your documents.</p>
        <a href="{{ route('chat.index') }}" class="btn btn-primary px-4" style="border-radius:var(--radius-lg);"><i class="bi bi-lightning-charge-fill me-1"></i>Ask Lightning AI</a>
    </div>
</div>
@endsection
