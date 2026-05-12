@extends('layouts.master')

@section('title', 'Log Call')

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h4 class="card-title mb-3">Log Call</h4>

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('crm.hubspot.calls.store') }}">
                @include('crm.hubspot.calls._form', ['call' => new \App\Models\CrmCall()])
                <div class="mt-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Save Call</button>
                    <a href="{{ route('crm.hubspot.calls.index') }}" class="btn btn-light">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection

