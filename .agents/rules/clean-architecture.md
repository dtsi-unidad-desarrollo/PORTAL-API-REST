# Rule: Modular Clean Architecture & PHP 8.5 Standards

## 1. Regla de Dependencia y Estructura Modular
- Todo módulo funcional reside de forma independiente en `src/<Modulo>/` (ej. `Dependencies`, `Sections`, `TeamMembers`, `Downloads`, `Categories`, `News`, `Users`, `Auth`).
- El código transversal (HTTP, Router, Middlewares, `JsonPresenter`, `RequestValidator`, `PostgresConnection`, `AbstractPostgresRepository`, `SodiumCryptoService`, `HmacJwtTokenService`, `Argon2IdPasswordHasher`, excepciones base) vive en `src/Shared/`.
- Dentro de cada módulo se respeta estrictamente:
  - `Domain/` ← `Application/` ← `Infrastructure/` y `Interfaces/`
- **Aislamiento estricto de `Domain`:** Ninguna clase en `*/Domain/*` puede importar o usar `PDO`, `PDOException`, `$_GET`, `$_POST`, `$_SERVER`, `SodiumException`, funciones HTTP (`header`, `http_response_code`) ni `json_encode`/`json_decode`.

## 2. Estándar PHP 8.5 Puro
- Todos los archivos `.php` deben iniciar con `declare(strict_types=1);`.
- Usa tipado estricto en parámetros, propiedades y retornos, aprovechando `final readonly class` para entidades y DTOs y `#[Override]` en implementaciones de interfaces o clases base.
- **Sin frameworks externos:** No agregar Laravel, Symfony, Slim ni paquetes JWT/ORM pesados a `composer.json`.
- **Reutilización DRY:** Reutiliza `AbstractPostgresRepository` para hidratación y SQLSTATE (`23505`, `23503`, `23001`) y `RequestValidator` para validación de parámetros y cuerpos JSON.

## 3. Composición y Rutas
- Cada módulo registra sus propios endpoints en `src/<Modulo>/Interfaces/routes.php`.
- `routes/api.php` invoca el registro de cada módulo y `config/bootstrap.php` actúa como único composition root.
- Tras crear o renombrar clases PSR-4 en `src/`, regenera el autoloader en Docker: `docker compose exec -T app composer dump-autoload --optimize`.
