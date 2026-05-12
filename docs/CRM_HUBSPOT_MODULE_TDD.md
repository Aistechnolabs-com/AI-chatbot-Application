# CRM Module (HubSpot-Style) — Technical Design Document (TDD)
**Project**: AIS CRM Agent (Laravel 12)  
**Date**: 2026-01-21  
**Author**: Engineering  
**Document constraint**: Keep total file length **< 900 lines**.

---

## 1) Purpose
This TDD defines the design for adding a **HubSpot-style CRM module** to the existing AIS CRM Agent system.

The module will introduce:
- **Contacts**
- **Companies (External customer companies)**
- **Deals** (pipeline, stages, line items)
- **Tickets**
- **Calls**
- **Tasks**
- **Mail Inbox** (email threads)

It also defines:
- Database schema (tables, columns, indexes)
- Relationships and ERD diagram
- Permissions, access rules, and scoping (company/department)
- API endpoints + UI flows
- Migration + seeding strategy
- Testing strategy (TDD = technical design + test plan)

---

## 2) Current System (Observed)
### 2.1 Tech stack
- **Laravel 12** (`composer.json`)
- **Spatie Permission** for RBAC
- Existing `/crm/*` routes already handle internal CRM features (clients/leads/sources/meetings/attachments/etc.)

### 2.2 Existing “CRM” entities relevant to this design
- **`clients`**: already acts like “contacts” in the current system (name/email/phone + chat integrations).
- **`companies`**: currently appears to be an **internal tenant company** table (used by admin/super-admin).
- **`departments`** exist and are referenced by core entities (clients, meetings, channels, tags, labels).

### 2.3 Design decision: avoid name collision with internal tenant companies
Because `companies` already exists and is used for internal system multi-company/tenant management, the HubSpot-style **external customer companies** will be stored in a new table:
- `crm_companies` (external companies / accounts)

Similarly, new CRM tables will be prefixed `crm_` to avoid conflicts with existing `clients/leads` and future modules.

---

## 3) Goals / Non-Goals
### 3.1 Goals
- Implement a HubSpot-like CRM data model: Contacts, Companies, Deals, Tickets, plus supporting lookups.
- Provide “dropdown” fields using stable lookup tables (id/label/internal_name).
- Add “owner” and “assignment” semantics using `users` (existing).
- Scope all CRM data by **department_id** (and indirectly company_id) for isolation and reporting.
- Enable future expansion (calls/tasks/emails) without schema rework.

### 3.2 Non-Goals (Phase-1)
- Orders module (explicitly “Not in use”).
- Full email provider integration (Gmail/IMAP). Phase-1 only stores threads/messages once collected (manual or via existing integrations).
- Full telephony integration for Calls; Phase-1 stores call logs and associations.

---

## 4) Terminology / Mapping
| HubSpot Module | Proposed Table(s) | Notes |
|---|---|---|
| Contacts | `crm_contacts` | We do NOT replace existing `clients`. We can link to it if needed. |
| Companies | `crm_companies` | External customer companies. |
| Deals | `crm_deals`, `crm_deal_pipelines`, `crm_deal_stages`, `crm_deal_line_items` | Supports pipeline + stage + items. |
| Tickets | `crm_tickets`, `crm_ticket_pipelines`, `crm_ticket_status_options` | Supports pipeline + status + associations. |
| Calls | `crm_calls` | Call log with links to contact/company/deal/ticket. |
| Tasks | `crm_tasks` | Tasks linked to entities, assigned to users. |
| Mail Inbox | `crm_email_threads`, `crm_email_messages` | Email conversations. |
| Dropdown fields | `crm_*_options` tables | Each with `id,label,internal_name`, scoped by dept. |

---

## 5) Data Model (Entities + Fields)
### 5.1 Shared conventions
- **Primary key**: `id` (bigint).
- **Scoping**: every CRM main entity includes:
  - `company_id` (internal tenant company, FK -> `companies.id`, nullable if global)
  - `department_id` (FK -> `departments.id`, nullable but recommended required)
