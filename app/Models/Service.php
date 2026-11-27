<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class Service
{
    public static function all(bool $includeArchived = false): array
    {
        $sql = 'SELECT s.*, 
                       CONCAT(u.prenom, " ", u.nom) AS responsable_nom,
                       (SELECT COUNT(*) FROM agents a 
                        WHERE a.service_actuel_id = s.id 
                          AND a.statut = "actif" 
                          AND a.archived_at IS NULL) AS effectif
                FROM services s
                LEFT JOIN users u ON u.id = s.responsable_user_id';

        if (!$includeArchived) {
            $sql .= ' WHERE s.archived_at IS NULL';
        }
        $sql .= ' ORDER BY s.nom ASC';

        return Database::getInstance()->query($sql)->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT s.*, 
                    CONCAT(u.prenom, " ", u.nom) AS responsable_nom
             FROM services s
             LEFT JOIN users u ON u.id = s.responsable_user_id
             WHERE s.id = :id'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function findByCode(string $code): ?array
    {
        $stmt = Database::getInstance()->prepare('SELECT * FROM services WHERE code = :c');
        $stmt->execute([':c' => $code]);
        return $stmt->fetch() ?: null;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO services (code, nom, description, localisation, responsable_user_id, statut)
             VALUES (:code, :nom, :description, :localisation, :responsable, :statut)'
        );
        $stmt->execute([
            ':code'          => $data['code'],
            ':nom'           => $data['nom'],
            ':description'   => $data['description'] ?: null,
            ':localisation'  => $data['localisation'] ?: null,
            ':responsable'   => $data['responsable_user_id'] ?: null,
            ':statut'        => $data['statut'] ?? 'actif',
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::getInstance()->prepare(
            'UPDATE services 
             SET code = :code, nom = :nom, description = :description,
                 localisation = :localisation, responsable_user_id = :responsable,
                 statut = :statut
             WHERE id = :id'
        );
        $stmt->execute([
            ':id'            => $id,
            ':code'          => $data['code'],
            ':nom'           => $data['nom'],
            ':description'   => $data['description'] ?: null,
            ':localisation'  => $data['localisation'] ?: null,
            ':responsable'   => $data['responsable_user_id'] ?: null,
            ':statut'        => $data['statut'] ?? 'actif',
        ]);
    }

    public static function archive(int $id): void
    {
        $stmt = Database::getInstance()->prepare(
            'UPDATE services SET archived_at = NOW(), statut = "inactif" WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
    }

    public static function reactivate(int $id): void
    {
        $stmt = Database::getInstance()->prepare(
            'UPDATE services SET archived_at = NULL, statut = "actif" WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
    }

    public static function countActive(): int
    {
        return (int) Database::getInstance()
            ->query('SELECT COUNT(*) FROM services WHERE archived_at IS NULL AND statut = "actif"')
            ->fetchColumn();
    }

    public static function effectifByService(int $id): int
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT COUNT(*) FROM agents 
             WHERE service_actuel_id = :id AND statut = "actif" AND archived_at IS NULL'
        );
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn();
    }
}