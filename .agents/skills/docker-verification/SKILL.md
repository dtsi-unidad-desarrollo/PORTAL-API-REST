---
name: docker-verification
description: >-
  Use this skill when starting, rebuilding, linting, inspecting PostgreSQL, or running HTTP and
  integration checks against the UNELLEZ Portal REST API inside Docker containers.
---

# Docker Stack Verification & Testing

Use this runbook whenever verifying changes without relying on host-installed PHP or PostgreSQL.

## Steps

1. **Check container health:**
   ```bash
   docker compose ps
   ```
   Ensure `unellez_portal_db`, `unellez_portal_app`, and `unellez_portal_web` are `healthy`.
   If `.env` changed, recreate `app` and `web`:
   ```bash
   docker compose up -d --force-recreate app web
   ```

2. **Regenerate PSR-4 autoloader and lint PHP 8.5 syntax:**
   ```bash
   docker compose exec -T app composer dump-autoload --optimize
   docker compose exec -T app sh -c "find src config routes public bin -type f -name '*.php' -exec php -l {} +"
   ```

3. **Inspect database schema and seed integrity:**
   ```bash
   docker compose exec -T db psql -U unellez_api -d unellez_portal -c "\dt"
   ```

4. **Verify HTTP health and public endpoints:**
   ```bash
   docker compose exec -T web curl -sS -i http://127.0.0.1/api/v1/health
   docker compose exec -T web curl -sS -i http://127.0.0.1/api/v1/dependencies
   ```

5. **Check container logs if an error occurs:**
   ```bash
   docker compose logs --tail=50 app web db
   ```

## Validation Criteria

- All three containers report `(healthy)`.
- `php -l` reports zero syntax errors across all files.
- `/api/v1/health` returns HTTP `200` with `"database_status":"connected"` and `"php_version":"8.5.x"`.
- Any temporary test records created during verification are deleted afterward.
