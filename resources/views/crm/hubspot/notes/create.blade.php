@extends('layouts.master')

@section('title', 'Create Note')

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h4 class="card-title mb-3">Create Note</h4>

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('crm.hubspot.notes.store') }}">
                @include('crm.hubspot.notes._form', [
                    'note' => new \App\Models\CrmNote(),
                    'selectedContactId' => $selectedContactId ?? null
                ])
                <div class="mt-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Create Note</button>
                    <a href="{{ route('crm.hubspot.notes.index') }}" class="btn btn-light">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection

