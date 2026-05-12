<?php

namespace App\Http\Controllers\Crm\Hubspot;

use App\Models\CrmCompany;
use App\Models\CrmContact;
use App\Models\CrmDeal;
use App\Models\CrmEmailMessage;
use App\Models\CrmEmailThread;
use App\Models\CrmTicket;
use Illuminate\Http\Request;

class MailController extends BaseHubspotController
{
    protected string $module = 'Mail Inbox';
    protected string $permissionBase = 'crm mail';
    protected string $routeBase = 'mail';

    public function index(Request $request)
    {
        $search = $request->get('search');

        $query = CrmEmailThread::with(['contact', 'crmCompany', 'deal', 'ticket'])
            ->orderByDesc('last_message_at');
        $this->scopeByDepartments($query);

        if ($search) {
            $query->where('subject', 'like', "%{$search}%");
        }

        $threads = $query->paginate(20)->withQueryString();

        return view('crm.hubspot.mail.index', compact('threads', 'search'));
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

        return view('crm.hubspot.mail.create', compact(
            'companies',
            'departments',
            'owners',
            'contacts',
            'crmCompanies',
            'deals',
            'tickets'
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
            'thread_key' => 'nullable|string|max:255',
            'last_message_at' => 'nullable|date',
        ]);

        $this->ensureCompanyAccess((int) $validated['company_id']);
        $this->ensureDepartmentAccess((int) $validated['department_id']);

        $this->ensureRelatedRecords([
            'contact_id' => [CrmContact::class, $validated['contact_id'] ?? null],
            'crm_company_id' => [CrmCompany::class, $validated['crm_company_id'] ?? null],
            'deal_id' => [CrmDeal::class, $validated['deal_id'] ?? null],
            'ticket_id' => [CrmTicket::class, $validated['ticket_id'] ?? null],
        ], (int) $validated['company_id'], (int) $validated['department_id']);

        $validated['owner_id'] = $validated['owner_id'] ?? $this->user()->id;
        $validated['created_by'] = $this->user()->id;
        $validated['updated_by'] = $this->user()->id;

        $thread = CrmEmailThread::create($validated);
        $thread->load('owner');

        if ($request->expectsJson()) {
            $activityDate = $thread->last_message_at ?? $thread->updated_at;

            return response()->json([
                'message' => 'Thread created successfully.',
                'activity' => [
                    'type' => 'email',
                    'title' => $thread->subject ?: 'Email thread',
                    'summary' => $thread->last_message_at ? 'Last message ' . $thread->last_message_at->format('M d, Y g:i A') : null,
                    'date' => $activityDate?->toIso8601String(),
                    'date_label' => $activityDate?->format('M d, Y g:i A') ?? '—',
                    'route' => route('crm.hubspot.mail.show', $thread),
                    'meta' => $thread->owner?->name,
                ],
                'record' => $thread->only(['id', 'subject', 'contact_id']),
            ], 201);
        }

        return $this->redirectToIndex('Thread created successfully.');
    }

    public function show($id)
    {
        $thread = $this->scopeByDepartments(CrmEmailThread::query())
            ->with(['messages', 'contact', 'crmCompany', 'deal', 'ticket'])
            ->findOrFail($id);

        return view('crm.hubspot.mail.show', compact('thread'));
    }

    public function edit($id)
    {
        $thread = $this->scopeByDepartments(CrmEmailThread::query())->findOrFail($id);

        $companies = $this->accessibleCompanies();
        $departments = $this->accessibleDepartments();
        $owners = $this->assignableUsers();
        $contacts = $this->scopeByDepartments(CrmContact::query())->orderBy('first_name')->get();
        $crmCompanies = $this->scopeByDepartments(CrmCompany::query())->orderBy('name')->get();
        $deals = $this->scopeByDepartments(CrmDeal::query())->orderBy('name')->get();
        $tickets = $this->scopeByDepartments(CrmTicket::query())->orderBy('name')->get();

        return view('crm.hubspot.mail.edit', compact(
            'thread',
            'companies',
            'departments',
            'owners',
            'contacts',
            'crmCompanies',
            'deals',
            'tickets'
        ));
    }

    public function update(Request $request, $id)
    {
        $thread = $this->scopeByDepartments(CrmEmailThread::query())->findOrFail($id);

        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'department_id' => 'required|exists:departments,id',
            'owner_id' => 'nullable|exists:users,id',
            'contact_id' => 'nullable|exists:crm_contacts,id',
            'crm_company_id' => 'nullable|exists:crm_companies,id',
            'deal_id' => 'nullable|exists:crm_deals,id',
            'ticket_id' => 'nullable|exists:crm_tickets,id',
            'subject' => 'nullable|string|max:255',
            'thread_key' => 'nullable|string|max:255',
            'last_message_at' => 'nullable|date',
        ]);

        $this->ensureCompanyAccess((int) $validated['company_id']);
        $this->ensureDepartmentAccess((int) $validated['department_id']);

        $this->ensureRelatedRecords([
            'contact_id' => [CrmContact::class, $validated['contact_id'] ?? null],
            'crm_company_id' => [CrmCompany::class, $validated['crm_company_id'] ?? null],
            'deal_id' => [CrmDeal::class, $validated['deal_id'] ?? null],
            'ticket_id' => [CrmTicket::class, $validated['ticket_id'] ?? null],
        ], (int) $validated['company_id'], (int) $validated['department_id']);

        $validated['updated_by'] = $this->user()->id;
        $thread->update($validated);

        return $this->redirectToIndex('Thread updated successfully.');
    }

    public function destroy($id)
    {
        $thread = $this->scopeByDepartments(CrmEmailThread::query())->findOrFail($id);
        $thread->delete();

        return $this->redirectToIndex('Thread deleted successfully.');
    }

    public function storeMessage(Request $request, $threadId)
    {
        $thread = $this->scopeByDepartments(CrmEmailThread::query())->findOrFail($threadId);

        $validated = $request->validate([
            'direction' => 'nullable|string|max:50',
            'from_email' => 'nullable|string|max:255',
            'to_emails' => 'nullable|string',
            'body_text' => 'nullable|string',
            'body_html' => 'nullable|string',
            'sent_at' => 'nullable|date',
            'provider_message_id' => 'nullable|string|max:255',
        ]);

        $validated['thread_id'] = $thread->id;
        $validated['created_by'] = $this->user()->id;
        $validated['updated_by'] = $this->user()->id;

        CrmEmailMessage::create($validated);

        $thread->update(['last_message_at' => $validated['sent_at'] ?? now()]);

        return redirect()->route('crm.hubspot.mail.show', $thread)->with('success', 'Message added.');
    }

    public function destroyMessage($threadId, $messageId)
    {
        $thread = $this->scopeByDepartments(CrmEmailThread::query())->findOrFail($threadId);
        $message = $thread->messages()->where('id', $messageId)->firstOrFail();
        $message->delete();

        return redirect()->route('crm.hubspot.mail.show', $thread)->with('success', 'Message deleted.');
    }
}

