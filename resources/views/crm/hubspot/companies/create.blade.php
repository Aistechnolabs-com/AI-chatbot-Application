@extends('layouts.master')

@section('title', 'Create Company')

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h4 class="card-title mb-3">Create Company</h4>

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('crm.hubspot.companies.store') }}">
                @include('crm.hubspot.companies._form', ['crmCompany' => new \App\Models\CrmCompany()])
                <div class="mt-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Create Company</button>
                    <a href="{{ route('crm.hubspot.companies.index') }}" class="btn btn-light">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection

