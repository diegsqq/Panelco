@extends('layouts.app')

@section('content')
@vite('resources/css/pages/home.css')

<div class="p3-dash" id="p3Dashboard">

    {{-- ── Header (audit P3-1): what's waiting, not a greeting ── --}}
    @php
        $fileIcon = function ($file) {
            $mime = $file->mime_type ?? '';
            return str_contains($mime, 'pdf') ? ['bi-file-earmark-pdf-fill', 'var(--danger)']
                : (str_contains($mime, 'word') ? ['bi-file-earmark-word-fill', '#2b579a']
                : (str_starts_with($mime, 'image/') ? ['bi-file-earmark-image-fill', 'var(--brand)']
                : (str_contains($mime, 'text') ? ['bi-file-earmark-text-fill', 'var(--ink-3)']
                : ['bi-file-earmark-fill', 'var(--ink-3)'])));
        };
        $fileSize = fn ($file) => $file->file_size >= 1048576 ? number_format($file->file_size / 1048576, 1).' MB' : number_format($file->file_size / 1024, 0).' KB';
    @endphp
    <x-page-header title="Dashboard">
        <x-slot:actions>
            <a href="{{ route('chat.index') }}" class="btn btn-outline-secondary"><i class="bi bi-lightning-charge me-1" aria-hidden="true"></i>Ask Lightning AI</a>
            <a href="{{ route('documents.upload') }}" class="btn btn-success"><i class="bi bi-cloud-arrow-up me-1" aria-hidden="true"></i>Upload</a>
        </x-slot:actions>
    </x-page-header>

    {{-- ── Suggested folders (audit P3-3): the busiest folders this user can open, as one collapsible row of cards ── --}}
    @if($topFolders->isNotEmpty())
        <details class="dash-folders" open>
            <summary class="dash-folders-head"><h2 class="wd-section-title mb-0">Suggested folders</h2></summary>
            <div class="dash-folder-row">
                @foreach($topFolders as $folder)
                    <div class="dash-folder">
                        <i class="bi bi-folder-fill dash-folder-ico" aria-hidden="true"></i>
                        <a class="dash-folder-link stretched-link" href="{{ route('folders.show', $folder->category_id) }}">
                            <span class="dash-folder-name" title="{{ $folder->category_name }}">{{ $folder->category_name }}</span>
                            <span class="dash-folder-meta tabular">{{ number_format($folder->total) }} {{ \Illuminate\Support\Str::plural('document', $folder->total) }}</span>
                        </a>
                        <div class="dropdown dash-folder-menu">
                            <button type="button" class="dash-folder-more" data-bs-toggle="dropdown" aria-expanded="false" aria-label="More actions for {{ $folder->category_name }}"><i class="bi bi-three-dots-vertical" aria-hidden="true"></i></button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="{{ route('folders.show', $folder->category_id) }}"><i class="bi bi-folder2-open me-2" aria-hidden="true"></i>Open</a></li>
                                <li><a class="dropdown-item" href="{{ route('documents.library', ['category_id' => $folder->category_id]) }}"><i class="bi bi-funnel me-2" aria-hidden="true"></i>Show in Library</a></li>
                            </ul>
                        </div>
                    </div>
                @endforeach
            </div>
        </details>
    @endif

    <div class="row g-4">
        {{-- ── Recent activity (audit P3-4): one list with Mine / Shared with me ── --}}
        <section class="col-xl-8 wd-section" aria-labelledby="wdRecentTitle">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                <h2 class="wd-section-title mb-0" id="wdRecentTitle">Recent activity</h2>
            </div>
            <div class="p3-tabs" role="tablist" aria-label="Recent activity">
                <button type="button" class="p3-tab active border-0" role="tab" aria-selected="true" data-recent-tab="mine">Mine</button>
                <button type="button" class="p3-tab border-0 bg-transparent" role="tab" aria-selected="false" data-recent-tab="shared">Shared with me</button>
            </div>
            @foreach(['mine' => $recentMine, 'shared' => $recentShared] as $key => $list)
                <div class="p3-list" data-recent-panel="{{ $key }}" role="tabpanel" @if($key !== 'mine') hidden @endif>
                    @forelse($list as $file)
                        @php [$ico, $col] = $fileIcon($file); $cat = $file->category?->name ?? $file->suggestedCategory?->name; @endphp
                        <a class="p3-list-row text-decoration-none" href="{{ route('documents.edit-content', $file) }}">
                            <i class="bi {{ $ico }}" style="color:{{ $col }};font-size:var(--fs-section)" aria-hidden="true"></i>
                            <span class="p3-list-main">
                                <span class="p3-list-title d-block p3-truncate" title="{{ $file->display_title }}">{{ $file->display_title }}</span>
                                <span class="p3-meta d-block p3-truncate">{{ $cat ?? 'No folder' }} · {{ $key === 'shared' ? ($file->uploader?->name ?? 'Unknown') : $fileSize($file) }}</span>
                            </span>
                            <span class="p3-meta text-nowrap tabular">{{ $file->updated_at?->format('d M Y') }}</span>
                        </a>
                    @empty
                        <div class="p3-list-empty">{{ $key === 'mine' ? 'You have not uploaded anything yet. Upload a document to see it here.' : 'Nothing has been shared with you yet.' }}</div>
                    @endforelse
                </div>
            @endforeach
        </section>

        <div class="col-xl-4 d-flex flex-column gap-4">
            {{-- ── Uploads per month: layered "wave" area chart. The front wave is the data: a monotone curve through every
                 month (no overshoot, so it never shows a value that isn't there). The two waves behind it are copies stretched up from the baseline
                 for depth only. One series, so no legend; the visually hidden table below is the screen-reader view. ── --}}
            @php
                $trend = $monthlyUploads->values();
                $last = $trend->count() - 1;
                $rough = max(1, $maxMonthlyUploads) / 4;
                $mag = 10 ** floor(log10($rough));
                $step = max(1, collect([1, 2, 5, 10])->map(fn ($f) => $f * $mag)->first(fn ($s) => $s >= $rough));
                $yMax = $step * 4;
                $pt = fn ($i, $v) => [$last ? round($i / $last * 100, 2) : 50, round(100 - $v / $yMax * 100, 2)];

                // Monotone cubic (Fritsch–Carlson) path through the points.
                $pts = $trend->map(fn ($m, $i) => $pt($i, $m['count']))->all();
                $n = count($pts);
                $wave = $n ? 'M'.$pts[0][0].','.$pts[0][1] : '';
                if ($n > 1) {
                    $d = [];
                    for ($k = 0; $k < $n - 1; $k++) {
                        $d[$k] = ($pts[$k + 1][1] - $pts[$k][1]) / ($pts[$k + 1][0] - $pts[$k][0]);
                    }
                    $tan = [$d[0]];
                    for ($k = 1; $k < $n - 1; $k++) {
                        $tan[$k] = $d[$k - 1] * $d[$k] <= 0 ? 0 : ($d[$k - 1] + $d[$k]) / 2;
                    }
                    $tan[$n - 1] = $d[$n - 2];
                    for ($k = 0; $k < $n - 1; $k++) {
                        if ($d[$k] == 0) { $tan[$k] = $tan[$k + 1] = 0; continue; }
                        $a = $tan[$k] / $d[$k]; $b = $tan[$k + 1] / $d[$k];
                        if ($a * $a + $b * $b > 9) { $t = 3 / sqrt($a * $a + $b * $b); $tan[$k] = $t * $a * $d[$k]; $tan[$k + 1] = $t * $b * $d[$k]; }
                    }
                    for ($k = 0; $k < $n - 1; $k++) {
                        $h = ($pts[$k + 1][0] - $pts[$k][0]) / 3;
                        $wave .= sprintf(' C%.2f,%.2f %.2f,%.2f %.2f,%.2f',
                            $pts[$k][0] + $h, $pts[$k][1] + $tan[$k] * $h,
                            $pts[$k + 1][0] - $h, $pts[$k + 1][1] - $tan[$k + 1] * $h,
                            $pts[$k + 1][0], $pts[$k + 1][1]);
                    }
                }
                $waveArea = $wave.' L100,100 L0,100 Z';
            @endphp
            <section class="wd-section" aria-labelledby="dashTrendTitle">
                <h2 class="wd-section-title mb-2" id="dashTrendTitle">Uploads, last 6 months</h2>
                <div class="dash-card">
                    <div class="dash-trend-stats">
                        <div class="dash-trend-stat">
                            <span class="dash-trend-lbl"><span class="dash-swatch" aria-hidden="true"></span>Total</span>
                            <span class="dash-trend-val tabular">{{ number_format($trend->sum('count')) }}<small>uploads</small></span>
                        </div>
                        <div class="dash-trend-stat">
                            <span class="dash-trend-lbl"><span class="dash-swatch" aria-hidden="true"></span>{{ $trend->last()['label'] ?? 'This month' }}</span>
                            <span class="dash-trend-val tabular">{{ number_format($trend->last()['count'] ?? 0) }}<small>uploads</small></span>
                        </div>
                    </div>
                    <div class="dash-area" aria-hidden="true">
                        <div class="dash-area-y tabular">
                            @foreach([4, 3, 2, 1, 0] as $k)<span>{{ number_format($step * $k) }}</span>@endforeach
                        </div>
                        <div class="dash-area-plot">
                            <div class="dash-area-grid">@foreach(range(0, 4) as $k)<span></span>@endforeach</div>
                            <svg class="dash-area-svg" viewBox="0 0 100 100" preserveAspectRatio="none" focusable="false">
                                <defs>
                                    <linearGradient id="dashAreaFill" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0" class="dash-area-stop-top"/>
                                        <stop offset="1" class="dash-area-stop-bottom"/>
                                    </linearGradient>
                                    <linearGradient id="dashWaveBack" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0" class="dash-wave-stop-top"/>
                                        <stop offset="1" class="dash-wave-stop-bottom"/>
                                    </linearGradient>
                                </defs>
                                <g class="dash-wave dash-wave-far" transform="translate(3 100) scale(1 1.22) translate(0 -100)"><path d="{{ $waveArea }}" fill="url(#dashWaveBack)"/><path d="{{ $wave }}" class="dash-wave-edge"/></g>
                                <g class="dash-wave dash-wave-mid" transform="translate(1.5 100) scale(1 1.1) translate(0 -100)"><path d="{{ $waveArea }}" fill="url(#dashWaveBack)"/><path d="{{ $wave }}" class="dash-wave-edge"/></g>
                                <path d="{{ $waveArea }}" fill="url(#dashAreaFill)"/>
                                <path d="{{ $wave }}" class="dash-area-line"/>
                            </svg>
                            @foreach($trend as $i => $m)
                                @php [$x, $y] = $pt($i, $m['count']); @endphp
                                <div class="dash-area-hit" style="--x: {{ $x }}%; --y: {{ $y }}%">
                                    <span class="dash-area-cross"></span>
                                    <span class="dash-area-dot"></span>
                                    <span class="dash-area-tip"><b>{{ $m['label'] }}</b><span><i class="dash-swatch"></i>Uploads <b class="tabular">{{ number_format($m['count']) }}</b></span></span>
                                    <span class="dash-area-x">{{ $m['label'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <table class="visually-hidden">
                        <caption>Documents uploaded per month</caption>
                        <thead><tr><th scope="col">Month</th><th scope="col">Uploads</th></tr></thead>
                        <tbody>
                            @foreach($monthlyUploads as $m)<tr><th scope="row">{{ $m['label'] }}</th><td>{{ $m['count'] }}</td></tr>@endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- ── Team activity: latest actions on documents this user can open ── --}}
            <section class="wd-section" aria-labelledby="dashFeedTitle">
                <h2 class="wd-section-title mb-2" id="dashFeedTitle">Team activity</h2>
                <div class="p3-list">
                    @forelse($recentActivity->take(6) as $event)
                        <a class="p3-list-row text-decoration-none" href="{{ route('documents.edit-content', $event['document']) }}">
                            <span class="dash-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::of($event['actor'])->explode(' ')->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('') }}</span>
                            <span class="p3-list-main p3-truncate">
                                <span class="p3-list-title">{{ $event['actor'] }}</span>
                                <span class="text-body-secondary">{{ \Illuminate\Support\Str::lcfirst($event['action']) }}</span>
                                <span class="p3-list-title">{{ $event['document']->display_title }}</span>
                            </span>
                            <span class="p3-meta text-nowrap">{{ $event['created_at']->diffForHumans(short: true) }}</span>
                        </a>
                    @empty
                        <div class="p3-list-empty">No activity yet.</div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>

    <div class="row g-4">
        {{-- ── Most opened: views and downloads across documents this user can open ── --}}
        <section class="col-lg-6 wd-section d-flex flex-column" aria-labelledby="dashTopDocsTitle">
            <h2 class="wd-section-title mb-2" id="dashTopDocsTitle">Most opened</h2>
            <div class="p3-list flex-grow-1">
                @forelse($mostAccessedDocuments as $i => $row)
                    @php [$ico, $col] = $fileIcon($row['document']); @endphp
                    <a class="p3-list-row text-decoration-none" href="{{ route('documents.edit-content', $row['document']) }}">
                        <span class="dash-rank tabular">{{ $i + 1 }}</span>
                        <span class="dash-ico"><i class="bi {{ $ico }}" style="color:{{ $col }}" aria-hidden="true"></i></span>
                        <span class="p3-list-main p3-list-title p3-truncate" title="{{ $row['document']->display_title }}">{{ $row['document']->display_title }}</span>
                        <span class="p3-meta text-nowrap tabular">{{ number_format($row['access_count']) }} {{ \Illuminate\Support\Str::plural('open', $row['access_count']) }}</span>
                    </a>
                @empty
                    <div class="p3-list-empty">No document has been opened yet.</div>
                @endforelse
            </div>
        </section>

        {{-- ── Recent Lightning AI chats ── --}}
        <section class="col-lg-6 wd-section d-flex flex-column" aria-labelledby="dashChatsTitle">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                <h2 class="wd-section-title mb-0" id="dashChatsTitle">Recent chats</h2>
                <a href="{{ route('chat.index') }}" class="small">New chat</a>
            </div>
            <div class="p3-list flex-grow-1">
                @forelse($recentConversations as $c)
                    <a class="p3-list-row text-decoration-none" href="{{ route('chat.show', $c) }}">
                        <span class="dash-ico"><i class="bi bi-lightning-charge" aria-hidden="true"></i></span>
                        <span class="p3-list-main p3-list-title p3-truncate" title="{{ $c->title }}">{{ $c->title ?: 'Untitled chat' }}</span>
                        <span class="p3-meta text-nowrap">{{ $c->updated_at?->diffForHumans(short: true) }}</span>
                    </a>
                @empty
                    <div class="p3-list-empty">No chats yet. Ask Lightning AI about your documents.</div>
                @endforelse
            </div>
        </section>
    </div>

</div>

{{-- ── Right-click create menu ── --}}
<div class="wd-ctx" id="wdContextMenu" aria-hidden="true">
    <div class="wd-ctx-panel wd-ctx-main" role="menu" aria-label="Create menu">
        <button type="button" class="wd-ctx-item" role="menuitem" data-wd-action="new-folder" title="Creates a new empty folder to organize your files.">
            <span class="wd-ctx-ico"><i class="bi bi-folder-plus"></i></span><span class="wd-ctx-label">New folder</span><span class="wd-ctx-key">Alt+C then F</span>
        </button>
        <button type="button" class="wd-ctx-item" role="menuitem" data-wd-action="file-upload" title="Lets you pick individual files from your computer to save in Google Drive.">
            <span class="wd-ctx-ico"><i class="bi bi-file-earmark-arrow-up"></i></span><span class="wd-ctx-label">File upload</span><span class="wd-ctx-key">Alt+C then U</span>
        </button>
        <button type="button" class="wd-ctx-item" role="menuitem" data-wd-action="folder-upload" title="Lets you upload an entire folder and all of its contents at once.">
            <span class="wd-ctx-ico"><i class="bi bi-folder-symlink"></i></span><span class="wd-ctx-label">Folder upload</span><span class="wd-ctx-key">Alt+C then I</span>
        </button>
    </div>
</div>

{{-- ── New folder modal ── --}}
<div class="modal fade" id="wdNewFolderModal" tabindex="-1" aria-labelledby="wdNewFolderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:440px;width:calc(100% - 2rem)">
        <div class="modal-content p3-modal">
            <form method="POST" action="{{ route('categories.store') }}">
                @csrf
                <input type="hidden" name="redirect_to" value="dashboard">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="wdNewFolderModalLabel"><i class="bi bi-folder-plus me-2 dash-brand" aria-hidden="true"></i>New folder</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body pt-2">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="wdNewFolderName">Folder name</label>
                        <input id="wdNewFolderName" name="name" class="form-control" maxlength="255" placeholder="e.g. Maintenance" required autofocus>
                    </div>
                    <div class="mb-1">
                        <label class="form-label fw-semibold" for="wdNewFolderParent">Inside <span class="text-muted fw-normal">(optional)</span></label>
                        <select id="wdNewFolderParent" name="parent_id" class="form-select">
                            <option value="">— Top level —</option>
                            @foreach($categories as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4"><i class="bi bi-check-lg me-1"></i>Create folder</button>
                </div>
            </form>
        </div>
    </div>
</div>



{{-- ── Password reset approved popup ── --}}
@php
    $approvedResetNotification = null;
    if (auth()->check()) {
        $approvedResetNotification = auth()->user()->unreadNotifications()->where('type', 'password_reset_approved')->first();
    }
@endphp
@if($approvedResetNotification)
<div class="modal fade" id="passwordResetPopup" tabindex="-1" aria-labelledby="passwordResetPopupLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
        <div class="modal-content" style="border-radius:var(--radius-lg);overflow:hidden;">
            <div class="modal-header" style="background:var(--brand-ink);color:#fff;border:0;">
                <h5 class="modal-title" id="passwordResetPopupLabel"><i class="bi bi-check-circle-fill me-2"></i>Password reset approved</h5>
            </div>
            <div class="modal-body text-center py-4">
                <div class="mb-3">
                    <i class="bi bi-key-fill" style="font-size:3rem;color:var(--brand-ink);"></i>
                </div>
                <p class="fw-semibold mb-3">Your password has been reset to the default.</p>
                <div class="card border-0 bg-light p-3 mb-3" style="border-radius:var(--radius-lg);">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small">Login ID</span>
                        <span class="fw-bold" style="font-size:var(--fs-section);color:var(--brand-ink);">{{ auth()->user()->employee_id }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted small">Default Password</span>
                        <span class="fw-bold" style="font-size:var(--fs-section);color:var(--brand-ink);">P@55w0rd</span>
                    </div>
                </div>
                <p class="text-muted small mb-0">Please change your password after logging in for security.</p>
            </div>
            <div class="modal-footer border-0 justify-content-center">
                <button type="button" class="btn btn-success px-4" data-bs-dismiss="modal" id="passwordResetPopupClose">
                    <i class="bi bi-check-lg me-1"></i>Got it
                </button>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    var modal = new bootstrap.Modal(document.getElementById('passwordResetPopup'));
    modal.show();
    document.getElementById('passwordResetPopupClose').addEventListener('click', function () {
        fetch('/notifications/{{ $approvedResetNotification->id }}/read', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'), 'Accept': 'application/json' },
            credentials: 'same-origin',
        });
    });
})();
</script>
@endif

<script>
(function () {
    var strip = document.querySelector('.wd-folders');
    if (!strip) return;
    function update() {
        // no-op hint removed
    }
    strip.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
})();
</script>

<script>
(function () {
    document.querySelectorAll('.wd-slider-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = document.querySelector(btn.getAttribute('data-target'));
            if (!target) return;
            var dir = parseInt(btn.getAttribute('data-dir'), 10);
            var scrollAmount = target.clientWidth * 0.8;
            target.scrollBy({ left: dir * scrollAmount, behavior: 'smooth' });
        });
    });

    // Disable slider buttons at scroll boundaries
    document.querySelectorAll('.wd-folders, .wd-recents').forEach(function (strip) {
        var parent = strip.parentElement;
        if (!parent) return;
        var leftBtn = parent.querySelector('.wd-slider-btn[data-dir="-1"]');
        var rightBtn = parent.querySelector('.wd-slider-btn[data-dir="1"]');
        if (!leftBtn || !rightBtn) return;

        function updateButtons() {
            var atStart = strip.scrollLeft <= 1;
            var atEnd = strip.scrollLeft + strip.clientWidth >= strip.scrollWidth - 4;
            leftBtn.disabled = atStart;
            rightBtn.disabled = atEnd;
        }
        strip.addEventListener('scroll', updateButtons, { passive: true });
        window.addEventListener('resize', updateButtons);
        updateButtons();
    });
})();
</script>