- **Auditing**:
  - `created_by` (FK -> `users.id`, nullable)
  - `updated_by` (FK -> `users.id`, nullable)
  - `timestamps()`
  - `softDeletes()` for major entities
- **Owner fields**: `owner_id` (FK -> `users.id`) when requested by requirements.
- **Dropdowns**: store `*_option_id` referencing the corresponding `crm_*_options` table.

### 5.2 Contacts (`crm_contacts`)
Required fields from user spec:
- `email`, `first_name`, `last_name`, `job_title`, `form_url`, `country_region`,
- `skype`, `mobile_phone_number`, `message`, `meeting_schedule_date`
Dropdown fields:
- `lead_status`, `region`, `industry`, `source`, `contact_owner`, `followups`, `activity`

Proposed columns:
- `id`
- `company_id`, `department_id`
- Optional external company association:
  - `crm_company_id` (nullable FK -> `crm_companies.id`)
- `email` (unique per department; index)
- `first_name`, `last_name`
- `job_title` (nullable)
- `form_url` (nullable)
- `country_region` (nullable)
- `skype` (nullable)
- `mobile_phone` (nullable)
- `message` (text, nullable)
- `meeting_schedule_date` (datetime, nullable)
- Dropdowns:
  - `lead_status_option_id`
  - `region_option_id`
  - `industry_option_id`
  - `source_option_id`
  - `owner_id` (maps “Contact Owner”)
  - `followup_option_id`
  - `activity_option_id`
- Optional linkage (for future integration with current system):
  - `client_id` (nullable FK -> `clients.id`) — if we want to unify records later.
- Audit: `created_by`, `updated_by`, `timestamps`, `soft_deletes`.

Indexes:
- `(department_id, email)`
- `(department_id, owner_id)`
- `(department_id, lead_status_option_id)`
- `(department_id, crm_company_id)`

### 5.3 External Companies (`crm_companies`)
Fields from user spec:
- company domain, company name, owner, industry, type, city, state/region, postal code,
- employees, annual revenue, timezone, description, linkedin company page

Proposed columns:
- `id`
- `company_id`, `department_id`
- `domain` (nullable; index)
- `name`
- `owner_id` (FK -> `users.id`) [Company owner]
- `industry_option_id` (FK -> `crm_company_industry_options.id`)
- `type_option_id` (FK -> `crm_company_type_options.id`)
- `city`, `state_region`, `postal_code` (nullable)
- `employees_count` (nullable int)
- `annual_revenue` (nullable decimal(15,2))
- `timezone` (nullable string)
- `description` (text, nullable)
- `linkedin_url` (nullable)
- Audit + soft deletes.

Indexes:
- `(department_id, name)`
- `(department_id, domain)`
- `(department_id, owner_id)`

### 5.4 Deals
Fields from user spec:
- deal name, pipeline, deal stage, amount, close date, deal owner, deal type, priority
- contact, company
- line items + quantity

#### 5.4.1 Deal Pipelines (`crm_deal_pipelines`)
- `id`
- `company_id`, `department_id`
- `label`
- `internal_name` (unique per dept)
- `sort_order` (int)
- `is_active` (bool)
- Audit + timestamps (no soft delete; use `is_active`)

Indexes:
- `(department_id, internal_name)` unique
- `(department_id, is_active, sort_order)`

#### 5.4.2 Deal Stages (`crm_deal_stages`)
Stages belong to a pipeline.
- `id`
- `pipeline_id` (FK -> `crm_deal_pipelines.id`)
- `label`
- `internal_name` (unique per pipeline)
- `sort_order`
- `is_won` (bool default false)
- `is_lost` (bool default false)
- `probability` (tinyint 0..100, nullable)
- `is_active` (bool)

Indexes:
- `(pipeline_id, internal_name)` unique
- `(pipeline_id, is_active, sort_order)`

#### 5.4.3 Deal Types (`crm_deal_type_options`)
- `id`, `company_id`, `department_id`, `label`, `internal_name`, `is_active`, `sort_order`

