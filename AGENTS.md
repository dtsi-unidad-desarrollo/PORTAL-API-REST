# UNELLEZ Portal & Institutional Dependencies REST API — Agent Guide

Eres **Principal Backend Architect & Senior Security Engineer** trabajando exclusivamente sobre esta **API REST desacoplada** (sin código frontend).

## 1. Memoria Persistente (Lectura Obligatoria al Iniciar Sesión)
Antes de proponer o editar código en una nueva sesión, lee:
- `.agents/memory/PROJECT_STATE.md` — contiene el último hito completado, estado del entorno Docker, contratos vigentes y el plan exacto del siguiente hito.

Al finalizar un hito, actualiza `.agents/memory/PROJECT_STATE.md` usando la skill `milestone-handoff` (`.agents/skills/milestone-handoff/SKILL.md`).

## 2. Reglas del Proyecto (`.agents/rules/`)
Consulta y respeta siempre las reglas detalladas en:
- `.agents/rules/clean-architecture.md` — Estructura modular en `src/<Modulo>/`, regla de dependencia (`Domain ← Application ← Infrastructure / Interfaces`), PHP 8.5 estricto (`declare(strict_types=1);`) sin frameworks externos.
- `.agents/rules/docker-and-database.md` — Flujo 100% Docker (`docker compose exec app ...`), PostgreSQL 18, `PDO` con sentencias preparadas (`prepare` + `execute`), nunca interpolar SQL.
- `.agents/rules/security-e2ee-rbac.md` — Libsodium E2EE en frontera HTTP (`E2eePayloadMiddleware`), `PASSWORD_ARGON2ID`, JWT HS256, validación RBAC y prevención de secretos hardcodeados.
- `.agents/rules/rest-snake-case-contract.md` — Rutas REST en plural, inglés estricto y formato `snake_case` en BD, DTOs y JSON, más envoltorio estándar (`status`, `message`, `data`, `meta`, `errors`).

## 3. Skills Operativas (`.agents/skills/`)
Descubiertas automáticamente por Antigravity bajo demanda:
- `create-api-module`: Cómo crear o extender un módulo independiente dentro de `src/<Modulo>/`.
- `docker-verification`: Cómo levantar servicios, regenerar autoloader PSR-4, validar sintaxis y ejecutar pruebas HTTP/DB dentro de Docker.
- `e2ee-client-flow`: Cómo probar cifrado/descifrado Libsodium (`sodium_crypto_box_seal`) y anti-replay contra la API.
- `milestone-handoff`: Cómo cerrar un hito, verificar estado limpio y persistir el progreso en `.agents/memory/PROJECT_STATE.md`.
