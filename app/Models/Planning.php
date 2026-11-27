<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DateTimeImmutable;
use InvalidArgumentException;
use OutOfBoundsException;
use PDO;
use Throwable;

final class Planning
{
    private const SELECT = 'SELECT p.*, a.matricule, a.nom AS agent_nom, a.prenom AS agent_prenom,
                                   s.nom AS service_nom, h.code AS horaire_code,
                                   h.libelle AS horaire_libelle, h.heure_debut, h.heure_fin,
                                   h.type AS horaire_type, h.duree_heures
                            FROM plannings p
                            INNER JOIN agents a ON a.id = p.agent_id
                            INNER JOIN services s ON s.id = p.service_id
                            INNER JOIN horaires h ON h.id = p.horaire_id';

    public static function all(array $filters = []): array
    {
        $sql = self::SELECT . ' WHERE 1=1';
        $params = [];
        if (!empty($filters['date_from'])) {
            $sql .= ' AND p.date_planning >= :date_from';
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $sql .= ' AND p.date_planning <= :date_to';
            $params[':date_to'] = $filters['date_to'];
        }
        if (!empty($filters['service_id'])) {
            $sql .= ' AND p.service_id = :service_id';
            $params[':service_id'] = (int) $filters['service_id'];
        }
        if (!empty($filters['q'])) {
            $sql .= ' AND (a.nom LIKE :q_nom OR a.prenom LIKE :q_prenom OR a.matricule LIKE :q_matricule)';
            $search = '%' . $filters['q'] . '%';
            $params[':q_nom'] = $search;
            $params[':q_prenom'] = $search;
            $params[':q_matricule'] = $search;
        }
        $sql .= ' ORDER BY p.date_planning, s.nom, a.nom, h.heure_debut';
        $stmt = Database::getInstance()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function forAgent(int $agentId, int $limit = 50): array
    {
        $stmt = Database::getInstance()->prepare(
            self::SELECT . ' WHERE p.agent_id = :agent_id
             ORDER BY p.date_planning DESC, h.heure_debut DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':agent_id', $agentId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getInstance()->prepare(self::SELECT . ' WHERE p.id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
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

    public static function eligibleServices(): array
    {
        return Database::getInstance()->query(
            'SELECT id, code, nom FROM services
             WHERE statut = "actif" AND archived_at IS NULL ORDER BY nom'
        )->fetchAll();
    }

    public static function activeHours(): array
    {
        return Database::getInstance()->query(
            'SELECT id, code, libelle, heure_debut, heure_fin, duree_heures, type
             FROM horaires WHERE statut = "actif" ORDER BY heure_debut'
        )->fetchAll();
    }

    public static function save(array $data, ?int $id = null): int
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
                throw new InvalidArgumentException('Cet agent n’est pas disponible pour un planning.');
            }

            self::assertActiveReference($pdo, 'services', (int) $data['service_id'], 'Le service sélectionné est indisponible.');
            self::assertActiveReference($pdo, 'horaires', (int) $data['horaire_id'], 'L’horaire sélectionné est indisponible.');
            self::assertNoApprovedLeave($pdo, (int) $data['agent_id'], $data['date_planning']);
            self::assertUniquePlanning($pdo, $data, $id);
            self::assertNoOverlap($pdo, $data, $id);

            $params = [
                ':agent_id' => $data['agent_id'],
                ':service_id' => $data['service_id'],
                ':horaire_id' => $data['horaire_id'],
                ':date_planning' => $data['date_planning'],
                ':equipe' => $data['equipe'] !== '' ? $data['equipe'] : null,
                ':notes' => $data['notes'] !== '' ? $data['notes'] : null,
                ':created_by_user_id' => $data['created_by_user_id'],
            ];
            if ($id === null) {
                $stmt = $pdo->prepare(
                    'INSERT INTO plannings
                     (agent_id, service_id, horaire_id, date_planning, equipe, notes, created_by_user_id)
                     VALUES (:agent_id, :service_id, :horaire_id, :date_planning, :equipe, :notes, :created_by_user_id)'
                );
                $stmt->execute($params);
                $id = (int) $pdo->lastInsertId();
            } else {
                $params[':id'] = $id;
                $stmt = $pdo->prepare(
                    'UPDATE plannings
                     SET agent_id = :agent_id, service_id = :service_id, horaire_id = :horaire_id,
                         date_planning = :date_planning, equipe = :equipe, notes = :notes
                     WHERE id = :id'
                );
                $stmt->execute($params);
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

    public static function delete(int $id): void
    {
        $stmt = Database::getInstance()->prepare('DELETE FROM plannings WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    private static function assertActiveReference(PDO $pdo, string $table, int $id, string $message): void
    {
        $sql = $table === 'services'
            ? 'SELECT id FROM services WHERE id = :id AND statut = "actif" AND archived_at IS NULL'
            : 'SELECT id FROM horaires WHERE id = :id AND statut = "actif"';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetchColumn()) {
            throw new InvalidArgumentException($message);
        }
    }

    private static function assertNoApprovedLeave(PDO $pdo, int $agentId, string $date): void
    {
        $stmt = $pdo->prepare(
            'SELECT id FROM demandes_conges
             WHERE agent_id = :agent_id AND statut = "approuvee"
               AND date_debut <= :date_to AND date_fin >= :date_from
             LIMIT 1'
        );
        $stmt->execute([':agent_id' => $agentId, ':date_to' => $date, ':date_from' => $date]);
        if ($stmt->fetchColumn()) {
            throw new InvalidArgumentException('Un congé approuvé existe déjà pour cet agent à cette date.');
        }
    }

    private static function assertUniquePlanning(PDO $pdo, array $data, ?int $ignoreId): void
    {
        $sql = 'SELECT id FROM plannings
                WHERE agent_id = :agent_id AND date_planning = :date_planning
                  AND horaire_id = :horaire_id';
        $params = [
            ':agent_id' => $data['agent_id'],
            ':date_planning' => $data['date_planning'],
            ':horaire_id' => $data['horaire_id'],
        ];
        if ($ignoreId !== null) {
            $sql .= ' AND id <> :ignore_id';
            $params[':ignore_id'] = $ignoreId;
        }
        $stmt = $pdo->prepare($sql . ' LIMIT 1 FOR UPDATE');
        $stmt->execute($params);
        if ($stmt->fetchColumn()) {
            throw new InvalidArgumentException('Cet horaire est déjà enregistré pour cet agent à cette date.');
        }
    }

    private static function assertNoOverlap(PDO $pdo, array $data, ?int $ignoreId): void
    {
        $stmt = $pdo->prepare(
            'SELECT p.id, p.date_planning, h.heure_debut, h.heure_fin, h.type
             FROM plannings p
             INNER JOIN horaires h ON h.id = p.horaire_id
             WHERE p.agent_id = :agent_id
               AND p.date_planning BETWEEN :date_from AND :date_to
             FOR UPDATE'
        );
        $stmt->execute([
            ':agent_id' => $data['agent_id'],
            ':date_from' => (new DateTimeImmutable($data['date_planning']))->modify('-1 day')->format('Y-m-d'),
            ':date_to' => (new DateTimeImmutable($data['date_planning']))->modify('+1 day')->format('Y-m-d'),
        ]);
        $current = self::activeHoursRow($pdo, (int) $data['horaire_id']);
        if ($current['type'] !== 'repos') {
            $candidate = self::timeRange($data['date_planning'], $current['heure_debut'], $current['heure_fin']);
            foreach ($stmt->fetchAll() as $existing) {
                if ($ignoreId !== null && (int) $existing['id'] === $ignoreId) {
                    continue;
                }
                if ($existing['type'] === 'repos') {
                    continue;
                }
                if (self::rangesOverlap($candidate, self::timeRange(
                    $existing['date_planning'] ?? $data['date_planning'],
                    $existing['heure_debut'],
                    $existing['heure_fin']
                ))) {
                    throw new InvalidArgumentException('L’agent a déjà un planning qui chevauche cet horaire.');
                }
            }
        }

        $guards = $pdo->prepare(
            'SELECT date_garde, heure_debut, heure_fin
             FROM gardes
             WHERE agent_id = :agent_id AND statut <> "annulee"
               AND date_garde BETWEEN DATE_SUB(:date_from, INTERVAL 1 DAY) AND DATE_ADD(:date_to, INTERVAL 1 DAY)'
        );
        $guards->execute([
            ':agent_id' => $data['agent_id'],
            ':date_from' => $data['date_planning'],
            ':date_to' => $data['date_planning'],
        ]);
        if ($current['type'] !== 'repos') {
            $candidate = self::timeRange($data['date_planning'], $current['heure_debut'], $current['heure_fin']);
            foreach ($guards->fetchAll() as $guard) {
                if (self::rangesOverlap($candidate, self::timeRange(
                    $guard['date_garde'],
                    $guard['heure_debut'],
                    $guard['heure_fin']
                ))) {
                    throw new InvalidArgumentException('L’agent a déjà une garde qui chevauche cet horaire.');
                }
            }
        }
    }

    private static function activeHoursRow(PDO $pdo, int $id): array
    {
        $stmt = $pdo->prepare('SELECT heure_debut, heure_fin, type FROM horaires WHERE id = :id AND statut = "actif"');
        $stmt->execute([':id' => $id]);
        $hour = $stmt->fetch();
        if (!$hour) {
            throw new InvalidArgumentException('L’horaire sélectionné est indisponible.');
        }
        return $hour;
    }

    private static function timeRange(string $date, string $start, string $end): array
    {
        $from = new DateTimeImmutable($date . ' ' . $start);
        $to = new DateTimeImmutable($date . ' ' . $end);
        if ($to <= $from) {
            $to = $to->modify('+1 day');
        }
        return [$from->getTimestamp(), $to->getTimestamp()];
    }

    private static function rangesOverlap(array $a, array $b): bool
    {
        return $a[0] < $b[1] && $b[0] < $a[1];
    }
}
