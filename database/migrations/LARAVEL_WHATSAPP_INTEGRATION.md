# Laravel CRM - WhatsApp Integration Guide
## Complete Guide for Sending & Receiving Messages with Evolution API

---

## Table of Contents
1. [Sending Messages from Laravel to WhatsApp](#1-sending-messages-from-laravel-to-whatsapp)
2. [Handling Received Images with Base64](#2-handling-received-images-with-base64)
3. [Complete Working Examples](#3-complete-working-examples)
4. [Troubleshooting](#4-troubleshooting)

---

## 1. Sending Messages from Laravel to WhatsApp

### 1.1 Create WhatsApp Service Class

**File:** `app/Services/WhatsAppService.php`

```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class WhatsAppService
{
    private string $apiUrl;
    private string $apiKey;
    private string $instanceName;

    public function __construct()
    {
        $this->apiUrl = config('whatsapp.evolution_api_url'); // http://localhost:8080
        $this->apiKey = config('whatsapp.evolution_api_key'); // Your Meta token
        $this->instanceName = config('whatsapp.instance_name'); // WhatsApp  AIS Agent
    }

    /**
     * Send text message to WhatsApp
     */
    public function sendText(string $phoneNumber, string $message): array
    {
        try {
            $url = "{$this->apiUrl}/message/sendText/" . urlencode($this->instanceName);
            
            $response = Http::withHeaders([
                'apikey' => $this->apiKey,
                'Content-Type' => 'application/json'
            ])->post($url, [
                'number' => $this->formatPhoneNumber($phoneNumber),
                'text' => $message
            ]);

            if ($response->successful()) {
                Log::channel('whatsapp')->info('Text message sent', [
                    'to' => $phoneNumber,
                    'message_id' => $response->json('key.id')
                ]);

                return [
                    'success' => true,
                    'message_id' => $response->json('key.id'),
                    'data' => $response->json()
                ];
            }

            Log::channel('whatsapp')->error('Failed to send text message', [
                'to' => $phoneNumber,
                'error' => $response->body()
            ]);

            return [
                'success' => false,
                'error' => $response->json('response.message') ?? $response->body()
            ];

        } catch (\Exception $e) {
            Log::channel('whatsapp')->error('Exception sending text message', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Send image with caption
     */
    public function sendImage(string $phoneNumber, string $imageSource, ?string $caption = null): array
    {
        try {
            $url = "{$this->apiUrl}/message/sendMedia/" . urlencode($this->instanceName);

            // $imageSource can be:
            // - URL: https://example.com/image.jpg
            // - Base64: data:image/jpeg;base64,/9j/4AAQ...
            // - Local file path: /path/to/image.jpg (will be converted to base64)

            $mediaData = $this->prepareMediaData($imageSource, 'image');

            $response = Http::withHeaders([
                'apikey' => $this->apiKey,
                'Content-Type' => 'application/json'
            ])->post($url, [
                'number' => $this->formatPhoneNumber($phoneNumber),
                'mediatype' => 'image',
                'media' => $mediaData['media'],
                'caption' => $caption,
                'fileName' => $mediaData['fileName'] ?? 'image.jpg'
            ]);

            if ($response->successful()) {
                Log::channel('whatsapp')->info('Image sent', [
                    'to' => $phoneNumber,
                    'message_id' => $response->json('key.id')
                ]);

                return [
                    'success' => true,
                    'message_id' => $response->json('key.id'),
                    'data' => $response->json()
                ];
            }

            Log::channel('whatsapp')->error('Failed to send image', [
                'to' => $phoneNumber,
                'error' => $response->body()
            ]);

            return [
                'success' => false,
                'error' => $response->json('response.message') ?? $response->body()
            ];

        } catch (\Exception $e) {
            Log::channel('whatsapp')->error('Exception sending image', [
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Send video with caption
     */
    public function sendVideo(string $phoneNumber, string $videoSource, ?string $caption = null): array
    {
        try {
            $url = "{$this->apiUrl}/message/sendMedia/" . urlencode($this->instanceName);
            
            $mediaData = $this->prepareMediaData($videoSource, 'video');

            $response = Http::withHeaders([
                'apikey' => $this->apiKey,
                'Content-Type' => 'application/json'
            ])->post($url, [
                'number' => $this->formatPhoneNumber($phoneNumber),
                'mediatype' => 'video',
                'media' => $mediaData['media'],
                'caption' => $caption,
                'fileName' => $mediaData['fileName'] ?? 'video.mp4'
            ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'message_id' => $response->json('key.id'),
                    'data' => $response->json()
                ];
            }

            return [
                'success' => false,
                'error' => $response->json('response.message') ?? $response->body()
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Send document/file
     */
    public function sendDocument(string $phoneNumber, string $documentSource, string $fileName): array
    {
        try {
            $url = "{$this->apiUrl}/message/sendMedia/" . urlencode($this->instanceName);
            
            $mediaData = $this->prepareMediaData($documentSource, 'document', $fileName);

            $response = Http::withHeaders([
                'apikey' => $this->apiKey,
                'Content-Type' => 'application/json'
            ])->post($url, [
                'number' => $this->formatPhoneNumber($phoneNumber),
                'mediatype' => 'document',
                'media' => $mediaData['media'],
                'fileName' => $fileName
            ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'message_id' => $response->json('key.id'),
                    'data' => $response->json()
                ];
            }

            return [
                'success' => false,
                'error' => $response->json('response.message') ?? $response->body()
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Send audio message
     */
    public function sendAudio(string $phoneNumber, string $audioSource): array
    {
        try {
            $url = "{$this->apiUrl}/message/sendMedia/" . urlencode($this->instanceName);
            
            $mediaData = $this->prepareMediaData($audioSource, 'audio');

            $response = Http::withHeaders([
                'apikey' => $this->apiKey,
                'Content-Type' => 'application/json'
            ])->post($url, [
                'number' => $this->formatPhoneNumber($phoneNumber),
                'mediatype' => 'audio',
                'media' => $mediaData['media']
            ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'message_id' => $response->json('key.id'),
                    'data' => $response->json()
                ];
            }

            return [
                'success' => false,
                'error' => $response->json('response.message') ?? $response->body()
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Prepare media data - handles URLs, base64, and local files
     */
    private function prepareMediaData(string $source, string $type, ?string $fileName = null): array
    {
        // If it's a URL, return as-is
        if (filter_var($source, FILTER_VALIDATE_URL)) {
            return [
                'media' => $source,
                'fileName' => $fileName ?? basename(parse_url($source, PHP_URL_PATH))
            ];
        }

        // If it's already base64
        if (strpos($source, 'data:') === 0 || strpos($source, 'base64,') !== false) {
            return [
                'media' => $source,
                'fileName' => $fileName ?? "{$type}_" . time()
            ];
        }

        // If it's a local file path or Storage path
        try {
            // Try as Storage path first
            if (Storage::exists($source)) {
                $fileContent = Storage::get($source);
                $base64 = base64_encode($fileContent);
                $mimeType = Storage::mimeType($source);
                
                return [
                    'media' => "data:{$mimeType};base64,{$base64}",
                    'fileName' => $fileName ?? basename($source)
                ];
            }

            // Try as absolute file path
            if (file_exists($source)) {
                $fileContent = file_get_contents($source);
                $base64 = base64_encode($fileContent);
                $mimeType = mime_content_type($source);
                
                return [
                    'media' => "data:{$mimeType};base64,{$base64}",
                    'fileName' => $fileName ?? basename($source)
                ];
            }

            throw new \Exception("File not found: {$source}");

        } catch (\Exception $e) {
            Log::channel('whatsapp')->error('Error preparing media', [
                'source' => $source,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Format phone number to international format without +
     * Example: +91 9782094063 -> 919782094063
     */
    private function formatPhoneNumber(string $phoneNumber): string
    {
        // Remove all non-numeric characters
        $cleaned = preg_replace('/[^0-9]/', '', $phoneNumber);
        
        // If it doesn't start with country code, assume India (91)
        if (strlen($cleaned) === 10) {
            $cleaned = '91' . $cleaned;
        }
        
        return $cleaned;
    }

    /**
     * Get connection state of instance
     */
    public function getConnectionState(): array
    {
        try {
            $url = "{$this->apiUrl}/instance/connectionState/" . urlencode($this->instanceName);
            
            $response = Http::withHeaders([
                'apikey' => $this->apiKey
            ])->get($url);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'state' => $response->json('instance.state'),
                    'data' => $response->json()
                ];
            }

            return [
                'success' => false,
                'error' => $response->body()
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
}
```

---

### 1.2 Create Configuration File

**File:** `config/whatsapp.php`

```php
<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Evolution API Configuration
    |--------------------------------------------------------------------------
    */
    
    'evolution_api_url' => env('EVOLUTION_API_URL', 'http://localhost:8080'),
    
    // This is your META BUSINESS API TOKEN (the long one starting with EAAA...)
    'evolution_api_key' => env('EVOLUTION_API_KEY', 'EAASZCv4zxXy4BQGI2wCZAgHhlQn52DXgiFJAS7ZCrPKKaId7J679sInJ7CeeRcblaweOza9iPQkGK4UztqqQ4sQGfQpqtLTVFparHX3xOBTsnQIFJ44hJiVgXZADaH7xNtokDvPGdRZBJpfrRXbF3N0GbIYuovrbG5krY1jmkzrNbivTmzwZArlKhhooAj2uoMcwZDZD'),
    
    'instance_name' => env('EVOLUTION_INSTANCE_NAME', 'WhatsApp  AIS Agent'),
    
    /*
    |--------------------------------------------------------------------------
    | Media Storage Configuration
    |--------------------------------------------------------------------------
    */
    
    // Where to store received media files
    'media_storage_disk' => env('WHATSAPP_MEDIA_DISK', 'public'),
    
    // Directory within the disk
    'media_storage_path' => env('WHATSAPP_MEDIA_PATH', 'whatsapp/media'),
    
    // Maximum file size for storing base64 in database (in bytes)
    // Files larger than this will be saved to disk instead
    'max_base64_db_size' => 5 * 1024 * 1024, // 5MB
];
```

---

### 1.3 Add to `.env`

```env
# Evolution API Configuration
EVOLUTION_API_URL=http://localhost:8080
EVOLUTION_API_KEY=EAASZCv4zxXy4BQGI2wCZAgHhlQn52DXgiFJAS7ZCrPKKaId7J679sInJ7CeeRcblaweOza9iPQkGK4UztqqQ4sQGfQpqtLTVFparHX3xOBTsnQIFJ44hJiVgXZADaH7xNtokDvPGdRZBJpfrRXbF3N0GbIYuovrbG5krY1jmkzrNbivTmzwZArlKhhooAj2uoMcwZDZD
EVOLUTION_INSTANCE_NAME="WhatsApp  AIS Agent"

# WhatsApp Media Storage
WHATSAPP_MEDIA_DISK=public
WHATSAPP_MEDIA_PATH=whatsapp/media
```

---

### 1.4 Create Controller for Sending Messages

**File:** `app/Http/Controllers/WhatsAppMessageController.php`

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\WhatsAppService;
use App\Models\WhatsAppMessage;

class WhatsAppMessageController extends Controller
{
    protected WhatsAppService $whatsapp;

    public function __construct(WhatsAppService $whatsapp)
    {
        $this->whatsapp = $whatsapp;
    }

    /**
     * Send text message
     */
    public function sendText(Request $request)
    {
        $validated = $request->validate([
            'phone_number' => 'required|string',
            'message' => 'required|string|max:4096'
        ]);

        $result = $this->whatsapp->sendText(
            $validated['phone_number'],
            $validated['message']
        );

        if ($result['success']) {
            // Store in database as sent message
            WhatsAppMessage::create([
                'message_id' => $result['message_id'],
                'instance_name' => config('whatsapp.instance_name'),
                'phone_number' => $validated['phone_number'],
                'message_type' => 'conversation',
                'message_content' => $validated['message'],
                'from_me' => true,
                'timestamp' => now(),
                'status' => 'sent',
                'remote_jid' => $validated['phone_number'] . '@s.whatsapp.net',
                'raw_payload' => json_encode($result['data'])
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Message sent successfully',
                'data' => $result
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Failed to send message',
            'error' => $result['error']
        ], 400);
    }

    /**
     * Send image
     */
    public function sendImage(Request $request)
    {
        $validated = $request->validate([
            'phone_number' => 'required|string',
            'image' => 'required', // Can be file upload, URL, or base64
            'caption' => 'nullable|string|max:1024'
        ]);

        // Handle file upload
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('temp', 'local');
            $imageSource = storage_path('app/' . $path);
        } else {
            $imageSource = $validated['image']; // URL or base64
        }

        $result = $this->whatsapp->sendImage(
            $validated['phone_number'],
            $imageSource,
            $validated['caption'] ?? null
        );

        // Clean up temp file
        if ($request->hasFile('image') && isset($path)) {
            \Storage::disk('local')->delete($path);
        }

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'message' => 'Image sent successfully',
                'data' => $result
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Failed to send image',
            'error' => $result['error']
        ], 400);
    }

    /**
     * Send document
     */
    public function sendDocument(Request $request)
    {
        $validated = $request->validate([
            'phone_number' => 'required|string',
            'document' => 'required|file|max:102400', // 100MB
            'file_name' => 'nullable|string'
        ]);

        $file = $request->file('document');
        $path = $file->store('temp', 'local');
        $fileName = $validated['file_name'] ?? $file->getClientOriginalName();

        $result = $this->whatsapp->sendDocument(
            $validated['phone_number'],
            storage_path('app/' . $path),
            $fileName
        );

        // Clean up temp file
        \Storage::disk('local')->delete($path);

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'message' => 'Document sent successfully',
                'data' => $result
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Failed to send document',
            'error' => $result['error']
        ], 400);
    }
}
```

---

### 1.5 Add Routes

**File:** `routes/api.php`

```php
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WhatsAppMessageController;

