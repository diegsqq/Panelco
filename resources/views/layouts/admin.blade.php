@extends('layouts.app')

{{-- Admin pages sit in the main layout; their links are in the sidebar's Admin section. --}}
@section('content')
<div class="p3-admin-page @hasSection('form-page') p3-form-page @endif">
    @yield('settings-content')
</div>
@endsection
