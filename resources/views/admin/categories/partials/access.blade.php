@php
    $selectedAccess = old('access_level', $selectedAccess ?? 'all_employees');
    $selectedUsers = array_map('intval', (array) old('user_ids', $selectedUsers ?? []));
    $accessLabels = [
        'private' => 'Only you',
        'link' => 'Anyone with link',
        'all_employees' => 'All employees',
    ];
    $accessDescriptions = [
        'private' => 'Restricts the folder so that only your account can open it, unless you explicitly add people in the box below.',
        'link' => "Makes the folder accessible to anyone who receives the direct URL, even if they aren't logged in or part of your organization.",
        'all_employees' => "Grants access to everyone within your company or organization's system.",
    ];
@endphp
@vite('resources/css/pages/admin-categories-partials-access.css')
<div class="{{ $wrapperClass ?? 'mb-3' }}">
    <div class="cat-access-card">
        <label class="cat-access-label" for="access_level">Access level <span class="text-muted fw-normal">Who can see this folder</span></label>
        <input type="hidden" id="accessLevelInput" name="access_level" value="{{ $selectedAccess }}">
        <button type="button" id="access_level" class="cat-access-btn" data-bs-toggle="modal" data-bs-target="#shareAccessModal" aria-label="Open share access settings">
            <span id="accessLevelLabel">{{ $accessLabels[$selectedAccess] ?? 'All employees' }}</span>
            <i class="bi bi-chevron-down" aria-hidden="true"></i>
        </button>
        <div class="cat-access-hint mt-2" id="accessLevelHint">{{ $accessLabels[$selectedAccess] ?? 'All employees' }}</div>
    </div>
</div>
<div class="modal fade" id="shareAccessModal" tabindex="-1" aria-labelledby="shareAccessModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:560px">
        <div class="modal-content p3-modal">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="shareAccessModalLabel"><i class="bi bi-share me-2" style="color:var(--brand)"></i>Share access</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-2" style="max-height:65vh;overflow-y:auto">
                <div class="cat-access-modal-heading">General Access Options</div>
                <p class="cat-access-help mb-2">You can select one main privacy level from the three radio buttons:</p>
                <div class="d-grid gap-2 mb-3">
                    @foreach($accessLabels as $value => $label)
                    <label class="cat-access-option">
                        <input type="radio" name="access_level_choice" value="{{ $value }}" @checked($selectedAccess === $value)>
                        <span>
                            <strong class="d-block">{{ $label }} <span class="cat-access-current" data-current-for="{{ $value }}" @if($selectedAccess !== $value) hidden @endif>(Currently Selected)</span></strong>
                            <small>{{ $accessDescriptions[$value] }}</small>
                        </span>
                    </label>
                    @endforeach
                </div>
                <div class="cat-access-modal-heading">Specific Employee Sharing</div>
                <ul class="cat-access-help mb-3 ps-3">
                    <li><strong>Also share with specific employees (optional):</strong> This box lets you grant access to individual users (such as Admin, DEN-EARL DE DIOS, or JANINE BALAYAN), even if you keep the general setting on Only you.</li>
                    <li><strong>Multi-select tip:</strong> As noted below the box, you can hold Ctrl (on Windows) or Cmd (on Mac) while clicking to highlight and select multiple names at once.</li>
                </ul>
                <label class="form-label small fw-semibold" for="sharedUserIds">Also share with specific employees <span class="text-muted fw-normal">(optional)</span></label>
                <select id="sharedUserIds" name="user_ids[]" class="form-select form-select-sm" multiple size="5">
                    @foreach($users as $u)
                    <option value="{{ $u->id }}" @selected(in_array($u->id, $selectedUsers, true))>{{ $u->name }} ({{ ucfirst($u->role) }})</option>
                    @endforeach
                </select>
                <div class="cat-access-people mt-2">Hold Ctrl/Cmd to select multiple employees.</div>
                <div class="cat-access-modal-heading mt-3 mb-1">Action Buttons</div>
                <div class="cat-access-help">
                    <div><strong>Apply sharing:</strong> Saves your selected permission changes.</div>
                    <div><strong>Cancel:</strong> Closes the window without saving any changes.</div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-p3" id="applyShareAccess">Apply sharing</button>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    var input = document.getElementById('accessLevelInput');
    var label = document.getElementById('accessLevelLabel');
    var hint = document.getElementById('accessLevelHint');
    var modal = document.getElementById('shareAccessModal');
    var apply = document.getElementById('applyShareAccess');
    var labels = @json($accessLabels);
    if (!input || !label || !hint || !modal || !apply) return;

    function currentChoice() {
        var checked = modal.querySelector('input[name="access_level_choice"]:checked');
        return checked ? checked.value : 'all_employees';
    }

    function syncBadges() {
        var value = currentChoice();
        modal.querySelectorAll('[data-current-for]').forEach(function (badge) {
            badge.hidden = badge.getAttribute('data-current-for') !== value;
        });
    }

    function sync(value) {
        input.value = value;
        label.textContent = labels[value] || labels.all_employees;
        hint.textContent = labels[value] || labels.all_employees;
    }

    modal.addEventListener('show.bs.modal', function () {
        modal.querySelectorAll('input[name="access_level_choice"]').forEach(function (radio) {
            radio.checked = radio.value === input.value;
        });
        syncBadges();
    });
    modal.addEventListener('change', function (e) {
        if (e.target && e.target.name === 'access_level_choice') syncBadges();
    });
    apply.addEventListener('click', function () {
        sync(currentChoice());
        var instance = bootstrap.Modal.getInstance(modal);
        if (instance) instance.hide();
    });
})();
</script>
