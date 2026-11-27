<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use InvalidArgumentException;
use OutOfBoundsException;
use PDO;
use Throwable;

final class User
{
    public const STATUTS = [
        'actif' => 'Actif',
        'suspendu' => 'Suspendu',
        'inactif' => 'Inactif',
    ];

    public static function all(array $filters = []): array
    {
        $sql = 'SELECT u.id, u.prenom, u.nom, u.email, u.statut, u.agent_id,
                       u.last_login_at, u.created_at, a.matricule,
                       a.prenom AS agent_prenom, a.nom AS agent_nom,
                       ur.role_id, ur.role_labels, ur.role_codes
                FROM users u
                LEFT JOIN agents a ON a.id = u.agent_id
                LEFT JOIN (
                    SELECT ur.user_id, MIN(ur.role_id) AS role_id,
                           GROUP_CONCAT(r.libelle ORDER BY r.id SEPARATOR ", ") AS role_labels,
                           GROUP_CONCAT(r.code ORDER BY r.id SEPARATOR ",") AS role_codes
                    FROM user_roles ur
                    INNER JOIN roles r ON r.id = ur.role_id
                    GROUP BY ur.user_id
                ) ur ON ur.user_id = u.id
                WHERE 1=1';
        $params = [];
        if (!empty($filters['statut']) && isset(self::STATUTS[$filters['statut']])) {
            $sql .= ' AND u.statut = :statut';
            $params[':statut'] = $filters['statut'];
        }
        if (!empty($filters['q'])) {
            $sql .= ' AND (u.nom LIKE :q_nom OR u.prenom LIKE :q_prenom OR u.email LIKE :q_email)';
            $search = '%' . $filters['q'] . '%';
            $params[':q_nom'] = $search;
            $params[':q_prenom'] = $search;
            $params[':q_email'] = $search;
        }
        $sql .= ' ORDER BY u.nom, u.prenom, u.id';
        $stmt = Database::getInstance()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT u.id, u.email, u.nom, u.prenom, u.avatar, u.statut, u.agent_id,
                    u.last_login_at, u.created_at, u.updated_at,
                    a.matricule, a.prenom AS agent_prenom, a.nom AS agent_nom,
                    ur.role_id, ur.role_labels, ur.role_codes,
                    ur.has_administrator_role
             FROM users u
             LEFT JOIN agents a ON a.id = u.agent_id
             LEFT JOIN (
                 SELECT ur.user_id, MIN(ur.role_id) AS role_id,
                        GROUP_CONCAT(r.libelle ORDER BY r.id SEPARATOR ", ") AS role_labels,
                        GROUP_CONCAT(r.code ORDER BY r.id SEPARATOR ",") AS role_codes,
                        MAX(r.code = "administrateur") AS has_administrator_role
                 FROM user_roles ur
                 INNER JOIN roles r ON r.id = ur.role_id
                 GROUP BY ur.user_id
             ) ur ON ur.user_id = u.id
             WHERE u.id = :id'
        );
        $stmt->execute([':id' => $id]);

