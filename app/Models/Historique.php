<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Historique
{
    public static function forEntity(string $entite, int $entiteId, int $limit = 50): array
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT h.*, CONCAT(u.prenom, " ", u.nom) AS user_nom
             FROM historique_actions h
             LEFT JOIN users u ON u.id = h.user_id
             WHERE h.entite = :e AND h.entite_id = :eid
             ORDER BY h.created_at DESC
             LIMIT :lim'
        );
        $stmt->bindValue(':e', $entite);
        $stmt->bindValue(':eid', $entiteId, \PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}