// Send messages
Route::prefix('whatsapp')->group(function () {
    Route::post('/send/text', [WhatsAppMessageController::class, 'sendText']);
    Route::post('/send/image', [WhatsAppMessageController::class, 'sendImage']);
    Route::post('/send/document', [WhatsAppMessageController::class, 'sendDocument']);
});
```

---

## 2. Handling Received Images with Base64

### 2.1 Update Webhook Controller to Process Images

**File:** `app/Http/Controllers/WhatsAppWebhookController.php`

Update the `handleMessageUpsert` method:

```php
private function handleMessageUpsert(Request $request)
{
    $data = $request->input('data');
    $instance = $request->input('instance');

    // Extract message details
    $messageId = $data['key']['id'] ?? null;
    $remoteJid = $data['key']['remoteJid'] ?? null;
    $fromMe = $data['key']['fromMe'] ?? false;
    $pushName = $data['pushName'] ?? 'Unknown';
    $messageType = $data['messageType'] ?? 'unknown';
    $timestamp = $data['messageTimestamp'] ?? now()->timestamp;

    // Get phone number from remoteJid
    $phoneNumber = str_replace(['@s.whatsapp.net', '@g.us'], '', $remoteJid);

    // Extract message content based on type
    $messageContent = $this->extractMessageContent($data['message'] ?? [], $messageType);

    // Handle base64 media - save to disk if present
    $mediaPath = null;
    $mediaUrl = null;
    
    if (!empty($messageContent['base64'])) {
        $mediaPath = $this->saveBase64Media(
            $messageContent['base64'],
            $messageType,
            $messageContent['mimetype'] ?? null,
            $messageId
        );
        
        if ($mediaPath) {
            $mediaUrl = Storage::disk('public')->url($mediaPath);
        }
    }

    // Store in database
    WhatsAppMessage::updateOrCreate(
        ['message_id' => $messageId],
        [
            'instance_name' => $instance,
            'phone_number' => $phoneNumber,
            'contact_name' => $pushName,
            'message_type' => $messageType,
            'message_content' => $messageContent['text'] ?? null,
            'message_caption' => $messageContent['caption'] ?? null,
            'media_url' => $mediaUrl,
            'media_path' => $mediaPath,
            'media_mimetype' => $messageContent['mimetype'] ?? null,
            'media_filename' => $messageContent['filename'] ?? null,
            // Only store base64 for small files, otherwise null
            'media_base64' => (strlen($messageContent['base64'] ?? '') < config('whatsapp.max_base64_db_size')) 
                ? $messageContent['base64'] 
                : null,
            'from_me' => $fromMe,
            'timestamp' => date('Y-m-d H:i:s', $timestamp),
            'status' => 'received',
            'remote_jid' => $remoteJid,
            'raw_payload' => json_encode($data)
        ]
    );

    // Update contact
    $this->updateContact($phoneNumber, $pushName, $instance);

    Log::channel('whatsapp')->info("Message saved: {$messageType} from {$phoneNumber}", [
        'has_media' => !empty($mediaPath),
        'media_path' => $mediaPath
    ]);
}

