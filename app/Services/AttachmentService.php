<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\Message;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AttachmentService
{
    /**
     * Process and store attachments for a message
     *
     * @param Message $message
     * @param array $attachmentsData Array of attachment data from Chatwoot
     * @return array Array of created Attachment models
     */
    public function processMessageAttachments(Message $message, array $attachmentsData): array
    {
        $createdAttachments = [];

        if (empty($attachmentsData)) {
            return $createdAttachments;
        }

        Log::info('Processing attachments for message', [
            'message_id' => $message->id,
            'attachment_count' => count($attachmentsData),
            'conversation_id' => $message->conversation_id ?? null,
            'message_type' => $message->message_type ?? null,
        ]);

        foreach ($attachmentsData as $attachmentData) {
            try {
                $attachment = $this->storeAttachment($message, $attachmentData);

                if ($attachment) {
                    $createdAttachments[] = $attachment;
                    Log::info('Attachment stored successfully', [
                        'attachment_id' => $attachment->id,
                        'filename' => $attachment->original_filename,
                        'stored_filename' => $attachment->filename,
                        'file_path' => $attachment->file_path,
                        'file_size' => $attachment->file_size,
                        'message_id' => $message->id,
                        'conversation_id' => $message->conversation_id ?? null,
                    ]);
                } else {
                    Log::warning('Attachment storage returned null (likely duplicate)', [
                        'message_id' => $message->id,
                        'attachment_data' => array_keys($attachmentData),
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('Error storing attachment', [
                    'message_id' => $message->id,
                    'attachment_data' => $attachmentData,
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $createdAttachments;
    }

    /**
     * Store a single attachment
     *
     * @param Message $message
     * @param array $attachmentData
     * @return Attachment|null
     */
    protected function storeAttachment(Message $message, array $attachmentData): ?Attachment
    {
        // Extract attachment URL from various possible fields
        $fileUrl = $attachmentData['data_url']
                    ?? $attachmentData['file_url']
                    ?? $attachmentData['url']
                    ?? null;

        if (!$fileUrl) {
            Log::warning('No file URL found in attachment data', [
                'attachment_data' => $attachmentData
            ]);
            return null;
        }

        // Extract file info - first try to get filename from Chatwoot data
        $originalFilename = $attachmentData['file_name']
                           ?? $attachmentData['filename']
                           ?? basename(parse_url($fileUrl, PHP_URL_PATH));

        // Try to get the real original filename from Content-Disposition header
        try {
            $headResponse = Http::timeout(5)->head($fileUrl);
            if ($headResponse->successful() && $headResponse->hasHeader('Content-Disposition')) {
                $contentDisposition = $headResponse->header('Content-Disposition');
                if (preg_match('/filename[^;=\n]*=(([\'"]).*?\2|[^;\n]*)/', $contentDisposition, $matches)) {
                    $headerFilename = trim($matches[1], '"\'');
                    if (!empty($headerFilename) && $headerFilename !== 'blob') {
                        $originalFilename = $headerFilename;
                        Log::info('Extracted original filename from Content-Disposition header', [
                            'filename' => $originalFilename
                        ]);
                    }
                }
            }
        } catch (\Exception $e) {
            // If HEAD request fails, continue with URL-based filename
            Log::debug('Could not fetch Content-Disposition header', [
                'url' => $fileUrl,
                'error' => $e->getMessage()
            ]);
        }

        $fileType = $attachmentData['file_type']
                   ?? $this->determineFileType($originalFilename);

        // Get mime type from data or determine from file extension
        $mimeType = $attachmentData['mime_type']
                   ?? $attachmentData['content_type']
                   ?? $this->getMimeTypeFromExtension($originalFilename, $fileType);

        // Check if attachment already exists (by filename and message ID)
        $existingAttachment = Attachment::where('attachable_type', Message::class)
            ->where('attachable_id', $message->id)
            ->where('original_filename', $originalFilename)
            ->first();

        if ($existingAttachment) {
            Log::info('Attachment already exists, skipping duplicate', [
                'attachment_id' => $existingAttachment->id,
                'message_id' => $message->id,
                'filename' => $originalFilename,
                'file_url' => $fileUrl,
                'existing_file_path' => $existingAttachment->file_path,
            ]);
            return $existingAttachment;
        }
        
        // Also check by file URL to catch duplicates with different filenames
        if ($fileUrl) {
            $urlBasedAttachment = Attachment::where('attachable_type', Message::class)
                ->where('attachable_id', $message->id)
                ->where('file_path', 'like', '%' . basename($fileUrl) . '%')
                ->first();
            
            if ($urlBasedAttachment) {
                Log::info('Attachment already exists (matched by URL), skipping duplicate', [
                    'attachment_id' => $urlBasedAttachment->id,
                    'message_id' => $message->id,
                    'filename' => $originalFilename,
                    'file_url' => $fileUrl,
                    'existing_filename' => $urlBasedAttachment->original_filename,
                    'existing_file_path' => $urlBasedAttachment->file_path,
                ]);
                return $urlBasedAttachment;
            }
        }

        // Download and store the file (pass mime type for extension inference)
        $storedPath = $this->downloadAndStoreFile($fileUrl, $originalFilename, $mimeType);

        if (!$storedPath) {
            Log::error('Failed to download and store file', [
                'file_url' => $fileUrl,
                'filename' => $originalFilename
            ]);
            return null;
        }

        // Get file size
        $fileSize = Storage::disk('public')->size($storedPath);

        // Determine uploaded_by: fallback to receiver_user_id (assigned agent) or super admin
        $uploadedBy = $message->sender_user_id
                      ?? $message->receiver_user_id
                      ?? $message->conversation->user_id
                      ?? $this->getSuperAdminId();

        // Create attachment record
        $attachment = Attachment::create([
            'filename' => basename($storedPath),
            'original_filename' => $originalFilename,
            'file_path' => $storedPath,
            'file_type' => $fileType,
            'file_size' => $fileSize,
            'mime_type' => $mimeType,
            'attachable_type' => Message::class,
            'attachable_id' => $message->id,
            'uploaded_by' => $uploadedBy,
            'is_public' => true,
        ]);

        return $attachment;
    }

    /**
     * Download file from URL and store it locally
     *
     * @param string $fileUrl
     * @param string $originalFilename
     * @param string|null $mimeType Optional mime type for extension inference
     * @return string|null Path to stored file
     */
    protected function downloadAndStoreFile(string $fileUrl, string $originalFilename, ?string $mimeType = null): ?string
    {
        try {
            // Generate unique filename to avoid conflicts
            $extension = pathinfo($originalFilename, PATHINFO_EXTENSION);
            
            // If no extension in filename, try to infer from mime type
            if (empty($extension) && $mimeType) {
                $extension = $this->getExtensionFromMimeType($mimeType);
            }
            
            // If still no extension, try to get from URL
            if (empty($extension)) {
                $urlPath = parse_url($fileUrl, PHP_URL_PATH);
                $urlExtension = pathinfo($urlPath, PATHINFO_EXTENSION);
                if ($urlExtension && strlen($urlExtension) <= 5) {
                    $extension = $urlExtension;
                }
            }
            
            $filename = Str::slug(pathinfo($originalFilename, PATHINFO_FILENAME))
                       . '_' . time() . '_' . Str::random(8)
                       . ($extension ? '.' . $extension : '');

            // Create directory path based on date
            $directory = 'message_attachments/' . date('Y/m');
            $filePath = $directory . '/' . $filename;

            // Download file
            $response = Http::timeout(30)->get($fileUrl);

            if (!$response->successful()) {
                Log::error('Failed to download file', [
                    'url' => $fileUrl,
                    'status' => $response->status()
                ]);
                return null;
            }

            // Store file
            Storage::disk('public')->put($filePath, $response->body());

            Log::info('File downloaded and stored', [
                'original_url' => $fileUrl,
                'stored_path' => $filePath,
                'size' => strlen($response->body())
            ]);

            return $filePath;

        } catch (\Exception $e) {
            Log::error('Error downloading file', [
                'url' => $fileUrl,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Determine file type from filename
     *
     * @param string $filename
     * @return string
     */
    protected function determineFileType(string $filename): string
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'];
        $videoExtensions = ['mp4', 'mov', 'avi', 'wmv', 'flv', 'mkv', 'webm'];
        $documentExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt'];
        $audioExtensions = ['mp3', 'wav', 'ogg', 'aac', 'm4a'];

        if (in_array($extension, $imageExtensions)) {
            return 'image';
        } elseif (in_array($extension, $videoExtensions)) {
            return 'video';
        } elseif (in_array($extension, $documentExtensions)) {
            return 'document';
        } elseif (in_array($extension, $audioExtensions)) {
            return 'audio';
        }

        return 'file';
    }

    /**
     * Get MIME type from file extension and type
     *
     * @param string $filename
     * @param string $fileType
     * @return string
     */
    protected function getMimeTypeFromExtension(string $filename, string $fileType): string
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        $mimeTypes = [
            // Images
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'bmp' => 'image/bmp',
            'svg' => 'image/svg+xml',

            // Videos
            'mp4' => 'video/mp4',
            'mov' => 'video/quicktime',
            'avi' => 'video/x-msvideo',
            'wmv' => 'video/x-ms-wmv',
            'flv' => 'video/x-flv',
            'mkv' => 'video/x-matroska',
            'webm' => 'video/webm',

            // Documents
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'ppt' => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'txt' => 'text/plain',

            // Audio
            'mp3' => 'audio/mpeg',
            'wav' => 'audio/wav',
            'ogg' => 'audio/ogg',
            'aac' => 'audio/aac',
            'm4a' => 'audio/mp4',
        ];

        return $mimeTypes[$extension] ?? 'application/octet-stream';
    }

    /**
     * Get file extension from MIME type
     *
     * @param string $mimeType
     * @return string|null
     */
    protected function getExtensionFromMimeType(string $mimeType): ?string
    {
        $extensions = [
            // Images
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'image/bmp' => 'bmp',
            'image/svg+xml' => 'svg',
            'image/heic' => 'heic',
            'image/heif' => 'heif',

            // Videos
            'video/mp4' => 'mp4',
            'video/quicktime' => 'mov',
            'video/x-msvideo' => 'avi',
            'video/x-ms-wmv' => 'wmv',
            'video/x-flv' => 'flv',
            'video/x-matroska' => 'mkv',
            'video/webm' => 'webm',
            'video/3gpp' => '3gp',

            // Audio
            'audio/mpeg' => 'mp3',
            'audio/wav' => 'wav',
            'audio/ogg' => 'ogg',
            'audio/aac' => 'aac',
            'audio/mp4' => 'm4a',
            'audio/x-m4a' => 'm4a',

            // Documents
            'application/pdf' => 'pdf',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.ms-excel' => 'xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            'application/vnd.ms-powerpoint' => 'ppt',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
            'text/plain' => 'txt',
            'text/csv' => 'csv',
            'application/zip' => 'zip',
            'application/x-rar-compressed' => 'rar',
        ];

        return $extensions[strtolower($mimeType)] ?? null;
    }

    /**
     * Get the super admin user ID as a fallback for uploaded_by
     *
     * @return int
     */
    protected function getSuperAdminId(): int
    {
        // Try to get first super admin user
        $superAdmin = \App\Models\User::whereHas('roles', function ($query) {
            $query->where('name', 'super_admin');
        })->first();

        if ($superAdmin) {
            return $superAdmin->id;
        }

        // Final fallback: get first user in the system
        $firstUser = \App\Models\User::first();

        if ($firstUser) {
            return $firstUser->id;
        }

        // This should never happen in a production system, but prevents error
        Log::error('No users found in system for attachment uploaded_by fallback');
        return 1; // Assume user ID 1 exists
    }

    /**
     * Delete attachments for a message
     *
     * @param Message $message
     * @return int Number of attachments deleted
     */
    public function deleteMessageAttachments(Message $message): int
    {
        $attachments = $message->messageAttachments;
        $count = 0;

        foreach ($attachments as $attachment) {
            try {
                // Delete file from storage
                if (Storage::disk('public')->exists($attachment->file_path)) {
                    Storage::disk('public')->delete($attachment->file_path);
                }

                // Delete database record
                $attachment->delete();
                $count++;

            } catch (\Exception $e) {
                Log::error('Error deleting attachment', [
                    'attachment_id' => $attachment->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $count;
    }

    /**
     * Get attachment by ID
     *
     * @param int $attachmentId
     * @return Attachment|null
     */
    public function getAttachment(int $attachmentId): ?Attachment
    {
        return Attachment::find($attachmentId);
    }

    /**
     * Get all attachments for a message
     *
     * @param Message $message
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getMessageAttachments(Message $message)
    {
        return $message->messageAttachments;
    }
}