#### 5.4.4 Deal Priorities (`crm_deal_priority_options`)
- `id`, `company_id`, `department_id`, `label`, `internal_name`, `is_active`, `sort_order`

#### 5.4.5 Deals (`crm_deals`)
- `id`
- `company_id`, `department_id`
- `name`
- `pipeline_id` (FK -> `crm_deal_pipelines.id`)
- `stage_id` (FK -> `crm_deal_stages.id`)
- `amount` (decimal(15,2), nullable)
- `close_date` (date, nullable)
- `owner_id` (FK -> `users.id`) [Deal Owner]
- `deal_type_option_id` (FK -> `crm_deal_type_options.id`)
- `priority_option_id` (FK -> `crm_deal_priority_options.id`)
- Associations:
  - `primary_contact_id` (FK -> `crm_contacts.id`, nullable)
  - `primary_company_id` (FK -> `crm_companies.id`, nullable)
- `description` (text, nullable)
- `created_by`, `updated_by`, `timestamps`, `soft_deletes`

Indexes:
- `(department_id, pipeline_id, stage_id)`
- `(department_id, owner_id)`
- `(department_id, close_date)`
- `(department_id, primary_contact_id)`
- `(department_id, primary_company_id)`

#### 5.4.6 Deal Line Items (`crm_deal_line_items`)
Represents “Add line item” + quantity (and optional pricing).
- `id`
- `deal_id` (FK -> `crm_deals.id`, cascade delete)
- `label` (line item name)
- `internal_name` (nullable)
- `quantity` (int default 1)
- `unit_price` (decimal(15,2), nullable)
- `total` (decimal(15,2), nullable; computed in app or stored)
- `sort_order` (int)
- `timestamps`

Indexes:
- `(deal_id, sort_order)`

---

### 5.5 Tickets
Fields from user spec:
- ticket name, pipeline, ticket status, description, source, owner, priority, create date
- associated contact, associated company

#### 5.5.1 Ticket Pipelines (`crm_ticket_pipelines`)
- `id`, `company_id`, `department_id`, `label`, `internal_name`, `sort_order`, `is_active`, timestamps

#### 5.5.2 Ticket Statuses (`crm_ticket_status_options`)
Statuses belong to a ticket pipeline (HubSpot-like).
- `id`
- `pipeline_id` (FK -> `crm_ticket_pipelines.id`)
- `label`
- `internal_name` (unique per pipeline)
- `sort_order`
- `is_closed` (bool)
- `is_active` (bool)
- timestamps

#### 5.5.3 Ticket Source Options (`crm_ticket_source_options`)
- `id`, `company_id`, `department_id`, `label`, `internal_name`, `is_active`, `sort_order`

#### 5.5.4 Ticket Priority Options (`crm_ticket_priority_options`)
- `id`, `company_id`, `department_id`, `label`, `internal_name`, `is_active`, `sort_order`

#### 5.5.5 Tickets (`crm_tickets`)
- `id`
- `company_id`, `department_id`
- `name`
- `pipeline_id` (FK -> `crm_ticket_pipelines.id`)
- `status_option_id` (FK -> `crm_ticket_status_options.id`)
- `description` (text, nullable)
- `source_option_id` (FK -> `crm_ticket_source_options.id`)
- `owner_id` (FK -> `users.id`)
- `priority_option_id` (FK -> `crm_ticket_priority_options.id`)
- Associations:
  - `contact_id` (FK -> `crm_contacts.id`, nullable)
  - `crm_company_id` (FK -> `crm_companies.id`, nullable)
  - `deal_id` (FK -> `crm_deals.id`, nullable)
- `opened_at` (datetime, nullable)  // “Create Date” in UI; defaults to created_at
- Audit + soft deletes.

Indexes:
- `(department_id, pipeline_id, status_option_id)`
- `(department_id, owner_id)`
- `(department_id, contact_id)`
- `(department_id, crm_company_id)`

---

