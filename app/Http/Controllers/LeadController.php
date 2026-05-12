<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\Client;
use App\Models\Source;
use Illuminate\Http\Request;

class LeadController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Lead::with(['client', 'source']);

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->whereHas('client', function($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        // Filter by client
        if ($request->has('client_id') && $request->client_id) {
            $query->where('client_id', $request->client_id);
        }

        $leads = $query->orderBy('created_at', 'desc')->paginate(15);

        // Get statistics for all leads (not just paginated)
        $stats = [
            'total' => Lead::count(),
            'won' => Lead::where('status', 'won')->count(),
            'active' => Lead::whereIn('status', ['new', 'contacted', 'qualified', 'proposal_sent', 'negotiation'])->count(),
            'lost' => Lead::where('status', 'lost')->count(),
        ];

        return view('crm.leads.index', compact('leads', 'stats'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $clients = Client::orderBy('first_name')->get();
        $statuses = ['new', 'contacted', 'qualified', 'proposal_sent', 'negotiation', 'won', 'lost'];
        $sources = Source::orderBy('name')->get();
        return view('crm.leads.create', compact('clients', 'statuses', 'sources'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'client_id' => 'nullable|exists:clients,id',
            'status' => 'required|in:new,contacted,qualified,proposal_sent,negotiation,won,lost',
            'project_summary' => 'nullable|string',
            'source_id' => 'nullable|exists:sources,id',
            'user_id' => 'nullable|exists:users,id',
        ]);

        $lead = Lead::create($validated);

        return redirect()->route('crm.leads.index')
            ->with('success', 'Lead created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Lead $lead)
    {
        $lead->load(['client', 'meetings', 'source']);

        return view('crm.leads.show', compact('lead'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Lead $lead)
    {
        $clients = Client::orderBy('first_name')->get();
        $statuses = ['new', 'contacted', 'qualified', 'proposal_sent', 'negotiation', 'won', 'lost'];
        $sources = Source::orderBy('name')->get();

        return view('crm.leads.edit', compact('lead', 'clients', 'statuses', 'sources'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Lead $lead)
    {
        $validated = $request->validate([
            'client_id' => 'nullable|exists:clients,id',
            'status' => 'required|in:new,contacted,qualified,proposal_sent,negotiation,won,lost',
            'project_summary' => 'nullable|string',
            'source_id' => 'nullable|exists:sources,id',
            'user_id' => 'nullable|exists:users,id',
        ]);
        $lead->update($validated);

        return redirect()->route('crm.leads.index')
            ->with('success', 'Lead updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Lead $lead)
    {
        // Check if lead has meetings
        if ($lead->meetings()->count() > 0) {
            return back()->with('error', 'Cannot delete lead with associated meetings.');
        }

        $lead->delete();

        return redirect()->route('crm.leads.index')
            ->with('success', 'Lead deleted successfully.');
    }

    /**
     * Get leads for AJAX requests (for dropdowns, etc.)
     */
    public function getLeads(Request $request)
    {
        $query = Lead::with('client');

        if ($request->has('search')) {
            $query->whereHas('client', function($q) use ($request) {
                $q->where('first_name', 'like', "%{$request->search}%")
                  ->orWhere('last_name', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%");
            });
        }

        $leads = $query->orderBy('created_at', 'desc')->limit(10)->get(['id', 'client_id']);

        return response()->json($leads);
    }
}