/**
 * Save base64 media to disk
 */
private function saveBase64Media(string $base64Data, string $messageType, ?string $mimetype, string $messageId): ?string
{
    try {
        // Remove data URI prefix if present
        if (strpos($base64Data, 'base64,') !== false) {
            $base64Data = substr($base64Data, strpos($base64Data, 'base64,') + 7);
        }

        // Decode base64
        $decodedData = base64_decode($base64Data);
        
        if ($decodedData === false) {
            Log::channel('whatsapp')->error('Failed to decode base64 data');
            return null;
        }

        // Determine file extension from mimetype
        $extension = $this->getExtensionFromMimetype($mimetype, $messageType);
        
        // Generate unique filename
        $filename = date('Y-m-d') . '/' . $messageId . '.' . $extension;
        $storagePath = config('whatsapp.media_storage_path') . '/' . $filename;

        // Save to storage
        Storage::disk('public')->put($storagePath, $decodedData);

        Log::channel('whatsapp')->info("Media saved to disk", [
            'path' => $storagePath,
            'size' => strlen($decodedData)
        ]);

        return $storagePath;

    } catch (\Exception $e) {
        Log::channel('whatsapp')->error('Failed to save media', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        return null;
    }
}

/**
 * Get file extension from mimetype
 */
private function getExtensionFromMimetype(?string $mimetype, string $messageType): string
{
    if ($mimetype) {
        $mimetypeMap = [
            'image/jpeg' => 'jpg',
            'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'video/mp4' => 'mp4',
            'video/3gpp' => '3gp',
            'audio/mpeg' => 'mp3',
            'audio/ogg' => 'ogg',
            'audio/aac' => 'aac',
            'audio/mp4' => 'm4a',
            'application/pdf' => 'pdf',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.ms-excel' => 'xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        ];

        if (isset($mimetypeMap[$mimetype])) {
            return $mimetypeMap[$mimetype];
        }
    }

    // Fallback based on message type
    $typeMap = [
        'imageMessage' => 'jpg',
        'videoMessage' => 'mp4',
        'audioMessage' => 'mp3',
        'documentMessage' => 'pdf',
    ];

    return $typeMap[$messageType] ?? 'bin';
}
```

---

### 2.2 Update Migration to Include media_path

**File:** `database/migrations/xxxx_add_media_path_to_whats_app_messages_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('whats_app_messages', function (Blueprint $table) {
            $table->string('media_path')->nullable()->after('media_url');
            $table->string('media_filename')->nullable()->after('media_mimetype');
        });
    }

    public function down()
    {
        Schema::table('whats_app_messages', function (Blueprint $table) {
            $table->dropColumn(['media_path', 'media_filename']);
        });
    }
};
```

Run migration:
```bash
php artisan migrate
```

---

### 2.3 Create Symlink for Public Storage

```bash
php artisan storage:link
```

This creates a symbolic link from `public/storage` to `storage/app/public`, making your media files accessible via URL.

---

### 2.4 Display Images in Views

**Example Blade View:**

```blade
<!-- resources/views/whatsapp/chat.blade.php -->
@foreach($messages as $message)
    <div class="message {{ $message->from_me ? 'sent' : 'received' }}">
        <div class="message-header">
            <strong>{{ $message->from_me ? 'You' : $message->contact_name }}</strong>
            <span class="time">{{ $message->timestamp->format('H:i') }}</span>
        </div>
        
        <div class="message-body">
            @if($message->message_type === 'conversation' || $message->message_type === 'extendedTextMessage')
                <!-- Text message -->
                <p>{{ $message->message_content }}</p>
                
            @elseif($message->message_type === 'imageMessage')
                <!-- Image message -->
                @if($message->media_url)
                    <img src="{{ $message->media_url }}" 
                         alt="Image" 
                         class="chat-image"
                         loading="lazy">
                @elseif($message->media_base64)
                    <img src="data:{{ $message->media_mimetype }};base64,{{ $message->media_base64 }}" 
                         alt="Image" 
                         class="chat-image">
                @endif
                
                @if($message->message_caption)
                    <p class="caption">{{ $message->message_caption }}</p>
                @endif
                
            @elseif($message->message_type === 'videoMessage')
                <!-- Video message -->
                @if($message->media_url)
                    <video controls class="chat-video">
                        <source src="{{ $message->media_url }}" type="{{ $message->media_mimetype }}">
                        Your browser does not support the video tag.
                    </video>
                @endif
                
                @if($message->message_caption)
                    <p class="caption">{{ $message->message_caption }}</p>
                @endif
                
            @elseif($message->message_type === 'audioMessage')
                <!-- Audio message -->
                @if($message->media_url)
                    <audio controls class="chat-audio">
                        <source src="{{ $message->media_url }}" type="{{ $message->media_mimetype }}">
                        Your browser does not support the audio tag.
                    </audio>
                @endif
                
            @elseif($message->message_type === 'documentMessage')
                <!-- Document message -->
                @if($message->media_url)
                    <div class="document">
                        <i class="fa fa-file"></i>
                        <a href="{{ $message->media_url }}" download="{{ $message->media_filename }}">
                            {{ $message->media_filename ?? 'Download Document' }}
                        </a>
                    </div>
                @endif
            @endif
        </div>
    </div>
