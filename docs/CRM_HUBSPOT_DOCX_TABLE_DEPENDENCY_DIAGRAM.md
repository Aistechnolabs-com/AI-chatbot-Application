# CRM HubSpot Module — DOCX-Ready Table Dependency Diagram
Use this file to insert the database dependency diagram into a **Word (.docx)** document.

---

## Option A (Recommended): Insert as Image into Word
Word renders **images** cleanly, so use the Mermaid diagram below, export it as **SVG/PNG**, then insert into your `.docx`.

### A.1 Mermaid ER Diagram (exportable)
Copy this Mermaid block into any Mermaid renderer (e.g., VS Code Mermaid preview, Mermaid Live Editor), export as SVG/PNG, and insert into Word.

```mermaid
erDiagram
  companies ||--o{ departments : has

  companies ||--o{ crm_contacts : scopes
  departments ||--o{ crm_contacts : scopes
  crm_companies ||--o{ crm_contacts : has
  users ||--o{ crm_contacts : owns

  companies ||--o{ crm_companies : scopes
  departments ||--o{ crm_companies : scopes
  users ||--o{ crm_companies : owns

  crm_deal_pipelines ||--o{ crm_deal_stages : contains
  crm_deal_pipelines ||--o{ crm_deals : groups
  crm_deal_stages ||--o{ crm_deals : stages
  crm_deals ||--o{ crm_deal_line_items : has

  crm_contacts ||--o{ crm_deals : primary_contact
  crm_companies ||--o{ crm_deals : primary_company
  users ||--o{ crm_deals : owns

  crm_ticket_pipelines ||--o{ crm_ticket_status_options : contains
  crm_ticket_pipelines ||--o{ crm_tickets : groups
  crm_ticket_status_options ||--o{ crm_tickets : statuses
  crm_contacts ||--o{ crm_tickets : associated_contact
  crm_companies ||--o{ crm_tickets : associated_company
  crm_deals ||--o{ crm_tickets : related_deal
  users ||--o{ crm_tickets : owns

  crm_email_threads ||--o{ crm_email_messages : has
  crm_contacts ||--o{ crm_email_threads : contact_threads
  crm_companies ||--o{ crm_email_threads : company_threads
  crm_deals ||--o{ crm_email_threads : deal_threads
  crm_tickets ||--o{ crm_email_threads : ticket_threads

  crm_contacts ||--o{ crm_calls : calls
  crm_companies ||--o{ crm_calls : calls
  crm_deals ||--o{ crm_calls : calls
  crm_tickets ||--o{ crm_calls : calls
  users ||--o{ crm_calls : owns

  users ||--o{ crm_tasks : assigned
```

### A.2 Quick steps to place in DOCX
1. Render the Mermaid diagram and export as **SVG** (best) or **PNG**.
2. In Word: **Insert → Pictures** (or drag-drop).
3. Set layout to **In Front of Text** (optional) to position like your screenshot.

---

## Option B: Copy/Paste Boxes into Word (Fixed-Width)
This is **screenshot-style** (boxes with PK/FK). In Word, paste it, then set the font to **Consolas** (or Courier New).

