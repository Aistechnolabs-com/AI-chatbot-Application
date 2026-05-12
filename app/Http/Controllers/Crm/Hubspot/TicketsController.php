<?php

namespace App\Http\Controllers\Crm\Hubspot;

use App\Models\CrmCompany;
use App\Models\CrmContact;
use App\Models\CrmDeal;
use App\Models\CrmTicket;
use App\Models\CrmTicketPipeline;
use App\Models\CrmTicketPriorityOption;
use App\Models\CrmTicketSourceOption;
use App\Models\CrmTicketStatusOption;
use Illuminate\Http\Request;

class TicketsController extends BaseHubspotController
{
    protected string $module = 'Tickets';
    protected string $permissionBase = 'crm tickets';
    protected string $routeBase = 'tickets';

    public function index(Request $request)
    {
        $search = $request->get('search');
        $pipelineId = $request->get('pipeline_id');

        $query = CrmTicket::with(['pipeline', 'statusOption', 'owner'])
            ->orderByDesc('updated_at');
        $this->scopeByDepartments($query);

        if ($pipelineId) {
            $query->where('pipeline_id', $pipelineId);
        }

        if ($search) {
            $query->where('name', 'like', "%{$search}%");
        }

        $tickets = $query->paginate(20)->withQueryString();
        $pipelines = $this->scopeByDepartments(CrmTicketPipeline::query())
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get();

        return view('crm.hubspot.tickets.index', compact('tickets', 'search', 'pipelineId', 'pipelines'));
    }

