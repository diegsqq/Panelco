@extends('layouts.app')
@section('content')
@php
    $mb = fn ($bytes) => number_format($bytes / 1024 / 1024, 2) . ' MB';
    $max = max(1, (int) $usage->max('total_bytes'));
@endphp
<div class="p3-form-page">
    <x-page-header title="Storage" :description="'Total stored: ' . $mb($total) . ' across ' . $usage->sum('document_count') . ' documents with a department.'" />

    <div class="card card-p3 p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table mb-0 align-middle">
                <thead>
                    <tr>
                        <th scope="col">Department</th>
                        <th scope="col" class="text-end" style="width:7rem">Documents</th>
                        <th scope="col" class="text-end" style="width:8rem">Size</th>
                        <th scope="col" style="width:40%"><span class="visually-hidden">Share of the largest department</span></th>
                    </tr>
                </thead>
                <tbody>
                @foreach($usage as $row)
                    <tr>
                        <td>{{ $row->name }}</td>
                        <td class="text-end tabular">{{ $row->document_count }}</td>
                        <td class="text-end tabular">{{ $mb($row->total_bytes) }}</td>
                        <td>
                            <div class="p3-bar" role="img" aria-label="{{ round($row->total_bytes / $max * 100) }}% of the largest department">
                                <span style="width:{{ max($row->total_bytes > 0 ? 1 : 0, round($row->total_bytes / $max * 100)) }}%"></span>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
