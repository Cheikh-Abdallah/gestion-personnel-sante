<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Categorie
{
    public static function all(bool $onlyActive = false): array
    {
        $sql = 'SELECT c.*,
                       (SELECT COUNT(*) FROM fonctions f 
                        WHERE f.categorie_id = c.id AND f.archived_at IS NULL) AS nb_fonctions
                FROM categories_professionnelles c';
        if ($onlyActive) {
            $sql .= ' WHERE c.statut = "actif"';
        }
        $sql .= ' ORDER BY c.libelle ASC';
        return Database::getInstance()->query($sql)->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getInstance()->prepare('SELECT * FROM categories_professionnelles WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function findByCode(string $code): ?array
    {
        $stmt = Database::getInstance()->prepare('SELECT * FROM categories_professionnelles WHERE code = :c');
        $stmt->execute([':c' => $code]);
        return $stmt->fetch() ?: null;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO categories_professionnelles (code, libelle, description, statut)
             VALUES (:code, :libelle, :description, :statut)'
        );
        $stmt->execute([
            ':code'        => $data['code'],
            ':libelle'     => $data['libelle'],
            ':description' => $data['description'] ?: null,
            ':statut'      => $data['statut'] ?? 'actif',
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::getInstance()->prepare(
            'UPDATE categories_professionnelles 
             SET code = :code, libelle = :libelle, description = :description, statut = :statut
             WHERE id = :id'
        );
        $stmt->execute([
            ':id'          => $id,
            ':code'        => $data['code'],
            ':libelle'     => $data['libelle'],
            ':description' => $data['description'] ?: null,
            ':statut'      => $data['statut'] ?? 'actif',
        ]);
    }

    public static function countAgents(int $id): int
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT COUNT(*) FROM agents WHERE categorie_id = :id AND archived_at IS NULL'
        );
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn();
    }
}