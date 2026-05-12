<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ConversationPermissionService
{
    /**
     * Chat Permission Levels (Cumulative):
     * Level 0: chat view all - Can only view conversations
     * Separate: chat view unassigned - Can view unassigned conversations (requires view access)
     * Level 1: chat discuss - Can view + send messages + self-assign
     * Level 2: chat assignment - Can view + discuss + assign to others
     * Level 3: chat transfer ownership - Full control including ownership transfer (includes all below)
     *
     * Access Type by Privileges:
     * - Admin Privileges (admin role OR chat assignment permission):
     *   Can see ALL conversations in their accessible channels
     *   Can interact without being assigned
     * - Agent Privileges (other chat permissions without admin privileges):
     *   Must be assigned to interact with conversations
     *   Can see unassigned conversations for self-assignment
     */

    /**
     * Check if user has "chat view all" permission (Level 0)
     * Minimum permission to see conversations
     */
    public function hasViewPermission(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->hasPermissionTo('chat view all') ||
               $user->hasPermissionTo('chat view unassigned') ||
               $user->hasPermissionTo('chat discuss') ||
               $user->hasPermissionTo('chat assignment') ||
               $user->hasPermissionTo('chat transfer ownership');
    }

    /**
     * Check if user has "chat view unassigned" permission
     * This permission is independent from higher chat levels.
     */
    public function hasViewUnassignedPermission(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->hasPermissionTo('chat view unassigned');
    }

    /**
     * Check if user has "chat discuss" permission (Level 1)
     * Can view + send messages + self-assign
     */
    public function hasDiscussPermission(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->hasPermissionTo('chat discuss') ||
               $user->hasPermissionTo('chat assignment') ||
               $user->hasPermissionTo('chat transfer ownership');
    }

    /**
     * Check if user has "chat assignment" permission (Level 2)
     * Can view + discuss + assign to others
     */
    public function hasAssignmentPermission(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->hasPermissionTo('chat assignment') ||
               $user->hasPermissionTo('chat transfer ownership');
    }

    /**
     * Check if user has "chat transfer ownership" permission (Level 3)
     * Full control - can transfer ownership of conversations
     */
    public function hasTransferOwnershipPermission(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->hasPermissionTo('chat transfer ownership');
    }

    /**
     * Check if user can view conversation
     *
     * @param User $user
     * @param Conversation $conversation
     * @return bool
     */
    public function canView(User $user, Conversation $conversation): bool
    {
        // Super Admin: All conversations
        if ($user->isSuperAdmin()) {
            return true;
        }

        // Check if user has minimum view permission
        if (!$this->hasViewPermission($user)) {
            return false;
        }

        // Users with Admin Privileges: If they have channel access
        // (includes admin role + custom roles with chat assignment permission)
        if ($user->hasAdminPrivileges()) {
            if (!$this->hasAnyChannelAccess($user, $conversation->channel_id)) {
                return false;
            }

            if ($conversation->isUnassigned()) {
                return $this->hasViewUnassignedPermission($user);
            }

            return true;
        }

        // Users with Agent Privileges: If assigned OR (unassigned + has channel access)
        // (includes agent role + custom roles with chat permissions but no admin privileges)
        if ($this->hasViewPermission($user)) {
            $isAssigned = $conversation->isAssignedTo($user->id);
            if ($isAssigned) {
                return true;
            }

            // Can see unassigned conversations in accessible channels only with the dedicated permission
            $isUnassigned = $conversation->isUnassigned();
            $hasChannelAccess = $this->hasAnyChannelAccess($user, $conversation->channel_id);

            return $isUnassigned && $hasChannelAccess && $this->hasViewUnassignedPermission($user);
        }

        return false;
    }

    /**
     * Check if user can send messages to conversation
     * Requires "chat discuss" permission (Level 1+)
     *
     * @param User $user
     * @param Conversation $conversation
     * @return bool
     */
    public function canSendMessage(User $user, Conversation $conversation): bool
    {
        // Super Admin: Always (if authenticated)
        if ($user->isSuperAdmin()) {
            return true;
        }

        // Must have discuss permission to send messages
        if (!$this->hasDiscussPermission($user)) {
            return false;
        }

        // Users with Admin Privileges: If they have channel access
        if ($user->hasAdminPrivileges()) {
            return $this->hasAnyChannelAccess($user, $conversation->channel_id);
        }

        // Users with Agent Privileges: Only if assigned (owner or assistant)
        return $conversation->isAssignedTo($user->id);
    }

    /**
     * Check if user can self-assign to conversation
     * Requires "chat discuss" permission (Level 1+)
     *
     * @param User $user
     * @param Conversation $conversation
     * @return bool
     */
    public function canSelfAssign(User $user, Conversation $conversation): bool
    {
        // Super Admin: Always
        if ($user->isSuperAdmin()) {
            return true;
        }

        // Already-assigned users should never see or use self-assign.
        if ($conversation->isAssignedTo($user->id)) {
            return false;
        }

        // Must have discuss permission to self-assign
        if (!$this->hasDiscussPermission($user)) {
            return false;
        }

        // Users with Admin Privileges: If they have channel access
        if ($user->hasAdminPrivileges()) {
            return $this->hasAnyChannelAccess($user, $conversation->channel_id);
        }

        // Users with Agent Privileges: Only if conversation is unassigned and has channel access
        if (!$conversation->owner_id) {
            return $this->hasAnyChannelAccess($user, $conversation->channel_id);
        }

        return false;
    }

    /**
     * Check if user can assign owner to conversation
     * For self-assignment: requires "chat discuss" (Level 1+)
     * For assigning others: requires "chat assignment" (Level 2)
     *
     * @param User $user
     * @param Conversation $conversation
     * @param int|null $targetUserId The user being assigned (null for self-assignment check)
     * @return bool
     */
    public function canAssignOwner(User $user, Conversation $conversation, ?int $targetUserId = null): bool
    {
        // Super Admin: Always
        if ($user->isSuperAdmin()) {
            return true;
        }

        // If assigning to self, only need discuss permission
        if ($targetUserId === null || $targetUserId === $user->id) {
            return $this->canSelfAssign($user, $conversation);
        }

        // Assigning to others requires assignment permission
        if (!$this->hasAssignmentPermission($user)) {
            return false;
        }

        // Users with Admin Privileges: If they have channel access
        if ($user->hasAdminPrivileges()) {
            return $this->hasAnyChannelAccess($user, $conversation->channel_id);
        }

        // Users with Agent Privileges (but with assignment permission): Can assign within accessible channels
        return $this->hasAnyChannelAccess($user, $conversation->channel_id);
    }

    /**
     * Check if user can transfer ownership
     * Requires "chat assignment" permission (Level 2)
     *
     * @param User $user
     * @param Conversation $conversation
     * @return bool
     */
    public function canTransferOwnership(User $user, Conversation $conversation): bool
    {
        // Super Admin: Always
        if ($user->isSuperAdmin()) {
            return true;
        }

        // Requires "chat transfer ownership" permission (Level 3)
        if (!$this->hasTransferOwnershipPermission($user)) {
            return false;
        }

        // User must have channel access
        return $this->hasAnyChannelAccess($user, $conversation->channel_id);
    }

    /**
     * Check if user can add assistants to conversation
     * Requires "chat assignment" permission (Level 2)
     *
     * @param User $user
     * @param Conversation $conversation
     * @return bool
     */
    public function canAddAssistant(User $user, Conversation $conversation): bool
    {
        // Super Admin: Always
        if ($user->isSuperAdmin()) {
            return true;
        }

        // Requires assignment permission
        if (!$this->hasAssignmentPermission($user)) {
            return false;
        }

        // Users with Admin Privileges: If they have channel access
        if ($user->hasAdminPrivileges()) {
            return $this->hasAnyChannelAccess($user, $conversation->channel_id);
        }

        // Users with Agent Privileges (but with assignment permission): Can add assistants to own conversations
        if ($conversation->owner_id === $user->id) {
            return true;
        }

        return false;
    }

    /**
     * Check if user can remove assistant from conversation
     *
     * @param User $user
     * @param Conversation $conversation
     * @param int $assistantId
     * @return bool
     */
    public function canRemoveAssistant(User $user, Conversation $conversation, int $assistantId): bool
    {
        // Super Admin: Always
        if ($user->isSuperAdmin()) {
            return true;
        }

        // Assistant can always remove themselves
        if ($user->id === $assistantId) {
            return true;
        }

        // Removing others requires assignment permission
        if (!$this->hasAssignmentPermission($user)) {
            return false;
        }

        // Users with Admin Privileges: If they have channel access
        if ($user->hasAdminPrivileges()) {
            return $this->hasAnyChannelAccess($user, $conversation->channel_id);
        }

        // Users with Agent Privileges (but with assignment permission): Can remove assistants from own conversations
        if ($conversation->owner_id === $user->id) {
            return true;
        }

        return false;
    }

    /**
     * Get list of users that can be assigned to a conversation
     * Returns empty if user doesn't have assignment permission
     *
     * @param User $user
     * @param Conversation $conversation
     * @return \Illuminate\Support\Collection
     */
    public function getAssignableAgents(User $user, Conversation $conversation): \Illuminate\Support\Collection
    {
        // Check if user can assign others (not just self)
        if (!$user->isSuperAdmin() && !$this->hasAssignmentPermission($user)) {
            return collect();
        }

        $channelId = $conversation->channel_id;

        if ($user->isSuperAdmin()) {
            // Super Admin can assign to any user with chat permissions
            return User::whereHas('permissions', function ($query) {
                $query->whereIn('name', ['chat view all', 'chat discuss', 'chat assignment']);
            })->orWhereHas('roles.permissions', function ($query) {
                $query->whereIn('name', ['chat view all', 'chat discuss', 'chat assignment']);
            })
            ->orderBy('name', 'asc')
            ->get();
        }

        // Users with Admin Privileges: Can assign to users in same company/department structure
        if ($user->hasAdminPrivileges()) {
            // Get users who have access to this channel
            return $this->getUsersWithChannelAccess($channelId, $user->id);
        }

        // Users with Agent Privileges (but with assignment permission):
        // Can assign within their accessible channels
        return $this->getUsersWithChannelAccess($channelId, $user->id);
    }

    /**
     * Get users who have access to a specific channel via any access path
     * Includes: direct user_channels, admin_channel_access, admin-inherited access,
     * and department-based access (department_user + channel_department + user_channels)
     *
     * @param int $channelId
     * @param int $excludeUserId User to exclude from results
     * @return \Illuminate\Support\Collection
     */
    private function getUsersWithChannelAccess(int $channelId, int $excludeUserId = 0): \Illuminate\Support\Collection
    {
        // 1. Get users with DIRECT channel access (from user_channels table)
        $directAccessUserIds = DB::table('user_channels')
            ->where('channel_id', $channelId)
            ->pluck('user_id')
            ->toArray();

        // 2. Get admins with channel access (from admin_channel_access table)
        $adminAccessUserIds = DB::table('admin_channel_access')
            ->where('channel_id', $channelId)
            ->pluck('admin_id')
            ->toArray();

        // 3. Get users who inherit access via their admin (users with admin_id)
        $adminInheritedUserIds = [];
        if (!empty($adminAccessUserIds)) {
            $adminInheritedUserIds = User::whereIn('admin_id', $adminAccessUserIds)
                ->pluck('id')
                ->toArray();
        }

        // 4. Get users with department-based access
        // (user is in a department that has channel access via department_channels)
        $departmentUserIds = [];
        $departmentIds = DB::table('department_channels')
            ->where('channel_id', $channelId)
            ->pluck('department_id')
            ->toArray();

        if (!empty($departmentIds)) {
            // Get all users belonging to those departments
            $departmentUserIds = DB::table('user_departments')
                ->whereIn('department_id', $departmentIds)
                ->pluck('user_id')
                ->toArray();
        }

        // Combine all access paths
        $allUserIds = array_unique(array_merge(
            $directAccessUserIds,
            $adminAccessUserIds,
            $adminInheritedUserIds,
            $departmentUserIds
        ));

        // Return empty collection if no users found
        if (empty($allUserIds)) {
            return collect();
        }

        // Get ACTIVE users who have chat permissions
        return User::whereIn('id', $allUserIds)
            ->where('id', '!=', $excludeUserId)
            ->where('status', 'active') // Only active users
            ->where(function ($query) {
                // Must have at least one chat permission
                $query->whereHas('permissions', function ($q) {
                    $q->whereIn('name', ['chat view all', 'chat discuss', 'chat assignment']);
                })->orWhereHas('roles.permissions', function ($q) {
                    $q->whereIn('name', ['chat view all', 'chat discuss', 'chat assignment']);
                });
            })
            ->orderBy('name', 'asc')
            ->get();
    }

    /**
     * Get user's chat permission level
     * Returns: 0 = view only, 1 = discuss, 2 = assignment, -1 = no access
     *
     * @param User $user
     * @return int
     */
    public function getChatPermissionLevel(User $user): int
    {
        if ($user->isSuperAdmin()) {
            return 3; // Full access including transfer ownership
        }

        if ($user->hasPermissionTo('chat transfer ownership')) {
            return 3;
        }

        if ($user->hasPermissionTo('chat assignment')) {
            return 2;
        }

        if ($user->hasPermissionTo('chat discuss')) {
            return 1;
        }

        if ($user->hasPermissionTo('chat view all')) {
            return 0;
        }

        return -1; // No chat access
    }

    /**
     * Get human-readable permission level name
     *
     * @param User $user
     * @return string
     */
    public function getChatPermissionLevelName(User $user): string
    {
        $level = $this->getChatPermissionLevel($user);

        return match($level) {
            3 => 'Full Control (Transfer Ownership)',
            2 => 'Assignment (Assign to Others)',
            1 => 'Discuss (Chat & Self-assign)',
            0 => 'View Only',
            default => 'No Access'
        };
    }

    /**
     * Check if user has access to a channel via any access path
     *
     * Access paths checked:
     * 1. Direct admin channel access (admin_channel_access table)
     * 2. Direct user channel access (user_channels table)
     * 3. Access via their admin's channels (for users with admin_id)
     * 4. Access via department (department_channels + department_user + user_channels)
     *
     * @param User $user
     * @param int $channelId
     * @return bool
     */
    private function hasAnyChannelAccess(User $user, int $channelId): bool
    {
        // 1. Check direct admin channel access
        if ($this->hasDirectAdminChannelAccess($user, $channelId)) {
            return true;
        }

        // 2. Check direct user channel access
        if ($this->hasDirectUserChannelAccess($user, $channelId)) {
            return true;
        }

        // 3. Check access via admin (for users linked to an admin)
        if ($this->hasChannelAccessViaAdmin($user, $channelId)) {
            return true;
        }

        // 4. Check access via department
        if ($this->hasChannelAccessViaDepartment($user, $channelId)) {
            return true;
        }

        return false;
    }

    /**
     * Check if user has direct admin channel access
     *
     * @param User $user
     * @param int $channelId
     * @return bool
     */
    private function hasDirectAdminChannelAccess(User $user, int $channelId): bool
    {
        return DB::table('admin_channel_access')
            ->where('admin_id', $user->id)
            ->where('channel_id', $channelId)
            ->exists();
    }

    /**
     * Check if user has direct channel access via user_channels table
     *
     * @param User $user
     * @param int $channelId
     * @return bool
     */
    private function hasDirectUserChannelAccess(User $user, int $channelId): bool
    {
        return DB::table('user_channels')
            ->where('user_id', $user->id)
            ->where('channel_id', $channelId)
            ->exists();
    }

    /**
     * Check if user has channel access via their admin
     *
     * @param User $user
     * @param int $channelId
     * @return bool
     */
    private function hasChannelAccessViaAdmin(User $user, int $channelId): bool
    {
        if (!$user->admin_id) {
            return false;
        }

        return DB::table('admin_channel_access')
            ->where('admin_id', $user->admin_id)
            ->where('channel_id', $channelId)
            ->exists();
    }

    /**
     * Check if user has channel access via department
     * User must be in a department that has access to the channel
     *
     * @param User $user
     * @param int $channelId
     * @return bool
     */
    private function hasChannelAccessViaDepartment(User $user, int $channelId): bool
    {
        // Get user's departments
        $userDepartmentIds = DB::table('user_departments')
            ->where('user_id', $user->id)
            ->pluck('department_id')
            ->toArray();

        if (empty($userDepartmentIds)) {
            return false;
        }

        // Check if any of user's departments have access to this channel
        return DB::table('department_channels')
            ->where('channel_id', $channelId)
            ->whereIn('department_id', $userDepartmentIds)
            ->exists();
    }
}
