<?php

namespace App\Http\Controllers\Crm\Hubspot;

use App\Models\CrmDealPipeline;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DropdownOptionsController extends BaseHubspotController
{
    public static function optionGroups(): array
    {
        return [
            'Contacts' => [
                'contact_lead_status' => 'Lead Status',
                'contact_region' => 'Region',
                'contact_industry' => 'Industry',
                'contact_source' => 'Source',
                'contact_followup' => 'Follow Up',
            ],
            'Companies' => [
                'company_industry' => 'Industry',
                'company_type' => 'Type',
            ],
            'Deals' => [
                'deal_pipeline' => 'Pipeline',
                'deal_stage' => 'Stage',
                'deal_type' => 'Deal Type',
                'deal_priority' => 'Priority',
            ],
            'Tickets' => [
                'ticket_pipeline' => 'Pipeline',
                'ticket_status' => 'Status',
                'ticket_source' => 'Source',
                'ticket_priority' => 'Priority',
            ],
            'Calls' => [],
            'Tasks' => [
                'task_status' => 'Status',
                'task_priority' => 'Priority',
            ],
            'Mail Inbox' => [],
        ];
    }

    private function optionExtras(): array
    {
        return [
            'deal_stage' => [
                'show_pipeline' => true,
                'show_probability' => true,
                'show_outcome' => true,
                'show_sort' => false,
                'show_status' => false,
            ],
        ];
    }

    private function optionConfig(string $optionType): array
    {
        foreach (self::optionGroups() as $group => $types) {
            foreach ($types as $type => $label) {
                if ($type === $optionType) {
                    $config = [
                        'group' => $group,
                        'label' => $label,
                        'model' => $this->dropdownOptionModel($optionType),
                    ];
                    return array_merge($config, $this->optionExtras()[$optionType] ?? []);
                }
            }
        }

        abort(404, 'Unknown option type.');
    }

    public function index(Request $request, string $optionType)
    {
        $config = $this->optionConfig($optionType);
        if (!$config['model']) {
            abort(404, 'Option model not found.');
        }

        $companyId = $request->get('company_id');
        $departmentId = $request->get('department_id');

        $query = $config['model']::query();
        if ($optionType === 'deal_stage') {
            $query->orderBy('pipeline_id')->orderByDesc('probability')->orderBy('label');
        } else {
            $query->orderBy('sort_order')->orderBy('label');
        }
        $this->scopeByDepartments($query);

        if ($companyId === 'global') {
            $query->whereNull('company_id');
        } elseif ($companyId) {
            $this->ensureCompanyAccess((int) $companyId);
            $query->where('company_id', $companyId);
        }

        if ($departmentId === 'global') {
            $query->whereNull('department_id');
        } elseif ($departmentId) {
            $this->ensureDepartmentAccess((int) $departmentId);
            $query->where('department_id', $departmentId);
        }

        $options = $query->paginate(20)->withQueryString();
        $companies = $this->accessibleCompanies();
        $departments = $this->accessibleDepartments();

        $extra = [];
        if ($optionType === 'deal_stage') {
            $extra['pipelines'] = $this->scopeByDepartments(CrmDealPipeline::query())
                ->orderBy('sort_order')
                ->orderBy('label')
                ->get();
        }

        return view('crm.hubspot.settings.options.index', array_merge(compact(
            'config',
            'optionType',
            'options',
            'companies',
            'departments',
            'companyId',
            'departmentId'
        ), $extra));
    }

    public function create(string $optionType)
    {
        $config = $this->optionConfig($optionType);
        if (!$config['model']) {
            abort(404, 'Option model not found.');
        }

        $companies = $this->accessibleCompanies();
        $departments = $this->accessibleDepartments();
        $option = new $config['model']();
        $extra = [];
        if ($optionType === 'deal_stage') {
            $extra['pipelines'] = $this->scopeByDepartments(CrmDealPipeline::query())
                ->orderBy('sort_order')
                ->orderBy('label')
                ->get();
        }

        return view('crm.hubspot.settings.options.create', array_merge(compact(
            'config',
            'optionType',
            'option',
            'companies',
            'departments'
        ), $extra));
    }

    public function store(Request $request, string $optionType)
    {
        $config = $this->optionConfig($optionType);
        if (!$config['model']) {
            abort(404, 'Option model not found.');
        }

        $validated = $this->validateOption($request, $config['model'], $optionType);
        $validated['is_active'] = $request->boolean('is_active');
        if ($optionType === 'deal_stage') {
            $validated['is_won'] = $request->boolean('is_won');
            $validated['is_lost'] = $request->boolean('is_lost');
            $validated['probability'] = (int) ($validated['probability'] ?? 0);
        }
        $isGlobal = $request->boolean('is_global');

        if ($isGlobal) {
            $this->ensureGlobalPermission('create');
        }

        if ($isGlobal) {
            $validated['company_id'] = null;
            $validated['department_id'] = null;
        } else {
            $this->ensureCompanyAccess((int) $validated['company_id']);
            $this->ensureDepartmentAccess((int) $validated['department_id']);
        }

        $validated['created_by'] = $this->user()->id;
        $validated['updated_by'] = $this->user()->id;
        $config['model']::create($validated);

        return redirect()->route('crm.hubspot.settings.options.index', $optionType)
            ->with('success', "{$config['label']} created successfully.");
    }

    public function edit(string $optionType, int $optionId)
    {
        $config = $this->optionConfig($optionType);
        if (!$config['model']) {
            abort(404, 'Option model not found.');
        }

        $option = $this->scopeByDepartments($config['model']::query())->findOrFail($optionId);
        if ($this->isGlobalOption($option)) {
            $this->ensureGlobalPermission('edit');
        }
        $companies = $this->accessibleCompanies();
        $departments = $this->accessibleDepartments();
        $extra = [];
        if ($optionType === 'deal_stage') {
            $extra['pipelines'] = $this->scopeByDepartments(CrmDealPipeline::query())
                ->orderBy('sort_order')
                ->orderBy('label')
                ->get();
        }

        return view('crm.hubspot.settings.options.edit', array_merge(compact(
            'config',
            'optionType',
            'option',
            'companies',
            'departments'
        ), $extra));
    }

    public function update(Request $request, string $optionType, int $optionId)
    {
        $config = $this->optionConfig($optionType);
        if (!$config['model']) {
            abort(404, 'Option model not found.');
        }

        $option = $this->scopeByDepartments($config['model']::query())->findOrFail($optionId);
        $validated = $this->validateOption($request, $config['model'], $optionType, $option->id);
        $validated['is_active'] = $request->boolean('is_active');
        if ($optionType === 'deal_stage') {
            $validated['is_won'] = $request->boolean('is_won');
            $validated['is_lost'] = $request->boolean('is_lost');
            $validated['probability'] = (int) ($validated['probability'] ?? 0);
        }
        $isGlobal = $request->boolean('is_global');

        if ($this->isGlobalOption($option) || $isGlobal) {
            $this->ensureGlobalPermission('edit');
        }

        if ($isGlobal) {
            $validated['company_id'] = null;
            $validated['department_id'] = null;
        } else {
            $this->ensureCompanyAccess((int) $validated['company_id']);
            $this->ensureDepartmentAccess((int) $validated['department_id']);
        }

        $validated['updated_by'] = $this->user()->id;
        $option->update($validated);

        return redirect()->route('crm.hubspot.settings.options.index', $optionType)
            ->with('success', "{$config['label']} updated successfully.");
    }

    public function destroy(string $optionType, int $optionId)
    {
        $config = $this->optionConfig($optionType);
        if (!$config['model']) {
            abort(404, 'Option model not found.');
        }

        $option = $this->scopeByDepartments($config['model']::query())->findOrFail($optionId);
        if ($this->isGlobalOption($option)) {
            $this->ensureGlobalPermission('delete');
        }
        $option->delete();

        return redirect()->route('crm.hubspot.settings.options.index', $optionType)
            ->with('success', "{$config['label']} deleted successfully.");
    }

    private function validateOption(Request $request, string $modelClass, string $optionType, ?int $ignoreId = null): array
    {
        $table = (new $modelClass())->getTable();
        $isGlobal = $request->boolean('is_global');
        $companyId = $request->input('company_id');
        $departmentId = $request->input('department_id');

        $rules = [
            'company_id' => [$isGlobal ? 'nullable' : 'required', 'exists:companies,id'],
            'department_id' => [$isGlobal ? 'nullable' : 'required', 'exists:departments,id'],
            // 'label' => ['required', 'string', 'max:255'],
            'label' => [
                'required',
                'string',
                'max:255',
                Rule::unique($table, 'label')
                    ->where(function ($query) use ($isGlobal, $companyId, $departmentId) {
                        if ($isGlobal) {
                            $query->whereNull('company_id')
                                ->whereNull('department_id');
                            return;
                        }

                        $query->where('company_id', $companyId)
                            ->where('department_id', $departmentId);
                    })
                    ->ignore($ignoreId),
            ],
            'internal_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique($table, 'internal_name')
                    ->where(function ($query) use ($isGlobal, $companyId, $departmentId) {
                        if ($isGlobal) {
                            $query->whereNull('company_id')->whereNull('department_id');
                            return;
                        }

                        $query->where('company_id', $companyId)
                            ->where('department_id', $departmentId);
                    })
                    ->ignore($ignoreId),
            ],
            'sort_order' => [
                'nullable',
                'integer',
                'min:0',
                Rule::unique($table, 'sort_order')
                    ->where(function ($query) use ($isGlobal, $companyId, $departmentId) {
                        if ($isGlobal) {
                            $query->whereNull('company_id')
                                ->whereNull('department_id');
                            return;
                        }

                        $query->where('company_id', $companyId)
                            ->where('department_id', $departmentId);
                    })
                    ->ignore($ignoreId),
            ],
            'is_active' => ['nullable', 'boolean'],
            'is_global' => ['nullable', 'boolean'],
        ];

        if ($optionType === 'deal_stage') {
            $rules['pipeline_id'] = ['required', 'exists:crm_deal_pipelines,id'];
            $rules['probability'] = ['nullable', 'integer', 'min:0', 'max:100'];
            $rules['is_won'] = ['nullable', 'boolean'];
            $rules['is_lost'] = ['nullable', 'boolean'];
        }

        $validated = $request->validate($rules, [
            'internal_name.unique' => 'The internal name must be unique within the company and department.',
            'label.unique' => 'The label must be unique within the company and department.',
        ]);

        $this->ensureNoGlobalDepartmentDupes(
            $modelClass,
            $isGlobal,
            $validated['label'],
            $validated['internal_name'],
            $ignoreId
        );

        if ($optionType === 'deal_stage') {
            $pipeline = $this->scopeByDepartments(CrmDealPipeline::query())->find($validated['pipeline_id'] ?? null);
            if (!$pipeline) {
                throw ValidationException::withMessages([
                    'pipeline_id' => 'The selected pipeline is not available.',
                ]);
            }

            if ($isGlobal) {
                if ($pipeline->company_id || $pipeline->department_id) {
                    throw ValidationException::withMessages([
                        'pipeline_id' => 'Global stages must use a global pipeline.',
                    ]);
                }
            } else {
                if ($pipeline->company_id && (int) $pipeline->company_id !== (int) $validated['company_id']) {
                    throw ValidationException::withMessages([
                        'pipeline_id' => 'The selected pipeline does not match the chosen company.',
                    ]);
                }
                if ($pipeline->department_id && (int) $pipeline->department_id !== (int) $validated['department_id']) {
                    throw ValidationException::withMessages([
                        'pipeline_id' => 'The selected pipeline does not match the chosen department.',
                    ]);
                }
            }
        }

        return $validated;
    }

    private function ensureNoGlobalDepartmentDupes(
        string $modelClass,
        bool $isGlobal,
        string $label,
        string $internalName,
        ?int $ignoreId = null
    ): void {
        if ($isGlobal) {
            return;
        }

        $duplicate = $modelClass::query()
            ->when($ignoreId, function ($q) use ($ignoreId) {
                $q->where('id', '!=', $ignoreId);
            })
            ->whereNull('company_id')
            ->whereNull('department_id')
            ->where(function ($q) use ($label, $internalName) {
                $q->where('label', $label)->orWhere('internal_name', $internalName);
            })
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'label' => 'This label or internal name already exists as a global option.',
            ]);
        }
    }

    private function isGlobalOption(object $option): bool
    {
        return ($option->company_id ?? null) === null && ($option->department_id ?? null) === null;
    }

    private function ensureGlobalPermission(string $action): void
    {
        $permission = "{$action} global crm options";
        if (!$this->user()->can($permission)) {
            abort(403, 'Unauthorized global options access.');
        }
    }
}

