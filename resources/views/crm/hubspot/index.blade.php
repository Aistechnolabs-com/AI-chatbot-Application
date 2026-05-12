@extends('layouts.master')

@section('title', 'CRM HubSpot Module')

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h4 class="card-title mb-2">HubSpot-Style CRM</h4>
            <p class="text-muted mb-4">
                This module scaffolding is ready. Use the links below to access each section.
            </p>

            <div class="row g-3">
                <div class="col-12 col-md-3">
                    <a href="{{ route('crm.hubspot.contacts.index') }}" class="btn btn-outline-primary w-100">Contacts</a>
                </div>
                <div class="col-12 col-md-3">
                    <a href="{{ route('crm.hubspot.companies.index') }}" class="btn btn-outline-primary w-100">Companies</a>
                </div>
                <div class="col-12 col-md-3">
                    <a href="{{ route('crm.hubspot.deals.index') }}" class="btn btn-outline-primary w-100">Deals</a>
                </div>
                <div class="col-12 col-md-3">
                    <a href="{{ route('crm.hubspot.tickets.index') }}" class="btn btn-outline-primary w-100">Tickets</a>
                </div>
                <div class="col-12 col-md-3">
                    <a href="{{ route('crm.hubspot.calls.index') }}" class="btn btn-outline-primary w-100">Calls</a>
                </div>
                <div class="col-12 col-md-3">
                    <a href="{{ route('crm.hubspot.tasks.index') }}" class="btn btn-outline-primary w-100">Tasks</a>
                </div>
                <div class="col-12 col-md-3">
                    <a href="{{ route('crm.hubspot.notes.index') }}" class="btn btn-outline-primary w-100">Notes</a>
                </div>
                <div class="col-12 col-md-3">
                    <a href="{{ route('crm.hubspot.mail.index') }}" class="btn btn-outline-primary w-100">Mail Inbox</a>
                </div>
            </div>
        </div>
    </div>
@endsection

