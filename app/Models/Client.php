<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Client extends Model
{
    use HasFactory, LogsActivity;

    /**
     * Activity Log Configuration
     */
    public static function getActivityLogModule(): string
    {
        return 'clients';
    }

    public function getActivityLogName(): string
    {
        return $this->name ?? $this->email ?? 'Client #' . $this->id;
    }

    public static function getExcludedLogFields(): array
    {
        return [
            'updated_at',
            'created_at',
            'additional_attributes',
            'custom_attributes',
            'chatwoot_created_at',
            'chatwoot_updated_at',
        ];
    }

    /**
     * The attributes that are mass assignable.
     * Verified against database schema: clients table
     */
    protected $fillable = [
        'client_id',
        'lead_id',
        'company_id',
        'department_id',
        'is_onboarded',
        'first_name',
        'last_name',
        'name',
        'email',
        'phone',
        'country_code_id',
        'address_id',
        'status',
        'is_ai_active',
        'client_type',
        'chatwoot_id',
        'account_id',
        'identifier',
        'avatar_url',
        'additional_attributes',
        'custom_attributes',
        'contact_type',
        'chatwoot_created_at',
        'chatwoot_updated_at',
        'notes',
        'last_contact_date',
        'ai_followup',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'is_onboarded' => 'boolean',
        'last_contact_date' => 'date',
        'is_ai_active' => 'boolean',
        'ai_followup' => 'boolean',
        'additional_attributes' => 'array',
        'custom_attributes' => 'array',
        'chatwoot_created_at' => 'datetime',
        'chatwoot_updated_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relationships
     */
    public function address()
    {
        return $this->belongsTo(Address::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function countryCode()
    {
        return $this->belongsTo(CountryCode::class);
    }

    public function leads()
    {
        return $this->hasMany(Lead::class);
    }

    public function meetings()
    {
        return $this->hasMany(Meeting::class);
    }

    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function followUps()
    {
        return $this->hasMany(FollowUp::class);
    }

    public function conversations()
    {
        return $this->hasMany(Conversation::class, 'clients_id');
    }

    /**
     * Mutators & Accessors
     */

    /**
     * Check if AI followup is enabled
     */
    public function getIsAiFollowupAttribute(): bool
    {
        return $this->ai_followup ?? false;
    }

    /**
     * Set AI followup status
     */
    public function setIsAiFollowup(bool $ai_followup): void
    {
        $this->ai_followup = $ai_followup;
        $this->save();
    }

    /**
     * Get display name for the client
     * For Periskope contacts without real names, show formatted phone number
     */
    public function getDisplayNameAttribute(): string
    {
        // Check if this is a generic Periskope contact name
        $isGenericPeriskopeContact = in_array($this->name, ['Periskope Contact', 'Periskope']);

        // If we have a real name (not generic Periskope contact), use it
        if ($this->name && !$isGenericPeriskopeContact) {
            return $this->name;
        }

        $fullName = trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? ''));
        $isGenericFullName = in_array($fullName, ['Periskope Contact', 'Periskope']);

        if ($fullName !== '' && $fullName !== ' ' && !$isGenericFullName) {
            return $fullName;
        }

        // For Periskope contacts with no real name, show formatted phone
        if ($this->phone) {
            return $this->formatted_phone ?? $this->phone;
        }

        return $this->email ?: 'Unknown Client';
    }

    /**
     * Get initials for avatar
     */
    public function getInitialsAttribute(): string
    {
        if ($this->name) {
            $nameParts = explode(' ', $this->name);
            $first = substr($nameParts[0] ?? '', 0, 1);
            $last = substr($nameParts[1] ?? '', 0, 1);
            return strtoupper($first . $last);
        }

        $first = substr($this->first_name ?? '', 0, 1);
        $last = substr($this->last_name ?? '', 0, 1);
        return strtoupper($first . $last);
    }

    /**
     * Get full name
     */
    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    /**
     * Get formatted phone number with dial code
     */
    public function getFormattedPhoneAttribute(): ?string
    {
        if (!$this->phone) {
            return null;
        }

        // If phone already has + prefix, return as-is
        if (str_starts_with($this->phone, '+')) {
            return $this->phone;
        }

        // If country code relationship exists, use it
        $this->relationLoaded('countryCode');
        if ($this->countryCode && $this->countryCode->dial_code) {
            return $this->countryCode->dial_code . ' ' . $this->phone;
        }

        // Default: just return the phone number
        return $this->phone;
    }

    /**
     * Get lead count (cached)
     */
    public function getLeadCountAttribute(): int
    {
        return Cache::remember("client_{$this->id}_lead_count", 300, function () {
            return $this->leads()->count();
        });
    }

    /**
     * Get meeting count (cached)
     */
    public function getMeetingCountAttribute(): int
    {
        return Cache::remember("client_{$this->id}_meeting_count", 300, function () {
            return $this->meetings()->count();
        });
    }

    /**
     * Get the agent user of the client from the conversations table
     */
    public function getAgentUserAttribute(): ?User
    {
        if (!$this->relationLoaded('conversations')) {
            return User::find($this->conversations()->first()?->user_id);
        }

        $firstConversation = $this->conversations->first();
        return $firstConversation ? User::find($firstConversation->user_id) : null;
    }

    /**
     * Get the agent user id of the client from the conversations table
     */
    public function getAgentUserIdAttribute(): ?int
    {
        if (!$this->relationLoaded('conversations')) {
            return $this->conversations()->first()?->user_id;
        }

        return $this->conversations->first()?->user_id;
    }

    /**
     * Query Scopes
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeInactive($query)
    {
        return $query->where('status', 'inactive');
    }

    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeAiActive($query)
    {
        return $query->where('is_ai_active', true);
    }

    public function scopeAiInactive($query)
    {
        return $query->where('is_ai_active', false);
    }

    public function scopeAiFollowupEnabled($query)
    {
        return $query->where('ai_followup', true);
    }

    public function scopeOnboarded($query)
    {
        return $query->where('is_onboarded', true);
    }

    public function scopeChatwootClients($query)
    {
        return $query->where('client_type', 'chatwoot');
    }

    public function scopeGeneralClients($query)
    {
        return $query->where('client_type', 'general');
    }

    public function scopeByType($query, $type)
    {
        return $query->where('client_type', $type);
    }

    public function scopeByContactType($query, $type)
    {
        return $query->where('contact_type', $type);
    }

    public function scopeByCompany($query, $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    public function scopeByDepartment($query, $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }

    /**
     * Search clients by name, email, phone, or client_id
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
                ->orWhere('first_name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('client_id', 'like', "%{$search}%")
                ->orWhere('lead_id', 'like', "%{$search}%");
        });
    }

    /**
     * Helper Methods
     */

    /**
     * Clear cached counts for this client
     */
    public function clearCachedCounts(): void
    {
        Cache::forget("client_{$this->id}_lead_count");
        Cache::forget("client_{$this->id}_meeting_count");
    }

    /**
     * Check if client is active
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Check if client is onboarded
     */
    public function isOnboarded(): bool
    {
        return $this->is_onboarded === true;
    }

    /**
     * Check if AI is active for this client
     */
    public function hasAiActive(): bool
    {
        return $this->is_ai_active === true;
    }

    /**
     * Check if AI followup is enabled
     */
    public function hasAiFollowup(): bool
    {
        return $this->ai_followup === true;
    }

    /**
     * Check if this is a Chatwoot client
     */
    public function isChatwootClient(): bool
    {
        return $this->client_type === 'chatwoot';
    }
}
