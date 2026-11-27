<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use InvalidArgumentException;
use OutOfBoundsException;
use PDO;
use Throwable;

final class Presence
{
    public const STATUTS = [
        'present' => 'Présent',
        'retard' => 'En retard',
        'absent_justifie' => 'Absent justifié',
        'absent_non_justifie' => 'Absent non justifié',
        'mission' => 'En mission',
        'conge' => 'En congé',
        'repos' => 'Repos',
        'garde' => 'En garde',
    ];

    private const SELECT = 'SELECT p.*,
                                   a.matricule,
                                   a.nom AS agent_nom,
                                   a.prenom AS agent_prenom,
                                   s.nom AS service_nom,
                                   ta.libelle AS type_absence_libelle,
                                   CONCAT(u.prenom, " ", u.nom) AS saisi_par
                            FROM presences p
                            INNER JOIN agents a ON a.id = p.agent_id
                            LEFT JOIN services s ON s.id = p.service_id
                            LEFT JOIN types_absences ta ON ta.id = p.type_absence_id
                            LEFT JOIN users u ON u.id = p.saisi_par_user_id';

    public static function all(array $filters = []): array
    {
        $sql = self::SELECT . ' WHERE 1=1';
        $params = [];

        if (!empty($filters['date'])) {
            $sql .= ' AND p.date_presence = :date_presence';
            $params[':date_presence'] = $filters['date'];
        }
        if (!empty($filters['service_id'])) {
            $sql .= ' AND p.service_id = :service_id';
            $params[':service_id'] = (int) $filters['service_id'];
        }
        if (!empty($filters['statut'])) {
            $sql .= ' AND p.statut = :statut';
            $params[':statut'] = $filters['statut'];
        }
        if (!empty($filters['q'])) {
            $sql .= ' AND (a.nom LIKE :q_nom OR a.prenom LIKE :q_prenom OR a.matricule LIKE :q_matricule)';
            $search = '%' . $filters['q'] . '%';
            $params[':q_nom'] = $search;
            $params[':q_prenom'] = $search;
            $params[':q_matricule'] = $search;
        }

        $sql .= ' ORDER BY a.nom, a.prenom';
        $stmt = Database::getInstance()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public static function forAgent(int $agentId, int $limit = 50): array
    {
        $stmt = Database::getInstance()->prepare(
            self::SELECT . ' WHERE p.agent_id = :agent_id
             ORDER BY p.date_presence DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':agent_id', $agentId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public static function summary(string $date, int $serviceId = 0): array
    {
        $sql = 'SELECT COUNT(*) AS total,
                       COALESCE(SUM(statut = "present"), 0) AS presents,
                       COALESCE(SUM(statut = "retard"), 0) AS retards,
                       COALESCE(SUM(statut IN ("absent_justifie", "absent_non_justifie")), 0) AS absents,
                       COALESCE(SUM(statut = "mission"), 0) AS missions,
                       COALESCE(SUM(statut = "conge"), 0) AS conges,
                       COALESCE(SUM(statut = "repos"), 0) AS repos,
                       COALESCE(SUM(statut = "garde"), 0) AS gardes
                FROM presences
                WHERE date_presence = :date';
        $params = [':date' => $date];
        if ($serviceId > 0) {
            $sql .= ' AND service_id = :service_id';
            $params[':service_id'] = $serviceId;
        }

        $stmt = Database::getInstance()->prepare($sql);
        $stmt->execute($params);

        return array_map('intval', $stmt->fetch());
    }

    public static function eligibleAgents(): array
    {
        return Database::getInstance()->query(
            'SELECT id, matricule, nom, prenom, service_actuel_id
             FROM agents
             WHERE archived_at IS NULL AND statut NOT IN ("inactif", "archive")
             ORDER BY nom, prenom'
        )->fetchAll();
    }

    public static function eligibleServices(): array
    {
        return Database::getInstance()->query(
            'SELECT id, nom
             FROM services
             WHERE statut = "actif" AND archived_at IS NULL
             ORDER BY nom'
        )->fetchAll();
    }

    public static function absenceTypes(): array
    {
        return Database::getInstance()->query(
            'SELECT id, libelle, justifiee
             FROM types_absences
             WHERE statut = "actif"
             ORDER BY libelle'
        )->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getInstance()->prepare(self::SELECT . ' WHERE p.id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->fetch() ?: null;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();

        try {
            self::validateReferences($pdo, $data);
            $existingStmt = $pdo->prepare(
                'SELECT id FROM presences
                 WHERE agent_id = :agent_id AND date_presence = :date_presence
                 FOR UPDATE'
            );
            $existingStmt->execute([
                ':agent_id' => $data['agent_id'],
                ':date_presence' => $data['date_presence'],
            ]);
            if ($existingStmt->fetchColumn()) {
                throw new InvalidArgumentException('Une présence est déjà saisie pour cet agent à cette date.');
            }

            $stmt = $pdo->prepare(
                'INSERT INTO presences (
                    agent_id, service_id, date_presence, statut, heure_arrivee, heure_depart,
                    minutes_retard, type_absence_id, justification, saisi_par_user_id
                 ) VALUES (
                    :agent_id, :service_id, :date_presence, :statut, :heure_arrivee, :heure_depart,
                    :minutes_retard, :type_absence_id, :justification, :saisi_par_user_id
                 )'
            );
            $stmt->execute(self::parameters($data));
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

    public static function update(int $id, array $data): void
    {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();

        try {
            $existingStmt = $pdo->prepare(
                'SELECT id, agent_id, service_id, type_absence_id
                 FROM presences
                 WHERE id = :id
                 FOR UPDATE'
            );
            $existingStmt->execute([':id' => $id]);
            $existing = $existingStmt->fetch();
            if (!$existing) {
                throw new OutOfBoundsException('Présence introuvable.');
            }

            self::validateReferences($pdo, $data, $existing);
            $params = self::parameters($data);
            unset($params[':agent_id'], $params[':date_presence']);
            $params[':id'] = $id;

            $stmt = $pdo->prepare(
                'UPDATE presences
                 SET service_id = :service_id,
                     statut = :statut,
                     heure_arrivee = :heure_arrivee,
                     heure_depart = :heure_depart,
                     minutes_retard = :minutes_retard,
                     type_absence_id = :type_absence_id,
                     justification = :justification,
                     saisi_par_user_id = :saisi_par_user_id
                 WHERE id = :id'
            );
            $stmt->execute($params);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function validateReferences(PDO $pdo, array $data, ?array $existing = null): void
    {
        if ($existing === null) {
            $agentStmt = $pdo->prepare(
                'SELECT id FROM agents
                 WHERE id = :id AND archived_at IS NULL
                   AND statut NOT IN ("inactif", "archive")
                 FOR UPDATE'
            );
            $agentStmt->execute([':id' => $data['agent_id']]);
            if (!$agentStmt->fetchColumn()) {
                throw new InvalidArgumentException('Cet agent n’est pas disponible pour une saisie de présence.');
            }
        }

        $serviceUnchanged = $existing !== null
            && (int) ($existing['service_id'] ?? 0) === (int) ($data['service_id'] ?? 0);
        if ($data['service_id'] !== null && !$serviceUnchanged) {
            $serviceStmt = $pdo->prepare(
                'SELECT id FROM services
                 WHERE id = :id AND statut = "actif" AND archived_at IS NULL'
            );
            $serviceStmt->execute([':id' => $data['service_id']]);
            if (!$serviceStmt->fetchColumn()) {
                throw new InvalidArgumentException('Le service choisi est introuvable ou inactif.');
            }
        }

        $absenceTypeUnchanged = $existing !== null
            && (int) ($existing['type_absence_id'] ?? 0) === (int) ($data['type_absence_id'] ?? 0);
        if ($data['type_absence_id'] !== null && !$absenceTypeUnchanged) {
            $typeStmt = $pdo->prepare(
                'SELECT id FROM types_absences WHERE id = :id AND statut = "actif"'
            );
            $typeStmt->execute([':id' => $data['type_absence_id']]);
            if (!$typeStmt->fetchColumn()) {
                throw new InvalidArgumentException('Le type d’absence choisi est introuvable ou inactif.');
            }
        }
    }

    private static function parameters(array $data): array
    {
        return [
            ':agent_id' => $data['agent_id'],
            ':service_id' => $data['service_id'],
            ':date_presence' => $data['date_presence'],
            ':statut' => $data['statut'],
            ':heure_arrivee' => $data['heure_arrivee'],
            ':heure_depart' => $data['heure_depart'],
            ':minutes_retard' => $data['minutes_retard'],
            ':type_absence_id' => $data['type_absence_id'],
            ':justification' => $data['justification'] !== '' ? $data['justification'] : null,
            ':saisi_par_user_id' => $data['saisi_par_user_id'],
        ];
    }
}
