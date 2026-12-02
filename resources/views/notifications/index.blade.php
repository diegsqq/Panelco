@extends('layouts.app')

@section('content')
@vite('resources/css/pages/notifications-index.css')

<div class="nf-page">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <div>
            <h1 class="nf-hero-title" style="color:var(--ink);font-size:var(--fs-page);"><i class="bi bi-bell-fill me-2" style="color:var(--brand)"></i>Notifications</h1>
            <p class="nf-hero-sub" style="color:var(--ink-3);margin:0;">All your alerts, updates and activity in one place.</p>
        </div>
    </div>

    <div class="nf-toolbar">
        <div class="nf-filters">
            <button class="nf-filter active" data-filter="all">All <span class="nf-count" id="cAll">{{ count($notifications) }}</span></button>
            <button class="nf-filter" data-filter="unread">Unread <span class="nf-count" id="cUnread">{{ $unreadCount }}</span></button>
            <button class="nf-filter" data-filter="read">Read <span class="nf-count" id="cRead">{{ count($notifications) - $unreadCount }}</span></button>
            <button class="nf-btn primary" id="markAllReadPage" {{ $unreadCount === 0 ? 'disabled' : '' }} style="margin-left:.35rem;">
                <i class="bi bi-check2-all"></i> Mark all read
            </button>
        </div>
        <div class="nf-search">
            <i class="bi bi-search"></i>
            <input type="text" id="nfSearch" placeholder="Search notifications..." aria-label="Search notifications">
        </div>
    </div>

    <div id="nfContainer">
        @if(count($notifications) === 0)
            <div class="nf-empty">
                <div class="nf-empty-ico"><i class="bi bi-bell-slash"></i></div>
                <h5>No notifications yet</h5>
                <p>You're all caught up. New alerts will appear here.</p>
            </div>
        @else
            @php
                $groups = ['Today' => [], 'Yesterday' => [], 'Earlier' => []];
                foreach ($notifications as $n) {
                    try {
                        $d = \Carbon\Carbon::parse($n['created_at']);
                        if ($d->isToday()) $groups['Today'][] = $n;
                        elseif ($d->isYesterday()) $groups['Yesterday'][] = $n;
                        else $groups['Earlier'][] = $n;
                    } catch (\Throwable $e) {
                        $groups['Earlier'][] = $n;
                    }
                }
            @endphp
            @foreach($groups as $label => $items)
                @if(count($items) > 0)
                    <div class="nf-group" data-group="{{ $label }}">
                        <div class="nf-group-label">{{ $label }}</div>
                        <div class="nf-list">
                            @foreach($items as $n)
                                @php
                                    $isUnread = !($n['is_read'] ?? false);
                                    $meta = $n['metadata'] ?? [];
                                    $link = '#';
                                    $isAdminViewer = auth()->user()?->isAdmin() ?? false;
                                    if ($isAdminViewer && ($n['type'] ?? '') === 'password_reset_request' && isset($meta['password_reset_request_id'])) {
                                        try { $link = route('admin.password-reset-requests.show', ['passwordResetRequest' => $meta['password_reset_request_id']]); } catch (\Throwable $e) { $link = '#'; }
                                    }
                                    $icon = $n['icon'] ?? 'bi-bell';
                                    if (!str_starts_with($icon, 'bi-')) $icon = 'bi-' . ltrim($icon, 'bi-');
                                @endphp
                                <a href="{{ $link }}" class="nf-card {{ $isUnread ? 'unread' : '' }}"
                                   data-id="{{ $n['id'] }}" data-read="{{ $isUnread ? '0' : '1' }}"
                                   data-category="{{ $n['category'] ?? 'info' }}"
                                   data-search="{{ strtolower(($n['title'] ?? '') . ' ' . ($n['message'] ?? '')) }}">
                                    <div class="nf-icon {{ $n['category'] ?? 'info' }}">
                                        <i class="bi {{ $icon }}"></i>
                                        @if($isUnread)<span class="nf-dot"></span>@endif
                                    </div>
                                    <div class="nf-body">
                                        <div class="nf-row">
                                            <div style="min-width:0;flex:1 1 auto;">
                                                <div class="nf-title">{{ $n['title'] ?? 'Notification' }}</div>
                                                <div class="nf-msg">{{ $n['message'] ?? '' }}</div>
                                            </div>
                                            <div class="nf-actions-inline">
                                                @if($isUnread)
                                                    <button class="nf-act read" data-action="read" title="Mark as read" aria-label="Mark as read">
                                                        <i class="bi bi-check2"></i>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="nf-meta">
                                            <span class="nf-time"><i class="bi bi-clock"></i> {{ $n['readable_created_at'] ?? '' }}</span>
                                            @if($isUnread)
                                                <span class="nf-badge unread">Unread</span>
                                            @else
                                                <span class="nf-badge read">Read</span>
                                            @endif
                                            @if($isAdminViewer && ($n['type'] ?? '') === 'password_reset_request')
                                                <span class="nf-badge action"><i class="bi bi-arrow-right-short"></i> Action required</span>
                                            @endif
                                        </div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
            <div class="nf-empty d-none" id="nfNoResults">
                <div class="nf-empty-ico"><i class="bi bi-search"></i></div>
                <h5>No matches found</h5>
                <p>Try a different search or filter.</p>
            </div>
        @endif
    </div>
