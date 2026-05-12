@extends('layouts.master')

@section('title', 'Note Details')

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="card-title mb-0">Note Details</h4>
                <a href="{{ route('crm.hubspot.notes.index') }}" class="btn btn-light">Back</a>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <strong>Title:</strong>
                    <div>{{ $note->title }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Contact:</strong>
                    @php
                        $contactName = trim(($note->contact?->first_name ?? '') . ' ' . ($note->contact?->last_name ?? ''));
                    @endphp
                    <div>{{ $contactName ?: ($note->contact?->email ?? '—') }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Company:</strong>
                    <div>{{ $note->company?->company_name ?? '—' }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Department:</strong>
                    <div>{{ $note->department?->department_name ?? '—' }}</div>
                </div>
                <div class="col-md-12">
                    <strong>Description:</strong>
                    <div>{{ $note->description ?? '—' }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection

