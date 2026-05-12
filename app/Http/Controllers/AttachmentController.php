<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AttachmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Attachment::with(['attachable', 'uploadedBy']);

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('original_filename', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filter by file type
        if ($request->has('file_type') && $request->file_type) {
            $query->where('file_type', $request->file_type);
        }

        // Filter by uploader
        if ($request->has('uploaded_by') && $request->uploaded_by) {
            $query->where('uploaded_by', $request->uploaded_by);
        }

        // Filter by attachable type
        if ($request->has('attachable_type') && $request->attachable_type) {
            $query->where('attachable_type', $request->attachable_type);
        }

        $attachments = $query->orderBy('created_at', 'desc')->paginate(20);

        return view('crm.attachments.index', compact('attachments'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('crm.attachments.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'file' => 'required|file|max:10240', // 10MB max
            'description' => 'nullable|string',
            'attachable_type' => 'required|string',
            'attachable_id' => 'required|integer',
            'is_public' => 'boolean',
        ]);

        $file = $request->file('file');
        $filename = Str::random(40) . '.' . $file->getClientOriginalExtension();
        $filePath = $file->storeAs('attachments', $filename, 'public');

        $attachment = Attachment::create([
            'filename' => $filename,
            'original_filename' => $file->getClientOriginalName(),
            'file_path' => $filePath,
            'file_type' => $file->getClientOriginalExtension(),
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'description' => $validated['description'],
            'attachable_type' => $validated['attachable_type'],
            'attachable_id' => $validated['attachable_id'],
            'uploaded_by' => auth()->user()->id,
            'is_public' => $validated['is_public'] ?? false,
        ]);

        return back()->with('success', 'File uploaded successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Attachment $attachment)
    {
        return view('crm.attachments.show', compact('attachment'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Attachment $attachment)
    {
        return view('crm.attachments.edit', compact('attachment'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Attachment $attachment)
    {
        $validated = $request->validate([
            'description' => 'nullable|string',
            'is_public' => 'boolean',
        ]);

        $attachment->update($validated);

        return redirect()->route('attachments.index')
            ->with('success', 'Attachment updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Attachment $attachment)
    {
        // Delete the file from storage
        if (Storage::disk('public')->exists($attachment->file_path)) {
            Storage::disk('public')->delete($attachment->file_path);
        }

        $attachment->delete();

        return back()->with('success', 'Attachment deleted successfully.');
    }

    /**
     * Download the attachment
     */
    public function download(Attachment $attachment)
    {
        if (!Storage::disk('public')->exists($attachment->file_path)) {
            abort(404, 'File not found.');
        }

        return Storage::disk('public')->download(
            $attachment->file_path,
            $attachment->filename
        );
    }

    /**
     * Upload attachment for a specific entity (client, lead, etc.)
     */
    public function uploadForEntity(Request $request)
    {
        $validated = $request->validate([
            'file' => 'required|file|max:10240',
            'description' => 'nullable|string',
            'entity_type' => 'required|string',
            'entity_id' => 'required|integer',
        ]);

        $file = $request->file('file');
        $filename = Str::random(40) . '.' . $file->getClientOriginalExtension();
        $filePath = $file->storeAs('attachments', $filename, 'public');

        $attachment = Attachment::create([
            'filename' => $filename,
            'original_filename' => $file->getClientOriginalName(),
            'file_path' => $filePath,
            'file_type' => $file->getClientOriginalExtension(),
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'description' => $validated['description'],
            'attachable_type' => $validated['entity_type'],
            'attachable_id' => $validated['entity_id'],
            'uploaded_by' => auth()->user()->id,
            'is_public' => false,
        ]);

        return response()->json([
            'success' => true,
            'attachment' => $attachment,
            'message' => 'File uploaded successfully.'
        ]);
    }

    /**
     * Get attachments for a specific entity
     */
    public function getAttachmentsForEntity(Request $request)
    {
        $validated = $request->validate([
            'entity_type' => 'required|string',
            'entity_id' => 'required|integer',
        ]);

        $attachments = Attachment::where('attachable_type', $validated['entity_type'])
            ->where('attachable_id', $validated['entity_id'])
            ->with('uploadedBy')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($attachments);
    }

    /**
     * Toggle public status
     */
    public function togglePublic(Attachment $attachment)
    {
        $attachment->update(['is_public' => !$attachment->is_public]);

        return back()->with('success', 'Attachment visibility updated successfully.');
    }
}
