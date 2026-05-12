@extends('layouts.master')

@section('title', 'Edit ' . $config['label'])

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h4 class="card-title mb-3">Edit {{ $config['label'] }}</h4>

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('crm.hubspot.settings.options.update', [$optionType, $option->id]) }}">
                @csrf
                @method('PUT')
                @include('crm.hubspot.settings.options._form', [
                    'option' => $option,
                    'companies' => $companies,
                    'departments' => $departments,
                ])
                <div class="mt-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Save</button>
                    <a href="{{ route('crm.hubspot.settings.options.index', $optionType) }}" class="btn btn-light">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection

