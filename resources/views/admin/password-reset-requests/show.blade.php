@extends('layouts.admin')

@section('settings-content')
@vite('resources/css/pages/admin-password-reset-requests-show.css')

<div class="admin-review-page">
    <a href="{{ route('notifications.index') }}" class="admin-review-back"><i class="bi bi-arrow-left me-1"></i>Back to notifications</a>

    <h1 class="p3-page-title admin-review-title">Password Reset Request</h1>
    <p class="admin-review-subtitle">Review the employee's password reset request and approve or decline it.</p>

    @if (session('status'))
        <div class="alert alert-success" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            {{ session('status') }}
        </div>
    @endif

    @if (session('warning'))
        <div class="alert alert-warning" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            {{ session('warning') }}
        </div>
    @endif

    <div class="admin-review-card">
        <div class="admin-review-row">
            <div class="admin-review-label">Employee ID</div>
            <div class="admin-review-value">{{ $request->employee_id }}</div>
        </div>
        <div class="admin-review-row">
            <div class="admin-review-label">Employee Name</div>
            <div class="admin-review-value">{{ $request->user?->name ?? '—' }}</div>
        </div>
        <div class="admin-review-row">
            <div class="admin-review-label">ID number</div>
            <div class="admin-review-value">{{ $request->user?->employee_id ?? '—' }}</div>
        </div>
        <div class="admin-review-row">
            <div class="admin-review-label">Reason</div>
            <div class="admin-review-value">{{ $request->reason }}</div>
        </div>
        <div class="admin-review-row">
            <div class="admin-review-label">Status</div>
            <div class="admin-review-value">
                <span class="admin-review-status {{ $request->status }}">{{ $request->status }}</span>
            </div>
        </div>
        <div class="admin-review-row">
            <div class="admin-review-label">Requested At</div>
            <div class="admin-review-value">{{ $request->created_at?->format('M d, Y h:i A') ?? '—' }}</div>
        </div>
        @if($request->reviewed_at)
        <div class="admin-review-row">
            <div class="admin-review-label">Reviewed At</div>
            <div class="admin-review-value">{{ $request->reviewed_at?->format('M d, Y h:i A') ?? '—' }}</div>
        </div>
        <div class="admin-review-row">
            <div class="admin-review-label">Reviewer</div>
            <div class="admin-review-value">{{ $request->reviewer?->name ?? '—' }}</div>
        </div>
        @endif
        @if($request->admin_note)
        <div class="admin-review-row">
            <div class="admin-review-label">Admin Note</div>
            <div class="admin-review-value">{{ $request->admin_note }}</div>
        </div>
        @endif

        @if($request->isPending())
        <div class="mt-3">
            <label for="admin_note" class="form-label fw-semibold" style="font-size:var(--fs-body);color:var(--ink-2)">Admin note (optional)</label>
            <textarea id="admin_note" name="admin_note" class="admin-note-input" placeholder="Add a note for the employee..."></textarea>
        </div>

        <div class="admin-review-actions">
            <form method="POST" action="{{ route('admin.password-reset-requests.approve', $request) }}" class="m-0 flex-fill">
                @csrf
                <input type="hidden" name="admin_note" id="approve_note">
                <button type="submit" class="btn btn-approve w-100" onclick="document.getElementById('approve_note').value = document.getElementById('admin_note').value;">
                    <i class="bi bi-check-lg me-1"></i>Approve
                </button>
            </form>
            <form method="POST" action="{{ route('admin.password-reset-requests.decline', $request) }}" class="m-0 flex-fill">
                @csrf
                <input type="hidden" name="admin_note" id="decline_note">
                <button type="submit" class="btn btn-decline w-100" onclick="document.getElementById('decline_note').value = document.getElementById('admin_note').value;">
                    <i class="bi bi-x-lg me-1"></i>Decline
                </button>
            </form>
        </div>
        @else
        <div class="mt-3 text-center">
            <span class="admin-review-status {{ $request->status }}">{{ $request->status }}</span>
            <p class="text-muted small mt-2">This request has been {{ $request->status }}.</p>
        </div>
        @endif
    </div>
</div>
@endsection