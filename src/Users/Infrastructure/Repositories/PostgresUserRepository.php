<?php

declare(strict_types=1);

namespace App\Users\Infrastructure\Repositories;

use App\Shared\Application\DTOs\AuthenticatedUserDTO;
use App\Shared\Application\Interfaces\ActiveUserCheckerInterface;
use App\Shared\Domain\Exceptions\ConflictException;
use App\Shared\Domain\Exceptions\DomainValidationException;
use App\Shared\Infrastructure\Persistence\AbstractPostgresRepository;
use App\Users\Domain\Entities\User;
use App\Users\Domain\Repositories\UserRepositoryInterface;
use Override;
use PDO;
use PDOException;

final class PostgresUserRepository extends AbstractPostgresRepository implements UserRepositoryInterface, ActiveUserCheckerInterface
{
    private const string SELECT_COLUMNS = '
        id,
        dependency_id,
        full_name,
        email,
        password_hash,
        role,
        is_active,
        last_login_at,
        created_at,
        updated_at
    ';

    #[Override]
    public function findAll(): array
    {
        $sql = sprintf(
            'SELECT %s FROM users ORDER BY created_at DESC, full_name ASC',
            self::SELECT_COLUMNS,
        );

        $statement = $this->connection->getPdo()->prepare($sql);
        $statement->execute();
        $rows = $statement->fetchAll();

        return array_map(
            fn (array $row): User => $this->hydrate($row),
            $rows,
        );
    }

    #[Override]
    public function findById(string $id): ?User
    {
        $sql = sprintf(
            'SELECT %s FROM users WHERE id = :id LIMIT 1',
            self::SELECT_COLUMNS,
        );

        $statement = $this->connection->getPdo()->prepare($sql);
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return is_array($row) ? $this->hydrate($row) : null;
    }

    #[Override]
    public function findByEmail(string $email): ?User
    {
        $sql = sprintf(
            'SELECT %s FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1',
            self::SELECT_COLUMNS,
        );

        $statement = $this->connection->getPdo()->prepare($sql);
        $statement->execute(['email' => $email]);
        $row = $statement->fetch();

        return is_array($row) ? $this->hydrate($row) : null;
    }

    #[Override]
    public function findActivePrincipalById(string $userId): ?AuthenticatedUserDTO
    {
        $sql = <<<'SQL'
            SELECT
                id,
                dependency_id,
                full_name,
                email,
                role
            FROM users
            WHERE id = :id
              AND is_active = TRUE
            LIMIT 1
        SQL;

        $statement = $this->connection->getPdo()->prepare($sql);
        $statement->execute(['id' => $userId]);
        $row = $statement->fetch();

        if (!is_array($row)) {
            return null;
        }

        return new AuthenticatedUserDTO(
            user_id: (string) $row['id'],
            dependency_id: $this->toNullableString($row['dependency_id'] ?? null),
            full_name: (string) $row['full_name'],
            email: (string) $row['email'],
            role: (string) $row['role'],
            issued_at: 0,
            expires_at: 0,
            token_id: '',
        );
    }

