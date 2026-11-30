<?php

declare(strict_types=1);

namespace App\TeamMembers\Infrastructure\Repositories;

use App\Shared\Infrastructure\Persistence\AbstractPostgresRepository;
use App\TeamMembers\Domain\Entities\TeamMember;
use App\TeamMembers\Domain\Repositories\TeamMemberRepositoryInterface;
use Override;
use PDO;

final class PostgresTeamMemberRepository extends AbstractPostgresRepository implements TeamMemberRepositoryInterface
{
    private const string SELECT_COLUMNS = '
        id,
        dependency_id,
        full_name,
        position,
        bio,
        photo_url,
        is_founder,
        sort_order,
        is_active,
        created_at
    ';

    #[Override]
    public function findActiveByDependencyId(string $dependencyId, ?bool $isFounder = null): array
    {
        $conditions = [
            'dependency_id = :dependency_id',
            'is_active = TRUE',
        ];

        if ($isFounder !== null) {
            $conditions[] = 'is_founder = :is_founder';
        }

        $whereClause = implode(' AND ', $conditions);
        $sql = sprintf(
            'SELECT %s FROM team_members WHERE %s ORDER BY is_founder DESC, sort_order ASC, full_name ASC',
            self::SELECT_COLUMNS,
            $whereClause,
        );

        $statement = $this->connection->getPdo()->prepare($sql);
        $statement->bindValue('dependency_id', $dependencyId, PDO::PARAM_STR);
        if ($isFounder !== null) {
            $statement->bindValue('is_founder', $isFounder, PDO::PARAM_BOOL);
        }
        $statement->execute();

        $rows = $statement->fetchAll();

        return array_map(
            fn (array $row): TeamMember => $this->hydrate($row),
            $rows,
        );
    }

    #[Override]
    public function findByIdAndDependencyId(string $id, string $dependencyId): ?TeamMember
    {
        $sql = sprintf(
            'SELECT %s FROM team_members WHERE id = :id AND dependency_id = :dependency_id LIMIT 1',
            self::SELECT_COLUMNS,
        );

        $statement = $this->connection->getPdo()->prepare($sql);
        $statement->execute([
            'id' => $id,
            'dependency_id' => $dependencyId,
        ]);
        $row = $statement->fetch();

        return is_array($row) ? $this->hydrate($row) : null;
    }

    #[Override]
    public function create(
        string $dependencyId,
        string $fullName,
        string $position,
        ?string $bio,
        ?string $photoUrl,
        bool $isFounder,
        int $sortOrder,
        bool $isActive,
    ): TeamMember {
        $sql = sprintf(
            <<<'SQL'
                INSERT INTO team_members (
                    dependency_id,
                    full_name,
                    position,
                    bio,
                    photo_url,
                    is_founder,
                    sort_order,
                    is_active
                )
                VALUES (
                    :dependency_id,
                    :full_name,
                    :position,
                    :bio,
                    :photo_url,
                    :is_founder,
                    :sort_order,
                    :is_active
                )
                RETURNING %s
            SQL,
            self::SELECT_COLUMNS,
        );

        $statement = $this->connection->getPdo()->prepare($sql);
        $statement->bindValue('dependency_id', $dependencyId, PDO::PARAM_STR);
        $statement->bindValue('full_name', $fullName, PDO::PARAM_STR);
        $statement->bindValue('position', $position, PDO::PARAM_STR);
        $statement->bindValue('bio', $bio, $bio === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue('photo_url', $photoUrl, $photoUrl === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue('is_founder', $isFounder, PDO::PARAM_BOOL);
        $statement->bindValue('sort_order', $sortOrder, PDO::PARAM_INT);
        $statement->bindValue('is_active', $isActive, PDO::PARAM_BOOL);
        $statement->execute();

        /** @var array<string, mixed> $row */
        $row = $statement->fetch();

        return $this->hydrate($row);
    }

    #[Override]
    public function update(
        string $id,
        string $dependencyId,
        ?string $fullName,
        ?string $position,
        bool $updateBio,
        ?string $bio,
        bool $updatePhotoUrl,
        ?string $photoUrl,
        ?bool $isFounder,
        ?int $sortOrder,
        ?bool $isActive,
    ): ?TeamMember {
        $sets = [];
        $bindings = [];

        if ($fullName !== null) {
            $sets[] = 'full_name = :full_name';
            $bindings['full_name'] = [$fullName, PDO::PARAM_STR];
        }

        if ($position !== null) {
            $sets[] = 'position = :position';
            $bindings['position'] = [$position, PDO::PARAM_STR];
        }

        if ($updateBio) {
            $sets[] = 'bio = :bio';
            $bindings['bio'] = [$bio, $bio === null ? PDO::PARAM_NULL : PDO::PARAM_STR];
        }

        if ($updatePhotoUrl) {
            $sets[] = 'photo_url = :photo_url';
            $bindings['photo_url'] = [$photoUrl, $photoUrl === null ? PDO::PARAM_NULL : PDO::PARAM_STR];
        }

        if ($isFounder !== null) {
            $sets[] = 'is_founder = :is_founder';
            $bindings['is_founder'] = [$isFounder, PDO::PARAM_BOOL];
        }

        if ($sortOrder !== null) {
            $sets[] = 'sort_order = :sort_order';
            $bindings['sort_order'] = [$sortOrder, PDO::PARAM_INT];
        }

        if ($isActive !== null) {
            $sets[] = 'is_active = :is_active';
            $bindings['is_active'] = [$isActive, PDO::PARAM_BOOL];
        }

        if ($sets === []) {
            return $this->findByIdAndDependencyId($id, $dependencyId);
        }

        $sql = sprintf(
            'UPDATE team_members SET %s WHERE id = :id AND dependency_id = :dependency_id RETURNING %s',
            implode(', ', $sets),
            self::SELECT_COLUMNS,
        );

        $statement = $this->connection->getPdo()->prepare($sql);
        $statement->bindValue('id', $id, PDO::PARAM_STR);
        $statement->bindValue('dependency_id', $dependencyId, PDO::PARAM_STR);
        foreach ($bindings as $param => [$value, $type]) {
            $statement->bindValue($param, $value, $type);
        }
        $statement->execute();

        $row = $statement->fetch();

        return is_array($row) ? $this->hydrate($row) : null;
    }

    #[Override]
    public function delete(string $id, string $dependencyId): bool
    {
        $statement = $this->connection->getPdo()->prepare(
            'DELETE FROM team_members WHERE id = :id AND dependency_id = :dependency_id',
        );
        $statement->execute([
            'id' => $id,
            'dependency_id' => $dependencyId,
        ]);

        return $statement->rowCount() > 0;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): TeamMember
    {
        return new TeamMember(
            id: (string) $row['id'],
            dependencyId: (string) $row['dependency_id'],
            fullName: (string) $row['full_name'],
            position: (string) $row['position'],
            bio: $this->toNullableString($row['bio'] ?? null),
            photoUrl: $this->toNullableString($row['photo_url'] ?? null),
            isFounder: $this->toBool($row['is_founder']),
            sortOrder: (int) $row['sort_order'],
            isActive: $this->toBool($row['is_active']),
            createdAt: $this->toDateTime($row['created_at']),
        );
    }
}