<script>
(function () {
    var dash = document.getElementById('p3Dashboard');
    var menu = document.getElementById('wdContextMenu');
    var folderModalEl = document.getElementById('wdNewFolderModal');
    var folderModal = folderModalEl && window.bootstrap ? new bootstrap.Modal(folderModalEl) : null;
    var uploadUrl = @json(route('documents.upload'));
    var folderUrl = @json(route('categories.create'));
    var chordArmed = false;
    var chordTimer = null;

    if (!dash || !menu) return;

    function closeMenu() {
        menu.classList.remove('open');
        menu.setAttribute('aria-hidden', 'true');
    }

    function openMenu(x, y) {
        menu.classList.add('open');
        menu.setAttribute('aria-hidden', 'false');
        menu.style.left = x + 'px';
        menu.style.top = y + 'px';
    }

    function isTyping(el) {
        return !!el && (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA' || el.tagName === 'SELECT' || el.isContentEditable);
    }

    function runAction(action) {
        closeMenu();
        switch (action) {
            case 'new-folder':
                if (folderModal) folderModal.show();
                else window.location.href = folderUrl;
                break;
            case 'file-upload':
                window.location.href = uploadUrl;
                break;
            case 'folder-upload':
                window.location.href = uploadUrl + '?mode=folder';
                break;
        }
    }

    dash.addEventListener('contextmenu', function (e) {
        e.preventDefault();
        openMenu(e.clientX, e.clientY);
    });

    document.addEventListener('contextmenu', function (e) {
        if (!menu.contains(e.target) && !dash.contains(e.target)) closeMenu();
    });

    document.addEventListener('click', function (e) {
        if (menu.classList.contains('open') && !menu.contains(e.target)) closeMenu();
    });

    menu.addEventListener('click', function (e) {
        var item = e.target.closest('[data-wd-action]');
        if (!item) return;
        e.preventDefault();
        e.stopPropagation();
        runAction(item.getAttribute('data-wd-action'));
    });

    window.addEventListener('scroll', closeMenu, true);
    window.addEventListener('resize', closeMenu);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeMenu();
            return;
        }
        if (chordArmed) {
            var chord = { KeyF: 'new-folder', KeyU: 'file-upload', KeyI: 'folder-upload' };
            var action = chord[e.code];
            chordArmed = false;
            clearTimeout(chordTimer);
            if (action && !isTyping(e.target)) {
                e.preventDefault();
                runAction(action);
                return;
            }
        }
        if (e.altKey && e.code === 'KeyC' && !isTyping(e.target)) {
            chordArmed = true;
            clearTimeout(chordTimer);
            chordTimer = setTimeout(function () { chordArmed = false; }, 3000);
        }
    });

    folderModalEl && folderModalEl.addEventListener('show.bs.modal', function () {
        var input = document.getElementById('wdNewFolderName');
        if (input) setTimeout(function () { input.focus(); }, 120);
    });
})();
</script>


<script>
(function () {
    var tabs = document.querySelectorAll('[data-recent-tab]');
    tabs.forEach(function (t) {
        t.addEventListener('click', function () {
            tabs.forEach(function (o) {
                var on = o === t;
                o.classList.toggle('active', on);
                o.classList.toggle('bg-transparent', !on);
                o.setAttribute('aria-selected', on);
            });
            document.querySelectorAll('[data-recent-panel]').forEach(function (p) {
                p.hidden = p.getAttribute('data-recent-panel') !== t.getAttribute('data-recent-tab');
            });
        });
    });
})();
</script>
@endsection
