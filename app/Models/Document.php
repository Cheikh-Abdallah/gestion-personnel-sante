<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Document
{
    public const TYPES = [
        'contrat'          => 'Contrat de travail',
        'diplome'          => 'Diplôme',
        'attestation'      => 'Attestation',
        'decision'         => 'Décision d\'affectation',
        'arrete'           => 'Arrêté',
        'cv'               => 'CV',
        'piece_identite'   => 'Pièce d\'identité',
        'autre'            => 'Autre',
    ];

    public static function byAgent(int $agentId): array
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT d.*, CONCAT(u.prenom, " ", u.nom) AS uploade_par
             FROM documents_agents d
             LEFT JOIN users u ON u.id = d.uploaded_by_user_id
             WHERE d.agent_id = :aid
             ORDER BY d.created_at DESC'
        );
        $stmt->execute([':aid' => $agentId]);
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getInstance()->prepare('SELECT * FROM documents_agents WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO documents_agents 
             (agent_id, type_document, titre, chemin_fichier, mime_type, taille_octets, uploaded_by_user_id)
             VALUES (:aid, :type, :titre, :chemin, :mime, :taille, :uploader)'
        );
        $stmt->execute([
            ':aid'      => $data['agent_id'],
            ':type'     => $data['type_document'],
            ':titre'    => $data['titre'],
            ':chemin'   => $data['chemin_fichier'],
            ':mime'     => $data['mime_type'] ?? null,
            ':taille'   => $data['taille_octets'] ?? null,
            ':uploader' => $data['uploaded_by_user_id'] ?? null,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function delete(int $id): void
    {
        $doc = self::find($id);
        if ($doc && is_file(dirname(__DIR__, 2) . '/public/' . ltrim($doc['chemin_fichier'], '/'))) {
            @unlink(dirname(__DIR__, 2) . '/public/' . ltrim($doc['chemin_fichier'], '/'));
        }
        Database::getInstance()->prepare('DELETE FROM documents_agents WHERE id = :id')
            ->execute([':id' => $id]);
    }
}