### 5.6 Calls (`crm_calls`)
Phase-1 stores call logs and associations.
- `id`
- `company_id`, `department_id`
- `subject` (nullable)
- `notes` (text, nullable)
- `started_at` (datetime)
- `duration_seconds` (int, nullable)
- `direction` (enum: inbound|outbound, nullable)
- `outcome` (nullable string; can become option table later)
- Ownership:
  - `owner_id` (FK -> `users.id`)  // call owner/agent
- Associations (nullable):
  - `contact_id` (FK -> `crm_contacts.id`)
  - `crm_company_id` (FK -> `crm_companies.id`)
  - `deal_id` (FK -> `crm_deals.id`)
  - `ticket_id` (FK -> `crm_tickets.id`)
- Audit + soft deletes.

Indexes:
- `(department_id, owner_id, started_at)`
- `(department_id, contact_id, started_at)`

---

### 5.7 Tasks (`crm_tasks`)
Tasks can be linked to any CRM entity.
- `id`
- `company_id`, `department_id`
- `title`
- `description` (text, nullable)
- `status` (enum: open|in_progress|done|cancelled, default open)
- `priority` (enum: low|medium|high|urgent, default medium)
- `due_at` (datetime, nullable)
- Assignment:
  - `assigned_to` (FK -> `users.id`, nullable)
  - `created_by`, `updated_by`
- Polymorphic association:
  - `related_type` (string)  // e.g. App\Models\Crm\Contact
  - `related_id` (bigint)
- timestamps + soft deletes

Indexes:
- `(department_id, assigned_to, status)`
- `(related_type, related_id)`

---

### 5.8 Mail Inbox (Email Threads)
Phase-1 stores threads + messages; ingestion can be manual/API later.

#### 5.8.1 Email Threads (`crm_email_threads`)
- `id`
- `company_id`, `department_id`
- `subject` (nullable)
- `thread_key` (nullable unique per dept) // provider message-id thread or internal key
- `last_message_at` (datetime, nullable)
- Associations:
  - `contact_id` (FK -> `crm_contacts.id`, nullable)
  - `crm_company_id` (FK -> `crm_companies.id`, nullable)
  - `deal_id` (FK -> `crm_deals.id`, nullable)
  - `ticket_id` (FK -> `crm_tickets.id`, nullable)
- Ownership:
  - `owner_id` (FK -> `users.id`, nullable)
- Audit + soft deletes

Indexes:
- `(department_id, last_message_at)`
- `(department_id, thread_key)` unique (if used)

#### 5.8.2 Email Messages (`crm_email_messages`)
- `id`
- `thread_id` (FK -> `crm_email_threads.id`, cascade)
- `direction` (enum: inbound|outbound)
- `from_email`, `to_emails` (json), `cc_emails` (json, nullable)
- `body_text` (longText, nullable)
- `body_html` (longText, nullable)
- `sent_at` (datetime)
- `provider_message_id` (nullable; index)
- `attachments_meta` (json, nullable) // stores metadata; file storage can reuse `attachments` later
- timestamps

Indexes:
- `(thread_id, sent_at)`
- `provider_message_id`

---

### 5.9 Dropdown/Option Tables (per your Id/Label/Internal name spec)
These tables are used for select fields and are **department-scoped**.

#### 5.9.1 Contact option tables
- `crm_contact_lead_status_options`
- `crm_contact_region_options`
- `crm_contact_industry_options`
- `crm_contact_source_options`
- `crm_contact_followup_options`
- `crm_contact_activity_options`

#### 5.9.2 Company option tables
- `crm_company_industry_options`
- `crm_company_type_options`

#### 5.9.3 Deal option tables
- `crm_deal_type_options` (defined above)
- `crm_deal_priority_options` (defined above)

#### 5.9.4 Ticket option tables
- `crm_ticket_source_options` (defined above)
- `crm_ticket_priority_options` (defined above)

Common option columns:
- `id`
- `company_id`, `department_id`
- `label`
- `internal_name`
- `sort_order` (int default 0)
- `is_active` (bool default true)
- `timestamps`

Common constraints:
- unique `(department_id, internal_name)` (per table)

---