@endforeach
```

**CSS for chat:**

```css
.chat-image {
    max-width: 300px;
    max-height: 400px;
    border-radius: 8px;
    cursor: pointer;
}

.chat-video {
    max-width: 300px;
    border-radius: 8px;
}

.chat-audio {
    width: 300px;
}

.caption {
    margin-top: 8px;
    font-style: italic;
}

.document {
    padding: 12px;
    background: #f0f0f0;
    border-radius: 8px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.document a {
    color: #0066cc;
    text-decoration: none;
}
```

---

## 3. Complete Working Examples

### 3.1 Example: Send Text Message from Controller

```php
use App\Services\WhatsAppService;

class CustomerController extends Controller
{
    public function notifyCustomer($customerId)
    {
        $customer = Customer::findOrFail($customerId);
        $whatsapp = app(WhatsAppService::class);
        
        $result = $whatsapp->sendText(
            $customer->phone_number,
            "Hello {$customer->name}, your order has been confirmed!"
        );
        
        if ($result['success']) {
            return response()->json(['message' => 'Notification sent']);
        }
        
        return response()->json(['error' => $result['error']], 400);
    }
}
```

---

### 3.2 Example: Send Image with Order Details

```php
public function sendOrderConfirmation($orderId)
{
    $order = Order::with('customer')->findOrFail($orderId);
    $whatsapp = app(WhatsAppService::class);
    
    // Generate invoice image
    $invoicePath = $this->generateInvoiceImage($order);
    
    $result = $whatsapp->sendImage(
        $order->customer->phone_number,
        $invoicePath,
        "Order #{$order->id} confirmed. Thank you!"
    );
    
    return response()->json($result);
}
```

---

### 3.3 Example: API Testing with cURL

**Send text message:**
```bash
curl -X POST "https://aisagentcrm.aistechnolabs.co/api/whatsapp/send/text" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_LARAVEL_API_TOKEN" \
  -d '{
    "phone_number": "919782094063",
    "message": "Hello from Laravel CRM!"
  }'
