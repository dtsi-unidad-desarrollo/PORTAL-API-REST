# Rule: REST Conventions & Strict `snake_case` Contract

## 1. Idioma y Nomenclatura `snake_case`
- Todos los nombres de tablas, columnas, rutas REST, query parameters, propiedades de DTOs y claves JSON de entrada/salida deben estar en **inglés y formato `snake_case`**.
- Las propiedades JSONB (`theme`, `contact_info`, `metadata`) deben validar recursivamente que sus claves sigan `snake_case` (`RequestValidator::optionalJsonObject`).
- Objetos JSONB vacíos (`[]` en PHP) deben serializarse como `{}` (`stdClass`) y nunca como `[]`.

## 2. Rutas REST en Plural
- Usa sustantivos en plural bajo `/api/v1/`:
  - `/api/v1/dependencies`
  - `/api/v1/dependencies/{slug}`
  - `/api/v1/dependencies/{slug}/sections`
  - `/api/v1/dependencies/{slug}/team_members`
  - `/api/v1/dependencies/{slug}/downloads`
  - `/api/v1/categories`
  - `/api/v1/news`
  - `/api/v1/auth/login`, `/api/v1/auth/me`
  - `/api/v1/users`

## 3. Envoltorio JSON y Códigos HTTP Semánticos
- Toda respuesta HTTP (éxito o error) debe pasar por `JsonPresenter` manteniendo las 5 claves raíz en `snake_case`:
  - `status` (`"success"` | `"error"`), `message`, `data`, `meta`, `errors`.
- Códigos obligatorios:
  - `200` OK, `201` Created, `204` No Content (preflight `OPTIONS`),
  - `400` Bad Request (JSON malformado o payload E2EE inválido/expirado),
  - `401` Unauthorized, `403` Forbidden, `404` Not Found, `405` Method Not Allowed,
  - `409` Conflict (duplicados o restricción FK), `422` Unprocessable Entity (validación),
  - `500` Internal Server Error (sin filtrar stack trace cuando `APP_DEBUG=false`), `503` Service Unavailable.