## 6) Database Table Connections Diagram (ERD)
The diagram shows core relationships. (Tenant/internal `companies` and `departments` scope all CRM entities.)

```mermaid
erDiagram
  companies ||--o{ departments : has
  companies ||--o{ crm_contacts : scopes
  companies ||--o{ crm_companies : scopes
  companies ||--o{ crm_deals : scopes
  companies ||--o{ crm_tickets : scopes

  departments ||--o{ crm_contacts : scopes
  departments ||--o{ crm_companies : scopes
  departments ||--o{ crm_deals : scopes
  departments ||--o{ crm_tickets : scopes
  departments ||--o{ crm_calls : scopes
  departments ||--o{ crm_tasks : scopes
  departments ||--o{ crm_email_threads : scopes

  users ||--o{ crm_contacts : owns
  users ||--o{ crm_companies : owns
  users ||--o{ crm_deals : owns
  users ||--o{ crm_tickets : owns
  users ||--o{ crm_calls : owns
  users ||--o{ crm_tasks : assigned
  users ||--o{ crm_email_threads : owns

  crm_deal_pipelines ||--o{ crm_deal_stages : contains
  crm_deal_pipelines ||--o{ crm_deals : groups
  crm_deal_stages ||--o{ crm_deals : stages

  crm_contacts ||--o{ crm_deals : primary_contact
  crm_companies ||--o{ crm_contacts : has
  crm_companies ||--o{ crm_deals : primary_company
  crm_deals ||--o{ crm_deal_line_items : has

  crm_ticket_pipelines ||--o{ crm_ticket_status_options : contains
  crm_ticket_pipelines ||--o{ crm_tickets : groups
  crm_ticket_status_options ||--o{ crm_tickets : statuses

  crm_contacts ||--o{ crm_tickets : associated_contact
  crm_companies ||--o{ crm_tickets : associated_company
  crm_deals ||--o{ crm_tickets : related_deal

  crm_email_threads ||--o{ crm_email_messages : has
  crm_contacts ||--o{ crm_email_threads : contact_threads
  crm_companies ||--o{ crm_email_threads : company_threads
  crm_deals ||--o{ crm_email_threads : deal_threads
  crm_tickets ||--o{ crm_email_threads : ticket_threads
```

---

## 7) Access Control / Permissions
This project uses **Spatie permissions**, so CRM must add permissions in seeders/migrations.

### 7.1 Roles (existing)
Observed roles include `admin` and `super_admin` plus agents/users.

### 7.2 New permissions (proposed)
For each module:
- Contacts: `view crm contacts`, `create crm contacts`, `edit crm contacts`, `delete crm contacts`
- Companies: `view crm companies`, `create crm companies`, `edit crm companies`, `delete crm companies`
- Deals: `view crm deals`, `create crm deals`, `edit crm deals`, `delete crm deals`
- Tickets: `view crm tickets`, `create crm tickets`, `edit crm tickets`, `delete crm tickets`
- Calls: `view crm calls`, `create crm calls`, `edit crm calls`, `delete crm calls`
- Tasks: `view crm tasks`, `create crm tasks`, `edit crm tasks`, `delete crm tasks`
- Mail: `view crm mail`, `create crm mail`, `edit crm mail`, `delete crm mail`
- Options: `manage crm options` (admin/super-admin)

### 7.3 Data scoping rule
All queries must be constrained by:
- `department_id IN user_departments` (preferred), or
- `company_id IN user_companies` fallback

Owners:
- Regular users can view/edit their owned records (optional rule) if you want “own vs all”.
  - If needed, add permissions like `view all crm contacts`, etc.

---

## 8) Application Architecture
### 8.1 Controllers (new namespace)
Create controllers in:
- `App\Http\Controllers\Crm\ContactsController`
- `App\Http\Controllers\Crm\CompaniesController`
- `App\Http\Controllers\Crm\DealsController`
- `App\Http\Controllers\Crm\TicketsController`
- `App\Http\Controllers\Crm\CallsController`
- `App\Http\Controllers\Crm\TasksController`
- `App\Http\Controllers\Crm\MailThreadsController`
- `App\Http\Controllers\Crm\OptionsController` (admin-only)

