@extends('layouts.app')

@section('content')
@vite('resources/css/pages/auth-passwords-request-reset.css')

<div class="reset-request-page">
    <div class="reset-request-frame">
        <div class="reset-request-header">
            <a href="{{ route('login') }}" class="reset-request-back"><i class="bi bi-arrow-left me-1"></i>Back to sign in</a>
            <a href="#" id="resetBell" class="reset-request-bell" aria-label="Notifications"><i class="bi bi-bell-fill"></i></a>
            <div class="reset-request-brand">
                <img src="{{ asset('images/logo.png') }}" alt="PANELCO III logo">
                <span>P-ARCHIVE<small>PANELCO III</small></span>
            </div>
            <h1 class="reset-request-title">Forgot your password?</h1>
            <p class="reset-request-subtitle">Enter your Employee ID and explain why you need a password reset. An administrator will review your request.</p>
        </div>

        <div class="reset-request-form">
            @if (session('status'))
                <div class="alert alert-success" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <strong>Request failed.</strong>
                    @foreach($errors->all() as $msg)
                        <span class="d-block mt-1 small">{{ $msg }}</span>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('password.reset.request.store') }}">
                @csrf
                <div class="mb-3">
                    <label for="employee_id" class="form-label">Employee ID</label>
                    <input id="employee_id" type="text" class="form-control @error('employee_id') is-invalid @enderror" name="employee_id" value="{{ old('employee_id') }}" required autofocus placeholder="00000" maxlength="5" pattern="[0-9]{5}" inputmode="numeric">
                    @error('employee_id')<span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>@enderror
                </div>
                <div class="mb-3">
                    <label for="reason" class="form-label">Reason for password reset</label>
                    <textarea id="reason" class="form-control @error('reason') is-invalid @enderror" name="reason" required maxlength="1000" placeholder="Please explain why you need a password reset...">{{ old('reason') }}</textarea>
                    @error('reason')<span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>@enderror
                    <small class="text-muted">Please provide a detailed reason so the administrator can verify your identity.</small>
                </div>
                <button type="submit" class="btn reset-request-submit">Submit request <i class="bi bi-send me-1"></i></button>
            </form>

        </div>

        <div class="reset-request-help">
            <i class="bi bi-info-circle me-1"></i> Need help? Contact your administrator at <strong>admin@panelco3.local</strong>.
        </div>
    </div>
</div>

<div class="reset-status-toast" id="resetStatusToast">
    <div class="rst-ico" id="resetStatusIcon"><i class="bi bi-bell-fill"></i></div>
    <div class="rst-body">
        <div class="rst-title" id="resetStatusTitle">Notifications</div>
        <div class="rst-msg" id="resetStatusMsg">Enter your Employee ID, then click the bell to check your request status.</div>
    </div>
    <button type="button" class="rst-close" id="resetStatusClose" aria-label="Close"><i class="bi bi-x-lg"></i></button>
</div>

@vite('resources/css/pages/auth-passwords-request-reset-2.css')

<script>
document.addEventListener('DOMContentLoaded', function () {
    var bell = document.getElementById('resetBell');
    var toast = document.getElementById('resetStatusToast');
    var title = document.getElementById('resetStatusTitle');
    var msg = document.getElementById('resetStatusMsg');
    var icon = document.getElementById('resetStatusIcon');
    var closeBtn = document.getElementById('resetStatusClose');
    var empInput = document.getElementById('employee_id');

    function showToast(t, m, type) {
        title.textContent = t;
        msg.textContent = m;
        if (type === 'approved') {
            icon.style.background = 'var(--brand-soft)'; icon.style.color = 'var(--brand)';
            icon.innerHTML = '<i class="bi bi-check-circle-fill"></i>';
        } else if (type === 'declined') {
            icon.style.background = 'var(--danger-soft)'; icon.style.color = 'var(--danger)';
            icon.innerHTML = '<i class="bi bi-x-circle-fill"></i>';
        } else if (type === 'pending') {
            icon.style.background = 'var(--warn-soft)'; icon.style.color = 'var(--warn)';
            icon.innerHTML = '<i class="bi bi-hourglass-split"></i>';
        } else {
            icon.style.background = 'var(--info-soft)'; icon.style.color = 'var(--info)';
            icon.innerHTML = '<i class="bi bi-bell-fill"></i>';
        }
        toast.classList.add('show');
        clearTimeout(toast._t);
        toast._t = setTimeout(function () { toast.classList.remove('show'); }, 6000);
    }

    if (closeBtn) closeBtn.addEventListener('click', function () { toast.classList.remove('show'); });

    if (bell) {
        bell.addEventListener('click', function (e) {
            e.preventDefault();
            var empId = (empInput && empInput.value ? empInput.value.trim() : '');
            if (!empId || empId.length !== 4) {
                showToast('Notifications', 'Enter your 4-digit Employee ID first, then click the bell.', 'info');
                return;
            }
            fetch('{{ route('password.reset.request.status') }}?employee_id=' + encodeURIComponent(empId), {
                headers: { 'Accept': 'application/json' }
            }).then(function (r) { return r.json(); }).then(function (data) {
                if (data.status === 'approved') {
                    showToast('Request Approved', 'Your password was reset. Get the temporary password from your email or your administrator, then sign in. You will be asked to choose a new one.', 'approved');
                } else if (data.status === 'declined') {
                    showToast('Request Declined', data.admin_note ? ('Your request was declined: ' + data.admin_note) : 'Your password reset request was declined by the administrator.', 'declined');
                } else if (data.status === 'pending') {
                    showToast('Request Pending', 'Your password reset request is still under review by an administrator.', 'pending');
                } else {
                    showToast('No Request Found', 'No password reset request found for this Employee ID.', 'info');
                }
            }).catch(function () {
                showToast('Error', 'Could not fetch notification status. Please try again.', 'info');
            });
        });
    }
});
</script>
@endsection