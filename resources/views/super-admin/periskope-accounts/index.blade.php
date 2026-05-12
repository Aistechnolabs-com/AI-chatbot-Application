@extends('layouts.master')

@section('title', 'Periskope Accounts')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box d-flex align-items-center justify-content-between">
                <h4 class="page-title">Periskope Accounts</h4>
                <div class="page-title-right">
                    <a href="{{ route('super-admin.periskope-accounts.create') }}" class="btn btn-primary">
                        <i class="mdi mdi-plus me-1"></i> Add Account
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-centered mb-0">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Phone Number</th>
                                    <th>API Key</th>
                                    <th>Linked Channels</th>
                                    <th>Status</th>
                                    <th>Created At</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($accounts as $account)
                                    <tr>
                                        <td><strong>{{ $account->name }}</strong></td>
                                        <td>{{ $account->phone_number }}</td>
                                        <td><code>{{ Str::limit($account->api_key, 15) }}</code></td>
                                        <td>
                                            <span class="badge bg-info">{{ $account->channels_count }}</span>
                                        </td>
                                        <td>
                                            @if($account->is_active)
                                                <span class="badge bg-success">Active</span>
                                            @else
                                                <span class="badge bg-secondary">Inactive</span>
                                            @endif
                                        </td>
                                        <td>{{ $account->created_at->format('Y-m-d H:i') }}</td>
                                        <td>
                                            <div class="btn-group">
                                                <a href="{{ route('super-admin.periskope-accounts.edit', $account) }}" class="btn btn-sm btn-outline-primary">
                                                    <i class="mdi mdi-pencil"></i>
                                                </a>
                                                <form action="{{ route('super-admin.periskope-accounts.destroy', $account) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this account?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" {{ $account->channels_count > 0 ? 'disabled' : '' }} title="{{ $account->channels_count > 0 ? 'Cannot delete account with linked channels' : '' }}">
                                                        <i class="mdi mdi-delete"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4">
                                            <p class="text-muted mb-0">No Periskope accounts found.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
