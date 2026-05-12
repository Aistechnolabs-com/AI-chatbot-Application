@extends('layouts.master')

@section('title', $source->name)

@section('content')
<div class="content-wrapper">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">{{ $source->name }}</h4>
                    <div class="card-tools">
                        <a href="{{ route('crm.sources.edit', $source) }}" class="btn-warning btn">
                            <i class="mdi mdi-pencil"></i> Edit
                        </a>
                        <a href="{{ route('crm.sources.index') }}" class="btn-secondary btn">
                            <i class="mdi mdi-arrow-left"></i> Back to Sources
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <h5>Source Information</h5>
                            <table class="table table-borderless">
                                <tr>
                                    <td width="150"><strong>Name:</strong></td>
                                    <td>{{ $source->name }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Type:</strong></td>
                                    <td>
                                        <span class="badge badge-info">
                                            {{ ucfirst(str_replace('_', ' ', $source->type)) }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Platform:</strong></td>
                                    <td>
                                        @if($source->platform)
                                            <span class="badge badge-secondary">{{ ucfirst($source->platform) }}</span>
                                        @else
                                            <span class="text-muted">Not specified</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Status:</strong></td>
                                    <td>
                                        <span class="badge badge-{{ $source->is_active ? 'success' : 'secondary' }}">
                                            {{ $source->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Created:</strong></td>
                                    <td>{{ $source->created_at->format('F d, Y \a\t g:i A') }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Updated:</strong></td>
                                    <td>{{ $source->updated_at->format('F d, Y \a\t g:i A') }}</td>
                                </tr>
                            </table>

                            @if($source->description)
                            <h5 class="mt-4">Description</h5>
                            <div class="card bg-light">
                                <div class="card-body">
                                    {{ $source->description }}
                                </div>
                            </div>
                            @endif
                        </div>

                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6 class="card-title">Quick Stats</h6>
                                    <div class="row text-center">
                                        <div class="col-12">
                                            <h4 class="text-primary">{{ $source->lead_count }}</h4>
                                            <small class="text-muted">Total Leads</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
