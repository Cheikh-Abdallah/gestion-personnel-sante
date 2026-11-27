<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Rapport
{
    public static function overview(string $dateFrom, string $dateTo): array
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT
                (SELECT COUNT(*) FROM agents
                 WHERE archived_at IS NULL AND statut = "actif") AS agents_actifs,
                (SELECT COUNT(*) FROM services
                 WHERE archived_at IS NULL AND statut = "actif") AS services_actifs,
                (SELECT COUNT(*) FROM presences
                 WHERE date_presence BETWEEN :presence_from AND :presence_to) AS presences,
                (SELECT COUNT(*) FROM presences
                 WHERE date_presence BETWEEN :absence_from AND :absence_to
                   AND statut IN ("absent_justifie", "absent_non_justifie")) AS absences,
                (SELECT COUNT(*) FROM demandes_conges
                 WHERE date_debut <= :leave_to AND date_fin >= :leave_from
                   AND statut = "en_attente") AS conges_en_attente,
                (SELECT COUNT(*) FROM plannings
                 WHERE date_planning BETWEEN :planning_from AND :planning_to) AS horaires_planifies,
                (SELECT COUNT(*) FROM gardes
                 WHERE date_garde BETWEEN :guard_from AND :guard_to
                   AND statut = "planifiee") AS gardes_planifiees'
        );
        $stmt->execute([
            ':presence_from' => $dateFrom,
            ':presence_to' => $dateTo,
            ':absence_from' => $dateFrom,
            ':absence_to' => $dateTo,
            ':leave_to' => $dateTo,
            ':leave_from' => $dateFrom,
            ':planning_from' => $dateFrom,
            ':planning_to' => $dateTo,
            ':guard_from' => $dateFrom,
            ':guard_to' => $dateTo,
        ]);

        return array_map('intval', $stmt->fetch());
    }

    public static function headcountByService(): array
    {
        return Database::getInstance()->query(
            'SELECT s.nom AS service_nom, COUNT(a.id) AS effectif
             FROM services s
             LEFT JOIN agents a ON a.service_actuel_id = s.id
                AND a.archived_at IS NULL AND a.statut = "actif"
             WHERE s.archived_at IS NULL AND s.statut = "actif"
             GROUP BY s.id, s.nom
             ORDER BY effectif DESC, s.nom'
        )->fetchAll();
    }

    public static function attendanceByService(string $dateFrom, string $dateTo): array
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT COALESCE(s.nom, "Sans service") AS service_nom,
                    p.statut, COUNT(*) AS total
             FROM presences p
             LEFT JOIN services s ON s.id = p.service_id
             WHERE p.date_presence BETWEEN :date_from AND :date_to
             GROUP BY s.nom, p.statut
             ORDER BY service_nom, p.statut'
        );
        $stmt->execute([':date_from' => $dateFrom, ':date_to' => $dateTo]);

        return $stmt->fetchAll();
    }

    public static function leavesByType(string $dateFrom, string $dateTo): array
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT t.libelle AS type_conge, d.statut,
                    COUNT(*) AS demandes, COALESCE(SUM(d.nb_jours), 0) AS jours_demandes
             FROM demandes_conges d
             INNER JOIN types_conges t ON t.id = d.type_conge_id
             WHERE d.date_debut <= :date_to AND d.date_fin >= :date_from
             GROUP BY t.id, t.libelle, d.statut
             ORDER BY t.libelle, d.statut'
        );
        $stmt->execute([':date_to' => $dateTo, ':date_from' => $dateFrom]);

        return $stmt->fetchAll();
    }

    public static function planningByService(string $dateFrom, string $dateTo): array
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT s.nom AS service_nom, h.libelle AS horaire,
                    h.type AS type_horaire, COUNT(*) AS total
             FROM plannings p
             INNER JOIN services s ON s.id = p.service_id
             INNER JOIN horaires h ON h.id = p.horaire_id
             WHERE p.date_planning BETWEEN :date_from AND :date_to
             GROUP BY s.id, s.nom, h.id, h.libelle, h.type
             ORDER BY s.nom, h.libelle'
        );
        $stmt->execute([':date_from' => $dateFrom, ':date_to' => $dateTo]);

        return $stmt->fetchAll();
    }

    public static function guardsByService(string $dateFrom, string $dateTo): array
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT s.nom AS service_nom, g.type_garde, g.statut, COUNT(*) AS total
             FROM gardes g
             INNER JOIN services s ON s.id = g.service_id
             WHERE g.date_garde BETWEEN :date_from AND :date_to
             GROUP BY s.id, s.nom, g.type_garde, g.statut
             ORDER BY s.nom, g.type_garde, g.statut'
        );
        $stmt->execute([':date_from' => $dateFrom, ':date_to' => $dateTo]);

        return $stmt->fetchAll();
    }
}
