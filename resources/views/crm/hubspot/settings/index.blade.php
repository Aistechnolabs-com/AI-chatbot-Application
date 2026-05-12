@extends('layouts.master')

@section('title', 'CRM Settings')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="card-title mb-1">CRM Settings</h4>
            <p class="text-muted mb-0">Manage CRM settings</p>
        </div>
    </div>

    <div class="row g-3">
        @foreach($optionGroups as $group => $options)
            <div class="col-lg-4 col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="card-title">{{ $group }}</h6>
                        @if(!empty($options))
                            <ul class="list-unstyled mb-0">
                                @foreach($options as $type => $label)
                                    <li class="mb-2">
                                        <a href="{{ route('crm.hubspot.settings.options.index', $type) }}"
                                            class="text-decoration-none">
                                            {{ $label }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-muted mb-0">No configurable dropdown options yet.</p>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection

