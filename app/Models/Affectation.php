<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Audit;
use App\Core\Database;
use PDO;
use InvalidArgumentException;
use OutOfBoundsException;
use Throwable;

final class Affectation
{
    private const SELECT = 'SELECT a.*,
                                   ag.matricule,
                                   ag.nom AS agent_nom,
                                   ag.prenom AS agent_prenom,
                                   so.nom AS service_origine_nom,
                                   sd.nom AS service_destination_nom,
                                   f.libelle AS fonction_libelle,
                                   CONCAT(u.prenom, " ", u.nom) AS valideur_nom,
                                   CASE
                                       WHEN a.date_debut > CURRENT_DATE() THEN "planifiee"
                                       WHEN a.date_fin IS NOT NULL AND a.date_fin < CURRENT_DATE() THEN "terminee"
                                       ELSE "en_cours"
                                   END AS etat
                            FROM affectations a
                            INNER JOIN agents ag ON ag.id = a.agent_id
                            LEFT JOIN services so ON so.id = a.service_origine_id
                            INNER JOIN services sd ON sd.id = a.service_destination_id
                            LEFT JOIN fonctions f ON f.id = a.fonction_id
                            LEFT JOIN users u ON u.id = a.valide_par_user_id';

    public static function all(array $filters = []): array
    {
        return self::query($filters);
    }

    public static function forAgent(int $agentId): array
    {
        return self::query(['agent_id' => $agentId]);
    }

    private static function query(array $filters): array
    {
        $sql = self::SELECT . ' WHERE 1=1';
        $params = [];

        if (!empty($filters['agent_id'])) {
            $sql .= ' AND a.agent_id = :agent_id';
            $params[':agent_id'] = (int) $filters['agent_id'];
        }
        if (!empty($filters['q'])) {
            $sql .= ' AND (ag.nom LIKE :q_nom OR ag.prenom LIKE :q_prenom OR ag.matricule LIKE :q_matricule)';
            $search = '%' . $filters['q'] . '%';
            $params[':q_nom'] = $search;
            $params[':q_prenom'] = $search;
            $params[':q_matricule'] = $search;
        }
        if (!empty($filters['service_id'])) {
            $sql .= ' AND a.service_destination_id = :service_id';
            $params[':service_id'] = (int) $filters['service_id'];
        }
        if (!empty($filters['date_from'])) {
            $sql .= ' AND a.date_debut >= :date_from';
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $sql .= ' AND a.date_debut <= :date_to';
            $params[':date_to'] = $filters['date_to'];
        }
        if (($filters['etat'] ?? '') === 'planifiee') {
            $sql .= ' AND a.date_debut > CURRENT_DATE()';
        } elseif (($filters['etat'] ?? '') === 'en_cours') {
            $sql .= ' AND a.date_debut <= CURRENT_DATE() AND (a.date_fin IS NULL OR a.date_fin >= CURRENT_DATE())';
        } elseif (($filters['etat'] ?? '') === 'terminee') {
            $sql .= ' AND a.date_fin IS NOT NULL AND a.date_fin < CURRENT_DATE()';
        }

        $sql .= ' ORDER BY a.date_debut DESC, a.id DESC';
        $stmt = Database::getInstance()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public static function summary(): array
    {
        $row = Database::getInstance()->query(
            'SELECT
                COALESCE(SUM(date_debut > CURRENT_DATE()), 0) AS planifiees,
                COALESCE(SUM(date_debut <= CURRENT_DATE()
                    AND (date_fin IS NULL OR date_fin >= CURRENT_DATE())), 0) AS en_cours,
                COALESCE(SUM(date_fin IS NOT NULL AND date_fin < CURRENT_DATE()), 0) AS terminees
             FROM affectations'
        )->fetch();

        return array_map('intval', $row);
    }

    public static function eligibleAgents(): array
    {
        return Database::getInstance()->query(
            'SELECT id, matricule, nom, prenom, service_actuel_id, fonction_id
             FROM agents
             WHERE archived_at IS NULL AND statut NOT IN ("inactif", "archive")
             ORDER BY nom, prenom'
        )->fetchAll();
    }

    public static function eligibleServices(): array
    {
        return Database::getInstance()->query(
            'SELECT id, code, nom
             FROM services
             WHERE statut = "actif" AND archived_at IS NULL
             ORDER BY nom'
        )->fetchAll();
    }

    public static function eligibleFonctions(): array
    {
        return Database::getInstance()->query(
            'SELECT id, code, libelle
             FROM fonctions
             WHERE statut = "actif" AND archived_at IS NULL
             ORDER BY libelle'
        )->fetchAll();
    }

    public static function create(array $data): int
    {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();

        try {
            $agentStmt = $pdo->prepare(
                'SELECT id, service_actuel_id, fonction_id
                 FROM agents
                 WHERE id = :id AND archived_at IS NULL
                   AND statut NOT IN ("inactif", "archive")
                 FOR UPDATE'
            );
            $agentStmt->execute([':id' => $data['agent_id']]);
            $agent = $agentStmt->fetch();
            if (!$agent) {
                throw new InvalidArgumentException('Cet agent n’est pas disponible pour une affectation.');
            }

            $serviceStmt = $pdo->prepare(
                'SELECT id FROM services
                 WHERE id = :id AND statut = "actif" AND archived_at IS NULL'
            );
            $serviceStmt->execute([':id' => $data['service_destination_id']]);
            if (!$serviceStmt->fetchColumn()) {
                throw new InvalidArgumentException('Le service choisi est introuvable ou inactif.');
            }

            if ($data['fonction_id'] !== null) {
                $fonctionStmt = $pdo->prepare(
                    'SELECT id FROM fonctions
                     WHERE id = :id AND statut = "actif" AND archived_at IS NULL'
                );
                $fonctionStmt->execute([':id' => $data['fonction_id']]);
                if (!$fonctionStmt->fetchColumn()) {
                    throw new InvalidArgumentException('La fonction choisie est introuvable ou inactive.');
                }
            }

            $latestStmt = $pdo->prepare(
                'SELECT id, service_destination_id, fonction_id, date_debut
                 FROM affectations
                 WHERE agent_id = :agent_id
                 ORDER BY date_debut DESC, id DESC
                 LIMIT 1
                 FOR UPDATE'
            );
            $latestStmt->execute([':agent_id' => $data['agent_id']]);
            $latest = $latestStmt->fetch() ?: null;

            if ($latest && $data['date_debut'] <= $latest['date_debut']) {
                throw new InvalidArgumentException(
                    'La date d’effet doit être postérieure à la dernière affectation enregistrée pour cet agent.'
                );
            }

            $originServiceId = $latest
                ? (int) $latest['service_destination_id']
                : ($agent['service_actuel_id'] ? (int) $agent['service_actuel_id'] : null);
            $originFunctionId = $latest
                ? ($latest['fonction_id'] ? (int) $latest['fonction_id'] : null)
                : ($agent['fonction_id'] ? (int) $agent['fonction_id'] : null);
            $destinationFunctionId = $data['fonction_id'] ?? $originFunctionId;

            if ($originServiceId === (int) $data['service_destination_id']
                && $originFunctionId === $destinationFunctionId) {
                throw new InvalidArgumentException('Cette affectation ne modifierait pas le service ni la fonction de l’agent.');
            }

            $stmt = $pdo->prepare(
                'INSERT INTO affectations (
                    agent_id, service_origine_id, service_destination_id, fonction_id,
                    date_debut, motif, decision_reference, valide_par_user_id
                 ) VALUES (
                    :agent_id, :service_origine_id, :service_destination_id, :fonction_id,
                    :date_debut, :motif, :decision_reference, :valide_par_user_id
                 )'
            );
            $stmt->execute([
                ':agent_id' => $data['agent_id'],
                ':service_origine_id' => $originServiceId,
                ':service_destination_id' => $data['service_destination_id'],
                ':fonction_id' => $destinationFunctionId,
                ':date_debut' => $data['date_debut'],
                ':motif' => $data['motif'] !== '' ? $data['motif'] : null,
                ':decision_reference' => $data['decision_reference'] !== '' ? $data['decision_reference'] : null,
                ':valide_par_user_id' => $data['valide_par_user_id'],
            ]);
            $id = (int) $pdo->lastInsertId();

            if ($data['date_debut'] <= $pdo->query('SELECT CURRENT_DATE()')->fetchColumn()) {
                self::closePreviousAssignments($pdo, (int) $data['agent_id'], $data['date_debut']);
                $updateAgent = $pdo->prepare(
                    'UPDATE agents
                     SET service_actuel_id = :service_id, fonction_id = :fonction_id
                     WHERE id = :agent_id'
                );
                $updateAgent->execute([
                    ':service_id' => $data['service_destination_id'],
                    ':fonction_id' => $destinationFunctionId,
                    ':agent_id' => $data['agent_id'],
                ]);
            }

            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function cancelPlanned(int $id): array
    {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'SELECT id, agent_id, service_destination_id, date_debut
                 FROM affectations
                 WHERE id = :id
                 FOR UPDATE'
            );
            $stmt->execute([':id' => $id]);
            $affectation = $stmt->fetch();
            if (!$affectation) {
                throw new OutOfBoundsException('Affectation introuvable.');
            }
            if ($affectation['date_debut'] <= $pdo->query('SELECT CURRENT_DATE()')->fetchColumn()) {
                throw new InvalidArgumentException('Seule une affectation planifiée peut être annulée.');
            }

            $latestPlanStmt = $pdo->prepare(
                'SELECT id
                 FROM affectations
                 WHERE agent_id = :agent_id AND date_debut > CURRENT_DATE()
                 ORDER BY date_debut DESC, id DESC
                 LIMIT 1
                 FOR UPDATE'
            );
            $latestPlanStmt->execute([':agent_id' => $affectation['agent_id']]);
            if ((int) $latestPlanStmt->fetchColumn() !== $id) {
                throw new InvalidArgumentException(
                    'Annulez d’abord les affectations planifiées ultérieures pour préserver leur ordre.'
                );
            }

            $pdo->prepare('DELETE FROM affectations WHERE id = :id')->execute([':id' => $id]);
            $pdo->commit();

            return $affectation;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function activateDue(): void
    {
        $pdo = Database::getInstance();
        $ids = $pdo->query(
            'SELECT a.id
             FROM affectations a
             INNER JOIN agents ag ON ag.id = a.agent_id
             WHERE a.date_debut <= CURRENT_DATE() AND a.date_fin IS NULL
               AND (
                    NOT (a.service_destination_id <=> ag.service_actuel_id
                         AND a.fonction_id <=> ag.fonction_id)
                    OR EXISTS (
                        SELECT 1
                        FROM affectations newer
                        WHERE newer.agent_id = a.agent_id
                          AND newer.date_debut <= CURRENT_DATE()
                          AND newer.date_fin IS NULL
                          AND (newer.date_debut > a.date_debut
                               OR (newer.date_debut = a.date_debut AND newer.id > a.id))
                    )
               )
             ORDER BY a.agent_id, a.date_debut, a.id'
        )->fetchAll(PDO::FETCH_COLUMN);

        foreach ($ids as $id) {
            self::activateOne((int) $id);
        }
    }

    private static function activateOne(int $id): void
    {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();

        try {
            $assignmentStmt = $pdo->prepare(
                'SELECT id, agent_id, service_destination_id, fonction_id, date_debut
                 FROM affectations
                 WHERE id = :id AND date_debut <= CURRENT_DATE() AND date_fin IS NULL
                 FOR UPDATE'
            );
            $assignmentStmt->execute([':id' => $id]);
            $assignment = $assignmentStmt->fetch();
            if (!$assignment) {
                $pdo->commit();
                return;
            }

            $agentStmt = $pdo->prepare(
                'SELECT id, service_actuel_id, fonction_id
                 FROM agents
                 WHERE id = :id
                 FOR UPDATE'
            );
            $agentStmt->execute([':id' => $assignment['agent_id']]);
            $agent = $agentStmt->fetch();
            if (!$agent) {
                $pdo->commit();
                return;
            }

            $sameAssignment = (int) ($agent['service_actuel_id'] ?? 0)
                    === (int) $assignment['service_destination_id']
                && (int) ($agent['fonction_id'] ?? 0)
                    === (int) ($assignment['fonction_id'] ?? 0);

            $previousStmt = $pdo->prepare(
                'SELECT COUNT(*)
                 FROM affectations
                 WHERE agent_id = :agent_id AND date_fin IS NULL
                   AND (date_debut < :date_debut
                        OR (date_debut = :date_debut AND id < :id))'
            );
            $previousStmt->execute([
                ':agent_id' => $assignment['agent_id'],
                ':date_debut' => $assignment['date_debut'],
                ':id' => $id,
            ]);
            $hasPreviousOpenAssignment = (int) $previousStmt->fetchColumn() > 0;

            if (!$sameAssignment || $hasPreviousOpenAssignment) {
                self::closePreviousAssignments($pdo, (int) $assignment['agent_id'], $assignment['date_debut']);
                $updateAgent = $pdo->prepare(
                    'UPDATE agents
                     SET service_actuel_id = :service_id, fonction_id = :fonction_id
                     WHERE id = :agent_id'
                );
                $updateAgent->execute([
                    ':service_id' => $assignment['service_destination_id'],
                    ':fonction_id' => $assignment['fonction_id'],
                    ':agent_id' => $assignment['agent_id'],
                ]);
                Audit::log('affectation.activate', 'agents', (int) $assignment['agent_id'], [
                    'affectation_id' => $id,
                    'date_debut' => $assignment['date_debut'],
                ]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function closePreviousAssignments(PDO $pdo, int $agentId, string $dateDebut): void
    {
        $stmt = $pdo->prepare(
            'UPDATE affectations
             SET date_fin = DATE_SUB(:date_fin_base, INTERVAL 1 DAY)
             WHERE agent_id = :agent_id AND date_fin IS NULL AND date_debut < :date_debut'
        );
        $stmt->execute([
            ':date_fin_base' => $dateDebut,
            ':agent_id' => $agentId,
            ':date_debut' => $dateDebut,
        ]);
    }
}
