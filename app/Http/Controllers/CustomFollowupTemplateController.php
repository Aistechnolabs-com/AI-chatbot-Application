<?php

namespace App\Http\Controllers;

use App\Models\CustomFollowupTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CustomFollowupTemplateController extends Controller
{
    /**
     * Display a listing of the custom follow-up templates.
     */
    public function index()
    {
        $templates = CustomFollowupTemplate::ordered()->get();
        
        return view('admin.custom-followup-templates.index', compact('templates'));
    }

    /**
     * Show the form for creating a new template.
     */
    public function create()
    {
        // Get the highest existing follow-up number
        $existingTemplates = CustomFollowupTemplate::all();
        $maxPosition = 0;
        
        foreach ($existingTemplates as $template) {
            if (preg_match('/^followup_(\d+)$/', $template->short_code, $matches)) {
                $maxPosition = max($maxPosition, (int)$matches[1]);
            }
        }
        
        // Next available position
        $nextPosition = $maxPosition + 1;

        return view('admin.custom-followup-templates.create', compact('nextPosition'));
    }

    /**
     * Store a newly created template in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'short_code' => 'required|string|unique:custom_followup_templates,short_code|regex:/^followup_\d+$/',
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'order' => 'required|integer|min:1|unique:custom_followup_templates,order',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ], [
            'short_code.required' => 'Follow-up position is required',
            'short_code.unique' => 'This follow-up position already exists',
            'short_code.regex' => 'Invalid follow-up position format',
            'order.required' => 'Display order is required',
            'order.unique' => 'This display order is already taken',
            'title.required' => 'Template title is required',
            'content.required' => 'Message content is required',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        CustomFollowupTemplate::create([
            'short_code' => $request->short_code,
            'title' => $request->title,
            'content' => $request->content,
            'order' => $request->order,
            'description' => $request->description,
            'is_active' => $request->has('is_active') ? true : false,
        ]);

        return redirect()->route('crm.custom-followup-templates.index')
            ->with('success', 'Custom follow-up template created successfully!');
    }

    /**
     * Display the specified template.
     */
    public function show(CustomFollowupTemplate $customFollowupTemplate)
    {
        return view('admin.custom-followup-templates.show', compact('customFollowupTemplate'));
    }

    /**
     * Show the form for editing the specified template.
     */
    public function edit(CustomFollowupTemplate $customFollowupTemplate)
    {
        return view('admin.custom-followup-templates.edit', compact('customFollowupTemplate'));
    }

    /**
     * Update the specified template in storage.
     */
    public function update(Request $request, CustomFollowupTemplate $customFollowupTemplate)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $customFollowupTemplate->update($request->all());

        return redirect()->route('crm.custom-followup-templates.index')
            ->with('success', 'Custom follow-up template updated successfully!');
    }

    /**
     * Remove the specified template from storage.
     */
    public function destroy(CustomFollowupTemplate $customFollowupTemplate)
    {
        $customFollowupTemplate->delete();

        return redirect()->route('crm.custom-followup-templates.index')
            ->with('success', 'Custom follow-up template deleted successfully!');
    }

    /**
     * Toggle the active status of a template.
     */
    public function toggleStatus(CustomFollowupTemplate $customFollowupTemplate)
    {
        $customFollowupTemplate->update([
            'is_active' => !$customFollowupTemplate->is_active
        ]);

        $status = $customFollowupTemplate->is_active ? 'activated' : 'deactivated';
        
        return redirect()->route('crm.custom-followup-templates.index')
            ->with('success', "Template {$status} successfully!");
    }

    /**
     * Get template data for AJAX requests.
     */
    public function getData()
    {
        $templates = CustomFollowupTemplate::ordered()->get();
        
        return response()->json([
            'data' => $templates->map(function ($template) {
                return [
                    'id' => $template->id,
                    'short_code' => $template->short_code,
                    'title' => $template->title,
                    'content' => $template->content,
                    'is_active' => $template->is_active,
                    'order' => $template->order,
                    'description' => $template->description,
                    'created_at' => $template->created_at->format('Y-m-d H:i:s'),
                    'updated_at' => $template->updated_at->format('Y-m-d H:i:s'),
                ];
            })
        ]);
    }
} 