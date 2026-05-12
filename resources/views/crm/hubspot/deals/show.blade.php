@extends('layouts.master')

@section('title', 'Deal Details')

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="card-title mb-0">Deal Details</h4>
                <a href="{{ route('crm.hubspot.deals.index') }}" class="btn btn-light">Back</a>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <strong>Name:</strong>
                    <div>{{ $deal->name }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Pipeline:</strong>
                    <div>{{ $deal->pipeline?->label ?? '—' }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Stage:</strong>
                    <div>{{ $deal->stage?->label ?? '—' }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Amount:</strong>
                    <div>{{ $deal->amount ?? '—' }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Owner:</strong>
                    <div>{{ $deal->owner?->name ?? '—' }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Close Date:</strong>
                    <div>{{ $deal->close_date?->format('M d, Y') ?? '—' }}</div>
                </div>
            </div>

            <div class="mt-4">
                <h6>Line Items</h6>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Label</th>
                                <th>Quantity</th>
                                <th>Unit Price</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($deal->lineItems as $item)
                                <tr>
                                    <td>{{ $item->label }}</td>
                                    <td>{{ $item->quantity }}</td>
                                    <td>{{ $item->unit_price }}</td>
                                    <td>{{ $item->total }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted">No line items.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

