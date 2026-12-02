@extends('layouts.app')

@section('body-class', 'p3-no-scroll')
@section('full-screen', true)
@section('full-screen-col', 'col-12')

@section('content')

<div style="position:relative;display:flex;flex-direction:column;height:100vh;overflow:hidden;background:var(--canvas)">
    <div style="flex:1 1 auto;min-height:0;width:100%;position:relative">
        <div id="onlyofficeEditor" style="width:100%;height:100%"></div>

        @unless($readOnly ?? false)
        {{--
            Back button positioned in the grey canvas gutter, left of the white
            document page. OnlyOffice toolbar+ribbon is ~110px tall. The left
            icon strip (page thumbnails etc.) is ~26px wide. We place the button
            at left:30px so it sits just past the icon strip, vertically centred
            in the canvas area below the toolbar.

            calc(110px + (100vh - 110px) / 2)  ≈  vertical centre of the canvas.
        --}}
        <a href="{{ route('documents.preview', $document) }}"
           id="p3BackBtn"
           title="Back to preview"
           aria-label="Back to preview">
            <i class="bi bi-arrow-left"></i>
            <span>Back</span>
        </a>
        @endunless
    </div>
</div>

@vite('resources/css/pages/documents-onlyoffice.css')

<script src="{{ $editorScript }}"></script>
<script>
(function () {
    var target = document.getElementById('onlyofficeEditor');
    if (typeof DocsAPI === 'undefined') {
        // Server-side detail goes to the console for IT; users get a plain message.
        console.warn('ONLYOFFICE Document Server not reachable at {{ config('onlyoffice.url') }}');
        target.innerHTML = '<div style="padding:2rem;text-align:center">The document editor is offline right now. Ask IT to start it, or <a href="{{ route('documents.download', $document) }}">download the file</a>.</div>';
        return;
    }
    var config = @json($config);
    config.token = @json($configToken);
    new DocsAPI.DocEditor('onlyofficeEditor', config);
})();
</script>

@endsection