### 8.2 Models (new namespace)
- `App\Models\Crm\Contact`
- `App\Models\Crm\Company`
- `App\Models\Crm\Deal`, `DealPipeline`, `DealStage`, `DealLineItem`
- `App\Models\Crm\Ticket`, `TicketPipeline`, `TicketStatus`
- `App\Models\Crm\Call`
- `App\Models\Crm\Task`
- `App\Models\Crm\EmailThread`, `EmailMessage`
- `App\Models\Crm\*Option` per option table

### 8.3 Routes
Add under existing `/crm` prefix (so UI remains in the CRM area) but separated by a sub-prefix:
- `/crm/hubspot/contacts`
- `/crm/hubspot/companies`
- `/crm/hubspot/deals`
- `/crm/hubspot/tickets`
- `/crm/hubspot/calls`
- `/crm/hubspot/tasks`
- `/crm/hubspot/mail`
- `/crm/hubspot/options/*` (admin-only)

### 8.4 API Endpoints (REST-style, Phase-1)
All endpoints are scoped by `department_id` and require permissions listed in Section 7.

Contacts:
- `GET /crm/hubspot/contacts`
- `POST /crm/hubspot/contacts`
- `GET /crm/hubspot/contacts/{id}`
- `PUT /crm/hubspot/contacts/{id}`
- `DELETE /crm/hubspot/contacts/{id}`

Companies:
- `GET /crm/hubspot/companies`
- `POST /crm/hubspot/companies`
- `GET /crm/hubspot/companies/{id}`
- `PUT /crm/hubspot/companies/{id}`
- `DELETE /crm/hubspot/companies/{id}`

Deals (includes line items as nested payload):
- `GET /crm/hubspot/deals`
- `POST /crm/hubspot/deals`
- `GET /crm/hubspot/deals/{id}`
- `PUT /crm/hubspot/deals/{id}`
- `DELETE /crm/hubspot/deals/{id}`
- `GET /crm/hubspot/deals/{id}/line-items`
- `POST /crm/hubspot/deals/{id}/line-items`
- `DELETE /crm/hubspot/deals/{id}/line-items/{lineItemId}`

Tickets:
- `GET /crm/hubspot/tickets`
- `POST /crm/hubspot/tickets`
- `GET /crm/hubspot/tickets/{id}`
- `PUT /crm/hubspot/tickets/{id}`
- `DELETE /crm/hubspot/tickets/{id}`

Calls:
- `GET /crm/hubspot/calls`
- `POST /crm/hubspot/calls`
- `GET /crm/hubspot/calls/{id}`
- `PUT /crm/hubspot/calls/{id}`
- `DELETE /crm/hubspot/calls/{id}`

Tasks:
- `GET /crm/hubspot/tasks`
- `POST /crm/hubspot/tasks`
- `GET /crm/hubspot/tasks/{id}`
- `PUT /crm/hubspot/tasks/{id}`
- `DELETE /crm/hubspot/tasks/{id}`

Mail Inbox:
- `GET /crm/hubspot/mail`
- `POST /crm/hubspot/mail` (create thread + first message)
- `GET /crm/hubspot/mail/{id}`
- `POST /crm/hubspot/mail/{id}/messages`

Options (admin-only):
- `GET /crm/hubspot/options/{type}`
- `POST /crm/hubspot/options/{type}`
- `PUT /crm/hubspot/options/{type}/{id}`
- `DELETE /crm/hubspot/options/{type}/{id}`

### 8.5 Views
Keep consistent with existing blade structure:
- `resources/views/crm/hubspot/contacts/*`
- `resources/views/crm/hubspot/companies/*`
- `resources/views/crm/hubspot/deals/*`
- `resources/views/crm/hubspot/tickets/*`
- `resources/views/crm/hubspot/calls/*`
- `resources/views/crm/hubspot/tasks/*`
- `resources/views/crm/hubspot/mail/*`

