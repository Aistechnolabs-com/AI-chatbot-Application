<?php

namespace App\Http\Controllers\Crm\Hubspot;

use App\Models\CrmContact;
use App\Models\CrmNote;
use Illuminate\Http\Request;

class NotesController extends BaseHubspotController
{
    protected string $module = 'Notes';
    protected string $permissionBase = 'crm notes';
    protected string $routeBase = 'notes';

    public function index(Request $request)
    {
        $search = $request->get('search');

        $query = CrmNote::with(['contact', 'company', 'department'])->orderByDesc('updated_at');
        $this->scopeByDepartments($query);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $notes = $query->paginate(20)->withQueryString();

        return view('crm.hubspot.notes.index', compact('notes', 'search'));
    }

    public function create(Request $request)
    {
        $companies = $this->accessibleCompanies();
        $departments = $this->accessibleDepartments();
        $contacts = $this->scopeByDepartments(CrmContact::query())->orderBy('first_name')->get();
        $selectedContactId = $request->get('contact_id');

        return view('crm.hubspot.notes.create', compact(
            'companies',
            'departments',
            'contacts',
            'selectedContactId'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'department_id' => 'required|exists:departments,id',
            'contact_id' => 'required|exists:crm_contacts,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $this->ensureCompanyAccess((int) $validated['company_id']);
        $this->ensureDepartmentAccess((int) $validated['department_id']);

        $this->ensureRelatedRecordAccess(
            CrmContact::class,
            (int) $validated['contact_id'],
            'contact_id',
            (int) $validated['company_id'],
            (int) $validated['department_id']
        );

        $validated['created_by'] = $this->user()->id;
        $validated['updated_by'] = $this->user()->id;

        $note = CrmNote::create($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Note created successfully.',
                'activity' => [
                    'type' => 'note',
                    'title' => $note->title ?: 'Note',
                    'summary' => $note->description,
                    'date' => ($note->updated_at ?? $note->created_at)?->toIso8601String(),
                    'date_label' => ($note->updated_at ?? $note->created_at)?->format('M d, Y g:i A') ?? '—',
                    'route' => route('crm.hubspot.notes.show', $note),
                    'meta' => null,
                ],
                'record' => $note->only(['id', 'title', 'description', 'contact_id']),
            ], 201);
        }

        return $this->redirectToIndex('Note created successfully.');
    }

    public function show($id)
    {
        $note = $this->scopeByDepartments(CrmNote::query())
            ->with(['contact', 'company', 'department'])
            ->findOrFail($id);

        return view('crm.hubspot.notes.show', compact('note'));
    }

    public function edit($id)
    {
        $note = $this->scopeByDepartments(CrmNote::query())->findOrFail($id);

        $companies = $this->accessibleCompanies();
        $departments = $this->accessibleDepartments();
        $contacts = $this->scopeByDepartments(CrmContact::query())->orderBy('first_name')->get();

        return view('crm.hubspot.notes.edit', compact(
            'note',
            'companies',
            'departments',
            'contacts'
        ));
    }

    public function update(Request $request, $id)
    {
        $note = $this->scopeByDepartments(CrmNote::query())->findOrFail($id);

        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'department_id' => 'required|exists:departments,id',
            'contact_id' => 'required|exists:crm_contacts,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $this->ensureCompanyAccess((int) $validated['company_id']);
        $this->ensureDepartmentAccess((int) $validated['department_id']);

        $this->ensureRelatedRecordAccess(
            CrmContact::class,
            (int) $validated['contact_id'],
            'contact_id',
            (int) $validated['company_id'],
            (int) $validated['department_id']
        );

        $validated['updated_by'] = $this->user()->id;
        $note->update($validated);

        return $this->redirectToIndex('Note updated successfully.');
    }

    public function destroy($id)
    {
        $note = $this->scopeByDepartments(CrmNote::query())->findOrFail($id);
        $note->delete();

        return $this->redirectToIndex('Note deleted successfully.');
    }
}

