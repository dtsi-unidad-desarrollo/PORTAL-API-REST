# Persistent Project Memory — UNELLEZ Portal REST API

**Última actualización:** 2026-11-30 16:18 (VET / `America/Caracas`)
**Estado actual:** **Hito 3 completado y verificado al 100% en Docker** + Documentación, Rules, Skills y Memoria Persistente listos.
**Próximo hito para continuar mañana:** **Hito 4 — Suite de pruebas automatizadas, revocación de tokens (`logout`), hardening productivo y OpenAPI**.

---

## 1. Resumen de Hitos Completados

### Hito 1 — Infraestructura Docker, BD y Núcleo PHP 8.5 (Completado)
- Entorno **100% Docker** en `docker-compose.yml` con 3 servicios activos y saludables (`healthy`):
  - `db`: `postgres:18-alpine` (volumen `postgres_data:/var/lib/postgresql`, inicialización con `database/schema.sql` y `database/seed.sql`).
  - `app`: `php:8.5-fpm-alpine` (PHP `8.5.13`, extensiones `pdo_pgsql`, `pgsql`, `sodium`, `Zend OPcache`, `PASSWORD_ARGON2ID` nativo y `composer`).
  - `web`: `nginx:1.27-alpine` expuesto en `HTTP_PORT` (por defecto `8080`).
- Esquema PostgreSQL completo con 7 tablas (`dependencies`, `sections`, `team_members`, `categories`, `news`, `downloads`, `users`), `pgcrypto`, `JSONB`, `TIMESTAMPTZ` y triggers `set_updated_at()`.
- Semilla inicial idempotente para `unellez` (`is_main = TRUE`), `prensa`, `insitez`, `darse`, `dited`, `disiserbi`.

### Hito 2 — Arquitectura Modular por Dominio y Lectura Pública (Completado)
- Reestructuración completa de `src/` en módulos independientes con `Domain`, `Application`, `Infrastructure`, `Interfaces` (`routes.php`):
  - `src/Shared/` (núcleo transversal)
  - `src/Dependencies/` (`GET /api/v1/dependencies`, `GET /api/v1/dependencies/{slug}`)
  - `src/Sections/` (`GET /api/v1/dependencies/{slug}/sections`)
  - `src/TeamMembers/` (`GET /api/v1/dependencies/{slug}/team_members`)
  - `src/Downloads/` (`GET /api/v1/dependencies/{slug}/downloads`)
  - `src/Categories/` (`GET /api/v1/categories`)
  - `src/News/` (`GET /api/v1/news` con paginación y filtros multi-criterio, `GET /api/v1/news/{slug}`)

### Hito 3 — Auth, RBAC, CRUD Completo y Endurecimiento E2EE (Completado y Verificado)
- `src/Auth/` (`POST /api/v1/auth/login`, `GET /api/v1/auth/me`) con `Argon2IdPasswordHasher` (`PASSWORD_ARGON2ID`) y `HmacJwtTokenService` (JWT HS256).
- `src/Users/` (`/api/v1/users` CRUD completo exclusivo para `super_admin`, sin exponer `password_hash`).
- `AuthMiddleware` + `RoleMiddleware` en `Router` por ruta, verificando firma/TTL del JWT y estado activo del usuario en PostgreSQL (`findActivePrincipalById`).
- CRUD protegido (`POST`, `PUT`/`PATCH`, `DELETE`) en `Dependencies`, `Sections`, `TeamMembers`, `Downloads`, `Categories` y `News` con aislamiento por `dependency_id` según rol (`super_admin`, `dependency_admin`, `editor`).
- `E2eePayloadMiddleware` con cifrado/descifrado `sodium_crypto_box_seal` y validación anti-replay opcional por `timestamp` (±300 s).
- `AbstractPostgresRepository` maneja `SQLSTATE 23505` (unique -> `409`) y `23503`/`23001` (FK/`RESTRICT` -> `409`).
- **Verificación ejecutada al cierre del Hito 3:** `148` clases en autoloader PSR-4, `0` errores `php -l`, **43 pruebas end-to-end aprobadas** (auth, E2EE round-trip, anti-replay, RBAC 403, CRUD 201/200, validaciones 422, conflictos 409 y revocación inmediata al borrar usuario).

---

## 2. Estado de Entorno y Notas Operativas

- Archivo `.env` local (ignorado por Git) ya cuenta con claves X25519 (`E2EE_PUBLIC_KEY`, `E2EE_SECRET_KEY`) y `AUTH_TOKEN_SECRET` de 64 caracteres hex.
- En local: `E2EE_ENABLED=true` y `E2EE_REQUIRED=false` (modo `optional` para permitir pruebas con `curl`; al enviar `X-Client-Public-Key` o `encrypted_payload` opera en E2EE completo).
- Usuario semilla de desarrollo en `database/seed.sql`:
  - Email: `admin@unellez.edu.ve`
  - Rol: `super_admin`
  - Clave de desarrollo: `UnellezDev#2026!` (reemplazar antes de producción).
- Base de datos actual limpia con solo los datos semilla iniciales (todos los registros de prueba del Hito 3 fueron eliminados al finalizar la validación).

---

## 3. Plan para Retomar Mañana — Hito 4 (Pendiente)

Al iniciar la próxima sesión, sugerir o ejecutar por hitos pequeños:
1. **Suite de pruebas automatizadas en `tests/` (dentro de Docker):**
   - Script/runner PHP 8.5 (o PHPUnit en dev-dependencies dentro de Docker si el usuario lo aprueba) cubriendo pruebas unitarias (`SodiumCryptoService`, `HmacJwtTokenService`, `RequestValidator`, UseCases con mocks) e integración HTTP/PostgreSQL automatizada (`composer test` dentro de `app`).
2. **Cierre de sesión y revocación de JWT (`POST /api/v1/auth/logout`):**
   - Tabla `revoked_tokens` (o campo/migración incremental) indexada por `jti` + limpieza de expirados y verificación en `AuthMiddleware` para invalidar tokens antes de expirar el TTL.
3. **Endurecimiento de producción y Nginx:**
   - Rate limiting en `docker/nginx/default.conf` (`limit_req_zone` en `/api/v1/auth/login` y `/api/v1/e2ee/public_key`), encabezados HTTPS/HSTS listos para reverse proxy TLS y guía de activación `E2EE_REQUIRED=true`.
4. **Especificación OpenAPI (`docs/openapi.yaml`):**
   - Contrato OpenAPI 3.1 completo documentando esquemas `snake_case`, sobres E2EE (`encrypted_payload`, `X-Client-Public-Key`) y códigos de error para el equipo frontend.

---

## 4. Comandos de Arranque Rápido al Retomar

```bash
docker compose up -d
docker compose ps
docker compose exec -T app composer dump-autoload --optimize
curl -s http://localhost:8080/api/v1/health
```
