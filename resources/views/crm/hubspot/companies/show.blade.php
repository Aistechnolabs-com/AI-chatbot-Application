@extends('layouts.master')

@section('title', 'Company Details')

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="card-title mb-0">Company Details</h4>
                <a href="{{ route('crm.hubspot.companies.index') }}" class="btn btn-light">Back</a>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <strong>Name:</strong>
                    <div>{{ $company->name }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Domain:</strong>
                    <div>{{ $company->domain ?? '—' }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Owner:</strong>
                    <div>{{ $company->owner?->name ?? '—' }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Location:</strong>
                    <div>{{ $company->city ?? '—' }} {{ $company->state_region ? ', '.$company->state_region : '' }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Employees:</strong>
                    <div>{{ $company->employees_count ?? '—' }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Annual Revenue:</strong>
                    <div>{{ $company->annual_revenue ?? '—' }}</div>
                </div>
                <div class="col-md-12">
                    <strong>Description:</strong>
                    <div>{{ $company->description ?? '—' }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection

