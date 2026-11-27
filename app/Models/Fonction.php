<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Fonction
{
    public static function all(bool $includeArchived = false): array
    {
        $sql = 'SELECT f.*, c.libelle AS categorie_libelle,
                       (SELECT COUNT(*) FROM agents a 
                        WHERE a.fonction_id = f.id AND a.archived_at IS NULL) AS nb_agents
                FROM fonctions f
                LEFT JOIN categories_professionnelles c ON c.id = f.categorie_id';

        if (!$includeArchived) {
            $sql .= ' WHERE f.archived_at IS NULL';
        }
        $sql .= ' ORDER BY c.libelle ASC, f.libelle ASC';

        return Database::getInstance()->query($sql)->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT f.*, c.libelle AS categorie_libelle
             FROM fonctions f
             LEFT JOIN categories_professionnelles c ON c.id = f.categorie_id
             WHERE f.id = :id'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function findByCode(string $code): ?array
    {
        $stmt = Database::getInstance()->prepare('SELECT * FROM fonctions WHERE code = :c');
        $stmt->execute([':c' => $code]);
        return $stmt->fetch() ?: null;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO fonctions (code, libelle, description, categorie_id, statut)
             VALUES (:code, :libelle, :description, :categorie, :statut)'
        );
        $stmt->execute([
            ':code'        => $data['code'],
            ':libelle'     => $data['libelle'],
            ':description' => $data['description'] ?: null,
            ':categorie'   => $data['categorie_id'] ?: null,
            ':statut'      => $data['statut'] ?? 'actif',
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::getInstance()->prepare(
            'UPDATE fonctions 
             SET code = :code, libelle = :libelle, description = :description,
                 categorie_id = :categorie, statut = :statut
             WHERE id = :id'
        );
        $stmt->execute([
            ':id'          => $id,
            ':code'        => $data['code'],
            ':libelle'     => $data['libelle'],
            ':description' => $data['description'] ?: null,
            ':categorie'   => $data['categorie_id'] ?: null,
            ':statut'      => $data['statut'] ?? 'actif',
        ]);
    }

    public static function archive(int $id): void
    {
        $stmt = Database::getInstance()->prepare(
            'UPDATE fonctions SET archived_at = NOW(), statut = "inactif" WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
    }

    public static function reactivate(int $id): void
    {
        $stmt = Database::getInstance()->prepare(
            'UPDATE fonctions SET archived_at = NULL, statut = "actif" WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
    }
}