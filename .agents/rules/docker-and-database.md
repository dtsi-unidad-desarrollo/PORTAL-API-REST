# Rule: Docker-First Workflow & PostgreSQL Integrity

## 1. Entorno 100% Docker
- Nunca asumas `php`, `composer` o `psql` instalados en el sistema host.
- Ejecuta comandos PHP, Composer y PostgreSQL exclusivamente dentro de los contenedores definidos en `docker-compose.yml`:
  - `docker compose exec -T app php ...`
  - `docker compose exec -T app composer ...`
  - `docker compose exec -T db psql -U unellez_api -d unellez_portal ...`
- Si se modifican variables en `.env` (por ejemplo `E2EE_REQUIRED` o `AUTH_TOKEN_SECRET`), recrea los contenedores afectados: `docker compose up -d --force-recreate app web`.

## 2. Estándares PostgreSQL y PDO
- Esquema oficial en `database/schema.sql` (`pgcrypto` con `gen_random_uuid()`, `JSONB`, `TIMESTAMPTZ`, trigger `set_updated_at()`).
- Todas las consultas SQL deben usar exclusivamente sentencias preparadas (`prepare` + `bindValue`/`execute`). **Está prohibido interpolar entradas de usuario en SQL.**
- Al capturar errores en repositorios:
  - Usa `$exception->errorInfo[0] ?? $exception->getCode()` (porque PostgreSQL `ON DELETE RESTRICT` emite `SQLSTATE 23001`, mientras `FOREIGN KEY` emite `23503` y `UNIQUE` emite `23505`).
- Mantén `database/seed.sql` idempotente (`ON CONFLICT ... DO NOTHING`) para permitir inicializaciones reproducibles.
