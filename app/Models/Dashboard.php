<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Dashboard
{
    public static function pendingLeaveRequests(): int
    {
        return (int) Database::getInstance()
            ->query('SELECT COUNT(*) FROM demandes_conges WHERE statut = "en_attente"')
            ->fetchColumn();
    }

    public static function todayPresenceCount(): int
    {
        return (int) Database::getInstance()
            ->query('SELECT COUNT(*) FROM presences WHERE date_presence = CURRENT_DATE()')
            ->fetchColumn();
    }

    public static function agentsByService(int $limit = 6): array
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT s.id, s.nom, COUNT(a.id) AS effectif
             FROM services s
             INNER JOIN agents a ON a.service_actuel_id = s.id
             WHERE s.archived_at IS NULL
               AND s.statut = "actif"
               AND a.archived_at IS NULL
               AND a.statut = "actif"
             GROUP BY s.id, s.nom
             ORDER BY effectif DESC, s.nom ASC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