</div>

<div class="nf-toast" id="nfToast"><i class="bi bi-check-circle-fill"></i><span id="nfToastText">Done</span></div>

<div class="modal fade" id="nfDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width:520px;">
        <div class="modal-content" style="border-radius:var(--radius-lg);overflow:hidden;border:none;box-shadow:var(--shadow-2);">
            <div class="modal-header border-0 pb-0">
                <div class="d-flex align-items-center gap-2">
                    <div id="nfModalIcon" class="nf-icon primary" style="width:36px;height:36px;font-size:var(--fs-section);"></div>
                    <h5 class="modal-title fw-bold mb-0" id="nfModalTitle">Notification</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-2">
                <p class="mb-3" id="nfModalMsg" style="font-size:var(--fs-body);color:var(--ink-2);line-height:1.55;"></p>
                <div class="d-flex align-items-center gap-2 flex-wrap" id="nfModalMeta" style="font-size:var(--fs-meta);color:var(--ink-3);"></div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    var container = document.getElementById('nfContainer');
    var toast = document.getElementById('nfToast');
    var toastText = document.getElementById('nfToastText');

    // ── Notification ringtone: Web Audio API beep (no audio file needed) ──
    var nfAudioCtx = null;
    function playNotifSound() {
        if (!nfAudioCtx) {
            try { nfAudioCtx = new (window.AudioContext || window.webkitAudioContext)(); } catch (e) { return; }
        }
        if (nfAudioCtx.state === 'suspended') nfAudioCtx.resume();
        var t = nfAudioCtx.currentTime;
        // Double beep: 880Hz → 1320Hz, then 1100Hz → 1650Hz
        [880, 1100].forEach(function (f, i) {
            var tt = t + (i * 0.14);
            var osc = nfAudioCtx.createOscillator();
            var gain = nfAudioCtx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(f, tt);
            osc.frequency.exponentialRampToValueAtTime(f * 1.5, tt + 0.10);
            gain.gain.setValueAtTime(0.35, tt);
            gain.gain.exponentialRampToValueAtTime(0.001, tt + 0.22);
            osc.connect(gain);
            gain.connect(nfAudioCtx.destination);
            osc.start(tt);
            osc.stop(tt + 0.22);
        });
    }

    function showToast(msg) {
        toastText.textContent = msg;
        toast.classList.add('show');
        clearTimeout(toast._t);
        toast._t = setTimeout(function () { toast.classList.remove('show'); }, 2200);
    }

    function markRead(id) {
        return fetch('/notifications/' + id + '/read', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            credentials: 'same-origin',
        }).catch(function () {});
    }

    function updateCounts() {
        var cards = container.querySelectorAll('.nf-card');
        var unread = container.querySelectorAll('.nf-card[data-read="0"]').length;
        var total = cards.length;
        var read = total - unread;
        var sT = document.getElementById('statTotal');
        var sU = document.getElementById('statUnread');
        var sR = document.getElementById('statRead');
        if (sT) sT.textContent = total;
        if (sU) sU.textContent = unread;
        if (sR) sR.textContent = read;
        var cA = document.getElementById('cAll'); var cU = document.getElementById('cUnread'); var cR = document.getElementById('cRead');
        if (cA) cA.textContent = total;
        if (cU) cU.textContent = unread;
        if (cR) cR.textContent = read;
        var btn = document.getElementById('markAllReadPage');
        if (btn) btn.disabled = unread === 0;
    }

    function applyFilters() {
        var q = (document.getElementById('nfSearch')?.value || '').trim().toLowerCase();
        var filter = document.querySelector('.nf-filter.active')?.getAttribute('data-filter') || 'all';
        var cards = container.querySelectorAll('.nf-card');
        var shown = 0;
        cards.forEach(function (c) {
            var isUnread = c.getAttribute('data-read') === '0';
            var matchFilter = (filter === 'all') || (filter === 'unread' && isUnread) || (filter === 'read' && !isUnread);
            var matchSearch = !q || (c.getAttribute('data-search') || '').includes(q);
            var show = matchFilter && matchSearch;
            c.style.display = show ? '' : 'none';
            if (show) shown++;
        });
        // hide empty groups
        container.querySelectorAll('.nf-group').forEach(function (g) {
            var visible = g.querySelectorAll('.nf-card:not([style*="display: none"])').length;
            g.style.display = visible ? '' : 'none';
        });
        var noRes = document.getElementById('nfNoResults');
        if (noRes) {
            if (cards.length > 0 && shown === 0) noRes.classList.remove('d-none');
            else noRes.classList.add('d-none');
        }
    }

    // filter buttons
    container.closest('.nf-page').querySelectorAll('.nf-filter').forEach(function (btn) {
        btn.addEventListener('click', function () {
            container.closest('.nf-page').querySelectorAll('.nf-filter').forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            applyFilters();
        });
    });

    var searchInput = document.getElementById('nfSearch');
    if (searchInput) searchInput.addEventListener('input', applyFilters);

    // mark read via inline button or card click
    container.addEventListener('click', function (e) {
        var act = e.target.closest('[data-action="read"]');
        var card = e.target.closest('.nf-card');
        if (!card) return;
        var id = card.getAttribute('data-id');
        if (card.getAttribute('data-read') !== '0') return;
        // if clicking a link target, still mark read
        e.preventDefault();
        playNotifSound();
        markRead(id).then(function () {
            card.classList.remove('unread');
            card.setAttribute('data-read', '1');
            var dot = card.querySelector('.nf-dot');
            if (dot) dot.remove();
            var badge = card.querySelector('.nf-badge.unread');
            if (badge) { badge.classList.remove('unread'); badge.classList.add('read'); badge.textContent = 'Read'; }
            var btn = card.querySelector('[data-action="read"]');
            if (btn) btn.remove();
            updateCounts();
            applyFilters();
            showToast('Marked as read');
            // navigate or show details
            var href = card.getAttribute('href');
            if (href && href !== '#') window.location.href = href;
            else showModal(card);
        });
    });

    var markAll = document.getElementById('markAllReadPage');
    if (markAll) {
        markAll.addEventListener('click', function () {
            if (markAll.disabled) return;
            markAll.disabled = true;
            fetch('/notifications/read-all', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                credentials: 'same-origin',
            }).then(function () {
                container.querySelectorAll('.nf-card[data-read="0"]').forEach(function (c) {
                    c.classList.remove('unread');
                    c.setAttribute('data-read', '1');
                    var dot = c.querySelector('.nf-dot');
                    if (dot) dot.remove();
                    var badge = c.querySelector('.nf-badge.unread');
                    if (badge) { badge.classList.remove('unread'); badge.classList.add('read'); badge.textContent = 'Read'; }
                    var btn = c.querySelector('[data-action="read"]');
                    if (btn) btn.remove();
                });
                updateCounts();
                applyFilters();
                showToast('All notifications marked as read');
                markAll.disabled = false;
            });
        });
    }

    function showModal(card) {
        var title = card.querySelector('.nf-title')?.textContent?.trim() || 'Notification';
        var msg = card.querySelector('.nf-msg')?.textContent?.trim() || '';
        var meta = card.querySelector('.nf-meta')?.innerHTML || '';
        var iconWrap = card.querySelector('.nf-icon');
        var iconClass = iconWrap ? (iconWrap.querySelector('i')?.className || 'bi bi-bell') : 'bi bi-bell';
        var modalIcon = document.getElementById('nfModalIcon');
        if (modalIcon) {
            modalIcon.className = iconWrap ? iconWrap.className : 'nf-icon primary';
            modalIcon.innerHTML = '<i class="' + iconClass + '"></i>';
        }
        var t = document.getElementById('nfModalTitle');
        var m = document.getElementById('nfModalMsg');
        var mt = document.getElementById('nfModalMeta');
        if (t) t.textContent = title;
        if (m) m.textContent = msg;
        if (mt) mt.innerHTML = meta;
        if (window.bootstrap) {
            var modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('nfDetailModal'));
            modal.show();
        }
    }

    // show details for already-read cards with no link
    container.addEventListener('click', function (e) {
        if (e.target.closest('[data-action="read"]')) return;
        var card = e.target.closest('.nf-card');
        if (!card) return;
        if (card.getAttribute('data-read') !== '1') return;
        var href = card.getAttribute('href');
        if (href === '#') {
            e.preventDefault();
            showModal(card);
        }
    });

    applyFilters();

    // ringtone on load if there are unread notifications
    var unreadCards = container.querySelectorAll('.nf-card[data-read="0"]').length;
    if (unreadCards > 0) {
        try { playNotifSound(); } catch (e) {}
    }
})();
</script>
@endsection