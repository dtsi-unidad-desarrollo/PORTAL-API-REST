# Rule: Security First, Libsodium E2EE & RBAC

## 1. Gestión de Secretos y Credenciales
- Nunca hardcodees contraseñas, claves X25519 ni secretos HMAC en el código fuente.
- Todo secreto se carga desde variables de entorno (`.env`, ignorado por Git) y se documenta únicamente por nombre en `.env.example`.
- Contraseñas de usuarios: usar `PasswordHasherInterface` (`PASSWORD_ARGON2ID`). Nunca devolver `password_hash` en DTOs ni respuestas JSON.

## 2. Disciplina de Frontera E2EE (Libsodium)
- El cifrado y descifrado (`sodium_crypto_box_seal` / `sodium_crypto_box_seal_open`) permanece encapsulado en `SodiumCryptoService` + `E2eePayloadMiddleware`.
- Limpia variables sensibles en memoria con `sodium_memzero()` en bloques `finally`.
- Si el payload descifrado incluye `timestamp`, `E2eePayloadMiddleware` valida ventana anti-replay de ±300 segundos.
- Las rutas `/api/v1/health` y `/api/v1/e2ee/public_key` permanecen exentas de cifrado de salida para permitir healthchecks y descubrimiento de clave pública sobre HTTPS/TLS.
- En producción/staging configurar `E2EE_REQUIRED=true` sobre HTTPS/TLS.

## 3. Control de Acceso Basado en Roles (RBAC)
- Protege todo endpoint de escritura y rutas administrativas con `AuthMiddleware` (y `RoleMiddleware` cuando aplique).
- `AuthMiddleware` verifica tanto la firma/expiración del JWT HS256 como que la cuenta siga activa en PostgreSQL (`findActivePrincipalById`).
- Alcance por rol:
  - `super_admin`: gestión global (incluye `users`, `dependencies`, `categories` y noticias globales).
  - `dependency_admin`: solo su propia `dependency_id` (no puede crear/eliminar dependencias, cambiar `slug`/`is_main`/`is_active`, ni administrar `users` o `categories`).
  - `editor`: gestión de contenido dentro de su `dependency_id` asignado (o noticias globales si `dependency_id === null`).
- Valida siempre URLs (`http(s)://` o ruta relativa `/...`) mediante `RequestValidator::requireUrlOrPath` / `optionalUrlOrPath` para bloquear esquemas peligrosos como `javascript:`.
