<?php

namespace App\Http\Controllers\Crm\Hubspot;

use App\Models\Client;
use App\Models\CrmCall;
use App\Models\CrmCompany;
use App\Models\CrmContact;
use App\Models\CrmContactFollowupOption;
use App\Models\CrmContactIndustryOption;
use App\Models\CrmContactLeadStatusOption;
use App\Models\CrmContactRegionOption;
use App\Models\CrmContactSourceOption;
use App\Models\CrmDeal;
use App\Models\CrmEmailThread;
use App\Models\CrmNote;
use App\Models\CrmTask;
use App\Models\CrmTicket;
use App\Models\Department;
use App\Models\Meeting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class ContactsController extends BaseHubspotController
{
    protected string $module = 'Contacts';
    protected string $permissionBase = 'crm contacts';
    protected string $routeBase = 'contacts';

    public function index(Request $request)
    {
        $search = $request->get('search');
        $departmentId = $request->get('department_id');

        $query = CrmContact::with(['crmCompany', 'owner'])
            ->orderByDesc('updated_at');

        $this->scopeByDepartments($query);

        if ($departmentId) {
            $this->ensureDepartmentAccess((int) $departmentId);
            $query->where('department_id', $departmentId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('email', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('job_title', 'like', "%{$search}%");
            });
        }

        $contacts = $query->paginate(20)->withQueryString();
        $departments = $this->accessibleDepartments();

        return view('crm.hubspot.contacts.index', compact('contacts', 'search', 'departments', 'departmentId'));
    }

    public function create()
    {
        $companies = $this->accessibleCompanies();
        $departments = $this->accessibleDepartments();
        $owners = $this->assignableUsers();

        $crmCompanies = $this->scopeByDepartments(CrmCompany::query())
            ->orderBy('name')
            ->get();
        $clients = $this->scopeByDepartments(Client::query())
            ->orderBy('first_name')
            ->get();

        $leadStatuses = $this->activeDropdownOptions('contact_lead_status');
        $regions = $this->activeDropdownOptions('contact_region');
        $industries = $this->activeDropdownOptions('contact_industry');
        $sources = $this->activeDropdownOptions('contact_source');
        $followups = $this->activeDropdownOptions('contact_followup');

        return view('crm.hubspot.contacts.create', compact(
            'companies',
            'departments',
            'owners',
            'crmCompanies',
            'clients',
            'leadStatuses',
            'regions',
            'industries',
            'sources',
            'followups'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'department_id' => 'required|exists:departments,id',
            'owner_id' => 'nullable|exists:users,id',
            'email' => 'nullable|email',
            'first_name' => 'nullable|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'job_title' => 'nullable|string|max:255',
            'form_url' => 'nullable|url|max:255',
            'country_region' => 'nullable|string|max:255',
            'skype' => 'nullable|string|max:255',
            'mobile_phone' => 'nullable|string|max:50',
            'message' => 'nullable|string',
            'meeting_schedule_date' => 'nullable|date',
            'lead_status_option_id' => 'nullable|exists:crm_contact_lead_status_options,id',
            'region_option_id' => 'nullable|exists:crm_contact_region_options,id',
            'industry_option_id' => 'nullable|exists:crm_contact_industry_options,id',
            'source_option_id' => 'nullable|exists:crm_contact_source_options,id',
            'followup_option_id' => 'nullable|exists:crm_contact_followup_options,id',
            'crm_company_id' => 'nullable|exists:crm_companies,id',
            'client_id' => 'nullable|exists:clients,id',
        ]);

        if (!$validated['email'] && !$validated['first_name'] && !$validated['last_name']) {
            return back()
                ->withErrors(['email' => 'Provide at least an email or a name for the contact.'])
                ->withInput();
        }

        $this->ensureCompanyAccess((int) $validated['company_id']);
        $this->ensureDepartmentAccess((int) $validated['department_id']);

        $this->ensureRelatedRecords([
            'lead_status_option_id' => [CrmContactLeadStatusOption::class, $validated['lead_status_option_id'] ?? null],
            'region_option_id' => [CrmContactRegionOption::class, $validated['region_option_id'] ?? null],
            'industry_option_id' => [CrmContactIndustryOption::class, $validated['industry_option_id'] ?? null],
            'source_option_id' => [CrmContactSourceOption::class, $validated['source_option_id'] ?? null],
            'followup_option_id' => [CrmContactFollowupOption::class, $validated['followup_option_id'] ?? null],
            'crm_company_id' => [CrmCompany::class, $validated['crm_company_id'] ?? null],
            'client_id' => [Client::class, $validated['client_id'] ?? null],
        ], (int) $validated['company_id'], (int) $validated['department_id']);

        $validated['owner_id'] = $validated['owner_id'] ?? $this->user()->id;
        $validated['created_by'] = $this->user()->id;
        $validated['updated_by'] = $this->user()->id;

        CrmContact::create($validated);

        return $this->redirectToIndex('Contact created successfully.');
    }

    public function show($id)
    {
        $contact = $this->scopeByDepartments(CrmContact::query())
            ->with(['crmCompany', 'owner', 'client', 'leadStatusOption', 'company'])
            ->findOrFail($id);

        $safeRoute = static function (string $name, $parameter = null): ?string {
            if (!Route::has($name)) {
                return null;
            }

            return $parameter ? route($name, $parameter) : route($name);
        };

        $activityData = $this->buildContactActivityData($contact, $safeRoute);

        $companies = $this->accessibleCompanies();
        $departments = $this->accessibleDepartments();
        $owners = $this->assignableUsers();
        $assignees = $this->assignableUsers();

        $crmCompanies = $this->scopeByDepartments(CrmCompany::query())->orderBy('name')->get();
        $deals = $this->scopeByDepartments(CrmDeal::query())->orderBy('name')->get();
        $tickets = $this->scopeByDepartments(CrmTicket::query())->orderBy('name')->get();

        $relatedOptions = [
            'crm_contact' => $this->scopeByDepartments(CrmContact::query())->orderBy('first_name')->get(),
            'crm_company' => $crmCompanies,
            'crm_deal' => $deals,
            'crm_ticket' => $tickets,
        ];

        $statuses = $this->taskStatusOptions();
        $priorities = $this->taskPriorityOptions();

        $directions = $this->callDirections();
        $outcomes = $this->callOutcomes();
        $meetingTypes = $this->meetingTypes();
        $meetingStatuses = $this->meetingStatuses();

        $meetingFormData = $this->meetingFormData();

        return view('crm.hubspot.contacts.show', array_merge($activityData, compact(
            'contact',
            'companies',
            'departments',
            'owners',
            'assignees',
            'crmCompanies',
            'deals',
            'tickets',
            'relatedOptions',
            'statuses',
            'priorities',
            'directions',
            'outcomes',
            'meetingTypes',
            'meetingStatuses',
            'meetingFormData'
        )));
    }

    public function activities($id)
    {
        $contact = $this->scopeByDepartments(CrmContact::query())
            ->with(['crmCompany', 'owner', 'client', 'company'])
            ->findOrFail($id);

        $safeRoute = static function (string $name, $parameter = null): ?string {
            if (!Route::has($name)) {
                return null;
            }

            return $parameter ? route($name, $parameter) : route($name);
        };

        $activityData = $this->buildContactActivityData($contact, $safeRoute);
        $activityFeed = $activityData['activityFeed'];

        return response()->json([
            'count' => $activityFeed->count(),
            'activityFeed' => $activityFeed->map(fn ($item) => [
                'type' => $item['type'],
                'title' => $item['title'],
                'summary' => $item['summary'],
                'date' => $item['date']?->toIso8601String(),
                'date_label' => $item['date']?->format('M d, Y g:i A') ?? '—',
                'route' => $item['route'],
                'meta' => $item['meta'] ?? null,
            ])->values(),            'records' => [
                'notes' => $activityData['notes']
                    ->sortByDesc(fn ($note) => $note->updated_at ?? $note->created_at)
                    ->take(10)
                    ->map(fn ($note) => [
                    'title' => $note->title ?: 'Note',
                    'subtitle' => $note->description ?? '—',
                    'date_label' => ($note->updated_at ?? $note->created_at)?->format('M d, Y g:i A') ?? '—',
                    'route' => route('crm.hubspot.notes.show', $note),
                ])->values(),
                'emails' => $activityData['threads']
                    ->sortByDesc(fn ($thread) => $thread->last_message_at ?? $thread->updated_at)
                    ->take(10)
                    ->map(fn ($thread) => [
                    'title' => $thread->subject ?: 'Email thread',
                    'subtitle' => $thread->last_message_at?->format('M d, Y g:i A') ?? '—',
                    'date_label' => $thread->last_message_at?->format('M d, Y g:i A') ?? '—',
                    'route' => route('crm.hubspot.mail.show', $thread),
                ])->values(),
                'calls' => $activityData['calls']
                    ->sortByDesc(fn ($call) => $call->started_at ?? $call->created_at)
                    ->take(10)
                    ->map(fn ($call) => [
                    'title' => 'Logged call',
                    'subtitle' => $call->notes ?? '—',
                    'date_label' => ($call->started_at ?? $call->created_at)?->format('M d, Y g:i A') ?? '—',
                    'route' => route('crm.hubspot.calls.show', $call),
                ])->values(),
                'tasks' => $activityData['tasks']
                    ->sortByDesc(fn ($task) => $task->updated_at ?? $task->created_at)
                    ->take(10)
                    ->map(fn ($task) => [
                    'title' => $task->title,
                    'subtitle' => $task->status ? ucfirst(str_replace('_', ' ', $task->status)) : '—',
                    'date_label' => ($task->updated_at ?? $task->created_at)?->format('M d, Y g:i A') ?? '—',
                    'route' => route('crm.hubspot.tasks.show', $task),
                ])->values(),
                'meetings' => $activityData['meetings']
                    ->sortByDesc(fn ($meeting) => $meeting->start_time ?? $meeting->meeting_date ?? $meeting->updated_at)
                    ->take(10)
                    ->map(fn ($meeting) => [
                    'title' => $meeting->title ?: 'Meeting',
                    'subtitle' => $meeting->status ? ucfirst(str_replace('_', ' ', $meeting->status)) : '—',
                    'date_label' => ($meeting->start_time ?? $meeting->meeting_date ?? $meeting->updated_at)?->format('M d, Y g:i A') ?? '—',
                    'route' => Route::has('meetings.show') ? route('meetings.show', $meeting) : null,
                ])->values(),
            ],
        ]);
    }

    private function buildContactActivityData(CrmContact $contact, callable $safeRoute): array
    {
        $callsQuery = CrmCall::with(['owner'])
            ->where('contact_id', $contact->id);
        $this->scopeByDepartments($callsQuery);
        $calls = $callsQuery->orderByDesc('started_at')->get();

        $threadsQuery = CrmEmailThread::query()
            ->where('contact_id', $contact->id);
        $this->scopeByDepartments($threadsQuery);
        $threads = $threadsQuery->orderByDesc('last_message_at')->get();

        $tasksQuery = CrmTask::with(['assignedUser'])
            ->where('related_type', 'crm_contact')
            ->where('related_id', $contact->id);
        $this->scopeByDepartments($tasksQuery);
        $tasks = $tasksQuery->orderByDesc('due_at')->get();

        $dealsQuery = CrmDeal::query()
            ->where('primary_contact_id', $contact->id);
        $this->scopeByDepartments($dealsQuery);
        $deals = $dealsQuery->orderByDesc('updated_at')->get();

        $ticketsQuery = CrmTicket::query()
            ->where('contact_id', $contact->id);
        $this->scopeByDepartments($ticketsQuery);
        $tickets = $ticketsQuery->orderByDesc('updated_at')->get();

        $notesQuery = CrmNote::query()
            ->where('contact_id', $contact->id);
        $this->scopeByDepartments($notesQuery);
        $notes = $notesQuery->orderByDesc('updated_at')->get();

        $meetings = collect();
        if ($contact->client_id) {
            $meetingsQuery = Meeting::with(['user'])
                ->where('client_id', $contact->client_id);

            if (!$this->user()->isSuperAdmin()) {
                $departmentIds = $this->user()->departments()->pluck('departments.id')->toArray();
                $meetingsQuery->where(function ($query) use ($departmentIds) {
                    $query->whereIn('department_id', $departmentIds)
                        ->orWhereNull('department_id');
                });
            }

            $meetings = $meetingsQuery->orderByDesc('start_time')->get();
        }

        $activityFeed = collect()
            ->merge($calls->map(fn ($call) => [
                'type' => 'call',
                'title' => $call->subject ?: 'Call logged',
                'summary' => $call->notes,
                'date' => $call->started_at ?? $call->updated_at,
                'route' => $safeRoute('crm.hubspot.calls.show', $call),
                'meta' => $call->owner?->name,
            ]))
            ->merge($threads->map(fn ($thread) => [
                'type' => 'email',
                'title' => $thread->subject ?: 'Email thread',
                'summary' => $thread->last_message_at ? 'Last message ' . $thread->last_message_at->format('M d, Y g:i A') : null,
                'date' => $thread->last_message_at ?? $thread->updated_at,
                'route' => $safeRoute('crm.hubspot.mail.show', $thread),
                'meta' => null,
            ]))
            ->merge($tasks->map(fn ($task) => [
                'type' => 'task',
                'title' => $task->title,
                'summary' => $task->status ? ucfirst(str_replace('_', ' ', $task->status)) : null,
                'date' => $task->updated_at ?? $task->created_at,
                'route' => $safeRoute('crm.hubspot.tasks.show', $task),
                'meta' => $task->assignedUser?->name,
            ]))
            ->merge($notes->map(fn ($note) => [
                'type' => 'note',
                'title' => $note->title ?: 'Note',
                'summary' => $note->description,
                'date' => $note->updated_at ?? $note->created_at,
                'route' => $safeRoute('crm.hubspot.notes.show', $note),
                'meta' => null,
            ]))
            ->merge($meetings->map(fn ($meeting) => [
                'type' => 'meeting',
                'title' => $meeting->title ?: 'Meeting',
                'summary' => $meeting->status ? ucfirst(str_replace('_', ' ', $meeting->status)) : null,
                'date' => $meeting->start_time ?? $meeting->meeting_date ?? $meeting->updated_at,
                'route' => $safeRoute('meetings.show', $meeting),
                'meta' => $meeting->user?->name,
            ]));

        if ($contact->message) {
            $activityFeed->push([
                'type' => 'note',
                'title' => 'Contact note',
                'summary' => $contact->message,
                'date' => $contact->updated_at ?? $contact->created_at,
                'route' => null,
                'meta' => $contact->owner?->name,
            ]);
        }

        $activityFeed = $activityFeed
            ->filter(fn ($item) => !empty($item['date']))
            ->sortByDesc('date')
            ->values();

        $upcomingActivities = collect()
            ->merge($tasks->filter(fn ($task) => $task->due_at && $task->due_at->isFuture())->map(fn ($task) => [
                'type' => 'task',
                'title' => $task->title,
                'date' => $task->due_at,
                'route' => $safeRoute('crm.hubspot.tasks.show', $task),
            ]))
            ->merge($meetings->filter(fn ($meeting) => $meeting->start_time && $meeting->start_time->isFuture())->map(fn ($meeting) => [
                'type' => 'meeting',
                'title' => $meeting->title ?: 'Meeting',
                'date' => $meeting->start_time,
                'route' => $safeRoute('meetings.show', $meeting),
            ]))
            ->sortBy('date')
            ->values();

        return compact(
            'calls',
            'threads',
            'tasks',
            'deals',
            'tickets',
            'notes',
            'meetings',
            'activityFeed',
            'upcomingActivities'
        );
    }

    private function meetingFormData(): array
    {
        $user = $this->user();

        if ($user->isSuperAdmin()) {
            $clients = Client::orderBy('first_name')->get();
            $departments = Department::where('is_active', true)->orderBy('department_name')->get();
            $users = User::where('status', 'active')->orderBy('name')->get();
        } else {
            $departmentIds = $user->departments()->pluck('departments.id')->toArray();
            $clients = Client::where(function ($query) use ($departmentIds) {
                $query->whereIn('department_id', $departmentIds)
                    ->orWhereNull('department_id');
            })->orderBy('first_name')->get();

            $departments = $user->departments()->where('is_active', true)->orderBy('department_name')->get();
            $users = User::where('status', 'active')
                ->whereHas('departments', function ($dq) use ($departmentIds) {
                    $dq->whereIn('departments.id', $departmentIds);
                })
                ->orderBy('name')
                ->get();
        }

        return compact('clients', 'departments', 'users');
    }

    public function edit($id)
    {
        $contact = $this->scopeByDepartments(CrmContact::query())->findOrFail($id);

        $companies = $this->accessibleCompanies();
        $departments = $this->accessibleDepartments();
        $owners = $this->assignableUsers();
        $crmCompanies = $this->scopeByDepartments(CrmCompany::query())
            ->orderBy('name')
            ->get();
        $clients = $this->scopeByDepartments(Client::query())
            ->orderBy('first_name')
            ->get();

        $leadStatuses = $this->activeOptions(CrmContactLeadStatusOption::class);
        $regions = $this->activeOptions(CrmContactRegionOption::class);
        $industries = $this->activeOptions(CrmContactIndustryOption::class);
        $sources = $this->activeOptions(CrmContactSourceOption::class);
        $followups = $this->activeOptions(CrmContactFollowupOption::class);

        return view('crm.hubspot.contacts.edit', compact(
            'contact',
            'companies',
            'departments',
            'owners',
            'crmCompanies',
            'clients',
            'leadStatuses',
            'regions',
            'industries',
            'sources',
            'followups'
        ));
    }

    public function update(Request $request, $id)
    {
        $contact = $this->scopeByDepartments(CrmContact::query())->findOrFail($id);

        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'department_id' => 'required|exists:departments,id',
            'owner_id' => 'nullable|exists:users,id',
            'email' => 'nullable|email',
            'first_name' => 'nullable|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'job_title' => 'nullable|string|max:255',
            'form_url' => 'nullable|url|max:255',
            'country_region' => 'nullable|string|max:255',
            'skype' => 'nullable|string|max:255',
            'mobile_phone' => 'nullable|string|max:50',
            'message' => 'nullable|string',
            'meeting_schedule_date' => 'nullable|date',
            'lead_status_option_id' => 'nullable|exists:crm_contact_lead_status_options,id',
            'region_option_id' => 'nullable|exists:crm_contact_region_options,id',
            'industry_option_id' => 'nullable|exists:crm_contact_industry_options,id',
            'source_option_id' => 'nullable|exists:crm_contact_source_options,id',
            'followup_option_id' => 'nullable|exists:crm_contact_followup_options,id',
            'crm_company_id' => 'nullable|exists:crm_companies,id',
            'client_id' => 'nullable|exists:clients,id',
        ]);

        $this->ensureCompanyAccess((int) $validated['company_id']);
        $this->ensureDepartmentAccess((int) $validated['department_id']);

        $this->ensureRelatedRecords([
            'lead_status_option_id' => [CrmContactLeadStatusOption::class, $validated['lead_status_option_id'] ?? null],
            'region_option_id' => [CrmContactRegionOption::class, $validated['region_option_id'] ?? null],
            'industry_option_id' => [CrmContactIndustryOption::class, $validated['industry_option_id'] ?? null],
            'source_option_id' => [CrmContactSourceOption::class, $validated['source_option_id'] ?? null],
            'followup_option_id' => [CrmContactFollowupOption::class, $validated['followup_option_id'] ?? null],
            'crm_company_id' => [CrmCompany::class, $validated['crm_company_id'] ?? null],
            'client_id' => [Client::class, $validated['client_id'] ?? null],
        ], (int) $validated['company_id'], (int) $validated['department_id']);

        $validated['updated_by'] = $this->user()->id;
        $contact->update($validated);

        return $this->redirectToIndex('Contact updated successfully.');
    }

    public function destroy($id)
    {
        $contact = $this->scopeByDepartments(CrmContact::query())->findOrFail($id);
        $contact->delete();

        return $this->redirectToIndex('Contact deleted successfully.');
    }
}