```

**Send image:**
```bash
curl -X POST "https://aisagentcrm.aistechnolabs.co/api/whatsapp/send/image" \
  -H "Authorization: Bearer YOUR_LARAVEL_API_TOKEN" \
  -F "phone_number=919782094063" \
  -F "image=@/path/to/image.jpg" \
  -F "caption=Check this out!"
```

---

## 4. Troubleshooting

### Issue 1: Messages Not Sending

**Check 1:** Verify Evolution API is running
```bash
curl http://localhost:8080/
```

**Check 2:** Verify instance is connected
```bash
curl -X GET "http://localhost:8080/instance/connectionState/WhatsApp%20%20AIS%20Agent" \
  -H "apikey: YOUR_META_TOKEN"
```

**Check 3:** Test directly with Evolution API
```bash
curl -X POST "http://localhost:8080/message/sendText/WhatsApp%20%20AIS%20Agent" \
  -H "apikey: YOUR_META_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"number":"919782094063","text":"Test"}'
```

**Check 4:** Check Laravel logs
```bash
tail -f storage/logs/whatsapp.log
tail -f storage/logs/laravel.log
```

---

### Issue 2: Images Not Displaying

**Check 1:** Verify base64 is being received
```bash
# Check Laravel logs
tail -f storage/logs/whatsapp.log | grep "base64"
```

**Check 2:** Verify media files are being saved
```bash
ls -lah storage/app/public/whatsapp/media/
```

**Check 3:** Verify storage link exists
```bash
ls -la public/storage
# Should point to: ../storage/app/public

# If not, create it:
php artisan storage:link
```

**Check 4:** Check file permissions
```bash
chmod -R 775 storage/app/public/whatsapp
chown -R www-data:www-data storage/app/public/whatsapp
```

**Check 5:** Verify Evolution API has base64 enabled
```bash
curl -X GET "http://localhost:8080/webhook/find/WhatsApp%20%20AIS%20Agent" \
  -H "apikey: YOUR_META_TOKEN" | jq '.webhookBase64'
# Should return: true
```

---

### Issue 3: "Invalid OAuth access token" Error

**Problem:** You're using the wrong API key.

**Solution:** Use the META BUSINESS API TOKEN (201 characters, starting with EAAA...), NOT the global API key.

Update `.env`:
```env
EVOLUTION_API_KEY=EAASZCv4zxXy4BQGI2wCZAgHhlQn52DXgiFJAS7ZCrPKKaId7J679sInJ7CeeRcblaweOza9iPQkGK4UztqqQ4sQGfQpqtLTVFparHX3xOBTsnQIFJ44hJiVgXZADaH7xNtokDvPGdRZBJpfrRXbF3N0GbIYuovrbG5krY1jmkzrNbivTmzwZArlKhhooAj2uoMcwZDZD
```

---

### Issue 4: Base64 Too Large for Database

**Problem:** Images larger than 16MB can't be stored in TEXT columns.

**Solution:** The code already handles this by:
1. Saving large files to disk (`storage/app/public/whatsapp/media/`)
2. Only storing small base64 in database (< 5MB)
3. Using `media_url` for serving files

**If you still have issues:**

Change `media_base64` column type:
```php
Schema::table('whats_app_messages', function (Blueprint $table) {
    $table->longText('media_base64')->nullable()->change();
});
```

---

### Issue 5: CORS Error from Frontend

**Add to Laravel:**

```php
// app/Http/Middleware/Cors.php
public function handle($request, Closure $next)
{
    return $next($request)
        ->header('Access-Control-Allow-Origin', '*')
        ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE')
        ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization');
}
```

---

## Testing Checklist

- [ ] Evolution API is running and accessible
- [ ] Instance is connected to WhatsApp
- [ ] Webhook is configured with Laravel URL
- [ ] `webhookBase64` is enabled in Evolution
- [ ] Storage symlink exists (`php artisan storage:link`)
- [ ] Laravel can write to `storage/app/public/whatsapp/media/`
- [ ] `.env` has correct META token (201 chars)
- [ ] Send text message via Laravel API
- [ ] Send image via Laravel API
- [ ] Receive text message from WhatsApp
- [ ] Receive image from WhatsApp
- [ ] Images display in Laravel views

---

## Summary

**Sending Messages:**
1. Use `WhatsAppService` class
2. Configure `.env` with META token (long token)
3. Call service methods: `sendText()`, `sendImage()`, `sendDocument()`

**Receiving Images:**
1. Enable `webhookBase64: true` in Evolution
2. Save base64 to disk in webhook handler
3. Create storage symlink
4. Display using `media_url` in views

**Key Files:**
- `app/Services/WhatsAppService.php` - Sending messages
- `app/Http/Controllers/WhatsAppWebhookController.php` - Receiving messages
- `config/whatsapp.php` - Configuration
- `.env` - Credentials

---

**Need Help?**
- Check logs: `tail -f storage/logs/whatsapp.log`
- Test Evolution API directly before testing through Laravel
- Verify webhook configuration: `curl http://localhost:8080/webhook/find/...`