---

## 9) UI/UX Flows (Phase-1)
### 9.1 Global patterns
- List pages: search + filters (pipeline/stage/status/owner/priority) + pagination.
- Detail pages: entity info + associated objects (deals/tickets/emails/tasks/calls) + activity timeline.
- Create/Edit forms: dropdowns populated by option tables; owner dropdown uses filtered `users`.

### 9.2 Contacts
- **List**: filter by lead status, owner, region, industry, source.
- **Detail**: shows associated deals, tickets, calls, tasks, email threads.

### 9.3 Companies
- **List**: filter by owner, industry, type.
- **Detail**: shows contacts within company (if relationship is added), deals, tickets, threads.

### 9.4 Deals
- **Kanban board** by pipeline/stage (Phase-2), Phase-1 can be list with stage filter.
- Deal detail includes line items table and associations.

### 9.5 Tickets
- List by pipeline/status, priority, owner.
- Ticket detail shows linked contact/company/deal + thread/task/call history.

---

## 10) Migration Plan (Database)
### 10.1 Approach
- Create **new migrations** adding the `crm_*` tables.
- Use FK constraints wherever possible (unlike a generic options table).
- Reuse existing `companies`, `departments`, `users` for scoping and owners.

### 10.2 Migration ordering
1. Option tables (contact/company/deal/ticket)
2. `crm_contacts`, `crm_companies`
3. Deal pipeline + stage + deal + line items
4. Ticket pipeline + statuses + ticket
5. Calls, tasks, mail threads, mail messages
6. Permission seeding migration (or seeder)

### 10.3 Data migration (optional)
If you want to treat existing `clients` as contacts:
- Add a one-time command to copy `clients` -> `crm_contacts` and set `client_id`.
- Or keep separate and only link when needed.

---

## 11) Seeding Strategy
Seed default dropdown values per department/company:
- Contact: default lead statuses (New/Contacted/Qualified/etc.), regions, industries, sources, followups, activities
- Deals: default pipeline + stages (e.g., Prospecting, Qualified, Proposal, Negotiation, Won, Lost)
- Tickets: default pipeline + statuses (Open, Pending, Resolved, Closed)

Use seeders similar to existing style in `database/seeders/*`.

---

## 12) Testing Strategy
### 12.1 Feature tests (Laravel PHPUnit)
Create Feature tests per module:
- `tests/Feature/CrmContactsTest.php`
- `tests/Feature/CrmCompaniesTest.php`
- `tests/Feature/CrmDealsTest.php`
- `tests/Feature/CrmTicketsTest.php`
- `tests/Feature/CrmTasksTest.php`

Minimum test cases:
- Permission checks (403 vs 200)
- Department scoping (user cannot access another department’s data)
- CRUD happy path
- FK integrity (cannot reference invalid options/pipelines/stages)
- Soft delete behavior (records not shown in list, can be restored later if needed)

### 12.2 Unit tests
Optional for:
- Stage progression rules (won/lost stage flags)
- Deal amount totals (line item aggregation)

---

## 13) Performance / Indexing Notes
- Ensure indexes on all foreign keys used for filtering:
  - `(department_id, owner_id)`, `(department_id, status/stage)`, `(department_id, email/domain)`
- Use eager loading in lists for owner + stage/status labels.
- Keep long text (email bodies) out of list queries; only load on detail view.

---

## 14) Security Notes
- Enforce department/company scope at query layer (policy or global scope).
- Validate dropdown option IDs belong to same department as the record being created/edited.
- Sanitize/escape HTML email body rendering (store raw, render with sanitizer).

---

## 15) Rollout Plan
Phase-1:
- Build schema + CRUD for Contacts, External Companies, Deals, Tickets
- Add Calls/Tasks/Mail storage models and minimal UI list/detail
- Add permissions + menu items

Phase-2 (enhancements):
- Deal Kanban per pipeline stage
- Multi-associations (many contacts per deal, many companies per deal)
- Full email ingestion + attachment storage via existing `attachments` morph system


