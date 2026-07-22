# Billcraft

Self-hostable invoicing app — one company per deployment. Laravel 13, PHP 8.5,
Filament v5, running on Zerops.

## What it does

- One company workspace: users (owner/member roles) manage clients and invoices from a
  Filament v5 panel. Each company deploys its own instance via the import YAML — the
  infrastructure is the tenancy model.
- Issuing an invoice dispatches a queued job chain on a separate worker: render the PDF
  (dompdf) → store it in S3-compatible object storage → email it to the client with the
  PDF attached from storage.
- Race-safe, globally sequential invoice numbers backed by a real PostgreSQL sequence;
  all money stored as integer cents.
- Full-text search across invoices & clients (Laravel Scout + Meilisearch), exposed
  through Filament's global search.
- Pest test suite, Pint-enforced code style.

## Architecture

| Service    | Type                        | Purpose                              |
|------------|-----------------------------|--------------------------------------|
| `web`      | php-nginx (PHP 8.5)         | Laravel 13 + Filament v5             |
| `worker`   | php-nginx (PHP 8.5), headless | `queue:work` — PDF + mail jobs    |
| `db`       | PostgreSQL 18               | Primary datastore                    |
| `cache`    | Valkey 7.2                  | Cache, sessions, queues              |
| `storage`  | Object storage (S3)         | Generated invoice PDFs               |
| `mailpit`  | Mailpit                     | SMTP catcher for stage email         |
| `search`   | Meilisearch                 | Scout backend (add when you want search) |
| `zcp`      | zcp@1                       | Agent workspace (dev project only)   |

The app service is named `web`, not `app` — a service called `app` collides with
Laravel's `app/` directory in ZCP's deploy-path model (see docs/ARCHITECTURE.md §5).

Production boundary: production is a separate Zerops project — same topology, HA, and
no `zcp` service. Releases reach it through Git and a pipeline; the development agent
has no token for that project.

## Deploy your own

1. Create a new Zerops project and import `deploy/zerops-project-import.yml` — it stands
   up `db`, `cache`, `storage`, `mailpit`, `web` and `worker` (plus an optional `zcp`
   workspace).
2. Fork this repo and connect it to the `web` and `worker` services (or push with
   `zcli`). The root `zerops.yaml` builds and runs both services, runs the migrations
   and the idempotent seeder, and rebuilds the search index on every deploy.
3. Add a Meilisearch service (`search`) when you want full-text search — Scout is
   already configured through environment variables.
4. Stage email is caught by Mailpit (SMTP `:1025`, UI `:8025`). In production, point the
   same `MAIL_*` env at a real provider — no code changes needed.

## Repo map

- `docs/ARCHITECTURE.md` — data model, feature specs, acceptance criteria
- `zerops.yaml` — canonical build & run config for `web` + `worker`
- `deploy/zerops-project-import.yml` — project topology as code (import file)

## Toolchain

- Laravel 13 · PHP 8.5 · Filament v5 · Pest
- **Laravel Boost** (`--dev`) — agent guidelines, skills, and MCP server
- **Laravel Pint** — code style, enforced before every deploy
