@extends('layouts.master')

@section('title', 'Ticket Details')

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="card-title mb-0">Ticket Details</h4>
                <a href="{{ route('crm.hubspot.tickets.index') }}" class="btn btn-light">Back</a>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <strong>Name:</strong>
                    <div>{{ $ticket->name }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Pipeline:</strong>
                    <div>{{ $ticket->pipeline?->label ?? '—' }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Status:</strong>
                    <div>{{ $ticket->statusOption?->label ?? '—' }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Owner:</strong>
                    <div>{{ $ticket->owner?->name ?? '—' }}</div>
                </div>
                <div class="col-md-12">
                    <strong>Description:</strong>
                    <div>{{ $ticket->description ?? '—' }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection

