<?php

namespace App\Http\Controllers\Crm\Hubspot;

use App\Models\CrmCompany;
use App\Models\CrmContact;
use App\Models\CrmDeal;
use App\Models\CrmTask;
use App\Models\CrmTaskPriorityOption;
use App\Models\CrmTaskStatusOption;
use App\Models\CrmTicket;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TasksController extends BaseHubspotController
{
    protected string $module = 'Tasks';
    protected string $permissionBase = 'crm tasks';
    protected string $routeBase = 'tasks';

    public function index(Request $request)
    {
        $search = $request->get('search');

        $query = CrmTask::with('assignedUser')->orderByDesc('due_at');
        $this->scopeByDepartments($query);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $tasks = $query->paginate(20)->withQueryString();
        $statusLabels = $this->activeOptions(CrmTaskStatusOption::class)->pluck('label', 'internal_name');
        $priorityLabels = $this->activeOptions(CrmTaskPriorityOption::class)->pluck('label', 'internal_name');

        return view('crm.hubspot.tasks.index', compact('tasks', 'search', 'statusLabels', 'priorityLabels'));
    }

    public function create()
    {
        $companies = $this->accessibleCompanies();
        $departments = $this->accessibleDepartments();
        $assignees = $this->assignableUsers();
        $relatedOptions = $this->relatedOptions();

        $statuses = $this->taskStatusOptions();
        $priorities = $this->taskPriorityOptions();

        return view('crm.hubspot.tasks.create', compact(
            'companies',
            'departments',
            'assignees',
            'relatedOptions',
            'statuses',
            'priorities'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'department_id' => 'required|exists:departments,id',
            'assigned_to' => 'nullable|exists:users,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|string|max:50',
            'priority' => 'nullable|string|max:50',
            'due_at' => 'nullable|date',
            'related_type' => 'nullable|string|max:50',
            'related_id' => 'nullable|integer',
        ]);

        $this->ensureCompanyAccess((int) $validated['company_id']);
        $this->ensureDepartmentAccess((int) $validated['department_id']);

        $this->validateRelatedContext($validated);

        $validated['created_by'] = $this->user()->id;
        $validated['updated_by'] = $this->user()->id;

        $task = CrmTask::create($validated);
        $task->load('assignedUser');

        if ($request->expectsJson()) {
            $activityDate = $task->due_at ?? $task->updated_at;
            $statusLabel = $task->status ? ucfirst(str_replace('_', ' ', $task->status)) : null;

            return response()->json([
                'message' => 'Task created successfully.',
                'activity' => [
                    'type' => 'task',
                    'title' => $task->title,
                    'summary' => $statusLabel,
                    'date' => $activityDate?->toIso8601String(),
                    'date_label' => $activityDate?->format('M d, Y g:i A') ?? '—',
                    'route' => route('crm.hubspot.tasks.show', $task),
                    'meta' => $task->assignedUser?->name,
                ],
                'record' => $task->only(['id', 'title', 'related_type', 'related_id']),
            ], 201);
        }

        return $this->redirectToIndex('Task created successfully.');
    }

    public function show($id)
    {
        $task = $this->scopeByDepartments(CrmTask::query())
            ->findOrFail($id);

        $statusLabels = $this->activeOptions(CrmTaskStatusOption::class)->pluck('label', 'internal_name');
        $priorityLabels = $this->activeOptions(CrmTaskPriorityOption::class)->pluck('label', 'internal_name');

        return view('crm.hubspot.tasks.show', compact('task', 'statusLabels', 'priorityLabels'));
    }

    public function edit($id)
    {
        $task = $this->scopeByDepartments(CrmTask::query())->findOrFail($id);

        $companies = $this->accessibleCompanies();
        $departments = $this->accessibleDepartments();
        $assignees = $this->assignableUsers();
        $relatedOptions = $this->relatedOptions();

        $statuses = $this->taskStatusOptions();
        $priorities = $this->taskPriorityOptions();

        return view('crm.hubspot.tasks.edit', compact(
            'task',
            'companies',
            'departments',
            'assignees',
            'relatedOptions',
            'statuses',
            'priorities'
        ));
    }

    public function update(Request $request, $id)
    {
        $task = $this->scopeByDepartments(CrmTask::query())->findOrFail($id);

        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'department_id' => 'required|exists:departments,id',
            'assigned_to' => 'nullable|exists:users,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|string|max:50',
            'priority' => 'nullable|string|max:50',
            'due_at' => 'nullable|date',
            'related_type' => 'nullable|string|max:50',
            'related_id' => 'nullable|integer',
        ]);

        $this->ensureCompanyAccess((int) $validated['company_id']);
        $this->ensureDepartmentAccess((int) $validated['department_id']);

        $this->validateRelatedContext($validated);

        $validated['updated_by'] = $this->user()->id;
        $task->update($validated);

        return $this->redirectToIndex('Task updated successfully.');
    }

    public function destroy($id)
    {
        $task = $this->scopeByDepartments(CrmTask::query())->findOrFail($id);
        $task->delete();

        return $this->redirectToIndex('Task deleted successfully.');
    }

    private function relatedOptions(): array
    {
        $contacts = $this->scopeByDepartments(CrmContact::query())->orderBy('first_name')->get();
        $companies = $this->scopeByDepartments(CrmCompany::query())->orderBy('name')->get();
        $deals = $this->scopeByDepartments(CrmDeal::query())->orderBy('name')->get();
        $tickets = $this->scopeByDepartments(CrmTicket::query())->orderBy('name')->get();

        return [
            'crm_contact' => $contacts,
            'crm_company' => $companies,
            'crm_deal' => $deals,
            'crm_ticket' => $tickets,
        ];
    }

    private function validateRelatedContext(array &$validated): void
    {
        $relatedType = $validated['related_type'] ?? null;
        $relatedId = $validated['related_id'] ?? null;

        if ($relatedId && !$relatedType) {
            throw ValidationException::withMessages([
                'related_type' => 'Select a related type when choosing a related record.',
            ]);
        }

        $typeMap = [
            'crm_contact' => CrmContact::class,
            'crm_company' => CrmCompany::class,
            'crm_deal' => CrmDeal::class,
            'crm_ticket' => CrmTicket::class,
        ];

        if ($relatedType && !array_key_exists($relatedType, $typeMap)) {
            throw ValidationException::withMessages([
                'related_type' => 'The selected related type is invalid.',
            ]);
        }

        if ($relatedType && $relatedId) {
            $this->ensureRelatedRecordAccess(
                $typeMap[$relatedType],
                (int) $relatedId,
                'related_id',
                (int) $validated['company_id'],
                (int) $validated['department_id']
            );
        }

        if (!$relatedType) {
            $validated['related_id'] = null;
        }
    }
}

