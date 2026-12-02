@props(['title', 'description' => null])
{{-- Standard page header (audit P2-3): one title size and colour, optional one-line description, actions on the right. --}}
<header {{ $attributes->merge(['class' => 'p3-page-header']) }}>
    <div class="min-w-0">
        <h1 class="p3-page-title">{{ $title }}</h1>
        @if($description)
            <p class="p3-page-desc">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="p3-page-actions">{{ $actions }}</div>
    @endisset
</header>
