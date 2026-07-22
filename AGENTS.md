
<!-- ZEROPS:REFLOG -->
### 2026-07-14 — Bootstrap: Bootstrap Laravel 13 / PHP 8.5 "Billcraft" with Filament v5 (single-workspace, owner/member roles, no multi-tenancy). Runtime services: app (php-nginx, dev+stage standard pair) and a separate worker for the queue. Managed deps: PostgreSQL, Valkey (cache/sessions/queues), S3-compatible object-storage, Mailpit for stage email. No search engine yet (added live in a later phase). Implement data model + seeders per docs/ARCHITECTURE.md, install laravel/boost --dev + boost:install for Claude Code, Pint must pass, deploy to stage and verify the Filament panel loads with seeded data.

- **Runtime:** appdev (php-nginx@8.5, standard)
- **Stage:** appstage
- **Dependencies:** db (postgresql:single@18), cache (valkey:single@7.2), storage (object-storage)
- **Runtime:** worker (php-nginx@8.5, simple)
- **Dependencies:** db (postgresql:single@18), cache (valkey:single@7.2), storage (object-storage)
- **Session:** 478e950c4f77bd28

> This is a historical record. Verify current state via `zerops_discover`.
<!-- /ZEROPS:REFLOG -->

<!-- ZEROPS:REFLOG -->
### 2026-07-14 — Bootstrap: Adopt the newly-imported single app service (and mailpit) so ZCP tracks them for deploy.

- **Runtime:** app (ubuntu/php-nginx@8.5, dev)
- **Dependencies:** storage (object-storage), cache (valkey:single@7.2), db (postgresql:single@18)
- **Session:** 90f9ef55c34f488c

> This is a historical record. Verify current state via `zerops_discover`.
<!-- /ZEROPS:REFLOG -->

<!-- ZEROPS:REFLOG -->
### 2026-07-14 — Bootstrap: Adopt the new web service (collision-free single app service, php-nginx) so ZCP tracks it for deploy.

- **Runtime:** web (ubuntu/php-nginx@8.5, dev)
- **Dependencies:** storage (object-storage), cache (valkey:single@7.2), db (postgresql:single@18)
- **Session:** 6f6b2fba45a06d39

> This is a historical record. Verify current state via `zerops_discover`.
<!-- /ZEROPS:REFLOG -->
