@extends('layouts.master')

@section('title', $module . ' - ' . ucfirst($action))

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h4 class="card-title mb-2">{{ $module }} - {{ ucfirst($action) }}</h4>

            @if(session('status'))
                <div class="alert alert-info mt-3">{{ session('status') }}</div>
            @endif

            @if(!empty($recordId))
                <p class="text-muted mb-3">Record ID: {{ $recordId }}</p>
            @endif

            <p class="text-muted mb-4">
                This screen is a placeholder. CRUD workflows will be wired to the new CRM models next.
            </p>

            <a href="{{ route('crm.hubspot.index') }}" class="btn btn-outline-secondary">
                Back to HubSpot CRM
            </a>
        </div>
    </div>
@endsection

