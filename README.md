# UNELLEZ Portal & Institutional Dependencies REST API

API REST backend desacoplada para el **Portal General de la UNELLEZ** y sus **Dependencias institucionales** (*INSITEZ*, *DARSE*, *DITED*, *DISISERBI*, *PRENSA*, vicerrectorados y sistemas asociados), construida con **PHP 8.5 puro**, **Docker al 100%**, **PostgreSQL 18**, **Clean Architecture Modular**, **cifrado de extremo a extremo (E2EE) con Libsodium** y contrato JSON estrictamente en **`snake_case`**.

---

## 1. Stack Tecnológico

- **Runtime & Backend:** PHP 8.5 (`php:8.5-fpm-alpine`), autoload PSR-4 (`composer.json`) sin frameworks externos.
- **Servidor Web & Proxy:** Nginx 1.27 (`nginx:1.27-alpine`) con enrutamiento hacia Front Controller único (`public/index.php`) y soporte Apache (`public/.htaccess`).
- **Base de Datos:** PostgreSQL 18 (`postgres:18-alpine`) con extensión `pgcrypto` (`gen_random_uuid()`), columnas `JSONB`, `TIMESTAMPTZ`, triggers `set_updated_at()` y acceso exclusivo mediante `PDO` con sentencias preparadas (`ATTR_EMULATE_PREPARES => false`).
- **Seguridad & Criptografía:**
  - **E2EE a nivel de payload:** extensión nativa `sodium` (`sodium_crypto_box_seal` / `sodium_crypto_box_seal_open` sobre X25519) con limpieza de memoria (`sodium_memzero()`) y protección anti-replay opcional por `timestamp`.
  - **Autenticación:** contraseñas con `PASSWORD_ARGON2ID` y tokens JWT **HS256** (`HMAC-SHA256` con verificación en tiempo constante `hash_equals`).
  - **RBAC:** roles `super_admin`, `dependency_admin` y `editor` con aislamiento por `dependency_id`.
- **Orquestación:** Docker Compose (`db`, `app`, `web`) con `healthcheck` en todos los servicios y volumen persistente `postgres_data`.

---

## 2. Arquitectura Modular y Clean Architecture

El código fuente en `src/` sigue una arquitectura **Modular Monolith + Clean Architecture** (`Domain ← Application ← Infrastructure / Interfaces`):

```text
PORTAL-API-REST/
├── .agents/                    # Rules, Skills y Memoria Persistente (autodescubrimiento)
│   ├── memory/                 # Estado del proyecto y último hito (handoff)
│   ├── rules/                  # Reglas de arquitectura, DB, seguridad y contrato REST
│   └── skills/                 # Runbooks reutilizables del flujo de desarrollo
├── bin/
│   └── generate-keys.php       # Generador CLI de claves Libsodium X25519 y JWT secret
├── config/
│   └── bootstrap.php           # Composition root, carga de .env e inyección de dependencias
├── database/
│   ├── schema.sql              # DDL PostgreSQL (7 tablas, índices, triggers)
│   └── seed.sql                # Datos iniciales idempotentes (unellez, prensa, insitez, etc.)
├── docker/
│   ├── nginx/default.conf      # Configuración Nginx FastCGI + cabeceras de seguridad
│   └── php/                    # Dockerfile multi-etapa PHP 8.5, php.ini y zz-fpm.conf
├── public/
│   ├── .htaccess               # Reescritura Apache compatible
│   └── index.php               # Front Controller único
├── routes/
│   └── api.php                 # Registro central que carga las rutas de cada módulo
├── src/
│   ├── Shared/                 # Núcleo transversal (HTTP, Router, Middlewares, Crypto, PDO)
│   ├── Auth/                   # Login, perfil autenticado y emisión/verificación JWT
│   ├── Users/                  # Gestión administrativa de cuentas y roles
│   ├── Dependencies/           # Portal principal y dependencias institucionales
│   ├── Sections/               # Secciones internas configurables por dependencia
│   ├── TeamMembers/            # Autoridades, fundadores y equipo por dependencia
│   ├── Downloads/              # Documentos y archivos descargables por dependencia
│   ├── Categories/             # Categorías de noticias y alertas
│   └── News/                   # Noticias, comunicados y alertas globales o por dependencia
├── AGENTS.md                   # Reglas raíz para agentes de IA
├── composer.json               # PSR-4 ("App\\": "src/")
├── docker-compose.yml          # Servicios db, app y web
└── .env.example                # Plantilla de variables de entorno
```

Cada módulo de negocio en `src/<Modulo>/` mantiene sus cuatro capas desacopladas:
- `Domain/`: Entidades `readonly`, value/filter objects e interfaces de repositorio (sin dependencias de `PDO`, HTTP, JSON ni superglobales).
- `Application/`: `UseCases` y `DTOs` tipados con propiedades en `snake_case`.
- `Infrastructure/`: Repositorios PostgreSQL heredando de `App\Shared\Infrastructure\Persistence\AbstractPostgresRepository`.
- `Interfaces/`: `Requests` (validación sobre `RequestValidator`), `Controllers` finos y `routes.php`.

