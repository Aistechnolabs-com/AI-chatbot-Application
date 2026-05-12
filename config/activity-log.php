<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Activity Log Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains configuration options for the activity logging system.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Field Labels
    |--------------------------------------------------------------------------
    |
    | Custom labels for fields in each module. These will be used when
    | displaying field names in the activity log detail view.
    |
    */
    'field_labels' => [
        // Common field labels used across all modules
        'common' => [
            'id' => 'ID',
            'created_by' => 'Created By',
            'updated_by' => 'Updated By',
            'user_id' => 'User',
            'owner_id' => 'Owner',
            'assigned_to' => 'Assigned To',
            'assigned_by' => 'Assigned By',
            'admin_id' => 'Admin',
            'department_id' => 'Department',
            'company_id' => 'Company',
            'channel_id' => 'Channel',
            'client_id' => 'Client',
            'clients_id' => 'Client',
            'primary_department_id' => 'Primary Department',
        ],
        'users' => [
            'name' => 'Full Name',
            'email' => 'Email Address',
            'status' => 'Account Status',
            'is_active' => 'Active Status',
            'phone' => 'Phone Number',
            'profile_image' => 'Profile Image',
            'created_by' => 'Created By',
            'updated_by' => 'Updated By',
        ],
        'clients' => [
            'company_name' => 'Company Name',
            'contact_person' => 'Contact Person',
            'contact_email' => 'Contact Email',
            'contact_phone' => 'Contact Phone',
            'status' => 'Client Status',
            'department_id' => 'Department',
            'company_id' => 'Company',
            'address' => 'Address',
            'notes' => 'Notes',
        ],
        'meetings' => [
            'title' => 'Meeting Title',
            'description' => 'Description',
            'meeting_date' => 'Meeting Date',
            'meeting_time' => 'Meeting Time',
            'duration' => 'Duration',
            'location' => 'Location',
            'meeting_type' => 'Meeting Type',
            'status' => 'Meeting Status',
            'client_id' => 'Client',
            'department_id' => 'Department',
        ],
        'departments' => [
            'name' => 'Department Name',
            'description' => 'Description',
            'company_id' => 'Company',
            'is_active' => 'Active Status',
        ],
        'companies' => [
            'name' => 'Company Name',
            'description' => 'Description',
            'email' => 'Email',
            'phone' => 'Phone',
            'address' => 'Address',
            'website' => 'Website',
            'is_active' => 'Active Status',
        ],
        'tags' => [
            'name' => 'Tag Name',
            'slug' => 'Slug',
            'description' => 'Description',
            'color' => 'Color',
            'is_active' => 'Active Status',
            'created_by' => 'Created By',
            'updated_by' => 'Updated By',
            'department_id' => 'Department',
        ],
        'labels' => [
            'name' => 'Label Name',
            'color' => 'Color',
            'description' => 'Description',
            'is_active' => 'Active Status',
            'created_by' => 'Created By',
            'updated_by' => 'Updated By',
            'department_id' => 'Department',
        ],
        'roles' => [
            'name' => 'Role Name',
            'guard_name' => 'Guard Name',
        ],
        'channels' => [
            'name' => 'Channel Name',
            'type' => 'Channel Type',
            'is_active' => 'Active Status',
            'description' => 'Description',
        ],
        'conversations' => [
            'status' => 'Conversation Status',
            'assigned_to' => 'Assigned To',
            'owner_id' => 'Owner',
            'channel_id' => 'Channel',
            'priority' => 'Priority',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Status Labels
    |--------------------------------------------------------------------------
    |
    | Custom labels for status values. These will be used when displaying
    | status field values in the activity log.
    |
    */
    'status_labels' => [
        'active' => 'Active',
        'inactive' => 'Inactive',
        'pending' => 'Pending',
        'suspended' => 'Suspended',
        'open' => 'Open',
        'closed' => 'Closed',
        'resolved' => 'Resolved',
        'in_progress' => 'In Progress',
        'scheduled' => 'Scheduled',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        '1' => 'Yes',
        '0' => 'No',
        'true' => 'Yes',
        'false' => 'No',
    ],

    /*
    |--------------------------------------------------------------------------
    | Retention Days
    |--------------------------------------------------------------------------
    |
    | The number of days to retain activity logs before cleanup.
    | Default is 60 days (2 months).
    |
    */
    'retention_days' => 60,

    /*
    |--------------------------------------------------------------------------
    | Records Per Page
    |--------------------------------------------------------------------------
    |
    | The number of activity log records to display per page.
    |
    */
    'per_page' => 25,
];

