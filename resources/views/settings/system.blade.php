@extends('layouts.settings')

@section('settings-content')
@php
    $me = auth()->user();
    $s = $settings ?? [];
    $val = fn (string $key, string $default = '') => $s[$key] ?? $default;
    $on = fn (string $key, string $default = '1') => $val($key, $default) === '1';
    $isAdmin = true;
@endphp
<div class="p3-page-title cfg-page-title">System</div>
<div class="cfg-page-sub">Settings that apply to everyone in P-ARCHIVE. Only administrators see this page.</div>

{{-- App Basics, AI Settings, Documents — moved from Settings > General --}}
<div class="d-flex align-items-center gap-2 mb-3 mt-4">
<span class="stat-icon" style="background:var(--brand-soft);color:var(--p3-navy)"><i class="bi bi-sliders"></i></span>
<div><div class="fw-semibold">System</div><small class="text-muted">App name, AI behavior, and document rules.</small></div>
</div>
<form method="POST" action="{{ route('settings.update') }}">
@csrf
@method('PUT')
<div class="row g-4 mb-1">
<div class="col-lg-6">
<div class="card card-p3 p-4 h-100">
<div class="d-flex align-items-center gap-2 mb-3">
<span class="stat-icon" style="background:var(--brand-soft);color:var(--p3-navy)"><i class="bi bi-window"></i></span>
<div><div class="fw-semibold">App basics</div><small class="text-muted">Name and contact shown across the system.</small></div>
</div>
<div class="row g-3">
<div class="col-md-8">
<label for="settingsAppName" class="form-label">App name</label>
<input id="settingsAppName" name="app_name" class="form-control" value="{{ old('app_name', $val('app_name', config('app.name'))) }}" required>
</div>
<div class="col-md-4">
<label for="settingsSupportEmail" class="form-label">Support email</label>
<input id="settingsSupportEmail" name="support_email" type="email" class="form-control" value="{{ old('support_email', $val('support_email')) }}" placeholder="it@panelco.gov.ph">
</div>
</div>
</div>
</div>

<div class="col-lg-6">
<div class="card card-p3 p-4 h-100">
<div class="d-flex align-items-center gap-2 mb-3">
<span class="stat-icon" style="background:var(--brand-soft);color:var(--p3-navy)"><i class="bi bi-robot"></i></span>
<div><div class="fw-semibold">AI settings</div><small class="text-muted">Model behavior and feature toggles.</small></div>
</div>
<div class="row g-3">
<div class="col-md-6">
<label for="settingsAiModel" class="form-label">Model override <span class="text-muted small">(blank = .env)</span></label>
<input id="settingsAiModel" name="ai_model" class="form-control" value="{{ old('ai_model', $val('ai_model')) }}" placeholder="gpt-4o-mini">
</div>
<div class="col-md-3">
<label for="settingsAiTemperature" class="form-label">Temperature</label>
<input id="settingsAiTemperature" name="ai_temperature" type="number" step="0.1" min="0" max="2" class="form-control" value="{{ old('ai_temperature', $val('ai_temperature', '0.2')) }}" required>
</div>
<div class="col-md-3">
<label for="settingsAiMaxTokens" class="form-label">Max tokens</label>
<input id="settingsAiMaxTokens" name="ai_max_tokens" type="number" min="64" max="8192" class="form-control" value="{{ old('ai_max_tokens', $val('ai_max_tokens', '1024')) }}" required>
</div>
<div class="col-12 d-flex flex-wrap gap-3 pt-1 align-items-center">
<label class="btn btn-sm p3-dept-pill" role="checkbox" tabindex="0" aria-checked="{{ $on('ai_chat_enabled') ? 'true' : 'false' }}" id="aiChatPill"><input type="checkbox" name="ai_chat_enabled" class="d-none" value="1" {{ $on('ai_chat_enabled') ? 'checked' : '' }}><i class="bi bi-chat-dots me-1"></i>Lightning AI</label>
<label class="btn btn-sm p3-dept-pill" role="checkbox" tabindex="0" aria-checked="{{ $on('ai_autofill_enabled') ? 'true' : 'false' }}" id="aiAutofillPill"><input type="checkbox" name="ai_autofill_enabled" class="d-none" value="1" {{ $on('ai_autofill_enabled') ? 'checked' : '' }}><i class="bi bi-magic me-1"></i>Upload Autofill</label>
<label class="btn btn-sm p3-dept-pill" role="checkbox" tabindex="0" aria-checked="{{ $on('ai_suggest_enabled') ? 'true' : 'false' }}" id="aiSuggestPill"><input type="checkbox" name="ai_suggest_enabled" class="d-none" value="1" {{ $on('ai_suggest_enabled') ? 'checked' : '' }}><i class="bi bi-tags me-1"></i>Category Suggestions</label>
<small id="aiToggleStatus" class="d-none text-success" style="font-size:var(--fs-meta)"></small>
</div>
</div>
</div>
</div>