---

## 3. Esquema de Base de Datos (PostgreSQL)

Definido en [database/schema.sql](database/schema.sql):

1. `dependencies`: Portal principal (`is_main = TRUE`, único vía índice parcial) y dependencias (`id`, `slug`, `name`, `acronym`, `description`, `is_main`, `is_active`, `theme` `JSONB`, `contact_info` `JSONB`, `created_at`, `updated_at`).
2. `sections`: Secciones internas por dependencia (`id`, `dependency_id`, `slug`, `title`, `subtitle`, `content`, `metadata` `JSONB`, `sort_order`, `is_visible`, `created_at`, `updated_at`), clave única `(dependency_id, slug)`.
3. `team_members`: Autoridades, fundadores y equipo (`id`, `dependency_id`, `full_name`, `position`, `bio`, `photo_url`, `is_founder`, `sort_order`, `is_active`, `created_at`).
4. `categories`: Categorías de noticias (`id`, `name`, `slug`).
5. `news`: Noticias y alertas globales (`dependency_id NULL`) o de dependencia (`id`, `dependency_id`, `category_id`, `title`, `slug`, `summary`, `content`, `image_url`, `is_alert`, `is_featured`, `is_published`, `published_at`, `created_at`, `updated_at`).
6. `downloads`: Descargas por dependencia (`id`, `dependency_id`, `title`, `description`, `file_url`, `file_format`, `file_size_bytes`, `sort_order`, `is_active`, `created_at`).
7. `users`: Cuentas de administración (`id`, `dependency_id`, `full_name`, `email`, `password_hash`, `role`, `is_active`, `last_login_at`, `created_at`, `updated_at`).

---

## 4. Arranque Rápido (100% Docker)

### Requisitos previos
- Docker Engine y Docker Compose v2+ (no requiere PHP ni PostgreSQL en el host).

### Puesta en marcha

1. Crear archivo de entorno:
   ```bash
   cp .env.example .env
   ```
2. Construir y levantar PostgreSQL y PHP 8.5:
   ```bash
   docker compose up -d --build
   ```
3. Generar el autoloader PSR-4 y claves criptográficas dentro del contenedor `app`:
   ```bash
   docker compose exec app composer dump-autoload --optimize
   docker compose exec app php bin/generate-keys.php
   ```
4. Copiar `E2EE_PUBLIC_KEY`, `E2EE_SECRET_KEY` y `AUTH_TOKEN_SECRET` generados en `.env` y recrear `app`:
   ```bash
   docker compose up -d --force-recreate app web
   ```
5. Verificar salud del stack:
   ```bash
   docker compose ps
   curl -s http://localhost:8080/api/v1/health
   ```

> **Nota sobre datos semilla:** Al inicializar por primera vez el volumen `postgres_data`, PostgreSQL ejecuta `database/schema.sql` y `database/seed.sql`. El usuario semilla de desarrollo es `admin@unellez.edu.ve` (rol `super_admin`, clave de desarrollo documentada en `database/seed.sql`: `UnellezDev#2026!`). Cámbiala o desactívala antes de cualquier despliegue productivo.

---

## 5. Contrato JSON y Seguridad

### Formato estándar de respuesta (`snake_case`)
```json
{
  "status": "success",
  "message": "Operation completed successfully.",
  "data": {},
  "meta": {},
  "errors": null
}
```
Códigos HTTP semánticos: `200`, `201`, `204`, `400`, `401`, `403`, `404`, `405`, `409`, `422`, `500`, `503`.

### Flujo E2EE con Libsodium (`X25519` + `crypto_box_seal`)
- **Descubrimiento:** `GET /api/v1/e2ee/public_key` entrega `server_public_key` en base64.
- **Petición cifrada (cliente → servidor):** Enviar JSON `{"encrypted_payload": "<base64>"}` sellado con `server_public_key`. Opcionalmente, incluir `"timestamp": <unix_epoch>` dentro del JSON antes de cifrar para activar protección anti-replay (±300 s).
- **Respuesta cifrada (servidor → cliente):** Enviar cabecera `X-Client-Public-Key: <base64_x25519_client_pub>`. El middleware sella el JSON de salida con la clave pública del cliente.
- **Modo por entorno:** En local `E2EE_REQUIRED=false` (`X-E2EE-Mode: optional`) facilita pruebas directas con `curl`. En staging/producción debe fijarse **`E2EE_REQUIRED=true`** sobre **HTTPS/TLS**.

### Reglas RBAC
- `super_admin`: acceso total (usuarios, dependencias, categorías, noticias globales y por dependencia).
- `dependency_admin`: puede actualizar datos no estructurales de su propia dependencia y administrar sus `sections`, `team_members`, `downloads` y `news`.
- `editor`: puede administrar `sections`, `team_members`, `downloads` y `news` dentro de su `dependency_id` asignado (o noticias globales si `dependency_id` es `null`).

---

## 6. Referencia de Endpoints (`/api/v1`)

