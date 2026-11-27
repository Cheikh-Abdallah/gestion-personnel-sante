<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DateTimeImmutable;
use InvalidArgumentException;
use OutOfBoundsException;
use PDO;
use Throwable;

final class Conge
{
    public const STATUTS = [
        'en_attente' => 'En attente',
        'approuvee' => 'Approuvée',
        'refusee' => 'Refusée',
        'annulee' => 'Annulée',
    ];

    private const SELECT = 'SELECT d.*,
                                   a.matricule,
                                   a.nom AS agent_nom,
                                   a.prenom AS agent_prenom,
                                   t.libelle AS type_conge_libelle,
                                   t.paye,
                                   t.justificatif_requis,
                                   CONCAT(u.prenom, " ", u.nom) AS valideur_nom
                            FROM demandes_conges d
                            INNER JOIN agents a ON a.id = d.agent_id
                            INNER JOIN types_conges t ON t.id = d.type_conge_id
                            LEFT JOIN users u ON u.id = d.valide_par_user_id';

    public static function requests(array $filters = []): array
    {
        $sql = self::SELECT . ' WHERE 1=1';
        $params = [];

        if (array_key_exists('agent_id', $filters) && $filters['agent_id'] !== null) {
            $sql .= ' AND d.agent_id = :agent_id';
            $params[':agent_id'] = (int) $filters['agent_id'];
        }
        if (!empty($filters['statut'])) {
            $sql .= ' AND d.statut = :statut';
            $params[':statut'] = $filters['statut'];
        }
        if (!empty($filters['q'])) {
            $sql .= ' AND (a.nom LIKE :q_nom OR a.prenom LIKE :q_prenom OR a.matricule LIKE :q_matricule)';
            $search = '%' . $filters['q'] . '%';
            $params[':q_nom'] = $search;
            $params[':q_prenom'] = $search;
            $params[':q_matricule'] = $search;
        }

        $sql .= ' ORDER BY FIELD(d.statut, "en_attente", "approuvee", "refusee", "annulee"), d.date_debut DESC, d.id DESC';
        $stmt = Database::getInstance()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getInstance()->prepare(self::SELECT . ' WHERE d.id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->fetch() ?: null;
    }

    public static function forAgent(int $agentId, int $limit = 50): array
    {
        $stmt = Database::getInstance()->prepare(
            self::SELECT . ' WHERE d.agent_id = :agent_id
             ORDER BY d.date_debut DESC, d.id DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':agent_id', $agentId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public static function summary(?int $agentId = null): array
    {
        $sql = 'SELECT statut, COUNT(*) AS n FROM demandes_conges';
        $params = [];
        if ($agentId !== null) {
            $sql .= ' WHERE agent_id = :agent_id';
            $params[':agent_id'] = $agentId;
        }
        $sql .= ' GROUP BY statut';

        $stmt = Database::getInstance()->prepare($sql);
        $stmt->execute($params);
        $summary = array_fill_keys(array_keys(self::STATUTS), 0);
        foreach ($stmt->fetchAll() as $row) {
            $summary[$row['statut']] = (int) $row['n'];
        }

        return $summary;
    }

    public static function activeTypes(): array
    {
        return Database::getInstance()->query(
            'SELECT id, code, libelle, jours_max_annuel, paye, justificatif_requis
             FROM types_conges
             WHERE statut = "actif"
             ORDER BY libelle'
        )->fetchAll();
    }

    public static function eligibleAgents(): array
    {
        return Database::getInstance()->query(
            'SELECT id, matricule, nom, prenom
             FROM agents
             WHERE archived_at IS NULL AND statut NOT IN ("inactif", "archive")
             ORDER BY nom, prenom'
        )->fetchAll();
    }

    public static function balances(?int $agentId = null): array
    {
        $sql = 'SELECT b.*, a.matricule, a.nom AS agent_nom, a.prenom AS agent_prenom,
                       t.libelle AS type_conge_libelle,
                       (b.jours_acquis + b.jours_reportes - b.jours_pris) AS jours_restants
                FROM soldes_conges b
                INNER JOIN agents a ON a.id = b.agent_id
                INNER JOIN types_conges t ON t.id = b.type_conge_id';
        $params = [];
        if ($agentId !== null) {
            $sql .= ' WHERE b.agent_id = :agent_id';
            $params[':agent_id'] = $agentId;
        }
        $sql .= ' ORDER BY b.annee DESC, a.nom, a.prenom, t.libelle';

        $stmt = Database::getInstance()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public static function saveBalance(array $data): void
    {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();

        try {
            $agentStmt = $pdo->prepare(
                'SELECT id FROM agents WHERE id = :id AND archived_at IS NULL FOR UPDATE'
            );
            $agentStmt->execute([':id' => $data['agent_id']]);
            if (!$agentStmt->fetchColumn()) {
                throw new InvalidArgumentException('Agent introuvable.');
            }

            $typeStmt = $pdo->prepare('SELECT id FROM types_conges WHERE id = :id FOR UPDATE');
            $typeStmt->execute([':id' => $data['type_conge_id']]);
            if (!$typeStmt->fetchColumn()) {
                throw new InvalidArgumentException('Type de congé introuvable.');
            }

            $existingStmt = $pdo->prepare(
                'SELECT jours_pris FROM soldes_conges
                 WHERE agent_id = :agent_id AND type_conge_id = :type_id AND annee = :annee
                 FOR UPDATE'
            );
            $existingStmt->execute([
                ':agent_id' => $data['agent_id'],
                ':type_id' => $data['type_conge_id'],
                ':annee' => $data['annee'],
            ]);
            $daysUsed = $existingStmt->fetchColumn();
            if ($daysUsed !== false
                && (float) $data['jours_acquis'] + (float) $data['jours_reportes'] < (float) $daysUsed) {
                throw new InvalidArgumentException(
                    'Le total acquis et reporté ne peut pas être inférieur aux jours déjà approuvés.'
                );
            }

            $stmt = $pdo->prepare(
                'INSERT INTO soldes_conges (agent_id, type_conge_id, annee, jours_acquis, jours_reportes)
                 VALUES (:agent_id, :type_id, :annee, :jours_acquis, :jours_reportes)
                 ON DUPLICATE KEY UPDATE
                    jours_acquis = VALUES(jours_acquis),
                    jours_reportes = VALUES(jours_reportes)'
            );
            $stmt->execute([
                ':agent_id' => $data['agent_id'],
                ':type_id' => $data['type_conge_id'],
                ':annee' => $data['annee'],
                ':jours_acquis' => $data['jours_acquis'],
                ':jours_reportes' => $data['jours_reportes'],
            ]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function createRequest(array $data): int
    {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();

        try {
            $agentStmt = $pdo->prepare(
                'SELECT id FROM agents
                 WHERE id = :id AND archived_at IS NULL AND statut NOT IN ("inactif", "archive")
                 FOR UPDATE'
            );
            $agentStmt->execute([':id' => $data['agent_id']]);
            if (!$agentStmt->fetchColumn()) {
                throw new InvalidArgumentException('Cet agent ne peut pas demander de congé.');
            }

            $typeStmt = $pdo->prepare(
                'SELECT id, justificatif_requis
                 FROM types_conges
                 WHERE id = :id AND statut = "actif"
                 FOR UPDATE'
            );
            $typeStmt->execute([':id' => $data['type_conge_id']]);
            $type = $typeStmt->fetch();
            if (!$type) {
                throw new InvalidArgumentException('Le type de congé choisi est indisponible.');
            }
            if ((bool) $type['justificatif_requis'] && !$data['justificatif_path']) {
                throw new InvalidArgumentException('Un justificatif est obligatoire pour ce type de congé.');
            }

            $overlapStmt = $pdo->prepare(
                'SELECT id FROM demandes_conges
                 WHERE agent_id = :agent_id
                   AND statut IN ("en_attente", "approuvee")
                   AND date_debut <= :date_fin AND date_fin >= :date_debut
                 LIMIT 1
                 FOR UPDATE'
            );
            $overlapStmt->execute([
                ':agent_id' => $data['agent_id'],
                ':date_debut' => $data['date_debut'],
                ':date_fin' => $data['date_fin'],
            ]);
            if ($overlapStmt->fetchColumn()) {
                throw new InvalidArgumentException(
                    'Cette période chevauche une demande en attente ou un congé déjà approuvé.'
                );
            }

            $daysByYear = self::workingDaysByYear($pdo, $data['date_debut'], $data['date_fin']);
            $totalDays = array_sum($daysByYear);
            if ($totalDays < 1) {
                throw new InvalidArgumentException(
                    'La période ne contient aucun jour ouvré après exclusion des week-ends et jours fériés.'
                );
            }

            $stmt = $pdo->prepare(
                'INSERT INTO demandes_conges (
                    agent_id, type_conge_id, date_debut, date_fin, nb_jours,
                    motif, justificatif_path, statut
                 ) VALUES (
                    :agent_id, :type_id, :date_debut, :date_fin, :nb_jours,
                    :motif, :justificatif_path, "en_attente"
                 )'
            );
            $stmt->execute([
                ':agent_id' => $data['agent_id'],
                ':type_id' => $data['type_conge_id'],
                ':date_debut' => $data['date_debut'],
                ':date_fin' => $data['date_fin'],
                ':nb_jours' => $totalDays,
                ':motif' => $data['motif'] !== '' ? $data['motif'] : null,
                ':justificatif_path' => $data['justificatif_path'],
            ]);
            $id = (int) $pdo->lastInsertId();
            $pdo->commit();

            return $id;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function approve(int $id, int $userId): array
    {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();

        try {
            $request = self::lockRequest($pdo, $id);
            if (!$request) {
                throw new OutOfBoundsException('Demande de congé introuvable.');
            }
            if ($request['statut'] !== 'en_attente') {
                throw new InvalidArgumentException('Seule une demande en attente peut être approuvée.');
            }
            if ($request['date_debut'] < date('Y-m-d')) {
                throw new InvalidArgumentException('Une demande dont la période a commencé ne peut plus être approuvée.');
            }

            $daysByYear = self::workingDaysByYear($pdo, $request['date_debut'], $request['date_fin']);
            foreach ($daysByYear as $year => $days) {
                $balanceStmt = $pdo->prepare(
                    'SELECT jours_acquis, jours_reportes, jours_pris
                     FROM soldes_conges
                     WHERE agent_id = :agent_id AND type_conge_id = :type_id AND annee = :annee
                     FOR UPDATE'
                );
                $balanceStmt->execute([
                    ':agent_id' => $request['agent_id'],
                    ':type_id' => $request['type_conge_id'],
                    ':annee' => $year,
                ]);
                $balance = $balanceStmt->fetch();
                if (!$balance) {
                    throw new InvalidArgumentException(
                        "Aucun solde configuré pour l’année {$year}; configurez le solde avant l’approbation."
                    );
                }
                $remaining = (float) $balance['jours_acquis']
                    + (float) $balance['jours_reportes']
                    - (float) $balance['jours_pris'];
                if ($remaining < $days) {
                    throw new InvalidArgumentException(
                        "Solde insuffisant pour {$year} : {$remaining} jour(s) disponible(s), {$days} requis."
                    );
                }
                if ($request['jours_max_annuel'] !== null
                    && (float) $balance['jours_pris'] + $days > (int) $request['jours_max_annuel']) {
                    throw new InvalidArgumentException(
                        "Le plafond annuel de {$request['jours_max_annuel']} jour(s) pour ce type de congé serait dépassé en {$year}."
                    );
                }
            }

            foreach ($daysByYear as $year => $days) {
                $pdo->prepare(
                    'UPDATE soldes_conges
                     SET jours_pris = jours_pris + :jours
                     WHERE agent_id = :agent_id AND type_conge_id = :type_id AND annee = :annee'
                )->execute([
                    ':jours' => $days,
                    ':agent_id' => $request['agent_id'],
                    ':type_id' => $request['type_conge_id'],
                    ':annee' => $year,
                ]);
            }

            $pdo->prepare(
                'UPDATE demandes_conges
                 SET statut = "approuvee", valide_par_user_id = :user_id,
                     date_validation = NOW(), motif_rejet = NULL
                 WHERE id = :id'
            )->execute([':user_id' => $userId, ':id' => $id]);
            $pdo->commit();

            return $request;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function reject(int $id, int $userId, string $reason): array
    {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();

        try {
            $request = self::lockRequest($pdo, $id);
            if (!$request) {
                throw new OutOfBoundsException('Demande de congé introuvable.');
            }
            if ($request['statut'] !== 'en_attente') {
                throw new InvalidArgumentException('Seule une demande en attente peut être refusée.');
            }

            $pdo->prepare(
                'UPDATE demandes_conges
                 SET statut = "refusee", valide_par_user_id = :user_id,
                     date_validation = NOW(), motif_rejet = :reason
                 WHERE id = :id'
            )->execute([':user_id' => $userId, ':reason' => $reason, ':id' => $id]);
            $pdo->commit();

            return $request;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function cancel(int $id, int $userId, bool $canCancelAny, ?int $ownerAgentId): array
    {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();

        try {
            $request = self::lockRequest($pdo, $id);
            if (!$request) {
                throw new OutOfBoundsException('Demande de congé introuvable.');
            }
            if (!$canCancelAny && ($ownerAgentId === null || (int) $request['agent_id'] !== $ownerAgentId)) {
                throw new OutOfBoundsException('Demande de congé introuvable.');
            }
            if (!in_array($request['statut'], ['en_attente', 'approuvee'], true)) {
                throw new InvalidArgumentException('Cette demande ne peut plus être annulée.');
            }
            if ($request['statut'] === 'approuvee') {
                if (!$canCancelAny) {
                    throw new InvalidArgumentException('Seul un gestionnaire peut annuler un congé approuvé.');
                }
                if ($request['date_debut'] <= date('Y-m-d')) {
                    throw new InvalidArgumentException('Un congé déjà commencé ne peut plus être annulé.');
                }

                foreach (self::workingDaysByYear($pdo, $request['date_debut'], $request['date_fin']) as $year => $days) {
                    if ($days === 0) {
                        continue;
                    }
                    $balanceStmt = $pdo->prepare(
                        'SELECT jours_pris
                         FROM soldes_conges
                         WHERE agent_id = :agent_id AND type_conge_id = :type_id AND annee = :annee
                         FOR UPDATE'
                    );
                    $balanceStmt->execute([
                        ':agent_id' => $request['agent_id'],
                        ':type_id' => $request['type_conge_id'],
                        ':annee' => $year,
                    ]);
                    $daysUsed = $balanceStmt->fetchColumn();
                    if ($daysUsed === false || (float) $daysUsed < $days) {
                        throw new InvalidArgumentException(
                            "Le solde de {$year} ne contient pas les jours débités par cette demande; l’annulation est interrompue."
                        );
                    }

                    $stmt = $pdo->prepare(
                        'UPDATE soldes_conges
                         SET jours_pris = jours_pris - :jours
                         WHERE agent_id = :agent_id AND type_conge_id = :type_id AND annee = :annee'
                    );
                    $stmt->execute([
                        ':jours' => $days,
                        ':agent_id' => $request['agent_id'],
                        ':type_id' => $request['type_conge_id'],
                        ':annee' => $year,
                    ]);
                }
            }

            $pdo->prepare(
                'UPDATE demandes_conges
                 SET statut = "annulee", valide_par_user_id = :user_id, date_validation = NOW()
                 WHERE id = :id'
            )->execute([':user_id' => $userId, ':id' => $id]);
            $pdo->commit();

            return $request;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function workingDaysByYear(PDO $pdo, string $startDate, string $endDate): array
    {
        $holidaysStmt = $pdo->prepare(
            'SELECT date_ferie, recurrent FROM jours_feries
             WHERE (date_ferie BETWEEN :start_date AND :end_date) OR recurrent = 1'
        );
        $holidaysStmt->execute([':start_date' => $startDate, ':end_date' => $endDate]);
        $holidays = $holidaysStmt->fetchAll();

        $result = [];
        $segmentStart = new DateTimeImmutable($startDate);
        $end = new DateTimeImmutable($endDate);

        while ($segmentStart <= $end) {
            $year = (int) $segmentStart->format('Y');
            $yearEnd = new DateTimeImmutable($year . '-12-31');
            $segmentEnd = $yearEnd < $end ? $yearEnd : $end;
            $days = self::weekdaysBetween($segmentStart, $segmentEnd);

            $deductibleHolidays = [];
            foreach ($holidays as $holiday) {
                if ((int) $holiday['recurrent'] === 1) {
                    $month = (int) substr($holiday['date_ferie'], 5, 2);
                    $day = (int) substr($holiday['date_ferie'], 8, 2);
                    if (!checkdate($month, $day, $year)) {
                        continue;
                    }
                    $holidayDate = sprintf('%04d-%02d-%02d', $year, $month, $day);
                } else {
                    $holidayDate = $holiday['date_ferie'];
                }
                if ($holidayDate < $segmentStart->format('Y-m-d') || $holidayDate > $segmentEnd->format('Y-m-d')) {
                    continue;
                }
                if ((int) (new DateTimeImmutable($holidayDate))->format('N') <= 5) {
                    $deductibleHolidays[$holidayDate] = true;
                }
            }

            $result[$year] = max(0, $days - count($deductibleHolidays));
            $segmentStart = $segmentEnd->modify('+1 day');
        }

        return $result;
    }

    private static function weekdaysBetween(DateTimeImmutable $start, DateTimeImmutable $end): int
    {
        $days = (int) $start->diff($end)->days + 1;
        $weekdays = intdiv($days, 7) * 5;
        $remaining = $days % 7;
        $cursor = $start;

        for ($i = 0; $i < $remaining; $i++) {
            if ((int) $cursor->format('N') <= 5) {
                $weekdays++;
            }
            $cursor = $cursor->modify('+1 day');
        }

        return $weekdays;
    }

    private static function lockRequest(PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare(
            'SELECT d.id, d.agent_id, d.type_conge_id, d.date_debut, d.date_fin, d.nb_jours, d.statut,
                    t.jours_max_annuel
             FROM demandes_conges d
             INNER JOIN types_conges t ON t.id = d.type_conge_id
             WHERE d.id = :id
             FOR UPDATE'
        );
        $stmt->execute([':id' => $id]);

        return $stmt->fetch() ?: null;
    }
}
