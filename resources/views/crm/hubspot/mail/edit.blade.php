@extends('layouts.master')

@section('title', 'Edit Thread')

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h4 class="card-title mb-3">Edit Thread</h4>

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('crm.hubspot.mail.update', $thread) }}">
                @method('PUT')
                @include('crm.hubspot.mail._form', ['thread' => $thread])
                <div class="mt-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <a href="{{ route('crm.hubspot.mail.index') }}" class="btn btn-light">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection

