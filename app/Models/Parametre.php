<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use InvalidArgumentException;
use OutOfBoundsException;
use Throwable;

final class Parametre
{
    private const GENERAL = [
        'nom' => ['cle' => 'etablissement.nom', 'description' => 'Nom affiché de l’établissement'],
        'email' => ['cle' => 'etablissement.email', 'description' => 'Adresse e-mail de contact'],
        'telephone' => ['cle' => 'etablissement.telephone', 'description' => 'Téléphone de contact'],
        'adresse' => ['cle' => 'etablissement.adresse', 'description' => 'Adresse postale'],
    ];

    public static function general(): array
    {
        $stmt = Database::getInstance()->query(
            'SELECT cle, valeur FROM parametres
             WHERE cle IN ("etablissement.nom", "etablissement.email",
                           "etablissement.telephone", "etablissement.adresse")'
        );
        $values = [];
        foreach ($stmt->fetchAll() as $row) {
            $values[$row['cle']] = $row['valeur'];
        }

        $result = [];
        foreach (self::GENERAL as $field => $setting) {
            $result[$field] = $values[$setting['cle']] ?? '';
        }

        return $result;
    }

    public static function get(string $key, string $default = ''): string
    {
        $stmt = Database::getInstance()->prepare('SELECT valeur FROM parametres WHERE cle = :cle');
        $stmt->execute([':cle' => $key]);
        $value = $stmt->fetchColumn();

        return $value === false || trim((string) $value) === '' ? $default : (string) $value;
    }

    public static function saveGeneral(array $data): void
    {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO parametres (cle, valeur, description)
                 VALUES (:cle, :valeur, :description)
                 ON DUPLICATE KEY UPDATE valeur = VALUES(valeur), description = VALUES(description)'
            );
            foreach (self::GENERAL as $field => $setting) {
                $stmt->execute([
                    ':cle' => $setting['cle'],
                    ':valeur' => $data[$field],
                    ':description' => $setting['description'],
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

    public static function holidays(): array
    {
        return Database::getInstance()->query(
            'SELECT id, date_ferie, libelle, recurrent
             FROM jours_feries
             ORDER BY recurrent DESC, DATE_FORMAT(date_ferie, "%m-%d"), date_ferie'
        )->fetchAll();
    }

    public static function findHoliday(int $id): ?array
    {
        $stmt = Database::getInstance()->prepare(
            'SELECT id, date_ferie, libelle, recurrent FROM jours_feries WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);

        return $stmt->fetch() ?: null;
    }

    public static function saveHoliday(array $data, ?int $id = null): int
    {
        $pdo = Database::getInstance();
        $pdo->beginTransaction();
        try {
            if ($id !== null) {
                $lock = $pdo->prepare('SELECT id FROM jours_feries WHERE id = :id FOR UPDATE');
                $lock->execute([':id' => $id]);
                if (!$lock->fetchColumn()) {
                    throw new OutOfBoundsException('Jour férié introuvable.');
                }
            }

            $sql = 'SELECT id FROM jours_feries WHERE date_ferie = :date_ferie';
            $params = [':date_ferie' => $data['date_ferie']];
            if ($id !== null) {
                $sql .= ' AND id <> :id';
                $params[':id'] = $id;
            }
            $duplicate = $pdo->prepare($sql . ' LIMIT 1 FOR UPDATE');
            $duplicate->execute($params);
            if ($duplicate->fetchColumn()) {
                throw new InvalidArgumentException('Un jour férié existe déjà à cette date.');
            }

            if ($id === null) {
                $stmt = $pdo->prepare(
                    'INSERT INTO jours_feries (date_ferie, libelle, recurrent)
                     VALUES (:date_ferie, :libelle, :recurrent)'
                );
                $stmt->execute([
                    ':date_ferie' => $data['date_ferie'],
                    ':libelle' => $data['libelle'],
                    ':recurrent' => $data['recurrent'],
                ]);
                $id = (int) $pdo->lastInsertId();
            } else {
                $pdo->prepare(
                    'UPDATE jours_feries
                     SET date_ferie = :date_ferie, libelle = :libelle, recurrent = :recurrent
                     WHERE id = :id'
                )->execute([
                    ':date_ferie' => $data['date_ferie'],
                    ':libelle' => $data['libelle'],
                    ':recurrent' => $data['recurrent'],
                    ':id' => $id,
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

    public static function deleteHoliday(int $id): void
    {
        $stmt = Database::getInstance()->prepare('DELETE FROM jours_feries WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
