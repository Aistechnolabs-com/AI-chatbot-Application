<?php

namespace App\Http\Controllers\Crm\Hubspot;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Crm\Hubspot\Concerns\BuildsCreateData;
use App\Models\Company;
use App\Models\CrmCompanyIndustryOption;
use App\Models\CrmCompanyTypeOption;
use App\Models\CrmContactActivityOption;
use App\Models\CrmContactFollowupOption;
use App\Models\CrmContactIndustryOption;
use App\Models\CrmContactLeadStatusOption;
use App\Models\CrmContactRegionOption;
use App\Models\CrmContactSourceOption;
use App\Models\CrmDealPipeline;
use App\Models\CrmDealPriorityOption;
use App\Models\CrmDealStage;
use App\Models\CrmDealTypeOption;
use App\Models\CrmTicketPipeline;
use App\Models\CrmTicketPriorityOption;
use App\Models\CrmTicketSourceOption;
use App\Models\CrmTicketStatusOption;
use App\Models\CrmTaskPriorityOption;
use App\Models\CrmTaskStatusOption;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

abstract class BaseHubspotController extends Controller
{
    use BuildsCreateData;

    protected string $module = '';
    protected string $permissionBase = '';
    protected string $routeBase = '';

    public function __construct()
    {
        if ($this->permissionBase !== '') {
            $this->middleware("permission:view {$this->permissionBase}")->only(['index', 'show']);
            $this->middleware("permission:create {$this->permissionBase}")->only(['create', 'store']);
            $this->middleware("permission:edit {$this->permissionBase}")->only(['edit', 'update']);
            $this->middleware("permission:delete {$this->permissionBase}")->only(['destroy']);
        }
    }

    protected function user(): User
    {
        return Auth::user();
    }

    protected function accessibleCompanies(): Collection
    {
        $user = $this->user();

        if ($user->isSuperAdmin()) {
            return Company::orderBy('company_name')->get();
        }

        return $user->companies()->orderBy('company_name')->get();
    }

    protected function accessibleDepartments(): Collection
    {
        $user = $this->user();

        if ($user->isSuperAdmin()) {
            return Department::active()->with('company:id,company_name')->orderBy('department_name')->get();
        }

        return $user->departments()->where('is_active', true)->with('company:id,company_name')->orderBy('department_name')->get();
    }

    protected function accessibleDepartmentIds(): array
    {
        return $this->accessibleDepartments()->pluck('id')->all();
    }

    protected function scopeByDepartments(Builder $query): Builder
    {
        $user = $this->user();
        if ($user->isSuperAdmin()) {
            return $query;
        }

        $departmentIds = $user->departments()->pluck('departments.id')->toArray();
        return $query->where(function ($q) use ($departmentIds) {
            $q->whereIn('department_id', $departmentIds)
                ->orWhereNull('department_id');
        });
    }

    protected function activeOptions(string $modelClass): Collection
    {
        if (!$this->modelTableExists($modelClass)) {
            return collect();
        }

        $query = $modelClass::query()->where('is_active', true);
        $user = $this->user();
        if ($user->isSuperAdmin()) {
            return $query->orderBy('sort_order')->orderBy('label')->get();
        }

        $departmentIds = $user->departments()->pluck('departments.id')->toArray();
        $query->where(function ($q) use ($departmentIds) {
            $q->whereIn('department_id', $departmentIds)
                ->orWhereNull('department_id');
        });

        return $query->orderBy('sort_order')->orderBy('label')->get();
    }

