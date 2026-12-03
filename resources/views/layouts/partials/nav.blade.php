@php
    $me = auth()->user();
    // Counts only where they ask for action; hidden when zero.
    $reviewCount = $me->isManager()
        ? \App\Models\Document::visibleTo($me)
            ->where('processing_status', 'completed')
            ->where('classification_review_status', 'pending')
            ->where(fn ($q) => $q->whereNotNull('suggested_category_id')->orWhereNotNull('suggested_department_id'))
            ->count()
        : 0;
    $failedCount = \App\Models\Document::visibleTo($me)->where('processing_status', 'failed')->count();

    $sections = [
        null => [
            ['route' => 'dashboard', 'active' => ['dashboard', 'home'], 'icon' => 'grid-1x2', 'label' => __('nav.dashboard')],
            ['route' => 'documents.library', 'active' => ['documents.library', 'folders.show', 'documents.preview', 'documents.edit', 'documents.edit-content'], 'icon' => 'folder', 'label' => __('nav.library')],
            ['route' => 'documents.upload', 'active' => ['documents.upload'], 'icon' => 'cloud-arrow-up', 'label' => __('nav.upload')],
            ['route' => 'chat.index', 'active' => ['chat.*'], 'icon' => 'lightning-charge', 'label' => __('nav.lightning')],
        ],
        __('nav.work') => array_values(array_filter([
            $me->isManager() ? ['route' => 'documents.classification-reviews', 'active' => ['documents.classification-reviews'], 'icon' => 'check2-square', 'label' => __('nav.review_queue'), 'count' => $reviewCount] : null,
            ['route' => 'queue.index', 'active' => ['queue.index'], 'icon' => 'arrow-repeat', 'label' => __('nav.processing'), 'count' => $failedCount, 'countTitle' => __('nav.failed')],
            $me->isManager() ? ['route' => 'documents.trash', 'active' => ['documents.trash'], 'icon' => 'trash3', 'label' => __('nav.recycle_bin')] : null,
        ])),
    ];
    if ($me->isAdmin()) {
        $sections[__('nav.admin')] = [
            ['route' => 'admin.users.index', 'active' => ['admin.users.*', 'admin.password-reset-requests.*'], 'icon' => 'people', 'label' => __('nav.users')],
            ['route' => 'admin.departments.index', 'active' => ['admin.departments.*'], 'icon' => 'diagram-3', 'label' => __('nav.departments')],
            ['route' => 'admin.categories.index', 'active' => ['admin.categories.*'], 'icon' => 'tags', 'label' => __('nav.categories')],
            ['route' => 'admin.documents.retention-review', 'active' => ['admin.documents.retention-review'], 'icon' => 'hourglass-split', 'label' => __('nav.retention')],
            ['route' => 'admin.audit-logs.index', 'active' => ['admin.audit-logs.*'], 'icon' => 'journal-text', 'label' => __('nav.audit_log')],
            ['route' => 'admin.system-health.index', 'active' => ['admin.system-health.*'], 'icon' => 'heart-pulse', 'label' => __('nav.system_health')],
            ['route' => 'documents.storage-usage', 'active' => ['documents.storage-usage'], 'icon' => 'hdd', 'label' => __('nav.storage')],
        ];
    }
    $footer = [
        ['route' => 'help', 'active' => ['help'], 'icon' => 'question-circle', 'label' => __('nav.help')],
        ['route' => 'settings.index', 'active' => ['settings.*'], 'icon' => 'gear', 'label' => __('nav.settings')],
    ];
@endphp

@if($me->must_change_password)
<div class="p3-nav flex-grow-1 px-2 pt-3">
    <p class="p3-meta mb-2">Choose a new password to open the rest of P-ARCHIVE.</p>
    <button type="button" class="btn btn-sm btn-outline-secondary w-100" onclick="document.getElementById('logout-form').submit()">Sign out</button>
    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
</div>
@else
<nav class="nav flex-column flex-grow-1 p3-nav" id="p3Nav">
    @foreach($sections as $heading => $items)
        @if($heading)
            <div class="p3-nav-heading">{{ $heading }}</div>
        @endif
        @foreach($items as $item)
            @php $isActive = request()->routeIs(...$item['active']); @endphp
            <a class="nav-link {{ $isActive ? 'active' : '' }}" @if($isActive) aria-current="page" @endif href="{{ route($item['route']) }}">
                <span class="nav-ico"><i class="bi bi-{{ $item['icon'] }}"></i></span>
                <span class="flex-grow-1 text-truncate">{{ $item['label'] }}</span>
                @if(($item['count'] ?? 0) > 0)
                    <span class="p3-nav-count" title="{{ $item['countTitle'] ?? '' }}">{{ $item['count'] }}</span>
                @endif
            </a>
        @endforeach
    @endforeach
</nav>
<div class="mt-auto pt-3 p3-nav">
    @foreach($footer as $item)
        @php $isActive = request()->routeIs(...$item['active']); @endphp
        <a class="nav-link {{ $isActive ? 'active' : '' }}" @if($isActive) aria-current="page" @endif href="{{ route($item['route']) }}">
            <span class="nav-ico"><i class="bi bi-{{ $item['icon'] }}"></i></span>{{ $item['label'] }}
        </a>
    @endforeach
    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
</div>
@endif