<div class="col-lg-6">
<div class="card card-p3 p-4 h-100">
<div class="d-flex align-items-center gap-2 mb-3">
<span class="stat-icon" style="background:var(--brand-soft);color:var(--p3-navy)"><i class="bi bi-cloud-arrow-up"></i></span>
<div><div class="fw-semibold">Documents</div><small class="text-muted">Upload limits and cleanup rules.</small></div>
</div>
<div class="row g-3">
<div class="col-md-4">
<label for="settingsUploadMaxKb" class="form-label">Max upload (KB) <span class="text-muted small">(max 1 GB)</span></label>
<input id="settingsUploadMaxKb" name="upload_max_kb" type="number" min="1024" max="1048576" step="1024" class="form-control" value="{{ old('upload_max_kb', $val('upload_max_kb', '1048576')) }}" required>
</div>
<div class="col-md-8">
<label for="settingsAllowedExtensions" class="form-label">Allowed file types <span class="text-muted small">(comma-separated)</span></label>
<input id="settingsAllowedExtensions" name="allowed_extensions" class="form-control" value="{{ old('allowed_extensions', $val('allowed_extensions', 'pdf,docx,txt,png,jpg,jpeg')) }}" required>
</div>
<div class="col-md-6">
<label for="settingsFailedCleanupDays" class="form-label">Auto-Delete Failed Docs (days)</label>
<input id="settingsFailedCleanupDays" name="failed_cleanup_days" type="number" min="0" class="form-control" value="{{ old('failed_cleanup_days', $val('failed_cleanup_days', '0')) }}" required>
<small class="text-muted">0 = never delete.</small>
</div>
</div>
</div>
</div>
</div>

<div class="d-flex gap-2 mt-3">
<button class="btn btn-outline-success px-4"><i class="bi bi-check-lg me-1"></i>Save settings</button>
<a href="{{ route('settings.preferences') }}" class="btn btn-outline-secondary px-4">Reset</a>
</div>
</form>

{{-- Session & audit retention --}}
<div class="row g-4 mb-1 mt-1">
<div class="col-lg-6">
<div class="card card-p3 p-4 h-100">
<div class="d-flex align-items-center gap-2 mb-3">
<span class="stat-icon" style="background:var(--brand-soft);color:var(--p3-navy)"><i class="bi bi-hourglass-split"></i></span>
<div><div class="fw-semibold">Session and audit retention</div><small class="text-muted">Idle sign-out window and how long audit logs are kept.</small></div>
</div>
@if($isAdmin)
<form method="POST" action="{{ route('settings.retention') }}">
@csrf
@method('PUT')
<div class="row g-3">
<div class="col-md-6">
<label class="form-label">Session timeout (minutes)</label>
<div class="input-group"><span class="input-group-text"><i class="bi bi-clock"></i></span>
<input name="session_timeout_minutes" type="number" min="5" max="1440" class="form-control" value="{{ old('session_timeout_minutes', $val('session_timeout_minutes', config('session.lifetime'))) }}" required></div>
<small class="text-muted">5 – 1440 minutes. Users are signed out after this idle period.</small>
</div>
<div class="col-md-6">
<label class="form-label">Audit log retention (days)</label>
<div class="input-group"><span class="input-group-text"><i class="bi bi-journal-text"></i></span>
<input name="audit_retention_days" type="number" min="1" max="3650" class="form-control" value="{{ old('audit_retention_days', $val('audit_retention_days', '90')) }}" required></div>
<small class="text-muted">1 – 3650 days. Older audit entries are purged automatically.</small>
</div>
</div>
<button class="btn btn-outline-success mt-3 px-4"><i class="bi bi-check-lg me-1"></i>{{ __('settings.save') }}</button>
</form>
@else
<div class="row g-3">
<div class="col-md-6">
<label class="form-label">Session timeout (minutes)</label>
<input type="number" class="form-control" value="{{ $val('session_timeout_minutes', '120') }}" disabled>
</div>
<div class="col-md-6">
<label class="form-label">Audit log retention (days)</label>
<input type="number" class="form-control" value="{{ $val('audit_retention_days', '90') }}" disabled>
</div>
</div>
<div class="p3-security-note mt-3"><i class="bi bi-lock-fill me-1"></i>Only admins can change retention settings.</div>
@endif
</div>
</div>
</div>


<script>
(function () {
    // AI feature pills: toggle + save instantly via AJAX (no "Save settings" click needed).
    var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            || document.querySelector('input[name="_token"]')?.value
            || '';
    var statusEl = document.getElementById('aiToggleStatus');
    var pills = document.querySelectorAll('label.p3-dept-pill[role="checkbox"]');

    function save() {
        var body = new FormData();
        body.append('ai_chat_enabled',     document.querySelector('input[name="ai_chat_enabled"]')?.checked     ? '1' : '0');
        body.append('ai_autofill_enabled', document.querySelector('input[name="ai_autofill_enabled"]')?.checked ? '1' : '0');
        body.append('ai_suggest_enabled',  document.querySelector('input[name="ai_suggest_enabled"]')?.checked  ? '1' : '0');
        body.append('_token', csrf);

        fetch('{{ route('settings.ai-toggles') }}', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: body
        }).then(function (r) { return r.json(); }).then(function (data) {
            if (statusEl) {
                statusEl.textContent = data.ok ? 'Saved ✓' : 'Save failed';
                statusEl.classList.remove('text-danger');
                statusEl.classList.remove('d-none');
                setTimeout(function () { statusEl.classList.add('d-none'); }, 2000);
            }
        }).catch(function () {
            if (statusEl) {
                statusEl.textContent = 'Save failed — check connection';
                statusEl.classList.add('text-danger');
                statusEl.classList.remove('d-none');
            }
        });
    }

    pills.forEach(function (pill) {
        var input = pill.querySelector('input[type="checkbox"]');
        if (!input) return;
        function sync() { pill.setAttribute('aria-checked', input.checked ? 'true' : 'false'); }
        sync();

        pill.addEventListener('click', function () {
            input.checked = !input.checked;
            sync();
            save();
        });
        pill.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                input.checked = !input.checked;
                sync();
                save();
            }
        });
    });
})();
</script>
@endsection