    protected function activeDropdownOptions(string $moduleInternalName, ?int $departmentId = null): Collection
    {
        $modelClass = $this->dropdownOptionModel($moduleInternalName);
        if (!$modelClass) {
            return collect();
        }
        if (!$this->modelTableExists($modelClass)) {
            return collect();
        }

        $query = $modelClass::query()->where('is_active', true);
        if ($departmentId) {
            $query->where(function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId)
                    ->orWhereNull('department_id');
            });
        } else {
            $user = $this->user();
            if (!$user->isSuperAdmin()) {
                $departmentIds = $user->departments()->pluck('departments.id')->toArray();
                $query->where(function ($q) use ($departmentIds) {
                    $q->whereIn('department_id', $departmentIds)
                        ->orWhereNull('department_id');
                });
            }
        }

        return $query->orderBy('sort_order')->orderBy('label')->get();
    }

    protected function modelTableExists(string $modelClass): bool
    {
        $table = (new $modelClass())->getTable();
        return Schema::hasTable($table);
    }

    protected function dropdownOptionModel(string $moduleInternalName): ?string
    {
        return [
            'contact_lead_status' => CrmContactLeadStatusOption::class,
            'contact_region' => CrmContactRegionOption::class,
            'contact_industry' => CrmContactIndustryOption::class,
            'contact_source' => CrmContactSourceOption::class,
            'contact_followup' => CrmContactFollowupOption::class,
            'company_industry' => CrmCompanyIndustryOption::class,
            'company_type' => CrmCompanyTypeOption::class,
            'deal_pipeline' => CrmDealPipeline::class,
            'deal_stage' => CrmDealStage::class,
            'deal_type' => CrmDealTypeOption::class,
            'deal_priority' => CrmDealPriorityOption::class,
            'ticket_pipeline' => CrmTicketPipeline::class,
            'ticket_status' => CrmTicketStatusOption::class,
            'ticket_source' => CrmTicketSourceOption::class,
            'ticket_priority' => CrmTicketPriorityOption::class,
            'task_status' => CrmTaskStatusOption::class,
            'task_priority' => CrmTaskPriorityOption::class,
        ][$moduleInternalName] ?? null;
    }

    protected function assignableUsers(): Collection
    {
        $user = $this->user();
        if ($user->isSuperAdmin()) {
            return User::where('status', 'active')
                ->with('departments:id')
                ->orderBy('name')
                ->get();
        }

        $departmentIds = $user->departments()->pluck('departments.id')->toArray();

        return User::where('status', 'active')
            ->whereHas('departments', function ($query) use ($departmentIds) {
                $query->whereIn('departments.id', $departmentIds);
            })
            ->with('departments:id')
            ->orderBy('name')
            ->get();
    }

    protected function ensureDepartmentAccess(?int $departmentId): void
    {
        if (!$departmentId) {
            return;
        }

        $user = $this->user();
        if ($user->isSuperAdmin()) {
            return;
        }

        $departmentIds = $user->departments()->pluck('departments.id')->toArray();
        if (!in_array($departmentId, $departmentIds)) {
            abort(403, 'Unauthorized department access.');
        }
    }

    protected function ensureCompanyAccess(?int $companyId): void
    {
        if (!$companyId) {
            return;
        }

        $user = $this->user();
        if ($user->isSuperAdmin()) {
            return;
        }

        $companyIds = $user->companies()->pluck('companies.id')->toArray();
        if (!in_array($companyId, $companyIds)) {
            abort(403, 'Unauthorized company access.');
        }
    }

    protected function redirectToIndex(string $status): RedirectResponse
    {
        $route = $this->routeBase ? "crm.hubspot.{$this->routeBase}.index" : 'crm.hubspot.index';

        return redirect()->route($route)->with('success', $status);
    }

    protected function ensureRelatedRecords(array $records, ?int $companyId, ?int $departmentId): void
    {
        $grouped = [];
        foreach ($records as $field => $record) {
            if (!is_array($record) || count($record) < 2) {
                continue;
            }
            [$modelClass, $id] = $record;
            if (!$id) {
                continue;
            }
            $grouped[$modelClass][$field] = (int) $id;
        }

        foreach ($grouped as $modelClass => $fieldMap) {
            $ids = array_values(array_unique($fieldMap));
            $query = $modelClass::query();
            $this->scopeByDepartments($query);
            $items = $query->whereIn('id', $ids)->get()->keyBy('id');

            foreach ($fieldMap as $field => $id) {
                $item = $items->get($id);
                if (!$item) {
                    throw ValidationException::withMessages([
                        $field => 'The selected item is not available.',
                    ]);
                }

                if ($companyId && $item->company_id !== null && (int) $item->company_id !== (int) $companyId) {
                    throw ValidationException::withMessages([
                        $field => 'The selected item does not belong to the chosen company.',
                    ]);
                }

                if ($departmentId && $item->department_id !== null && (int) $item->department_id !== (int) $departmentId) {
                    throw ValidationException::withMessages([
                        $field => 'The selected item does not belong to the chosen department.',
                    ]);
                }
            }
        }
    }

    protected function ensureRelatedRecordAccess(
        string $modelClass,
        ?int $id,
        string $field,
        ?int $companyId = null,
        ?int $departmentId = null
    ): void {
        if (!$id) {
            return;
        }

        $query = $modelClass::query();
        $this->scopeByDepartments($query);
        $record = $query->find($id);

        if (!$record) {
            throw ValidationException::withMessages([
                $field => 'The selected item is not available.',
            ]);
        }

        if ($companyId && $record->company_id !== null && (int) $record->company_id !== (int) $companyId) {
            throw ValidationException::withMessages([
                $field => 'The selected item does not belong to the chosen company.',
            ]);
        }

        if ($departmentId && $record->department_id !== null && (int) $record->department_id !== (int) $departmentId) {
            throw ValidationException::withMessages([
                $field => 'The selected item does not belong to the chosen department.',
            ]);
        }
    }
}

