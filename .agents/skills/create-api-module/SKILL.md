---
name: create-api-module
description: >-
  Use this skill when adding a new modular feature or extending an existing module under src/<Module>/
  following the project's Clean Architecture, PHP 8.5, PostgreSQL, RBAC, and strict snake_case standards.
---

# Create or Extend an API Module

Follow this step-by-step workflow to add or extend a decoupled module inside `src/<ModuleName>/`.

## Steps

1. **Review persistent state and rules:**
   - Read `.agents/memory/PROJECT_STATE.md` and `.agents/rules/clean-architecture.md`.
   - Confirm exact table columns in `database/schema.sql` before defining entities or DTOs.

2. **Create the `Domain` layer (`src/<Module>/Domain/`):**
   - Create `Entities/<Entity>.php` as a `final readonly class` with `declare(strict_types=1);` and domain invariant checks (`DomainValidationException`).
   - Create `Repositories/<Entity>RepositoryInterface.php` without importing `PDO`, HTTP, JSON, or superglobals.

3. **Create the `Application` layer (`src/<Module>/Application/`):**
   - Create typed `final readonly class` input/output DTOs in `DTOs/` with properties and `toArray()` keys strictly in English `snake_case`.
   - Serialize empty JSONB associative arrays as `new \stdClass()` in `toArray()` so JSON outputs `{}` instead of `[]`.
   - Create single-responsibility `UseCases/` (`List...`, `Get...`, `Create...`, `Update...`, `Delete...`) enforcing RBAC via `AuthenticatedUserDTO` (`isSuperAdmin()`, `canManageDependency()`).

4. **Create the `Infrastructure` layer (`src/<Module>/Infrastructure/`):**
   - Implement `Repositories/Postgres<Entity>Repository.php` extending `App\Shared\Infrastructure\Persistence\AbstractPostgresRepository`.
   - Use prepared statements (`prepare` + `bindValue`/`execute`) exclusively, `#[Override]` on interface methods, and `isUniqueViolation` / `isForeignKeyViolation` to map conflicts to `ConflictException` (`409`).

5. **Create the `Interfaces` layer (`src/<Module>/Interfaces/`):**
   - Create `Requests/` validators delegating to `App\Shared\Interfaces\Requests\RequestValidator`.
   - Create a thin `Controllers/<Entity>Controller.php` returning responses via `JsonPresenter`.
   - Register routes in `src/<Module>/Interfaces/routes.php` using plural nouns and attaching `AuthMiddleware` / `RoleMiddleware` to protected endpoints.

6. **Wire module and regenerate autoloader:**
   - Instantiate repository, use cases, and controller in `config/bootstrap.php`.
   - Require `src/<Module>/Interfaces/routes.php` inside `routes/api.php`.
   - Run `docker compose exec -T app composer dump-autoload --optimize`.

## Verification

- Run `docker compose exec -T app sh -c "find src config routes public bin -type f -name '*.php' -exec php -l {} +"` and confirm 0 syntax errors.
- Exercise every new endpoint (`200`/`201`, `401`, `403`, `404`, `409`, `422`) against `http://web/api/v1/...` inside Docker.
