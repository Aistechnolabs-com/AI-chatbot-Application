@extends('layouts.master')

@section('title', 'Call Details')

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="card-title mb-0">Call Details</h4>
                <a href="{{ route('crm.hubspot.calls.index') }}" class="btn btn-light">Back</a>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <strong>Subject:</strong>
                    <div>{{ $call->subject ?? '—' }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Owner:</strong>
                    <div>{{ $call->owner?->name ?? '—' }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Direction:</strong>
                    <div>{{ $call->direction ?? '—' }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Outcome:</strong>
                    <div>{{ $call->outcome ?? '—' }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Started At:</strong>
                    <div>{{ $call->started_at?->format('M d, Y H:i') ?? '—' }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Duration:</strong>
                    <div>{{ $call->duration_seconds ?? '—' }} seconds</div>
                </div>
                <div class="col-md-12">
                    <strong>Notes:</strong>
                    <div>{{ $call->notes ?? '—' }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection

