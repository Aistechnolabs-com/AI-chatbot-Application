<?php

namespace App\Http\Controllers\Crm\Hubspot;

use App\Models\CrmCall;
use App\Models\CrmCompany;
use App\Models\CrmContact;
use App\Models\CrmDeal;
use App\Models\CrmTicket;
use Illuminate\Http\Request;

class CallsController extends BaseHubspotController
{
    protected string $module = 'Calls';
    protected string $permissionBase = 'crm calls';
    protected string $routeBase = 'calls';

    public function index(Request $request)
    {
        $search = $request->get('search');

        $query = CrmCall::with(['owner', 'contact', 'crmCompany', 'deal', 'ticket'])
            ->orderByDesc('started_at');
        $this->scopeByDepartments($query);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        $calls = $query->paginate(20)->withQueryString();

        return view('crm.hubspot.calls.index', compact('calls', 'search'));
    }

    public function create()
    {
        $companies = $this->accessibleCompanies();
        $departments = $this->accessibleDepartments();
        $owners = $this->assignableUsers();
        $contacts = $this->scopeByDepartments(CrmContact::query())->orderBy('first_name')->get();
        $crmCompanies = $this->scopeByDepartments(CrmCompany::query())->orderBy('name')->get();
        $deals = $this->scopeByDepartments(CrmDeal::query())->orderBy('name')->get();
        $tickets = $this->scopeByDepartments(CrmTicket::query())->orderBy('name')->get();

        $directions = $this->callDirections();
        $outcomes = $this->callOutcomes();

        return view('crm.hubspot.calls.create', compact(
            'companies',
            'departments',
            'owners',
            'contacts',
            'crmCompanies',
            'deals',
            'tickets',
            'directions',
            'outcomes'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'department_id' => 'required|exists:departments,id',
            'owner_id' => 'nullable|exists:users,id',
            'contact_id' => 'nullable|exists:crm_contacts,id',
            'crm_company_id' => 'nullable|exists:crm_companies,id',
            'deal_id' => 'nullable|exists:crm_deals,id',
            'ticket_id' => 'nullable|exists:crm_tickets,id',
            'subject' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'started_at' => 'nullable|date',
            'duration_seconds' => 'required|integer|min:0',
            'direction' => 'nullable|string|max:50',
            'outcome' => 'nullable|string|max:50',
        ]);

        $this->ensureCompanyAccess((int) $validated['company_id']);
        $this->ensureDepartmentAccess((int) $validated['department_id']);

        $this->ensureRelatedRecords([
            'contact_id' => [CrmContact::class, $validated['contact_id'] ?? null],
            'crm_company_id' => [CrmCompany::class, $validated['crm_company_id'] ?? null],
            'deal_id' => [CrmDeal::class, $validated['deal_id'] ?? null],
            'ticket_id' => [CrmTicket::class, $validated['ticket_id'] ?? null],
        ], (int) $validated['company_id'], (int) $validated['department_id']);

        $validated['duration_seconds'] = (int) ($validated['duration_seconds'] ?? 0);

        $validated['owner_id'] = $validated['owner_id'] ?? $this->user()->id;
        $validated['created_by'] = $this->user()->id;
        $validated['updated_by'] = $this->user()->id;

        $call = CrmCall::create($validated);
        $call->load('owner');

        if ($request->expectsJson()) {
            $activityDate = $call->started_at ?? $call->updated_at;

            return response()->json([
                'message' => 'Call logged successfully.',
                'activity' => [
                    'type' => 'call',
                    'title' => $call->subject ?: 'Call logged',
                    'summary' => $call->notes,
                    'date' => $activityDate?->toIso8601String(),
                    'date_label' => $activityDate?->format('M d, Y g:i A') ?? '—',
                    'route' => route('crm.hubspot.calls.show', $call),
                    'meta' => $call->owner?->name,
                ],
                'record' => $call->only(['id', 'subject', 'contact_id']),
            ], 201);
        }

        return $this->redirectToIndex('Call logged successfully.');
    }

    public function show($id)
    {
        $call = $this->scopeByDepartments(CrmCall::query())
            ->with(['owner', 'contact', 'crmCompany', 'deal', 'ticket'])
            ->findOrFail($id);

        return view('crm.hubspot.calls.show', compact('call'));
    }

    public function edit($id)
    {
        $call = $this->scopeByDepartments(CrmCall::query())->findOrFail($id);

        $companies = $this->accessibleCompanies();
        $departments = $this->accessibleDepartments();
        $owners = $this->assignableUsers();
        $contacts = $this->scopeByDepartments(CrmContact::query())->orderBy('first_name')->get();
        $crmCompanies = $this->scopeByDepartments(CrmCompany::query())->orderBy('name')->get();
        $deals = $this->scopeByDepartments(CrmDeal::query())->orderBy('name')->get();
        $tickets = $this->scopeByDepartments(CrmTicket::query())->orderBy('name')->get();

        $directions = $this->callDirections();
        $outcomes = $this->callOutcomes();

        return view('crm.hubspot.calls.edit', compact(
            'call',
            'companies',
            'departments',
            'owners',
            'contacts',
            'crmCompanies',
            'deals',
            'tickets',
            'directions',
            'outcomes'
        ));
    }

    public function update(Request $request, $id)
    {
        $call = $this->scopeByDepartments(CrmCall::query())->findOrFail($id);

        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'department_id' => 'required|exists:departments,id',
            'owner_id' => 'nullable|exists:users,id',
            'contact_id' => 'nullable|exists:crm_contacts,id',
            'crm_company_id' => 'nullable|exists:crm_companies,id',
            'deal_id' => 'nullable|exists:crm_deals,id',
            'ticket_id' => 'nullable|exists:crm_tickets,id',
            'subject' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'started_at' => 'nullable|date',
            'duration_seconds' => 'required|integer|min:0',
            'direction' => 'nullable|string|max:50',
            'outcome' => 'nullable|string|max:50',
        ]);

        $this->ensureCompanyAccess((int) $validated['company_id']);
        $this->ensureDepartmentAccess((int) $validated['department_id']);

        $this->ensureRelatedRecords([
            'contact_id' => [CrmContact::class, $validated['contact_id'] ?? null],
            'crm_company_id' => [CrmCompany::class, $validated['crm_company_id'] ?? null],
            'deal_id' => [CrmDeal::class, $validated['deal_id'] ?? null],
            'ticket_id' => [CrmTicket::class, $validated['ticket_id'] ?? null],
        ], (int) $validated['company_id'], (int) $validated['department_id']);

        $validated['duration_seconds'] = (int) ($validated['duration_seconds'] ?? 0);

        $validated['updated_by'] = $this->user()->id;
        $call->update($validated);

        return $this->redirectToIndex('Call updated successfully.');
    }

    public function destroy($id)
    {
        $call = $this->scopeByDepartments(CrmCall::query())->findOrFail($id);
        $call->delete();

        return $this->redirectToIndex('Call deleted successfully.');
    }
}