### Sistema y Criptografía
| Método | Ruta | Acceso | Descripción |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v1/health` | Público | Salud de PHP 8.5, PostgreSQL y estado E2EE |
| `GET` | `/api/v1/e2ee/public_key` | Público | Clave pública X25519 del servidor |

### Autenticación y Usuarios
| Método | Ruta | Acceso | Descripción |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/v1/auth/login` | Público | Autenticación Argon2id y emisión de JWT HS256 |
| `GET` | `/api/v1/auth/me` | Autenticado | Perfil del usuario autenticado |
| `GET` | `/api/v1/users` | `super_admin` | Listar cuentas administrativas |
| `GET` | `/api/v1/users/{id}` | `super_admin` | Consultar cuenta por UUID |
| `POST` | `/api/v1/users` | `super_admin` | Crear cuenta administrativa |
| `PATCH` | `/api/v1/users/{id}` | `super_admin` | Actualizar cuenta, rol o contraseña |
| `DELETE` | `/api/v1/users/{id}` | `super_admin` | Eliminar cuenta (bloquea auto-eliminación) |

### Dependencias, Secciones, Equipo y Descargas
| Método | Ruta | Acceso | Descripción |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v1/dependencies` | Público | Listar dependencias activas (`?is_main=true\|false`) |
| `GET` | `/api/v1/dependencies/{slug}` | Público | Obtener dependencia por slug |
| `POST` | `/api/v1/dependencies` | `super_admin` | Crear dependencia |
| `PUT/PATCH` | `/api/v1/dependencies/{slug}` | `super_admin` / `dependency_admin` propio | Actualizar dependencia |
| `DELETE` | `/api/v1/dependencies/{slug}` | `super_admin` | Eliminar dependencia (protege `is_main`) |
| `GET` | `/api/v1/dependencies/{slug}/sections` | Público | Listar secciones visibles |
| `POST` | `/api/v1/dependencies/{slug}/sections` | Alcance dependencia | Crear sección |
| `PUT/PATCH` | `/api/v1/dependencies/{slug}/sections/{section_slug}` | Alcance dependencia | Actualizar sección |
| `DELETE` | `/api/v1/dependencies/{slug}/sections/{section_slug}` | Alcance dependencia | Eliminar sección |
| `GET` | `/api/v1/dependencies/{slug}/team_members` | Público | Listar miembros activos (`?is_founder=true\|false`) |
| `POST` | `/api/v1/dependencies/{slug}/team_members` | Alcance dependencia | Crear miembro de equipo |
| `PATCH` | `/api/v1/dependencies/{slug}/team_members/{id}` | Alcance dependencia | Actualizar miembro de equipo |
| `DELETE` | `/api/v1/dependencies/{slug}/team_members/{id}` | Alcance dependencia | Eliminar miembro de equipo |
| `GET` | `/api/v1/dependencies/{slug}/downloads` | Público | Listar descargas activas (`?file_format=pdf`) |
| `POST` | `/api/v1/dependencies/{slug}/downloads` | Alcance dependencia | Registrar descarga |
| `PATCH` | `/api/v1/dependencies/{slug}/downloads/{id}` | Alcance dependencia | Actualizar descarga |
| `DELETE` | `/api/v1/dependencies/{slug}/downloads/{id}` | Alcance dependencia | Eliminar descarga |

### Categorías y Noticias
| Método | Ruta | Acceso | Descripción |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v1/categories` | Público | Listar categorías |
| `POST` | `/api/v1/categories` | `super_admin` | Crear categoría |
| `PATCH` | `/api/v1/categories/{slug}` | `super_admin` | Actualizar categoría |
| `DELETE` | `/api/v1/categories/{slug}` | `super_admin` | Eliminar categoría (`409` si tiene noticias) |
| `GET` | `/api/v1/news` | Público | Listar noticias publicadas (`?dependency_slug=`, `?category_slug=`, `?is_alert=`, `?is_featured=`, `?global_only=`, `?search=`, `?page=`, `?per_page=`) |
| `GET` | `/api/v1/news/{slug}` | Público | Detalle de noticia publicada |
| `POST` | `/api/v1/news` | Autenticado (por alcance) | Publicar o guardar borrador |
| `PATCH` | `/api/v1/news/{slug}` | Alcance dependencia / global | Actualizar noticia |
| `DELETE` | `/api/v1/news/{slug}` | Alcance dependencia / global | Eliminar noticia |

---

## 7. Comandos Útiles de Desarrollo y Validación

```bash
# Sintaxis PHP 8.5 en todo el código fuente
docker compose exec app sh -c "find src config routes public bin -type f -name '*.php' -exec php -l {} +"

# Regenerar autoloader tras agregar clases
docker compose exec app composer dump-autoload --optimize

# Inspeccionar base de datos PostgreSQL
docker compose exec db psql -U unellez_api -d unellez_portal -c "\dt"

# Ver logs de PHP-FPM o Nginx
docker compose logs -f app web
```

Para continuar el desarrollo desde el último hito, consulta la memoria persistente en [.agents/memory/PROJECT_STATE.md](.agents/memory/PROJECT_STATE.md).
