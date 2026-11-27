<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class Agent
{
    public const STATUTS = ['actif', 'suspendu', 'conge', 'inactif', 'archive'];
    public const TYPES_CONTRAT = ['titulaire', 'contractuel', 'vacataire', 'stagiaire', 'autre'];

    public static function all(array $filters = []): array
    {
        $sql = 'SELECT a.*,
                       c.libelle AS categorie_libelle,
                       f.libelle AS fonction_libelle,
                       s.nom AS service_nom
                FROM agents a
                LEFT JOIN categories_professionnelles c ON c.id = a.categorie_id
                LEFT JOIN fonctions f ON f.id = a.fonction_id
                LEFT JOIN services s ON s.id = a.service_actuel_id
                WHERE 1=1';

        $params = [];

        if (!empty($filters['q'])) {
            $sql .= ' AND (a.nom LIKE :q OR a.prenom LIKE :q OR a.matricule LIKE :q OR a.email LIKE :q)';
            $params[':q'] = '%' . $filters['q'] . '%';
        }
        if (!empty($filters['service_id'])) {
            $sql .= ' AND a.service_actuel_id = :sid';
            $params[':sid'] = (int) $filters['service_id'];
        }
        if (!empty($filters['categorie_id'])) {
            $sql .= ' AND a.categorie_id = :cid';
            $params[':cid'] = (int) $filters['categorie_id'];
        }
        if (!empty($filters['fonction_id'])) {
            $sql .= ' AND a.fonction_id = :fid';
            $params[':fid'] = (int) $filters['fonction_id'];
        }
        if (!empty($filters['statut'])) {
            $sql .= ' AND a.statut = :st';
            $params[':st'] = $filters['statut'];
        }
        if (empty($filters['include_archived'])) {
            $sql .= ' AND a.archived_at IS NULL';
        }

        $sql .= ' ORDER BY a.nom ASC, a.prenom ASC';

        $stmt = Database::getInstance()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT a.*,
                    c.libelle AS categorie_libelle,
                    f.libelle AS fonction_libelle,
                    s.nom AS service_nom
             FROM agents a
             LEFT JOIN categories_professionnelles c ON c.id = a.categorie_id
             LEFT JOIN fonctions f ON f.id = a.fonction_id
             LEFT JOIN services s ON s.id = a.service_actuel_id
             WHERE a.id = :id'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function findByMatricule(string $matricule): ?array
    {
        $stmt = Database::getInstance()->prepare('SELECT * FROM agents WHERE matricule = :m');
        $stmt->execute([':m' => $matricule]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Génère un matricule unique au format AG-YYYY-NNNN
     * (ex: AG-2026-0001)
     */
    public static function generateMatricule(): string
    {
        $year = date('Y');
        $pdo = Database::getInstance();

        // Verrouille la ligne pour éviter les collisions en cas de concurrence
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM agents WHERE matricule LIKE :prefix'
        );
        $stmt->execute([':prefix' => "AG-{$year}-%"]);
        $count = (int) $stmt->fetchColumn() + 1;

        // Boucle de sécurité en cas de collision (rétention)
        do {
            $matricule = sprintf('AG-%d-%04d', $year, $count);
            $exists = self::findByMatricule($matricule);
            $count++;
        } while ($exists);

        return $matricule;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO agents (
                matricule, photo, nom, prenom, date_naissance, lieu_naissance,
                sexe, nationalite, adresse, telephone, email,
                contact_urgence_nom, contact_urgence_tel,
                categorie_id, fonction_id, specialite, service_actuel_id,
                type_contrat, date_recrutement, date_prise_fonction,
                matricule_externe, numero_inscription_pro, statut,
                date_debut_contrat, date_fin_contrat, situation_administrative
             ) VALUES (
                :matricule, :photo, :nom, :prenom, :date_naissance, :lieu_naissance,
                :sexe, :nationalite, :adresse, :telephone, :email,
                :contact_urgence_nom, :contact_urgence_tel,
                :categorie_id, :fonction_id, :specialite, :service_actuel_id,
                :type_contrat, :date_recrutement, :date_prise_fonction,
                :matricule_externe, :numero_inscription_pro, :statut,
                :date_debut_contrat, :date_fin_contrat, :situation_administrative
             )'
        );

        $stmt->execute([
            ':matricule'                => $data['matricule'],
            ':photo'                    => $data['photo'] ?? null,
            ':nom'                      => $data['nom'],
            ':prenom'                   => $data['prenom'],
            ':date_naissance'           => $data['date_naissance'] ?: null,
            ':lieu_naissance'           => $data['lieu_naissance'] ?: null,
            ':sexe'                     => $data['sexe'] ?: null,
            ':nationalite'              => $data['nationalite'] ?: null,
            ':adresse'                  => $data['adresse'] ?: null,
            ':telephone'                => $data['telephone'] ?: null,
            ':email'                    => $data['email'] ?: null,
            ':contact_urgence_nom'      => $data['contact_urgence_nom'] ?: null,
            ':contact_urgence_tel'      => $data['contact_urgence_tel'] ?: null,
            ':categorie_id'             => $data['categorie_id'] ?: null,
            ':fonction_id'              => $data['fonction_id'] ?: null,
            ':specialite'               => $data['specialite'] ?: null,
            ':service_actuel_id'        => $data['service_actuel_id'] ?: null,
            ':type_contrat'             => $data['type_contrat'] ?: null,
            ':date_recrutement'         => $data['date_recrutement'] ?: null,
            ':date_prise_fonction'      => $data['date_prise_fonction'] ?: null,
            ':matricule_externe'        => $data['matricule_externe'] ?: null,
            ':numero_inscription_pro'   => $data['numero_inscription_pro'] ?: null,
            ':statut'                   => $data['statut'] ?? 'actif',
            ':date_debut_contrat'       => $data['date_debut_contrat'] ?: null,
            ':date_fin_contrat'         => $data['date_fin_contrat'] ?: null,
            ':situation_administrative' => $data['situation_administrative'] ?: null,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::getInstance()->prepare(
            'UPDATE agents SET
                photo = :photo, nom = :nom, prenom = :prenom,
                date_naissance = :date_naissance, lieu_naissance = :lieu_naissance,
                sexe = :sexe, nationalite = :nationalite, adresse = :adresse,
                telephone = :telephone, email = :email,
                contact_urgence_nom = :contact_urgence_nom, contact_urgence_tel = :contact_urgence_tel,
                categorie_id = :categorie_id, fonction_id = :fonction_id,
                specialite = :specialite, service_actuel_id = :service_actuel_id,
                type_contrat = :type_contrat, date_recrutement = :date_recrutement,
                date_prise_fonction = :date_prise_fonction,
                matricule_externe = :matricule_externe,
                numero_inscription_pro = :numero_inscription_pro,
                statut = :statut,
                date_debut_contrat = :date_debut_contrat,
                date_fin_contrat = :date_fin_contrat,
                situation_administrative = :situation_administrative
             WHERE id = :id'
        );

        $stmt->execute([
            ':id'                       => $id,
            ':photo'                    => $data['photo'] ?? null,
            ':nom'                      => $data['nom'],
            ':prenom'                   => $data['prenom'],
            ':date_naissance'           => $data['date_naissance'] ?: null,
            ':lieu_naissance'           => $data['lieu_naissance'] ?: null,
            ':sexe'                     => $data['sexe'] ?: null,
            ':nationalite'              => $data['nationalite'] ?: null,
            ':adresse'                  => $data['adresse'] ?: null,
            ':telephone'                => $data['telephone'] ?: null,
            ':email'                    => $data['email'] ?: null,
            ':contact_urgence_nom'      => $data['contact_urgence_nom'] ?: null,
            ':contact_urgence_tel'      => $data['contact_urgence_tel'] ?: null,
            ':categorie_id'             => $data['categorie_id'] ?: null,
            ':fonction_id'              => $data['fonction_id'] ?: null,
            ':specialite'               => $data['specialite'] ?: null,
            ':service_actuel_id'        => $data['service_actuel_id'] ?: null,
            ':type_contrat'             => $data['type_contrat'] ?: null,
            ':date_recrutement'         => $data['date_recrutement'] ?: null,
            ':date_prise_fonction'      => $data['date_prise_fonction'] ?: null,
            ':matricule_externe'        => $data['matricule_externe'] ?: null,
            ':numero_inscription_pro'   => $data['numero_inscription_pro'] ?: null,
            ':statut'                   => $data['statut'] ?? 'actif',
            ':date_debut_contrat'       => $data['date_debut_contrat'] ?: null,
            ':date_fin_contrat'         => $data['date_fin_contrat'] ?: null,
            ':situation_administrative' => $data['situation_administrative'] ?: null,
        ]);
    }

    public static function archive(int $id): void
    {
        Database::getInstance()
            ->prepare('UPDATE agents SET archived_at = NOW(), statut = "archive" WHERE id = :id')
            ->execute([':id' => $id]);
    }

    public static function reactivate(int $id): void
    {
        Database::getInstance()
            ->prepare('UPDATE agents SET archived_at = NULL, statut = "actif" WHERE id = :id')
            ->execute([':id' => $id]);
    }

    public static function countsByStatut(): array
    {
        $rows = Database::getInstance()
            ->query('SELECT statut, COUNT(*) AS n FROM agents WHERE archived_at IS NULL GROUP BY statut')
            ->fetchAll();
        $result = array_fill_keys(self::STATUTS, 0);
        foreach ($rows as $r) {
            $result[$r['statut']] = (int) $r['n'];
        }
        return $result;
    }
}