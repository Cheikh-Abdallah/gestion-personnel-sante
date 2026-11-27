<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DateTimeImmutable;
use InvalidArgumentException;
use OutOfBoundsException;
use PDO;
use Throwable;

final class Garde
{
    public const TYPES = ['jour' => 'Jour', 'nuit' => 'Nuit'];
    public const STATUTS = ['planifiee' => 'Planifiée', 'effectuee' => 'Effectuée', 'annulee' => 'Annulée'];

    private const SELECT = 'SELECT g.*, a.matricule, a.nom AS agent_nom, a.prenom AS agent_prenom,
                                   s.nom AS service_nom, CONCAT(u.prenom, " ", u.nom) AS responsable_nom
                            FROM gardes g
                            INNER JOIN agents a ON a.id = g.agent_id
                            INNER JOIN services s ON s.id = g.service_id
                            LEFT JOIN users u ON u.id = g.responsable_user_id';

    public static function all(array $filters = []): array
    {
        $sql = self::SELECT . ' WHERE 1=1';
        $params = [];
        if (!empty($filters['date_from'])) {
            $sql .= ' AND g.date_garde >= :date_from';
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $sql .= ' AND g.date_garde <= :date_to';
            $params[':date_to'] = $filters['date_to'];
        }
        if (!empty($filters['service_id'])) {
            $sql .= ' AND g.service_id = :service_id';
            $params[':service_id'] = (int) $filters['service_id'];
        }
        if (!empty($filters['statut'])) {
            $sql .= ' AND g.statut = :statut';
            $params[':statut'] = $filters['statut'];
        }
        if (!empty($filters['q'])) {
            $sql .= ' AND (a.nom LIKE :q_nom OR a.prenom LIKE :q_prenom OR a.matricule LIKE :q_matricule)';
            $search = '%' . $filters['q'] . '%';
            $params[':q_nom'] = $search;
            $params[':q_prenom'] = $search;
            $params[':q_matricule'] = $search;
        }
        $sql .= ' ORDER BY g.date_garde, g.heure_debut, s.nom, a.nom';
        $stmt = Database::getInstance()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function forAgent(int $agentId, int $limit = 50): array
    {
        $stmt = Database::getInstance()->prepare(
            self::SELECT . ' WHERE g.agent_id = :agent_id
             ORDER BY g.date_garde DESC, g.heure_debut DESC LIMIT :limit'
        );
        $stmt->bindValue(':agent_id', $agentId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getInstance()->prepare(self::SELECT . ' WHERE g.id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function activeAgents(): array
    {
        return Planning::eligibleAgents();
    }

    public static function activeServices(): array
    {
        return Planning::eligibleServices();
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
                throw new InvalidArgumentException('Cet agent n’est pas disponible pour une garde.');
            }
            $serviceStmt = $pdo->prepare(
                'SELECT id FROM services WHERE id = :id AND statut = "actif" AND archived_at IS NULL'
            );
            $serviceStmt->execute([':id' => $data['service_id']]);
            if (!$serviceStmt->fetchColumn()) {
                throw new InvalidArgumentException('Le service choisi est introuvable ou inactif.');
            }
            self::assertNoApprovedLeave($pdo, (int) $data['agent_id'], $data['date_garde']);
            self::assertNoOverlap($pdo, $data, $id);

            $params = [
                ':agent_id' => $data['agent_id'],
                ':service_id' => $data['service_id'],
                ':date_garde' => $data['date_garde'],
                ':heure_debut' => $data['heure_debut'],
                ':heure_fin' => $data['heure_fin'],
                ':type_garde' => $data['type_garde'],
                ':responsable_user_id' => $data['responsable_user_id'],
                ':notes' => $data['notes'] !== '' ? $data['notes'] : null,
            ];
            if ($id === null) {
                $stmt = $pdo->prepare(
                    'INSERT INTO gardes
                     (agent_id, service_id, date_garde, heure_debut, heure_fin, type_garde, responsable_user_id, statut, notes)
                     VALUES (:agent_id, :service_id, :date_garde, :heure_debut, :heure_fin, :type_garde, :responsable_user_id, "planifiee", :notes)'
                );
                $stmt->execute($params);
                $id = (int) $pdo->lastInsertId();
            } else {
                $params[':id'] = $id;
                $stmt = $pdo->prepare(
                    'UPDATE gardes SET agent_id = :agent_id, service_id = :service_id,
                        date_garde = :date_garde, heure_debut = :heure_debut, heure_fin = :heure_fin,
                        type_garde = :type_garde, responsable_user_id = :responsable_user_id, notes = :notes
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

    public static function updateStatus(int $id, string $status): array
    {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT * FROM gardes WHERE id = :id FOR UPDATE');
            $stmt->execute([':id' => $id]);
            $guard = $stmt->fetch();
            if (!$guard) {
                throw new OutOfBoundsException('Garde introuvable.');
            }
            if (!isset(self::STATUTS[$status])) {
                throw new InvalidArgumentException('Statut de garde invalide.');
            }
            if ($guard['statut'] === 'annulee' && $status !== 'annulee') {
                throw new InvalidArgumentException('Une garde annulée ne peut pas être réactivée.');
            }
            if ($status === 'effectuee' && $guard['date_garde'] > date('Y-m-d')) {
                throw new InvalidArgumentException('Une garde future ne peut pas être marquée comme effectuée.');
            }
            $pdo->prepare('UPDATE gardes SET statut = :status WHERE id = :id')
                ->execute([':status' => $status, ':id' => $id]);
            $pdo->commit();
            return $guard;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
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

    private static function assertNoOverlap(PDO $pdo, array $data, ?int $ignoreId): void
    {
        $candidate = self::timeRange($data['date_garde'], $data['heure_debut'], $data['heure_fin']);
        $from = (new DateTimeImmutable($data['date_garde']))->modify('-1 day')->format('Y-m-d');
        $to = (new DateTimeImmutable($data['date_garde']))->modify('+1 day')->format('Y-m-d');

        $sql = 'SELECT id, date_garde, heure_debut, heure_fin
                FROM gardes
                WHERE agent_id = :agent_id AND statut <> "annulee"
                  AND date_garde BETWEEN :date_from AND :date_to';
        $params = [
            ':agent_id' => $data['agent_id'],
            ':date_from' => $from,
            ':date_to' => $to,
        ];
        if ($ignoreId !== null) {
            $sql .= ' AND id <> :ignore_id';
            $params[':ignore_id'] = $ignoreId;
        }
        $guards = $pdo->prepare($sql . ' FOR UPDATE');
        $guards->execute($params);
        foreach ($guards->fetchAll() as $guard) {
            if (self::rangesOverlap($candidate, self::timeRange(
                $guard['date_garde'],
                $guard['heure_debut'],
                $guard['heure_fin']
            ))) {
                throw new InvalidArgumentException('L’agent a déjà une garde qui chevauche cette période.');
            }
        }

        $sameTypeSql = 'SELECT id FROM gardes
                        WHERE agent_id = :agent_id AND date_garde = :date_garde
                          AND type_garde = :type_garde';
        $sameTypeParams = [
            ':agent_id' => $data['agent_id'],
            ':date_garde' => $data['date_garde'],
            ':type_garde' => $data['type_garde'],
        ];
        if ($ignoreId !== null) {
            $sameTypeSql .= ' AND id <> :ignore_id';
            $sameTypeParams[':ignore_id'] = $ignoreId;
        }
        $sameTypeStmt = $pdo->prepare($sameTypeSql . ' LIMIT 1 FOR UPDATE');
        $sameTypeStmt->execute($sameTypeParams);
        if ($sameTypeStmt->fetchColumn()) {
            throw new InvalidArgumentException('Cet agent a déjà une garde de ce type à cette date.');
        }

        $plans = $pdo->prepare(
            'SELECT p.date_planning, h.heure_debut, h.heure_fin, h.type
             FROM plannings p
             INNER JOIN horaires h ON h.id = p.horaire_id
             WHERE p.agent_id = :agent_id
               AND p.date_planning BETWEEN :date_from AND :date_to
             FOR UPDATE'
        );
        $plans->execute([
            ':agent_id' => $data['agent_id'],
            ':date_from' => $from,
            ':date_to' => $to,
        ]);
        foreach ($plans->fetchAll() as $plan) {
            if ($plan['type'] === 'repos') {
                continue;
            }
            if (self::rangesOverlap($candidate, self::timeRange(
                $plan['date_planning'],
                $plan['heure_debut'],
                $plan['heure_fin']
            ))) {
                throw new InvalidArgumentException('L’agent a déjà un planning qui chevauche cette garde.');
            }
        }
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
