# Billcraft — Architecture & Feature Spec

This document is the **brief handed to the coding agent**. ZCP's workflow wants product
intent + acceptance criteria from the human; platform mechanics come from the ZCP MCP,
Laravel mechanics from Boost. Keep prompts about the product; this file is the product.

## 1. Data model (single-workspace: one company per deployment)

```
companies      id, name, address, logo_path, currency (default EUR),
               invoice_prefix (default INV), timestamps
               — exactly ONE row; the deployment's workspace settings
users          id, name, email, password, role (owner|member), timestamps
clients        id, name, email, company_name, address, timestamps
invoices       id, client_id, number (sequential, e.g. INV-2026-0001),
               status (draft|sent|paid|overdue), currency,
               issued_at, due_at, sent_at,
               subtotal, tax_rate, tax_amount, total   (integer cents),
               pdf_path (nullable), pdf_generated_at (nullable),
               timestamps
invoice_items  id, invoice_id, description, quantity (decimal), unit_price (int cents),
               amount (int cents), sort_order
```

Rules:
- No multi-tenancy. One deployment = one company. "Team" = the users table with a
  role column (owner manages users & company settings; members manage clients/invoices).
  The open-source angle: each company deploys its own instance via the import YAML —
  the infrastructure is the tenancy model.
- All money as integer cents. Totals recalculated on item change (observer or service class).
- Invoice numbers globally sequential, race-safe (DB-level, not max()+1 in PHP).
- Owner-only areas (company settings, user management) enforced by policies — covered by tests.

## 2. Filament v5 panel

- Single panel `app`, standard auth (no tenancy).
- Resources: Clients (CRUD), Invoices (CRUD + items repeater, status badges,
  totals summary, "Issue invoice" action, "Download PDF" action when pdf_path present).
- Company settings page + user management (owner role only).
- Dashboard widgets: revenue this month, outstanding total, overdue count.
- Seeders: 1 company, ~10 clients, 60–80 invoices across statuses with realistic
  fake company names and line items.

## 3. Feature A — Issue invoice → PDF → storage → email

Trigger: "Issue invoice" action on a draft invoice.

Pipeline (queued, chained, on the `worker` service):
1. `GenerateInvoicePdf` — renders a Blade invoice template to PDF (dompdf),
   writes to the S3 disk at `invoices/{year}/{number}.pdf`, sets pdf_path/pdf_generated_at.
2. `SendInvoiceEmail` — mails the client (Mailable `InvoiceIssued`) with the PDF
   attached **from storage** (`attachFromStorageDisk('s3', ...)`), sets status=sent, sent_at.

Failure handling: 3 tries, backoff, failed jobs table; issuing is idempotent
(re-issue regenerates PDF, does not duplicate emails for already-sent invoices).

Acceptance criteria (the agent must verify on stage and return evidence):
- POST/action on a seeded draft invoice results in:
  - object present in the `storage` bucket at the expected path,
  - message visible in Mailpit's API/UI addressed to the client with a PDF attachment,
  - invoice row shows status=sent, pdf_path set,
- and the stage URL + Mailpit URL are returned as proof.

## 4. Feature B — Full-text search

- Laravel Scout across Invoices (number, client name, item descriptions) and Clients.
- Backend: a managed search engine from the Zerops catalog (Meilisearch preferred,
  Elasticsearch acceptable), wired to the app by hostname.
- Filament global search wired to Scout.
- Acceptance: searching a seeded client's name from the panel returns their invoices;
  agent returns the stage URL + the query it verified with.

## 5. Environments & boundary

- `invoicehub-dev` project: all services above + `zcp` workspace. Agent operates here only.
  Single `web` service (php-nginx) for the Laravel app. No dev/stage pair: prod is a separate
  project, so the `web` service's own subdomain is the stage we deploy to and verify. Name the
  service `web`, not `app`. A service called `app` collides with Laravel's `app/` directory in
  ZCP's deploy-path model. The `worker` is a headless php-nginx service running `queue:work`.
  Zerops' PHP runtime is php-nginx; there is no bare `php` service type.
- `invoicehub-prod` project: same topology, HA where it matters (db HA, app
  minContainers: 2), **no zcp service**. Receives releases via the normal flow
  (GitHub → pipeline). The agent has no token for this project — the boundary is
  architectural, not a policy promise.

## 6. Non-functional

- Pest tests: owner-only authorization (settings & user management), invoice numbering
  race, pipeline happy path (Storage::fake + Mail::fake locally; real services on stage).
- Pint clean (`vendor/bin/pint --test` passes) before every deploy.
- Config via env only; secrets via Zerops secret variables; nothing sensitive in the repo.
- Logs to syslog channel (Zerops dashboard-readable) — this is what the agent reads
  through MCP when debugging.
