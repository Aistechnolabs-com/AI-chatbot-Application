# TDD: Contact Details Activity Creation (CRM HubSpot)

## Overview
Enable creating CRM activities (Notes, Emails, Calls, Tasks, Meetings) directly from the Contact Details page via a reusable modal. Save records through existing backend endpoints, link them to the current contact, and update activity lists without a full page reload.

## Goals
- Single modal with dynamic forms per module.
- Correct field coverage, types, and validations based on existing modules.
- Persist records with correct relationships to the current contact.
- Refresh Activities and module lists immediately after creation.
- Minimal, non-breaking changes aligned with current patterns.

## Non-Goals
- Changing underlying CRM schemas or adding new fields.
- Replacing existing full-page create flows.
- Adding automated tests in this iteration.

## Current Architecture
- Laravel controllers in `app/Http/Controllers/Crm/Hubspot/`.
- Contact details UI at `resources/views/crm/hubspot/contacts/show.blade.php`.
- Activities feed built in `ContactsController::buildContactActivityData()`.
- Resource routes in `routes/web.php`.

## Design Summary
1. **Reusable Modal**:
   - Single modal container in Contact Details view.
   - Multiple forms inside, toggled by `data-activity-type`.
   - Pre-filled and locked contact context (contact/company/department).
2. **Form Submission**:
   - AJAX `fetch()` POST to existing store routes.
   - `Accept: application/json` to receive JSON responses.
3. **Activities Refresh**:
   - New read endpoint: `crm.hubspot.contacts.activities`.
   - Returns `activityFeed` and module-specific lists (`records`).
   - UI re-renders Activities + module lists without page reload.

## API / Backend Changes
- **New Route**:
  - `GET /crm/hubspot/contacts/{contact}/activities`
  - Returns `activityFeed`, total `count`, and `records` lists for each module.
- **Controller**:
  - `ContactsController::activities()` builds response using existing activity data.
  - Consistent date selection per module.
- **Store Endpoints**:
  - Existing store endpoints already return JSON for AJAX:
    - `crm.hubspot.notes.store`
    - `crm.hubspot.mail.store`
    - `crm.hubspot.calls.store`
    - `crm.hubspot.tasks.store`
    - `meetings.store`

## UI Changes
### Contact Details View
Path: `resources/views/crm/hubspot/contacts/show.blade.php`

- Action buttons open modal instead of navigating.
- Modal forms:
  - **Notes**: title, description (required: title).
  - **Emails**: owner, subject, thread_key, last_message_at, crm_company_id, deal_id, ticket_id.
  - **Calls**: owner, subject, started_at, duration_seconds, direction, outcome, crm_company_id, deal_id, ticket_id, notes.
  - **Tasks**: assigned_to, title, status, priority, due_at, description.
  - **Meetings**: title, type, status, start_time, end_time, meeting_date, location, client_id, user_ids[], description, agenda, minutes_of_meeting.
- Lists are wrapped with `data-record-list` for dynamic re-rendering.

## Data Mapping and Relationships
- `contact_id` locked to the current contact for Notes/Calls/Emails.
- Tasks use `related_type = crm_contact` and `related_id = contact_id`.
- Meetings use `client_id` (from contact if available; otherwise selectable).
- Owner/assignee fields use assignable user lists from controller.

## Activity Feed & Lists

- Activity feed is computed server-side in `ContactsController::buildContactActivityData()`.
- Records lists for Notes/Emails/Calls/Tasks/Meetings are returned from `ContactsController::activities()`.
- Sorting:
  - Notes: `updated_at ?? created_at` descending.
  - Emails: `last_message_at ?? updated_at` descending.
  - Calls: `started_at ?? created_at` descending.
  - Tasks: `updated_at ?? created_at` descending (no due date shown).
  - Meetings: `start_time ?? meeting_date ?? updated_at` descending.

## Error Handling & Validation
- Server-side validation remains authoritative via existing controllers.
- AJAX validation errors (422) are shown inline in the modal.
- Modal only closes on successful response.

## Security & Permissions
- All routes protected by existing permission middleware.
- Backend validates company/department access and related records.
- Contact data is scoped by department in controllers.

## Performance Considerations
- Activity refresh endpoint returns the minimal data needed for UI lists.
- No extra DB joins beyond existing activity aggregation.
- Uses `cache: 'no-store'` for fresh data after create.

## Files Changed (Implementation)
- `resources/views/crm/hubspot/contacts/show.blade.php`
- `app/Http/Controllers/Crm/Hubspot/ContactsController.php`
- `app/Http/Controllers/Crm/Hubspot/NotesController.php`
- `app/Http/Controllers/Crm/Hubspot/MailController.php`
- `app/Http/Controllers/Crm/Hubspot/CallsController.php`
- `app/Http/Controllers/Crm/Hubspot/TasksController.php`
- `app/Http/Controllers/MeetingController.php`
- `routes/web.php`
- `app/Http/Controllers/Crm/Hubspot/Concerns/BuildsCreateData.php`
- `app/Http/Controllers/Crm/Hubspot/BaseHubspotController.php`

## Testing Plan (Manual)
1. Open Contact Details.
2. Create each activity type via modal.
3. Validate inline error handling (missing required fields).
4. Confirm:
   - New record appears in module list.
   - Activities feed updates without page reload.
   - Dates display consistently on refresh.

## Rollback Plan
- Revert changes to Contact Details view and activities endpoint.
- Existing full-page create flows remain intact.