    public function create()
    {
        $companies = $this->accessibleCompanies();
        $departments = $this->accessibleDepartments();
        $owners = $this->assignableUsers();
        $pipelines = $this->scopeByDepartments(CrmTicketPipeline::query())
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get();
        $statuses = $this->ticketStatusOptions();
        $sources = $this->ticketSourceOptions();
        $priorities = $this->ticketPriorityOptions();
        $contacts = $this->scopeByDepartments(CrmContact::query())->orderBy('first_name')->get();
        $crmCompanies = $this->scopeByDepartments(CrmCompany::query())->orderBy('name')->get();
        $deals = $this->scopeByDepartments(CrmDeal::query())->orderBy('name')->get();

        return view('crm.hubspot.tickets.create', compact(
            'companies',
            'departments',
            'owners',
            'pipelines',
            'statuses',
            'sources',
            'priorities',
            'contacts',
            'crmCompanies',
            'deals'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'department_id' => 'required|exists:departments,id',
            'pipeline_id' => 'nullable|exists:crm_ticket_pipelines,id',
            'status_option_id' => 'nullable|exists:crm_ticket_status_options,id',
            'source_option_id' => 'nullable|exists:crm_ticket_source_options,id',
            'priority_option_id' => 'nullable|exists:crm_ticket_priority_options,id',
            'owner_id' => 'nullable|exists:users,id',
            'contact_id' => 'nullable|exists:crm_contacts,id',
            'crm_company_id' => 'nullable|exists:crm_companies,id',
            'deal_id' => 'nullable|exists:crm_deals,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $this->ensureCompanyAccess((int) $validated['company_id']);
        $this->ensureDepartmentAccess((int) $validated['department_id']);

        $this->ensureRelatedRecords([
            'pipeline_id' => [CrmTicketPipeline::class, $validated['pipeline_id'] ?? null],
            'status_option_id' => [CrmTicketStatusOption::class, $validated['status_option_id'] ?? null],
            'source_option_id' => [CrmTicketSourceOption::class, $validated['source_option_id'] ?? null],
            'priority_option_id' => [CrmTicketPriorityOption::class, $validated['priority_option_id'] ?? null],
            'contact_id' => [CrmContact::class, $validated['contact_id'] ?? null],
            'crm_company_id' => [CrmCompany::class, $validated['crm_company_id'] ?? null],
            'deal_id' => [CrmDeal::class, $validated['deal_id'] ?? null],
        ], (int) $validated['company_id'], (int) $validated['department_id']);

        $validated['owner_id'] = $validated['owner_id'] ?? $this->user()->id;
        $validated['created_by'] = $this->user()->id;
        $validated['updated_by'] = $this->user()->id;

        CrmTicket::create($validated);

        return $this->redirectToIndex('Ticket created successfully.');
    }

    public function show($id)
    {
        $ticket = $this->scopeByDepartments(CrmTicket::query())
            ->with(['pipeline', 'statusOption', 'owner', 'contact', 'crmCompany', 'deal'])
            ->findOrFail($id);

        return view('crm.hubspot.tickets.show', compact('ticket'));
    }

    public function edit($id)
    {
        $ticket = $this->scopeByDepartments(CrmTicket::query())->findOrFail($id);

        $companies = $this->accessibleCompanies();
        $departments = $this->accessibleDepartments();
        $owners = $this->assignableUsers();
        $pipelines = $this->scopeByDepartments(CrmTicketPipeline::query())
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get();
        $statuses = $this->ticketStatusOptions();
        $sources = $this->ticketSourceOptions();
        $priorities = $this->ticketPriorityOptions();
        $contacts = $this->scopeByDepartments(CrmContact::query())->orderBy('first_name')->get();
        $crmCompanies = $this->scopeByDepartments(CrmCompany::query())->orderBy('name')->get();
        $deals = $this->scopeByDepartments(CrmDeal::query())->orderBy('name')->get();

        return view('crm.hubspot.tickets.edit', compact(
            'ticket',
            'companies',
            'departments',
            'owners',
            'pipelines',
            'statuses',
            'sources',
            'priorities',
            'contacts',
            'crmCompanies',
            'deals'
        ));
    }

    public function update(Request $request, $id)
    {
        $ticket = $this->scopeByDepartments(CrmTicket::query())->findOrFail($id);

        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'department_id' => 'required|exists:departments,id',
            'pipeline_id' => 'nullable|exists:crm_ticket_pipelines,id',
            'status_option_id' => 'nullable|exists:crm_ticket_status_options,id',
            'source_option_id' => 'nullable|exists:crm_ticket_source_options,id',
            'priority_option_id' => 'nullable|exists:crm_ticket_priority_options,id',
            'owner_id' => 'nullable|exists:users,id',
            'contact_id' => 'nullable|exists:crm_contacts,id',
            'crm_company_id' => 'nullable|exists:crm_companies,id',
            'deal_id' => 'nullable|exists:crm_deals,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $this->ensureCompanyAccess((int) $validated['company_id']);
        $this->ensureDepartmentAccess((int) $validated['department_id']);

        $this->ensureRelatedRecords([
            'pipeline_id' => [CrmTicketPipeline::class, $validated['pipeline_id'] ?? null],
            'status_option_id' => [CrmTicketStatusOption::class, $validated['status_option_id'] ?? null],
            'source_option_id' => [CrmTicketSourceOption::class, $validated['source_option_id'] ?? null],
            'priority_option_id' => [CrmTicketPriorityOption::class, $validated['priority_option_id'] ?? null],
            'contact_id' => [CrmContact::class, $validated['contact_id'] ?? null],
            'crm_company_id' => [CrmCompany::class, $validated['crm_company_id'] ?? null],
            'deal_id' => [CrmDeal::class, $validated['deal_id'] ?? null],
        ], (int) $validated['company_id'], (int) $validated['department_id']);

        $validated['updated_by'] = $this->user()->id;
        $ticket->update($validated);

        return $this->redirectToIndex('Ticket updated successfully.');
    }

    public function destroy($id)
    {
        $ticket = $this->scopeByDepartments(CrmTicket::query())->findOrFail($id);
        $ticket->delete();

        return $this->redirectToIndex('Ticket deleted successfully.');
    }
}

