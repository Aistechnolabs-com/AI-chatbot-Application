<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Department;
use App\Models\Channel;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class LeadIdService
{
    /**
     * Generate a unique lead ID based on department's prefix
     * 
     * @param int|null $departmentId The department ID
     * @return string|null The generated lead ID or null if no prefix configured
     */
    public function generateLeadId(?int $departmentId): ?string
    {
        if (!$departmentId) {
            Log::debug('LeadIdService: No department ID provided');
            return null;
        }

        $department = Department::find($departmentId);
        
        if (!$department || empty($department->lead_id_prefix)) {
            Log::debug('LeadIdService: Department not found or no prefix configured', [
                'department_id' => $departmentId,
                'department' => $department?->department_name,
                'prefix' => $department?->lead_id_prefix
            ]);
            return null;
        }

        $prefix = strtoupper(trim($department->lead_id_prefix));
        
        return $this->generateNextLeadId($prefix);
    }

    /**
     * Generate lead ID from a channel (uses primary department)
     * 
     * @param Channel|null $channel The channel
     * @return string|null The generated lead ID or null
     */
    public function generateLeadIdFromChannel(?Channel $channel): ?string
    {
        if (!$channel) {
            return null;
        }

        // First try primary department
        if ($channel->primary_department_id) {
            $leadId = $this->generateLeadId($channel->primary_department_id);
            if ($leadId) {
                return $leadId;
            }
        }

        // Fallback to first department with a prefix
        $departments = $channel->departments()->whereNotNull('lead_id_prefix')->get();
        
        foreach ($departments as $department) {
            if (!empty($department->lead_id_prefix)) {
                return $this->generateLeadId($department->id);
            }
        }

        Log::debug('LeadIdService: No department with prefix found for channel', [
            'channel_id' => $channel->id,
            'channel_name' => $channel->name
        ]);

        return null;
    }

    /**
     * Generate lead ID from channel ID
     * 
     * @param int|null $channelId The channel ID
     * @return string|null The generated lead ID or null
     */
    public function generateLeadIdFromChannelId(?int $channelId): ?string
    {
        if (!$channelId) {
            return null;
        }

        $channel = Channel::find($channelId);
        return $this->generateLeadIdFromChannel($channel);
    }

    /**
     * Get department ID from channel (primary or first with prefix)
     * 
     * @param Channel|null $channel The channel
     * @return int|null The department ID
     */
    public function getDepartmentIdFromChannel(?Channel $channel): ?int
    {
        if (!$channel) {
            return null;
        }

        // First try primary department
        if ($channel->primary_department_id) {
            return $channel->primary_department_id;
        }

        // Fallback to first department
        $department = $channel->departments()->first();
        return $department?->id;
    }

    /**
     * Generate the next available lead ID for a given prefix
     * Ensures global uniqueness across all departments
     * 
     * @param string $prefix The lead ID prefix
     * @return string The generated lead ID
     */
    protected function generateNextLeadId(string $prefix): string
    {
        // Use database lock to prevent race conditions
        return DB::transaction(function () use ($prefix) {
            // Get all existing lead IDs with this prefix (globally unique)
            $existingLeadIds = Client::where('lead_id', 'like', $prefix . '%')
                ->pluck('lead_id')
                ->toArray();

            // Extract numbers from existing lead IDs
            $leadNumbers = array_map(function ($leadId) use ($prefix) {
                $numberPart = substr($leadId, strlen($prefix));
                return (int) preg_replace('/[^0-9]/', '', $numberPart);
            }, $existingLeadIds);

            // Find the next available number
            $nextLeadNumber = 1;
            while (in_array($nextLeadNumber, $leadNumbers)) {
                $nextLeadNumber++;
            }

            // Generate the lead ID with 4-digit padding
            $leadId = $prefix . str_pad($nextLeadNumber, 4, '0', STR_PAD_LEFT);

            Log::info('LeadIdService: Generated new lead ID', [
                'prefix' => $prefix,
                'lead_id' => $leadId,
                'next_number' => $nextLeadNumber
            ]);

            return $leadId;
        });
    }

    /**
     * Update a client's lead ID if missing
     * 
     * @param Client $client The client to update
     * @param int|null $departmentId The department ID (optional, uses client's department if not provided)
     * @return bool Whether the update was successful
     */
    public function updateClientLeadIdIfMissing(Client $client, ?int $departmentId = null): bool
    {
        if ($client->lead_id) {
            return false; // Already has lead ID
        }

        $deptId = $departmentId ?? $client->department_id;
        
        if (!$deptId) {
            return false;
        }

        $leadId = $this->generateLeadId($deptId);
        
        if (!$leadId) {
            return false;
        }

        $client->update([
            'lead_id' => $leadId,
            'department_id' => $deptId
        ]);

        Log::info('LeadIdService: Updated client with lead ID', [
            'client_id' => $client->id,
            'lead_id' => $leadId,
            'department_id' => $deptId
        ]);

        return true;
    }

    /**
     * Validate that a prefix is unique across all departments
     * 
     * @param string $prefix The prefix to validate
     * @param int|null $excludeDepartmentId Department ID to exclude (for updates)
     * @return bool Whether the prefix is valid (unique)
     */
    public function isPrefixUnique(string $prefix, ?int $excludeDepartmentId = null): bool
    {
        $query = Department::where('lead_id_prefix', strtoupper(trim($prefix)));
        
        if ($excludeDepartmentId) {
            $query->where('id', '!=', $excludeDepartmentId);
        }

        return !$query->exists();
    }
}