    #[Override]
    public function create(
        string $fullName,
        string $email,
        string $passwordHash,
        string $role,
        ?string $dependencyId,
        bool $isActive,
    ): User {
        $sql = sprintf(
            <<<'SQL'
                INSERT INTO users (
                    dependency_id,
                    full_name,
                    email,
                    password_hash,
                    role,
                    is_active
                )
                VALUES (
                    :dependency_id,
                    :full_name,
                    :email,
                    :password_hash,
                    :role,
                    :is_active
                )
                RETURNING %s
            SQL,
            self::SELECT_COLUMNS,
        );

        try {
            $statement = $this->connection->getPdo()->prepare($sql);
            $statement->bindValue('dependency_id', $dependencyId, $dependencyId === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $statement->bindValue('full_name', $fullName, PDO::PARAM_STR);
            $statement->bindValue('email', $email, PDO::PARAM_STR);
            $statement->bindValue('password_hash', $passwordHash, PDO::PARAM_STR);
            $statement->bindValue('role', $role, PDO::PARAM_STR);
            $statement->bindValue('is_active', $isActive, PDO::PARAM_BOOL);
            $statement->execute();
        } catch (PDOException $exception) {
            if ($this->isUniqueViolation($exception)) {
                throw new ConflictException(sprintf('A user with email "%s" already exists.', $email));
            }
            if ($this->isForeignKeyViolation($exception)) {
                throw new DomainValidationException('Validation failed.', ['dependency_id' => 'Referenced dependency_id does not exist.']);
            }
            throw $exception;
        }

        /** @var array<string, mixed> $row */
        $row = $statement->fetch();

        return $this->hydrate($row);
    }

    #[Override]
    public function update(
        string $id,
        ?string $fullName,
        ?string $email,
        ?string $passwordHash,
        ?string $role,
        bool $updateDependencyId,
        ?string $dependencyId,
        ?bool $isActive,
    ): ?User {
        $sets = [];
        $bindings = [];

        if ($fullName !== null) {
            $sets[] = 'full_name = :full_name';
            $bindings['full_name'] = [$fullName, PDO::PARAM_STR];
        }

        if ($email !== null) {
            $sets[] = 'email = :email';
            $bindings['email'] = [$email, PDO::PARAM_STR];
        }

        if ($passwordHash !== null) {
            $sets[] = 'password_hash = :password_hash';
            $bindings['password_hash'] = [$passwordHash, PDO::PARAM_STR];
        }

        if ($role !== null) {
            $sets[] = 'role = :role';
            $bindings['role'] = [$role, PDO::PARAM_STR];
        }

        if ($updateDependencyId) {
            $sets[] = 'dependency_id = :dependency_id';
            $bindings['dependency_id'] = [$dependencyId, $dependencyId === null ? PDO::PARAM_NULL : PDO::PARAM_STR];
        }

        if ($isActive !== null) {
            $sets[] = 'is_active = :is_active';
            $bindings['is_active'] = [$isActive, PDO::PARAM_BOOL];
        }

        if ($sets === []) {
            return $this->findById($id);
        }

        $sql = sprintf(
            'UPDATE users SET %s WHERE id = :id RETURNING %s',
            implode(', ', $sets),
            self::SELECT_COLUMNS,
        );

        try {
            $statement = $this->connection->getPdo()->prepare($sql);
            $statement->bindValue('id', $id, PDO::PARAM_STR);
            foreach ($bindings as $param => [$value, $type]) {
                $statement->bindValue($param, $value, $type);
            }
            $statement->execute();
        } catch (PDOException $exception) {
            if ($this->isUniqueViolation($exception)) {
                throw new ConflictException('A user with this email already exists.');
            }
            if ($this->isForeignKeyViolation($exception)) {
                throw new DomainValidationException('Validation failed.', ['dependency_id' => 'Referenced dependency_id does not exist.']);
            }
            throw $exception;
        }

        $row = $statement->fetch();

        return is_array($row) ? $this->hydrate($row) : null;
    }

    #[Override]
    public function delete(string $id): bool
    {
        $statement = $this->connection->getPdo()->prepare('DELETE FROM users WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    #[Override]
    public function updateLastLoginAt(string $id): void
    {
        $statement = $this->connection->getPdo()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    #[Override]
    public function updatePasswordHash(string $id, string $passwordHash): void
    {
        $statement = $this->connection->getPdo()->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id');
        $statement->execute([
            'id' => $id,
            'password_hash' => $passwordHash,
        ]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): User
    {
        return new User(
            id: (string) $row['id'],
            dependencyId: $this->toNullableString($row['dependency_id'] ?? null),
            fullName: (string) $row['full_name'],
            email: (string) $row['email'],
            passwordHash: (string) $row['password_hash'],
            role: (string) $row['role'],
            isActive: $this->toBool($row['is_active']),
            lastLoginAt: $this->toNullableDateTime($row['last_login_at'] ?? null),
            createdAt: $this->toDateTime($row['created_at']),
            updatedAt: $this->toDateTime($row['updated_at']),
        );
    }
}