        return $stmt->fetch() ?: null;
    }

    public static function roles(): array
    {
        return Database::getInstance()->query(
            'SELECT id, code, libelle FROM roles ORDER BY libelle'
        )->fetchAll();
    }

    public static function agents(): array
    {
        return Database::getInstance()->query(
            'SELECT id, matricule, nom, prenom, statut
             FROM agents
             WHERE archived_at IS NULL
             ORDER BY nom, prenom'
        )->fetchAll();
    }

    public static function allActive(): array
    {
        return Database::getInstance()
            ->query('SELECT id, prenom, nom, email FROM users WHERE statut = "actif" ORDER BY nom, prenom')
            ->fetchAll();
    }

    public static function create(array $data): int
    {
        self::assertPassword($data['password']);
        $pdo = Database::getInstance();
        $pdo->beginTransaction();
        try {
            self::assertUniqueEmail($pdo, $data['email']);
            self::assertValidReferences($pdo, $data);
            $stmt = $pdo->prepare(
                'INSERT INTO users (email, password_hash, nom, prenom, statut, agent_id)
                 VALUES (:email, :password_hash, :nom, :prenom, :statut, :agent_id)'
            );
            $stmt->execute([
                ':email' => $data['email'],
                ':password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
                ':nom' => $data['nom'],
                ':prenom' => $data['prenom'],
                ':statut' => $data['statut'],
                ':agent_id' => $data['agent_id'],
            ]);
            $id = (int) $pdo->lastInsertId();
            $pdo->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)')
                ->execute([':user_id' => $id, ':role_id' => $data['role_id']]);
            $pdo->commit();

            return $id;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function update(int $id, array $data): void
    {
        if ($data['password'] !== null) {
            self::assertPassword($data['password']);
        }
        $pdo = Database::getInstance();
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT id FROM users WHERE id = :id FOR UPDATE');
            $lock->execute([':id' => $id]);
            if (!$lock->fetchColumn()) {
                throw new OutOfBoundsException('Utilisateur introuvable.');
            }
            self::assertUniqueEmail($pdo, $data['email'], $id);
            self::assertValidReferences($pdo, $data);

            $primaryRoleStmt = $pdo->prepare(
                'SELECT MIN(role_id) FROM user_roles WHERE user_id = :user_id'
            );
            $primaryRoleStmt->execute([':user_id' => $id]);
            $primaryRoleId = (int) $primaryRoleStmt->fetchColumn();

            $currentRoleStmt = $pdo->prepare(
                'SELECT MAX(r.code = "administrateur")
                 FROM user_roles ur
                 INNER JOIN roles r ON r.id = ur.role_id
                 WHERE ur.user_id = :user_id'
            );
            $currentRoleStmt->execute([':user_id' => $id]);
            if ((int) $currentRoleStmt->fetchColumn() === 1
                && ($primaryRoleId !== (int) $data['role_id'] || $data['statut'] !== 'actif')) {
                self::assertAdministratorRemains($pdo, $id, $data['role_id'], $data['statut']);
            }

            $sql = 'UPDATE users
                    SET email = :email, nom = :nom, prenom = :prenom,
                        statut = :statut, agent_id = :agent_id';
            $params = [
                ':email' => $data['email'],
                ':nom' => $data['nom'],
                ':prenom' => $data['prenom'],
                ':statut' => $data['statut'],
                ':agent_id' => $data['agent_id'],
                ':id' => $id,
            ];
            if ($data['password'] !== null) {
                $sql .= ', password_hash = :password_hash';
                $params[':password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
            }
            $sql .= ' WHERE id = :id';
            $pdo->prepare($sql)->execute($params);

            if ($primaryRoleId !== (int) $data['role_id']) {
                $pdo->prepare('DELETE FROM user_roles WHERE user_id = :user_id')
                    ->execute([':user_id' => $id]);
                $pdo->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)')
                    ->execute([':user_id' => $id, ':role_id' => $data['role_id']]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function assertUniqueEmail(PDO $pdo, string $email, ?int $ignoreId = null): void
    {
        $sql = 'SELECT id FROM users WHERE email = :email';
        $params = [':email' => $email];
        if ($ignoreId !== null) {
            $sql .= ' AND id <> :ignore_id';
            $params[':ignore_id'] = $ignoreId;
        }

        $stmt = $pdo->prepare($sql . ' LIMIT 1 FOR UPDATE');
        $stmt->execute($params);
        if ($stmt->fetchColumn()) {
            throw new InvalidArgumentException('Cette adresse e-mail est déjà utilisée.');
        }
    }

    private static function assertPassword(string $password): void
    {
        if (mb_strlen($password) < 12 || strlen($password) > 72) {
            throw new InvalidArgumentException('Le mot de passe doit contenir 12 caractères minimum et 72 octets maximum.');
        }
    }

    private static function assertValidReferences(PDO $pdo, array $data): void
    {
        $role = $pdo->prepare('SELECT code FROM roles WHERE id = :id FOR UPDATE');
        $role->execute([':id' => $data['role_id']]);
        $roleCode = $role->fetchColumn();
        if ($roleCode === false) {
            throw new InvalidArgumentException('Le rôle sélectionné est introuvable.');
        }
        if ($roleCode === 'agent' && $data['agent_id'] === null) {
            throw new InvalidArgumentException('Un compte avec le rôle Agent doit être lié à une fiche agent.');
        }
        if ($data['agent_id'] !== null) {
            $agent = $pdo->prepare('SELECT id FROM agents WHERE id = :id AND archived_at IS NULL FOR UPDATE');
            $agent->execute([':id' => $data['agent_id']]);
            if (!$agent->fetchColumn()) {
                throw new InvalidArgumentException('L’agent associé est introuvable ou archivé.');
            }
        }
    }

    private static function assertAdministratorRemains(PDO $pdo, int $userId, int $newRoleId, string $newStatus): void
    {
        $administratorRole = $pdo->query(
            'SELECT id FROM roles WHERE code = "administrateur" FOR UPDATE'
        )->fetchColumn();
        if ($administratorRole !== false
            && (int) $administratorRole === $newRoleId
            && $newStatus === 'actif') {
            return;
        }

        $stmt = $pdo->prepare(
            'SELECT id FROM users
             WHERE id <> :user_id AND statut = "actif"
               AND EXISTS (
                   SELECT 1 FROM user_roles ur
                   INNER JOIN roles r ON r.id = ur.role_id
                   WHERE ur.user_id = users.id AND r.code = "administrateur"
               )
             LIMIT 1 FOR UPDATE'
        );
        $stmt->execute([':user_id' => $userId]);
        if (!$stmt->fetchColumn()) {
            throw new InvalidArgumentException('Le dernier administrateur actif ne peut pas être désactivé ou rétrogradé.');
        }
    }
}
