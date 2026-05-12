<?php

namespace App\Http\Controllers\Crm\Hubspot;

use App\Models\CrmCompany;
use App\Models\CrmContact;
use App\Models\CrmDeal;
use App\Models\CrmDealLineItem;
use App\Models\CrmDealPipeline;
use App\Models\CrmDealPriorityOption;
use App\Models\CrmDealStage;
use App\Models\CrmDealTypeOption;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DealsController extends BaseHubspotController
{
    protected string $module = 'Deals';
    protected string $permissionBase = 'crm deals';
    protected string $routeBase = 'deals';

    public function index(Request $request)
    {
        $search = $request->get('search');
        $pipelineId = $request->get('pipeline_id');

        $query = CrmDeal::with(['pipeline', 'stage', 'owner', 'primaryContact', 'primaryCompany'])
            ->orderByDesc('updated_at');
        $this->scopeByDepartments($query);

        if ($pipelineId) {
            $query->where('pipeline_id', $pipelineId);
        }

        if ($search) {
            $query->where('name', 'like', "%{$search}%");
        }

        $deals = $query->paginate(20)->withQueryString();
        $pipelines = $this->scopeByDepartments(CrmDealPipeline::query())
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get();

        return view('crm.hubspot.deals.index', compact('deals', 'search', 'pipelineId', 'pipelines'));
    }

    public function create()
    {
        $companies = $this->accessibleCompanies();
        $departments = $this->accessibleDepartments();
        $owners = $this->assignableUsers();
        $pipelines = $this->scopeByDepartments(CrmDealPipeline::query())
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get();
        $stages = $this->scopeByDepartments(CrmDealStage::query())
            ->orderBy('probability', 'desc')
            ->orderBy('label')
            ->get();
        $dealTypes = $this->dealTypeOptions();
        $priorities = $this->dealPriorityOptions();
        $contacts = $this->scopeByDepartments(CrmContact::query())->orderBy('first_name')->get();
        $crmCompanies = $this->scopeByDepartments(CrmCompany::query())->orderBy('name')->get();

        return view('crm.hubspot.deals.create', compact(
            'companies',
            'departments',
            'owners',
            'pipelines',
            'stages',
            'dealTypes',
            'priorities',
            'contacts',
            'crmCompanies'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'department_id' => 'required|exists:departments,id',
            'pipeline_id' => 'required|exists:crm_deal_pipelines,id',
            'stage_id' => 'required|exists:crm_deal_stages,id',
            'owner_id' => 'nullable|exists:users,id',
            'deal_type_option_id' => 'nullable|exists:crm_deal_type_options,id',
            'priority_option_id' => 'nullable|exists:crm_deal_priority_options,id',
            'primary_contact_id' => 'nullable|exists:crm_contacts,id',
            'primary_company_id' => 'nullable|exists:crm_companies,id',
            'name' => 'required|string|max:255',
            'amount' => 'nullable|numeric|min:0',
            'close_date' => 'nullable|date',
            'line_items.label.*' => 'nullable|string|max:255',
            'line_items.quantity.*' => 'nullable|integer|min:1',
            'line_items.unit_price.*' => 'nullable|numeric|min:0',
        ]);

        $this->ensureCompanyAccess((int) $validated['company_id']);
        $this->ensureDepartmentAccess((int) $validated['department_id']);

        $this->ensureRelatedRecords([
            'pipeline_id' => [CrmDealPipeline::class, $validated['pipeline_id'] ?? null],
            'stage_id' => [CrmDealStage::class, $validated['stage_id'] ?? null],
            'deal_type_option_id' => [CrmDealTypeOption::class, $validated['deal_type_option_id'] ?? null],
            'priority_option_id' => [CrmDealPriorityOption::class, $validated['priority_option_id'] ?? null],
            'primary_contact_id' => [CrmContact::class, $validated['primary_contact_id'] ?? null],
            'primary_company_id' => [CrmCompany::class, $validated['primary_company_id'] ?? null],
        ], (int) $validated['company_id'], (int) $validated['department_id']);

        $stageValid = CrmDealStage::where('id', $validated['stage_id'])
            ->where('pipeline_id', $validated['pipeline_id'])
            ->exists();
        if (!$stageValid) {
            return back()->withErrors(['stage_id' => 'Selected stage does not belong to the pipeline.'])->withInput();
        }

        $validated['owner_id'] = $validated['owner_id'] ?? $this->user()->id;
        $validated['created_by'] = $this->user()->id;
        $validated['updated_by'] = $this->user()->id;

        DB::transaction(function () use ($validated, $request) {
            $deal = CrmDeal::create($validated);
            $this->syncLineItems($deal, $request);
        });

        return $this->redirectToIndex('Deal created successfully.');
    }

    public function show($id)
    {
        $deal = $this->scopeByDepartments(CrmDeal::query())
            ->with(['pipeline', 'stage', 'owner', 'primaryContact', 'primaryCompany', 'lineItems'])
            ->findOrFail($id);

        return view('crm.hubspot.deals.show', compact('deal'));
    }

    public function edit($id)
    {
        $deal = $this->scopeByDepartments(CrmDeal::query())
            ->with('lineItems')
            ->findOrFail($id);

        $companies = $this->accessibleCompanies();
        $departments = $this->accessibleDepartments();
        $owners = $this->assignableUsers();
        $pipelines = $this->scopeByDepartments(CrmDealPipeline::query())
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get();
        $stages = $this->scopeByDepartments(CrmDealStage::query())
            ->orderBy('probability', 'desc')
            ->orderBy('label')
            ->get();
        $dealTypes = $this->dealTypeOptions();
        $priorities = $this->dealPriorityOptions();
        $contacts = $this->scopeByDepartments(CrmContact::query())->orderBy('first_name')->get();
        $crmCompanies = $this->scopeByDepartments(CrmCompany::query())->orderBy('name')->get();

        return view('crm.hubspot.deals.edit', compact(
            'deal',
            'companies',
            'departments',
            'owners',
            'pipelines',
            'stages',
            'dealTypes',
            'priorities',
            'contacts',
            'crmCompanies'
        ));
    }

    public function update(Request $request, $id)
    {
        $deal = $this->scopeByDepartments(CrmDeal::query())->findOrFail($id);

        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'department_id' => 'required|exists:departments,id',
            'pipeline_id' => 'required|exists:crm_deal_pipelines,id',
            'stage_id' => 'required|exists:crm_deal_stages,id',
            'owner_id' => 'nullable|exists:users,id',
            'deal_type_option_id' => 'nullable|exists:crm_deal_type_options,id',
            'priority_option_id' => 'nullable|exists:crm_deal_priority_options,id',
            'primary_contact_id' => 'nullable|exists:crm_contacts,id',
            'primary_company_id' => 'nullable|exists:crm_companies,id',
            'name' => 'required|string|max:255',
            'amount' => 'nullable|numeric|min:0',
            'close_date' => 'nullable|date',
            'line_items.label.*' => 'nullable|string|max:255',
            'line_items.quantity.*' => 'nullable|integer|min:1',
            'line_items.unit_price.*' => 'nullable|numeric|min:0',
        ]);

        $this->ensureCompanyAccess((int) $validated['company_id']);
        $this->ensureDepartmentAccess((int) $validated['department_id']);

        $this->ensureRelatedRecords([
            'pipeline_id' => [CrmDealPipeline::class, $validated['pipeline_id'] ?? null],
            'stage_id' => [CrmDealStage::class, $validated['stage_id'] ?? null],
            'deal_type_option_id' => [CrmDealTypeOption::class, $validated['deal_type_option_id'] ?? null],
            'priority_option_id' => [CrmDealPriorityOption::class, $validated['priority_option_id'] ?? null],
            'primary_contact_id' => [CrmContact::class, $validated['primary_contact_id'] ?? null],
            'primary_company_id' => [CrmCompany::class, $validated['primary_company_id'] ?? null],
        ], (int) $validated['company_id'], (int) $validated['department_id']);

        $stageValid = CrmDealStage::where('id', $validated['stage_id'])
            ->where('pipeline_id', $validated['pipeline_id'])
            ->exists();
        if (!$stageValid) {
            return back()->withErrors(['stage_id' => 'Selected stage does not belong to the pipeline.'])->withInput();
        }

        $validated['updated_by'] = $this->user()->id;

        DB::transaction(function () use ($deal, $validated, $request) {
            $deal->update($validated);
            $this->syncLineItems($deal, $request, true);
        });

        return $this->redirectToIndex('Deal updated successfully.');
    }

    public function destroy($id)
    {
        $deal = $this->scopeByDepartments(CrmDeal::query())->findOrFail($id);
        $deal->delete();

        return $this->redirectToIndex('Deal deleted successfully.');
    }

    private function syncLineItems(CrmDeal $deal, Request $request, bool $replace = false): void
    {
        $labels = $request->input('line_items.label', []);
        $quantities = $request->input('line_items.quantity', []);
        $unitPrices = $request->input('line_items.unit_price', []);

        if ($replace) {
            $deal->lineItems()->delete();
        }

        foreach ($labels as $index => $label) {
            $label = trim((string) $label);
            if ($label === '') {
                continue;
            }

            $quantity = (int) ($quantities[$index] ?? 1);
            $unitPrice = (float) ($unitPrices[$index] ?? 0);
            $total = $quantity * $unitPrice;

            CrmDealLineItem::create([
                'deal_id' => $deal->id,
                'label' => $label,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'total' => $total,
                'created_by' => $this->user()->id,
                'updated_by' => $this->user()->id,
            ]);
        }
    }
}

