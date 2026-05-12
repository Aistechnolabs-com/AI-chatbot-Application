@extends('layouts.master')

@section('title', 'Edit Lead')

@section('content')
<div class="content-wrapper">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Edit Lead</h4>
                    <div class="card-tools">
                        <a href="{{ route('crm.leads.show', $lead) }}" class="btn-info btn">
                            <i class="mdi mdi-eye"></i> View
                        </a>
                        <a href="{{ route('crm.leads.index') }}" class="btn-secondary btn">
                            <i class="mdi mdi-arrow-left"></i> Back to Leads
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <form action="{{ route('crm.leads.update', $lead) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="client_id">Client *</label>
                                    <select class="form-select @error('client_id') is-invalid @enderror" id="client_id" name="client_id" required>
                                        <option value="">Select Client</option>
                                        @foreach($clients as $client)
                                            <option value="{{ $client->id }}" {{ old('client_id', $lead->client_id) == $client->id ? 'selected' : '' }}>
                                                {{ $client->full_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('client_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="status">Status *</label>
                                    <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" required>
                                        @foreach($statuses as $status)
                                            <option value="{{ $status }}" {{ old('status', $lead->status) == $status ? 'selected' : '' }}>
                                                {{ ucfirst(str_replace('_', ' ', $status)) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('status')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="project_summary">Project Summary</label>
                            <textarea class="form-control @error('project_summary') is-invalid @enderror"
                                      id="project_summary" name="project_summary" rows="6"
                                      placeholder="Describe the project, requirements, timeline, budget, etc...">{{ old('project_summary', $lead->project_summary) }}</textarea>
                            @error('project_summary')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="source_id">Source *</label>
                            <select class="form-select @error('source_id') is-invalid @enderror" id="source_id" name="source_id" required>
                                <option value="">Select Source</option>
                                @foreach($sources as $source)
                                    <option value="{{ $source->id }}" {{ old('source_id', $lead->source_id) == $source->id ? 'selected' : '' }}>
                                        {{ $source->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('source_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="mdi mdi-content-save"></i> Update Lead
                            </button>
                            <a href="{{ route('crm.leads.show', $lead) }}" class="btn btn-secondary">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
