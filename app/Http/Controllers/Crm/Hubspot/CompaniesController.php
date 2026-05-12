<?php

namespace App\Http\Controllers\Crm\Hubspot;

use App\Models\CrmCompany;
use App\Models\CrmCompanyIndustryOption;
use App\Models\CrmCompanyTypeOption;
use Illuminate\Http\Request;

class CompaniesController extends BaseHubspotController
{
    protected string $module = 'Companies';
    protected string $permissionBase = 'crm companies';
    protected string $routeBase = 'companies';

    public function index(Request $request)
    {
        $search = $request->get('search');
        $departmentId = $request->get('department_id');

        $query = CrmCompany::with('owner')->orderByDesc('updated_at');
        $this->scopeByDepartments($query);

        if ($departmentId) {
            $this->ensureDepartmentAccess((int) $departmentId);
            $query->where('department_id', $departmentId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('domain', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        $companies = $query->paginate(20)->withQueryString();
        $departments = $this->accessibleDepartments();

        return view('crm.hubspot.companies.index', compact('companies', 'search', 'departments', 'departmentId'));
    }

    public function create()
    {
        $companies = $this->accessibleCompanies();
        $departments = $this->accessibleDepartments();
        $owners = $this->assignableUsers();
        $industries = $this->activeDropdownOptions('company_industry');
        $types = $this->activeDropdownOptions('company_type');

        return view('crm.hubspot.companies.create', compact('companies', 'departments', 'owners', 'industries', 'types'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'department_id' => 'required|exists:departments,id',
            'owner_id' => 'nullable|exists:users,id',
            'name' => 'required|string|max:255',
            'domain' => 'nullable|string|max:255',
            'industry_option_id' => 'nullable|exists:crm_company_industry_options,id',
            'type_option_id' => 'nullable|exists:crm_company_type_options,id',
            'city' => 'nullable|string|max:255',
            'state_region' => 'nullable|string|max:255',
            'postal_code' => 'nullable|string|max:50',
            'employees_count' => 'nullable|integer|min:0',
            'annual_revenue' => 'nullable|numeric|min:0',
            'timezone' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'linkedin_url' => 'nullable|url|max:255',
        ]);

        $this->ensureCompanyAccess((int) $validated['company_id']);
        $this->ensureDepartmentAccess((int) $validated['department_id']);

        $this->ensureRelatedRecords([
            'industry_option_id' => [CrmCompanyIndustryOption::class, $validated['industry_option_id'] ?? null],
            'type_option_id' => [CrmCompanyTypeOption::class, $validated['type_option_id'] ?? null],
        ], (int) $validated['company_id'], (int) $validated['department_id']);

        $validated['owner_id'] = $validated['owner_id'] ?? $this->user()->id;
        $validated['created_by'] = $this->user()->id;
        $validated['updated_by'] = $this->user()->id;

        CrmCompany::create($validated);

        return $this->redirectToIndex('Company created successfully.');
    }

    public function show($id)
    {
        $company = $this->scopeByDepartments(CrmCompany::query())
            ->with('owner')
            ->findOrFail($id);

        return view('crm.hubspot.companies.show', compact('company'));
    }

    public function edit($id)
    {
        $company = $this->scopeByDepartments(CrmCompany::query())->findOrFail($id);
        $companies = $this->accessibleCompanies();
        $departments = $this->accessibleDepartments();
        $owners = $this->assignableUsers();
        $industries = $this->activeDropdownOptions('company_industry');
        $types = $this->activeDropdownOptions('company_type');

        return view('crm.hubspot.companies.edit', compact('company', 'companies', 'departments', 'owners', 'industries', 'types'));
    }

    public function update(Request $request, $id)
    {
        $company = $this->scopeByDepartments(CrmCompany::query())->findOrFail($id);

        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'department_id' => 'required|exists:departments,id',
            'owner_id' => 'nullable|exists:users,id',
            'name' => 'required|string|max:255',
            'domain' => 'nullable|string|max:255',
            'industry_option_id' => 'nullable|exists:crm_company_industry_options,id',
            'type_option_id' => 'nullable|exists:crm_company_type_options,id',
            'city' => 'nullable|string|max:255',
            'state_region' => 'nullable|string|max:255',
            'postal_code' => 'nullable|string|max:50',
            'employees_count' => 'nullable|integer|min:0',
            'annual_revenue' => 'nullable|numeric|min:0',
            'timezone' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'linkedin_url' => 'nullable|url|max:255',
        ]);

        $this->ensureCompanyAccess((int) $validated['company_id']);
        $this->ensureDepartmentAccess((int) $validated['department_id']);

        $this->ensureRelatedRecords([
            'industry_option_id' => [CrmCompanyIndustryOption::class, $validated['industry_option_id'] ?? null],
            'type_option_id' => [CrmCompanyTypeOption::class, $validated['type_option_id'] ?? null],
        ], (int) $validated['company_id'], (int) $validated['department_id']);

        $validated['updated_by'] = $this->user()->id;
        $company->update($validated);

        return $this->redirectToIndex('Company updated successfully.');
    }

    public function destroy($id)
    {
        $company = $this->scopeByDepartments(CrmCompany::query())->findOrFail($id);
        $company->delete();

        return $this->redirectToIndex('Company deleted successfully.');
    }
}

