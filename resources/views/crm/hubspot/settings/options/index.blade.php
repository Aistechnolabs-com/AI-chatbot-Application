@extends('layouts.master')

@section('title', $config['label'] . ' Options')

@section('content')
    @php
        $companyMap = $companies->pluck('company_name', 'id');
        $departmentMap = $departments->pluck('department_name', 'id');
        $showPipeline = $config['show_pipeline'] ?? false;
        $showProbability = $config['show_probability'] ?? false;
        $showOutcome = $config['show_outcome'] ?? false;
        $showSort = $config['show_sort'] ?? true;
        $showStatus = $config['show_status'] ?? true;
        $pipelineMap = $showPipeline ? ($pipelines ?? collect())->pluck('label', 'id') : collect();
        $columnCount = 6;
        $columnCount += $showPipeline ? 1 : 0;
        $columnCount += $showProbability ? 1 : 0;
        $columnCount += $showOutcome ? 1 : 0;
        $columnCount += $showSort ? 1 : 0;
        $columnCount += $showStatus ? 1 : 0;
        $departmentsByCompany = $departments
            ->groupBy('company_id')
            ->map(function ($items) {
                return $items->map(function ($department) {
                    return [
                        'id' => $department->id,
                        'name' => $department->department_name,
                    ];
                })->values();
            });
        $departmentsByCompany = $departmentsByCompany->put('global', collect([
            ['id' => 'global', 'name' => 'Global'],
        ]));
    @endphp

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="card-title mb-1">{{ $config['label'] }}</h4>
            <p class="text-muted mb-0">{{ $config['group'] }} dropdown options</p>
        </div>
        <a href="{{ route('crm.hubspot.settings.options.create', $optionType) }}" class="btn btn-primary">
            Add {{ $config['label'] }}
        </a>
    </div>

    <div class="card border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('crm.hubspot.settings.options.index', $optionType) }}">
                <div class="row g-3 align-items-center">
                    <div class="col-md-4 align-self-start">
                        <label class="form-label" for="company_id">Company</label>
                        <select class="form-control" id="company_id" name="company_id">
                            <option value="">All Companies</option>
                            <option value="global" {{ (string) $companyId === 'global' ? 'selected' : '' }}>Global</option>
                            @foreach($companies as $company)
                                <option value="{{ $company->id }}" {{ (string) $companyId === (string) $company->id ? 'selected' : '' }}>
                                    {{ $company->company_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="department_id">Department</label>
                        <select class="form-control" id="department_id" name="department_id"
                            data-departments='@json($departmentsByCompany)'
                            data-selected-department="{{ $departmentId }}"
                            {{ $companyId ? '' : 'disabled' }}>
                            <option value="">All Departments</option>
                            @if($companyId && $companyId === 'global')
                                <option value="global" {{ (string) $departmentId === 'global' ? 'selected' : '' }}>Global</option>
                            @elseif($companyId)
                                @foreach($departments->where('company_id', $companyId) as $department)
                                    <option value="{{ $department->id }}" {{ (string) $departmentId === (string) $department->id ? 'selected' : '' }}>
                                        {{ $department->department_name }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        <small class="text-muted" id="department_help">Select a company first to see available departments</small>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <a href="{{ route('crm.hubspot.settings.options.index', $optionType) }}" class="btn btn-light w-100">Reset</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Label</th>
                    <th>Internal Name</th>
                    <th>Company</th>
                    <th>Department</th>
                    @if($showPipeline)
                        <th>Pipeline</th>
                    @endif
                    @if($showProbability)
                        <th>Probability</th>
                    @endif
                    @if($showOutcome)
                        <th>Outcome</th>
                    @endif
                    @if($showSort)
                        <th>Sort</th>
                    @endif
                    @if($showStatus)
                        <th>Status</th>
                    @endif
                    <th>Updated</th>
                    <th class="text-center" style="width: 130px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($options as $option)
                    @php
                        $isGlobalOption = !$option->company_id && !$option->department_id;
                    @endphp
                    <tr>
                        <td>{{ $option->label }}</td>
                        <td>{{ $option->internal_name }}</td>
                        <td>{{ $option->company_id ? ($companyMap[$option->company_id] ?? 'N/A') : 'Global' }}</td>
                        <td>{{ $option->department_id ? ($departmentMap[$option->department_id] ?? 'N/A') : 'Global' }}</td>
                        @if($showPipeline)
                            <td>{{ $pipelineMap[$option->pipeline_id] ?? '—' }}</td>
                        @endif
                        @if($showProbability)
                            <td>{{ $option->probability ?? '—' }}</td>
                        @endif
                        @if($showOutcome)
                            <td>
                                @if(($option->is_won ?? false) || ($option->is_lost ?? false))
                                    @if($option->is_won ?? false)
                                        <span class="badge bg-success">Won</span>
                                    @endif
                                    @if($option->is_lost ?? false)
                                        <span class="badge bg-danger">Lost</span>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                        @endif
                        @if($showSort)
                            <td>{{ $option->sort_order }}</td>
                        @endif
                        @if($showStatus)
                            <td>
                                <span class="badge {{ $option->is_active ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $option->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                        @endif
                        <td>{{ $option->updated_at?->format('M d, Y') }}</td>
                        <td class="text-center">
                            @if(!$isGlobalOption || auth()->user()->can('edit global crm options'))
                                <a href="{{ route('crm.hubspot.settings.options.edit', [$optionType, $option->id]) }}"
                                    class="btn btn-outline-primary btn-sm">
                                    <i class="mdi mdi-pencil"></i>
                                </a>
                            @endif
                            @if(!$isGlobalOption || auth()->user()->can('delete global crm options'))
                                <form action="{{ route('crm.hubspot.settings.options.destroy', [$optionType, $option->id]) }}"
                                    method="POST" class="d-inline"
                                    onsubmit="return confirm('Delete this option?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm">
                                        <i class="mdi mdi-delete"></i>
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $columnCount }}" class="text-center py-4 text-muted">No options found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($options->hasPages())
        <div class="mt-3">
            {{ $options->links('pagination::bootstrap-5') }}
        </div>
    @endif

    @include('crm.hubspot._dependent_selects_script')
    @push('scripts')
    <script>
    $(document).ready(function() {
        const $departmentSelect = $('#department_id');
        window.hubspotSetupDependentSelect({
            parentSelector: '#company_id',
            childSelector: '#department_id',
            itemsByParent: $departmentSelect.data('departments') || {},
            placeholder: 'All Departments',
            helpSelector: '#department_help',
            helpEmpty: 'Select a company first to see available departments',
            helpNoItems: 'No departments available for this company',
            helpHasItems: 'Select a department from this company',
            selectedId: $departmentSelect.data('selected-department') || '',
        });
    });
    </script>
    @endpush
@endsection