```text
                           ┌───────────────────────────┐
                           │        companies           │
                           │ PK id                      │
                           └─────────────┬─────────────┘
                                         │
                                         │ 1..*
                           ┌─────────────▼─────────────┐
                           │       departments          │
                           │ PK id                      │
                           └─────────────┬─────────────┘
                                         │
                                         │ scopes (department_id)
     ┌───────────────────────────┐      │      ┌───────────────────────────┐
     │        crm_companies       │◄─────┘      │        crm_contacts        │
     │ PK id                      │             │ PK id                      │
     │ FK company_id -> companies │             │ FK company_id -> companies │
     │ FK department_id -> depts  │             │ FK department_id -> depts  │
     │ FK owner_id -> users       │             │ FK owner_id -> users       │
     │ FK industry_option_id      │             │ FK crm_company_id ->       │
     │ FK type_option_id          │             │    crm_companies           │
     └─────────────┬─────────────┘             │ FK lead_status_option_id   │
                   │ has (crm_company_id)      │ FK region_option_id        │
                   │                            │ FK industry_option_id      │
                   │                            │ FK source_option_id        │
                   │                            │ FK followup_option_id      │
                   │                            │ FK activity_option_id      │
                   │                            └─────────────┬─────────────┘
                   │                                          │
                   │ primary_company_id                        │ primary_contact_id
                   │                                          │
           ┌───────▼──────────────────────────────────────────▼───────┐
           │                        crm_deals                         │
           │ PK id                                                      │
           │ FK company_id -> companies                                 │
           │ FK department_id -> departments                             │
           │ FK pipeline_id -> crm_deal_pipelines                        │
           │ FK stage_id -> crm_deal_stages                              │
           │ FK owner_id -> users                                        │
           │ FK deal_type_option_id -> crm_deal_type_options             │
           │ FK priority_option_id -> crm_deal_priority_options          │
           │ FK primary_contact_id -> crm_contacts                       │
           │ FK primary_company_id -> crm_companies                      │
           └───────────────┬───────────────────────────────┬───────────┘
                           │                               │
                           │ 1..*                          │ stage/pipeline config
      ┌────────────────────▼────────────────────┐   ┌──────▼─────────────────────┐
      │          crm_deal_line_items            │   │      crm_deal_pipelines      │
      │ PK id                                  │   │ PK id                        │
      │ FK deal_id -> crm_deals (CASCADE)      │   │ (label, internal_name, ...)  │
      └────────────────────────────────────────┘   └──────────┬──────────────────┘
                                                               │ 1..*
                                                     ┌─────────▼──────────────────┐
                                                     │        crm_deal_stages      │
                                                     │ PK id                       │
                                                     │ FK pipeline_id -> pipelines │
                                                     └────────────────────────────┘

     ┌───────────────────────────┐      ┌───────────────────────────┐
     │     crm_ticket_pipelines   │      │  crm_ticket_status_options │
     │ PK id                      │      │ PK id                      │
     └─────────────┬─────────────┘      └─────────────┬─────────────┘
                   │ 1..*                             │
                   └───────────────────────────────────┘
                                 used by
                         ┌───────────────────────────┐
                         │        crm_tickets         │
                         │ PK id                      │
                         │ FK pipeline_id -> pipelines│
                         │ FK status_option_id        │
                         │ FK source_option_id        │
                         │ FK priority_option_id      │
                         │ FK owner_id -> users       │
                         │ FK contact_id -> contacts  │
                         │ FK crm_company_id ->       │
                         │    crm_companies           │
                         │ FK deal_id -> crm_deals    │
                         └─────────────┬─────────────┘
                                       │
      ┌────────────────────────────────▼──────────────────────────────┐
      │                           crm_calls                            │
      │ PK id                                                          │
      │ FK owner_id -> users                                            │
      │ FK contact_id -> crm_contacts                                   │
      │ FK crm_company_id -> crm_companies                              │
      │ FK deal_id -> crm_deals                                         │
      │ FK ticket_id -> crm_tickets                                     │
      └────────────────────────────────────────────────────────────────┘

      ┌────────────────────────────────────────────────────────────────┐
      │                           crm_tasks                            │
      │ PK id                                                          │
      │ FK assigned_to -> users                                         │
      │ related_type + related_id (polymorphic to contact/company/deal) │
      └────────────────────────────────────────────────────────────────┘

      ┌───────────────────────────┐      ┌───────────────────────────┐
      │      crm_email_threads     │      │     crm_email_messages     │
      │ PK id                      │      │ PK id                      │
      │ FK owner_id -> users       │      │ FK thread_id -> threads     │
      │ FK contact_id -> contacts  │      └───────────────────────────┘
      │ FK crm_company_id          │
      │ FK deal_id                 │
      │ FK ticket_id               │
      └───────────────────────────┘
```

---

## Option C: “Linking Tables” List (for DOCX narrative)
If your Word document needs a short explanation like the screenshot:
- **Linking tables**
  - `crm_deal_line_items`: links items to a single deal (1 deal → many line items)
  - `crm_email_messages`: links messages to a single thread (1 thread → many messages)
- **Configuration tables**
  - `crm_deal_pipelines` → `crm_deal_stages`
  - `crm_ticket_pipelines` → `crm_ticket_status_options`
- **Dropdown option tables**
  - Contact options: lead status, region, industry, source, followup, activity
  - Company options: industry, type
  - Deal options: type, priority
  - Ticket options: source, priority


