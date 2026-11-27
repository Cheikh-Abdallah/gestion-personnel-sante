<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Affectation;
use App\Models\Agent;
use App\Models\Conge;
use App\Models\Garde;
use App\Models\Planning;
use App\Models\Presence;
use DateTimeImmutable;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PDO;
use Throwable;

final class ExcelImportService
{
    private const MAX_ROWS = 2500;

    private const SHEETS = [
        'Services' => [
            'key' => 'services',
            'headers' => ['Code', 'Nom', 'Description', 'Localisation', 'Statut'],
        ],
        'Catégories' => [
            'key' => 'categories',
            'headers' => ['Code', 'Libellé', 'Description', 'Statut'],
        ],
        'Fonctions' => [
            'key' => 'fonctions',
            'headers' => ['Code', 'Libellé', 'Description', 'Code catégorie', 'Statut'],
        ],
        'Agents' => [
            'key' => 'agents',
            'headers' => [
                'Matricule', 'Nom', 'Prénom', 'Date de naissance', 'Lieu de naissance',
                'Sexe (M/F/autre)', 'Nationalité', 'Adresse', 'Téléphone', 'E-mail',
                'Contact urgence - nom', 'Contact urgence - téléphone',
                'Code catégorie', 'Code fonction', 'Spécialité', 'Code service',
                'Type contrat (titulaire/contractuel/vacataire/stagiaire/autre)',
                'Date recrutement', 'Date prise de fonction', 'Matricule externe',
                'Numéro inscription professionnelle', 'Statut (actif/suspendu/conge/inactif)',
                'Début contrat', 'Fin contrat', 'Situation administrative',
            ],
        ],
        'Affectations' => [
            'key' => 'affectations',
            'headers' => ['Matricule agent', 'Code service destination', 'Code fonction', 'Date de début', 'Motif', 'Référence décision'],
        ],
        'Présences' => [
            'key' => 'presences',
            'headers' => ['Matricule agent', 'Date', 'Statut', 'Code service', 'Heure arrivée', 'Heure départ', 'Minutes de retard', 'Code type absence', 'Justification'],
        ],
        'Soldes congés' => [
            'key' => 'balances',
            'headers' => ['Matricule agent', 'Code type congé', 'Année', 'Jours acquis', 'Jours reportés', 'Jours déjà pris'],
        ],
        'Demandes congés' => [
            'key' => 'conges',
            'headers' => ['Matricule agent', 'Code type congé', 'Date de début', 'Date de fin', 'Motif'],
        ],
        'Plannings' => [
            'key' => 'plannings',
            'headers' => ['Matricule agent', 'Code service', 'Code horaire', 'Date', 'Équipe', 'Notes'],
        ],
        'Gardes' => [
            'key' => 'gardes',
            'headers' => ['Matricule agent', 'Code service', 'Date', 'Heure début', 'Heure fin', 'Type (jour/nuit)', 'Notes'],
        ],
    ];

    public static function modules(): array
    {
        $modules = [];
        foreach (self::SHEETS as $name => $definition) {
            $modules[] = [
                'key' => $definition['key'],
                'title' => $name,
                'headers' => $definition['headers'],
            ];
        }

        return $modules;
    }

    public static function getModule(string $key): ?array
    {
        foreach (self::modules() as $module) {
            if ($module['key'] === $key) {
                return $module;
            }
        }

        return null;
    }

    public static function createTemplate(string $moduleKey): Spreadsheet
    {
        $module = self::getModule($moduleKey);
        if ($module === null) {
            throw new InvalidArgumentException('Module d’import inconnu.');
        }

        $book = new Spreadsheet();
        $instructions = $book->getActiveSheet();
        $instructions->setTitle('Lisez-moi');
        $instructions->fromArray([
            ['MODÈLE D’IMPORT — ' . mb_strtoupper($module['title'])],
            ['Ce classeur est réservé à l’import des données du module « ' . $module['title'] . ' ». Ne modifiez pas le nom de la feuille ni sa première ligne.'],
            ['Import en deux temps : téléversement et prévisualisation, puis confirmation. Les lignes en doublon sont ignorées, jamais remplacées.'],
            ['Les codes et matricules sont des identifiants. Formatez ces colonnes en Texte pour préserver les zéros en tête.'],
            ['Les dates acceptées sont AAAA-MM-JJ ou JJ/MM/AAAA. Les heures sont au format HH:MM.'],
            ['Les valeurs d’énumération doivent être les codes indiqués dans les en-têtes (par exemple actif, present, nuit).'],
            ['Les références par code ou matricule doivent déjà exister dans le logiciel. Les imports de catégories, services et fonctions doivent précéder les modules qui les référencent.'],
            ['Les demandes de congés importées sont futures et restent en attente. Les types exigeant un justificatif doivent être saisis depuis le module Congés avec leur pièce jointe.'],
            ['Les soldes sont importés tels quels ; les jours déjà pris correspondent à l’historique antérieur non importé comme demandes.'],
            ['Une ligne avec une erreur ne sera pas importée. Corrigez le fichier et relancez un aperçu ; les lignes existantes seront signalées comme doublons.'],
        ], null, 'A1');
        $instructions->getColumnDimension('A')->setWidth(125);
        $instructions->getStyle('A1:A10')->getAlignment()->setWrapText(true);
        $instructions->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB('123B5D');
        $instructions->getRowDimension(1)->setRowHeight(28);

        $sheet = $book->createSheet();
        $sheet->setTitle($module['title']);
        $sheet->fromArray($module['headers'], null, 'A1');
        $lastColumn = Coordinate::stringFromColumnIndex(count($module['headers']));
        $sheet->getStyle('A1:' . $lastColumn . '1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:' . $lastColumn . '1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('123B5D');
        $sheet->getStyle('A1:' . $lastColumn . '1')->getAlignment()->setWrapText(true);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:' . $lastColumn . '1');
        foreach (range(1, count($module['headers'])) as $column) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($column))->setWidth(24);
        }

        foreach ($module['headers'] as $index => $header) {
            if (stripos($header, 'code') !== false || stripos($header, 'matricule') !== false) {
                $column = Coordinate::stringFromColumnIndex($index + 1);
                $sheet->getStyle($column . '2:' . $column . (self::MAX_ROWS + 1))
                    ->getNumberFormat()->setFormatCode('@');
            }
        }
        $book->setActiveSheetIndex(0);

        return $book;
    }

    public static function preview(string $path, string $moduleKey): array
    {
        $module = self::getModule($moduleKey);
        if ($module === null) {
            throw new InvalidArgumentException('Module d’import inconnu.');
        }
        $records = self::readWorkbook($path, $moduleKey);
        $maps = self::loadMaps();
        $seen = self::loadDuplicateKeys();
        $results = [];
        $rowCount = 0;

        foreach ($records[$moduleKey] as $record) {
            if (++$rowCount > self::MAX_ROWS) {
                throw new InvalidArgumentException('Le fichier dépasse la limite de ' . self::MAX_ROWS . ' lignes de données.');
            }
            $result = self::validateRow($moduleKey, $record['data'], $maps, $seen);
            $results[] = [
                'sheet' => $module['title'],
                'row' => $record['row'],
                'state' => $result['state'],
                'message' => $result['message'],
                'identity' => self::identity($moduleKey, $record['data']),
                'details' => self::describe($moduleKey, $record['data']),
            ];
            if ($result['state'] === 'ready') {
                self::rememberRow($moduleKey, $record['data'], $maps, $seen);
            }
        }

        $counts = ['ready' => 0, 'duplicate' => 0, 'error' => 0];
        foreach ($results as $result) {
            $counts[$result['state']]++;
        }

        return ['rows' => $results, 'counts' => $counts];
    }

    public static function import(string $path, string $moduleKey, int $userId): array
    {
        $module = self::getModule($moduleKey);
        if ($module === null) {
            throw new InvalidArgumentException('Module d’import inconnu.');
        }
        $records = self::readWorkbook($path, $moduleKey);
        $preview = self::preview($path, $moduleKey);
        $readyByRow = [];
        foreach ($preview['rows'] as $row) {
            if ($row['state'] === 'ready') {
                $readyByRow[$row['row']] = true;
            }
        }

        $maps = self::loadMaps();
        $seen = self::loadDuplicateKeys();
        $results = [];
        $counts = ['imported' => 0, 'duplicate' => 0, 'error' => 0];
        $sheetRows = $records[$moduleKey];
        if ($moduleKey === 'affectations') {
            usort($sheetRows, static function (array $a, array $b): int {
                $dateA = self::normalizeDate($a['data']['Date de début']) ?? '';
                $dateB = self::normalizeDate($b['data']['Date de début']) ?? '';
                return [strtoupper((string) $a['data']['Matricule agent']), $dateA]
                    <=> [strtoupper((string) $b['data']['Matricule agent']), $dateB];
            });
        }
        foreach ($sheetRows as $record) {
            $rowNumber = $record['row'];
            $prior = self::findPreviewRow($preview['rows'], $module['title'], $rowNumber);
            if (!isset($readyByRow[$rowNumber])) {
                $state = $prior['state'] ?? 'error';
                $counts[$state === 'duplicate' ? 'duplicate' : 'error']++;
                $results[] = $prior ?? [
                    'sheet' => $module['title'],
                    'row' => $rowNumber,
                    'state' => 'error',
                    'message' => 'Ligne non validée à l’aperçu.',
                    'identity' => self::identity($moduleKey, $record['data']),
                    'details' => self::describe($moduleKey, $record['data']),
                ];
                continue;
            }

            $validation = self::validateRow($moduleKey, $record['data'], $maps, $seen);
            if ($validation['state'] !== 'ready') {
                $counts[$validation['state'] === 'duplicate' ? 'duplicate' : 'error']++;
                $results[] = [
                    'sheet' => $module['title'],
                    'row' => $rowNumber,
                    'state' => $validation['state'],
                    'message' => $validation['message'],
                    'identity' => self::identity($moduleKey, $record['data']),
                    'details' => self::describe($moduleKey, $record['data']),
                ];
                continue;
            }

            try {
                self::insertRow($moduleKey, $record['data'], $maps, $userId);
                self::rememberRow($moduleKey, $record['data'], $maps, $seen);
                $counts['imported']++;
                $results[] = [
                    'sheet' => $module['title'],
                    'row' => $rowNumber,
                    'state' => 'imported',
                    'message' => 'Importée.',
                    'identity' => self::identity($moduleKey, $record['data']),
                    'details' => self::describe($moduleKey, $record['data']),
                ];
            } catch (InvalidArgumentException $e) {
                $counts['error']++;
                $results[] = [
                    'sheet' => $module['title'],
                    'row' => $rowNumber,
                    'state' => 'error',
                    'message' => $e->getMessage(),
                    'identity' => self::identity($moduleKey, $record['data']),
                    'details' => self::describe($moduleKey, $record['data']),
                ];
            } catch (\PDOException $e) {
                if ($e->getCode() === '23000' && (int) ($e->errorInfo[1] ?? 0) === 1062) {
                    $counts['duplicate']++;
                    $results[] = [
                        'sheet' => $module['title'],
                        'row' => $rowNumber,
                        'state' => 'duplicate',
                        'message' => 'Un enregistrement portant la même clé existe déjà ; ligne ignorée.',
                        'identity' => self::identity($moduleKey, $record['data']),
                        'details' => self::describe($moduleKey, $record['data']),
                    ];
                    continue;
                }
                throw $e;
            }
        }

        return ['rows' => $results, 'counts' => $counts];
    }

    private static function readWorkbook(string $path, string $moduleKey): array
    {
        $module = self::getModule($moduleKey);
        if ($module === null) {
            throw new InvalidArgumentException('Module d’import inconnu.');
        }
        try {
            $readerType = \PhpOffice\PhpSpreadsheet\IOFactory::identify($path);
            if (!in_array($readerType, ['Xlsx', 'Xls'], true)) {
                throw new InvalidArgumentException('Le fichier doit être un classeur Excel .xlsx ou .xls.');
            }
            $book = \PhpOffice\PhpSpreadsheet\IOFactory::createReader($readerType);
            $book->setReadDataOnly(true);
            $worksheetInfo = $book->listWorksheetInfo($path);
            $expectedInfo = [];
            foreach ($worksheetInfo as $info) {
                $expectedInfo[$info['worksheetName']] = $info;
            }
            $expectedName = $module['title'];
            foreach (array_keys($expectedInfo) as $name) {
                if (!in_array($name, ['Lisez-moi', $expectedName], true)) {
                    throw new InvalidArgumentException('Ce fichier ne correspond pas au modèle du module « ' . $expectedName . ' ». Téléchargez son modèle dédié.');
                }
            }
            $info = $expectedInfo[$expectedName] ?? null;
            if ($info === null) {
                throw new InvalidArgumentException('La feuille « ' . $expectedName . ' » est absente. Téléchargez le modèle dédié.');
            }
            if ((int) $info['totalRows'] > self::MAX_ROWS + 1
                || (int) $info['totalColumns'] > count($module['headers'])) {
                throw new InvalidArgumentException('La feuille « ' . $expectedName . ' » dépasse les limites de lignes ou de colonnes.');
            }
            $columnLimits = [$expectedName => count($module['headers'])];
            $maxRows = self::MAX_ROWS;
            $book->setReadFilter(new class($columnLimits, $maxRows) implements \PhpOffice\PhpSpreadsheet\Reader\IReadFilter {
                public function __construct(
                    private readonly array $columnLimits,
                    private readonly int $maxRows
                ) {}

                public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
                {
                    return $row <= $this->maxRows + 1
                        && $row >= 1
                        && isset($this->columnLimits[$worksheetName])
                        && Coordinate::columnIndexFromString($columnAddress) <= $this->columnLimits[$worksheetName];
                }
            });
            $spreadsheet = $book->load($path);
        } catch (InvalidArgumentException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new InvalidArgumentException('Le classeur Excel est illisible ou endommagé.');
        }

        $expectedName = $module['title'];
        $sheet = $spreadsheet->getSheetByName($expectedName);
        if ($sheet === null) {
            throw new InvalidArgumentException('La feuille « ' . $expectedName . ' » est absente. Téléchargez le modèle dédié.');
        }
        foreach ($module['headers'] as $index => $expectedHeader) {
            $column = Coordinate::stringFromColumnIndex($index + 1);
            $actualHeader = trim((string) $sheet->getCell($column . '1')->getValue());
            if ($actualHeader !== $expectedHeader) {
                throw new InvalidArgumentException('En-tête incorrect dans « ' . $expectedName . ' », colonne ' . ($index + 1) . '. Téléchargez le modèle officiel et conservez sa première ligne.');
            }
        }
        $highestRow = $sheet->getHighestDataRow();
        if ($highestRow > self::MAX_ROWS + 1) {
            throw new InvalidArgumentException('La feuille « ' . $expectedName . ' » dépasse la limite de ' . self::MAX_ROWS . ' lignes.');
        }
        $rows = [];
        for ($row = 2; $row <= $highestRow; $row++) {
            $data = [];
            $isEmpty = true;
            foreach ($module['headers'] as $index => $header) {
                $column = Coordinate::stringFromColumnIndex($index + 1);
                $value = $sheet->getCell($column . $row)->getValue();
                if ($value !== null && trim((string) $value) !== '') {
                    $isEmpty = false;
                }
                $data[$header] = $value;
            }
            if (!$isEmpty) {
                $rows[] = ['row' => $row, 'data' => $data];
            }
        }
        $spreadsheet->disconnectWorksheets();

        return [$moduleKey => $rows];
    }

    private static function validateRow(string $sheet, array &$row, array $maps, array &$seen): array
    {
        $normalized = self::normalizeRow($sheet, $row);
        if ($normalized === null) {
            return self::error('La ligne contient une date ou une heure Excel invalide.');
        }
        $row = $normalized;
        $duplicateKey = self::duplicateKey($sheet, $row, $maps);
        if ($duplicateKey !== null && isset($seen[$sheet][$duplicateKey])) {
            return ['state' => 'duplicate', 'message' => 'Doublon selon l’identifiant du module ; ligne ignorée.'];
        }

        switch ($sheet) {
            case 'services':
                if (!self::required($row, ['Code', 'Nom']) || !self::lengths($row, ['Code' => 20, 'Nom' => 150, 'Localisation' => 150, 'Description' => 65535])) {
                    return self::error('Code et nom obligatoires ; vérifiez les longueurs.');
                }
                if (!self::enum($row['Statut'], ['', 'actif', 'inactif'])) {
                    return self::error('Statut service attendu : actif ou inactif.');
                }
                $row['Statut'] = $row['Statut'] ?: 'actif';
                break;
            case 'categories':
                if (!self::required($row, ['Code', 'Libellé']) || !self::lengths($row, ['Code' => 20, 'Libellé' => 150, 'Description' => 65535])) {
                    return self::error('Code et libellé obligatoires ; vérifiez les longueurs.');
                }
                if (!self::enum($row['Statut'], ['', 'actif', 'inactif'])) {
                    return self::error('Statut catégorie attendu : actif ou inactif.');
                }
                $row['Statut'] = $row['Statut'] ?: 'actif';
                break;
            case 'fonctions':
                if (!self::required($row, ['Code', 'Libellé']) || !self::lengths($row, ['Code' => 20, 'Libellé' => 150, 'Description' => 65535])) {
                    return self::error('Code et libellé obligatoires ; vérifiez les longueurs.');
                }
                if ($row['Code catégorie'] !== '' && !isset($maps['categories'][$row['Code catégorie']])) {
                    return self::error('Code catégorie inconnu ; importez d’abord la catégorie.');
                }
                if (!self::enum($row['Statut'], ['', 'actif', 'inactif'])) {
                    return self::error('Statut fonction attendu : actif ou inactif.');
                }
                $row['Statut'] = $row['Statut'] ?: 'actif';
                break;
            case 'agents':
                if (!self::required($row, ['Matricule', 'Nom', 'Prénom'])
                    || !self::lengths($row, ['Matricule' => 30, 'Nom' => 100, 'Prénom' => 100, 'E-mail' => 150])) {
                    return self::error('Matricule, nom et prénom obligatoires ; vérifiez les longueurs.');
                }
                if ($row['E-mail'] !== '' && !filter_var($row['E-mail'], FILTER_VALIDATE_EMAIL)) {
                    return self::error('Adresse e-mail invalide.');
                }
                if (!self::enum($row['Sexe (M/F/autre)'], ['', 'M', 'F', 'autre'])
                    || !self::enum($row['Type contrat (titulaire/contractuel/vacataire/stagiaire/autre)'], array_merge([''], Agent::TYPES_CONTRAT))
                    || !self::enum($row['Statut (actif/suspendu/conge/inactif)'], ['actif', 'suspendu', 'conge', 'inactif'])) {
                    return self::error('Sexe, type de contrat ou statut invalide (utilisez les codes de l’en-tête).');
                }
                if (!self::lengths($row, [
                    'Lieu de naissance' => 150, 'Nationalité' => 80, 'Adresse' => 255,
                    'Téléphone' => 30, 'Contact urgence - nom' => 150,
                    'Contact urgence - téléphone' => 30, 'Spécialité' => 150,
                    'Matricule externe' => 50, 'Numéro inscription professionnelle' => 80,
                    'Situation administrative' => 150,
                ])) {
                    return self::error('Une ou plusieurs valeurs dépassent la longueur maximale.');
                }
                foreach (['Code catégorie' => 'categories', 'Code fonction' => 'fonctions', 'Code service' => 'services'] as $field => $map) {
                    if ($row[$field] !== '' && !isset($maps[$map][$row[$field]])) {
                        return self::error('Référence inconnue : ' . $field . ' « ' . $row[$field] . ' ».');
                    }
                }
                foreach (['Date de naissance', 'Date recrutement', 'Date prise de fonction', 'Début contrat', 'Fin contrat'] as $field) {
                    if ($row[$field] !== '' && !self::validDate($row[$field])) {
                        return self::error('Date invalide dans « ' . $field . ' ».');
                    }
                }
                $row['Statut (actif/suspendu/conge/inactif)'] = $row['Statut (actif/suspendu/conge/inactif)'] ?: 'actif';
                break;
            case 'affectations':
                if (!self::required($row, ['Matricule agent', 'Code service destination', 'Date de début'])
                    || !self::isEligibleAgent($maps, $row['Matricule agent'])
                    || !isset($maps['services_active'][$row['Code service destination']])
                    || ($row['Code fonction'] !== '' && !isset($maps['fonctions_active'][$row['Code fonction']]))) {
                    return self::error('Agent, service actif ou fonction actif introuvable.');
                }
                if (!self::validDate($row['Date de début']) || mb_strlen($row['Motif']) > 255 || mb_strlen($row['Référence décision']) > 80) {
                    return self::error('Date, motif ou référence invalide.');
                }
                break;
            case 'presences':
                if (!self::required($row, ['Matricule agent', 'Date', 'Statut']) || !self::isEligibleAgent($maps, $row['Matricule agent'])) {
                    return self::error('Matricule agent, date et statut sont obligatoires ; agent introuvable.');
                }
                if (!isset(Presence::STATUTS[$row['Statut']]) || !self::validDate($row['Date']) || $row['Date'] > date('Y-m-d')) {
                    return self::error('Statut invalide ou date future/invalide.');
                }
                if ($row['Code service'] !== '' && !isset($maps['services_active'][$row['Code service']])) {
                    return self::error('Code service actif introuvable.');
                }
                if ($row['Code type absence'] !== '' && !isset($maps['absence_types'][$row['Code type absence']])) {
                    return self::error('Code type absence actif introuvable.');
                }
                if (!self::validTimeOrEmpty($row['Heure arrivée']) || !self::validTimeOrEmpty($row['Heure départ'])) {
                    return self::error('Format d’heure attendu : HH:MM.');
                }
                $late = $row['Minutes de retard'] === '' ? 0 : (int) $row['Minutes de retard'];
                if ((string) $late !== (string) (int) $row['Minutes de retard'] || $late < 0 || $late > 1440) {
                    return self::error('Les minutes de retard doivent être un entier de 0 à 1440.');
                }
                if ($row['Statut'] === 'retard' && ($late < 1 || $row['Heure arrivée'] === '')) {
                    return self::error('Un retard exige une heure d’arrivée et un nombre de minutes supérieur à zéro.');
                }
                if ($row['Statut'] === 'absent_justifie' && $row['Justification'] === '') {
                    return self::error('Une justification est obligatoire pour une absence justifiée.');
                }
                if (mb_strlen($row['Justification']) > 2000) {
                    return self::error('Justification limitée à 2000 caractères.');
                }
                break;
            case 'balances':
                if (!self::required($row, ['Matricule agent', 'Code type congé', 'Année', 'Jours acquis'])
                    || !isset($maps['agents'][$row['Matricule agent']])
                    || !isset($maps['leave_types'][$row['Code type congé']])) {
                    return self::error('Agent, type de congé actif, année et jours acquis requis.');
                }
                if (!self::validYear($row['Année'])) {
                    return self::error('Année invalide (1901 à 2155).');
                }
                foreach (['Jours acquis', 'Jours reportés', 'Jours déjà pris'] as $field) {
                    if ($row[$field] !== '' && (!is_numeric($row[$field]) || (float) $row[$field] < 0 || (float) $row[$field] > 9999)) {
                        return self::error('Valeur invalide pour « ' . $field . ' ».');
                    }
                }
                if ((float) $row['Jours acquis'] + (float) ($row['Jours reportés'] ?: 0) < (float) ($row['Jours déjà pris'] ?: 0)) {
                    return self::error('Les jours acquis et reportés ne peuvent pas être inférieurs aux jours déjà pris.');
                }
                break;
            case 'conges':
                if (!self::required($row, ['Matricule agent', 'Code type congé', 'Date de début', 'Date de fin'])
                    || !self::isEligibleAgent($maps, $row['Matricule agent'])
                    || !isset($maps['leave_types'][$row['Code type congé']])) {
                    return self::error('Agent ou type de congé actif introuvable.');
                }
                if (!self::validDate($row['Date de début']) || !self::validDate($row['Date de fin'])
                    || $row['Date de début'] < date('Y-m-d') || $row['Date de fin'] < $row['Date de début']) {
                    return self::error('Seules les périodes futures valides peuvent être importées comme demandes en attente.');
                }
                if (!empty($maps['leave_types'][$row['Code type congé']]['justificatif_requis'])) {
                    return self::error('Ce type exige un justificatif ; créez la demande depuis le module Congés.');
                }
                if (mb_strlen($row['Motif']) > 2000) {
                    return self::error('Motif limité à 2000 caractères.');
                }
                if (array_sum(Conge::workingDaysByYear(Database::getInstance(), $row['Date de début'], $row['Date de fin'])) < 1) {
                    return self::error('La période ne contient aucun jour ouvré.');
                }
                if (self::hasLeaveOverlap($row, $seen)) {
                    return self::error('La période chevauche une autre demande en attente ou un congé approuvé.');
                }
                break;
            case 'plannings':
                if (!self::required($row, ['Matricule agent', 'Code service', 'Code horaire', 'Date'])
                    || !self::isEligibleAgent($maps, $row['Matricule agent'])
                    || !isset($maps['services_active'][$row['Code service']])
                    || !isset($maps['hours'][$row['Code horaire']])) {
                    return self::error('Agent, service actif ou horaire actif introuvable.');
                }
                if (!self::validDate($row['Date']) || mb_strlen($row['Équipe']) > 50 || mb_strlen($row['Notes']) > 2000) {
                    return self::error('Date, équipe ou notes invalides.');
                }
                break;
            case 'gardes':
                if (!self::required($row, ['Matricule agent', 'Code service', 'Date', 'Heure début', 'Heure fin', 'Type (jour/nuit)'])
                    || !self::isEligibleAgent($maps, $row['Matricule agent'])
                    || !isset($maps['services_active'][$row['Code service']])) {
                    return self::error('Agent ou service actif introuvable.');
                }
                if (!self::validDate($row['Date']) || !self::enum($row['Type (jour/nuit)'], ['jour', 'nuit'])
                    || !self::validTime($row['Heure début']) || !self::validTime($row['Heure fin'])
                    || $row['Heure début'] === $row['Heure fin'] || mb_strlen($row['Notes']) > 2000) {
                    return self::error('Date, heures, type de garde ou notes invalides.');
                }
                break;
        }

        return ['state' => 'ready', 'message' => 'Prête à importer.'];
    }

    private static function insertRow(string $sheet, array $row, array $maps, int $userId): void
    {
        $pdo = Database::getInstance();
        switch ($sheet) {
            case 'services':
                $pdo->prepare(
                    'INSERT INTO services (code, nom, description, localisation, statut)
                     VALUES (:code, :nom, :description, :localisation, :statut)'
                )->execute([
                    ':code' => $row['Code'], ':nom' => $row['Nom'],
                    ':description' => $row['Description'] ?: null,
                    ':localisation' => $row['Localisation'] ?: null, ':statut' => $row['Statut'],
                ]);
                break;
            case 'categories':
                $pdo->prepare(
                    'INSERT INTO categories_professionnelles (code, libelle, description, statut)
                     VALUES (:code, :libelle, :description, :statut)'
                )->execute([
                    ':code' => $row['Code'], ':libelle' => $row['Libellé'],
                    ':description' => $row['Description'] ?: null, ':statut' => $row['Statut'],
                ]);
                break;
            case 'fonctions':
                $pdo->prepare(
                    'INSERT INTO fonctions (code, libelle, description, categorie_id, statut)
                     VALUES (:code, :libelle, :description, :categorie_id, :statut)'
                )->execute([
                    ':code' => $row['Code'], ':libelle' => $row['Libellé'],
                    ':description' => $row['Description'] ?: null,
                    ':categorie_id' => self::lookupId($pdo, 'categories_professionnelles', 'code', $row['Code catégorie']),
                    ':statut' => $row['Statut'],
                ]);
                break;
            case 'agents':
                Agent::create([
                    'matricule' => $row['Matricule'], 'nom' => $row['Nom'], 'prenom' => $row['Prénom'],
                    'date_naissance' => $row['Date de naissance'], 'lieu_naissance' => $row['Lieu de naissance'],
                    'sexe' => $row['Sexe (M/F/autre)'], 'nationalite' => $row['Nationalité'],
                    'adresse' => $row['Adresse'], 'telephone' => $row['Téléphone'], 'email' => $row['E-mail'],
                    'contact_urgence_nom' => $row['Contact urgence - nom'],
                    'contact_urgence_tel' => $row['Contact urgence - téléphone'],
                    'categorie_id' => self::lookupId($pdo, 'categories_professionnelles', 'code', $row['Code catégorie']),
                    'fonction_id' => self::lookupId($pdo, 'fonctions', 'code', $row['Code fonction']),
                    'specialite' => $row['Spécialité'],
                    'service_actuel_id' => self::lookupId($pdo, 'services', 'code', $row['Code service']),
                    'type_contrat' => $row['Type contrat (titulaire/contractuel/vacataire/stagiaire/autre)'],
                    'date_recrutement' => $row['Date recrutement'],
                    'date_prise_fonction' => $row['Date prise de fonction'],
                    'matricule_externe' => $row['Matricule externe'],
                    'numero_inscription_pro' => $row['Numéro inscription professionnelle'],
                    'statut' => $row['Statut (actif/suspendu/conge/inactif)'],
                    'date_debut_contrat' => $row['Début contrat'], 'date_fin_contrat' => $row['Fin contrat'],
                    'situation_administrative' => $row['Situation administrative'],
                ]);
                break;
            case 'affectations':
                Affectation::create([
                    'agent_id' => self::lookupId($pdo, 'agents', 'matricule', $row['Matricule agent']),
                    'service_destination_id' => self::lookupId($pdo, 'services', 'code', $row['Code service destination']),
                    'fonction_id' => self::lookupId($pdo, 'fonctions', 'code', $row['Code fonction']),
                    'date_debut' => $row['Date de début'],
                    'motif' => $row['Motif'],
                    'decision_reference' => $row['Référence décision'],
                    'valide_par_user_id' => $userId,
                ]);
                break;
            case 'presences':
                Presence::create([
                    'agent_id' => self::lookupId($pdo, 'agents', 'matricule', $row['Matricule agent']),
                    'service_id' => self::lookupId($pdo, 'services', 'code', $row['Code service']),
                    'date_presence' => $row['Date'],
                    'statut' => $row['Statut'],
                    'heure_arrivee' => $row['Heure arrivée'] ?: null,
                    'heure_depart' => $row['Heure départ'] ?: null,
                    'minutes_retard' => $row['Statut'] === 'retard' ? (int) $row['Minutes de retard'] : 0,
                    'type_absence_id' => self::lookupId($pdo, 'types_absences', 'code', $row['Code type absence']),
                    'justification' => $row['Justification'],
                    'saisi_par_user_id' => $userId,
                ]);
                break;
            case 'balances':
                $pdo->prepare(
                    'INSERT INTO soldes_conges
                     (agent_id, type_conge_id, annee, jours_acquis, jours_reportes, jours_pris)
                     VALUES (:agent_id, :type_id, :annee, :acquis, :reportes, :pris)'
                )->execute([
                    ':agent_id' => self::lookupId($pdo, 'agents', 'matricule', $row['Matricule agent']),
                    ':type_id' => self::lookupId($pdo, 'types_conges', 'code', $row['Code type congé']),
                    ':annee' => (int) $row['Année'],
                    ':acquis' => (float) $row['Jours acquis'],
                    ':reportes' => $row['Jours reportés'] === '' ? 0 : (float) $row['Jours reportés'],
                    ':pris' => $row['Jours déjà pris'] === '' ? 0 : (float) $row['Jours déjà pris'],
                ]);
                break;
            case 'conges':
                Conge::createRequest([
                    'agent_id' => self::lookupId($pdo, 'agents', 'matricule', $row['Matricule agent']),
                    'type_conge_id' => self::lookupId($pdo, 'types_conges', 'code', $row['Code type congé']),
                    'date_debut' => $row['Date de début'],
                    'date_fin' => $row['Date de fin'],
                    'motif' => $row['Motif'],
                    'justificatif_path' => null,
                ]);
                break;
            case 'plannings':
                Planning::save([
                    'agent_id' => self::lookupId($pdo, 'agents', 'matricule', $row['Matricule agent']),
                    'service_id' => self::lookupId($pdo, 'services', 'code', $row['Code service']),
                    'horaire_id' => self::lookupId($pdo, 'horaires', 'code', $row['Code horaire']),
                    'date_planning' => $row['Date'],
                    'equipe' => $row['Équipe'],
                    'notes' => $row['Notes'],
                    'created_by_user_id' => $userId,
                ]);
                break;
            case 'gardes':
                Garde::save([
                    'agent_id' => self::lookupId($pdo, 'agents', 'matricule', $row['Matricule agent']),
                    'service_id' => self::lookupId($pdo, 'services', 'code', $row['Code service']),
                    'date_garde' => $row['Date'],
                    'heure_debut' => $row['Heure début'],
                    'heure_fin' => $row['Heure fin'],
                    'type_garde' => $row['Type (jour/nuit)'],
                    'responsable_user_id' => $userId,
                    'notes' => $row['Notes'],
                ]);
                break;
        }
    }

    private static function loadMaps(): array
    {
        $pdo = Database::getInstance();
        $load = static function (string $sql, string $key, array $extra = []) use ($pdo): array {
            $map = [];
            foreach ($pdo->query($sql)->fetchAll() as $row) {
                $entry = ['id' => (int) $row['id']];
                foreach ($extra as $field) {
                    $entry[$field] = $row[$field];
                }
                $map[strtoupper((string) $row[$key])] = $entry;
            }
            return $map;
        };

        return [
            'services' => $load('SELECT id, code FROM services', 'code'),
            'services_active' => $load('SELECT id, code FROM services WHERE statut = "actif" AND archived_at IS NULL', 'code'),
            'categories' => $load('SELECT id, code FROM categories_professionnelles', 'code'),
            'fonctions' => $load('SELECT id, code FROM fonctions', 'code'),
            'fonctions_active' => $load('SELECT id, code FROM fonctions WHERE statut = "actif" AND archived_at IS NULL', 'code'),
            'agents' => $load('SELECT id, matricule, statut, archived_at FROM agents', 'matricule', ['statut', 'archived_at']),
            'leave_types' => $load('SELECT id, code, justificatif_requis, statut FROM types_conges WHERE statut = "actif"', 'code', ['justificatif_requis', 'statut']),
            'absence_types' => $load('SELECT id, code FROM types_absences WHERE statut = "actif"', 'code'),
            'hours' => $load('SELECT id, code, type FROM horaires WHERE statut = "actif"', 'code', ['type']),
        ];
    }

    private static function loadDuplicateKeys(): array
    {
        $pdo = Database::getInstance();
        $keys = [];
        $queries = [
            'services' => 'SELECT UPPER(code) AS k FROM services',
            'categories' => 'SELECT UPPER(code) AS k FROM categories_professionnelles',
            'fonctions' => 'SELECT UPPER(code) AS k FROM fonctions',
            'agents' => 'SELECT UPPER(matricule) AS k FROM agents',
            'affectations' => 'SELECT CONCAT(UPPER(ag.matricule), "|", a.date_debut) AS k FROM affectations a INNER JOIN agents ag ON ag.id=a.agent_id',
            'presences' => 'SELECT CONCAT(UPPER(ag.matricule), "|", p.date_presence) AS k FROM presences p INNER JOIN agents ag ON ag.id=p.agent_id',
            'balances' => 'SELECT CONCAT(UPPER(ag.matricule), "|", UPPER(t.code), "|", b.annee) AS k FROM soldes_conges b INNER JOIN agents ag ON ag.id=b.agent_id INNER JOIN types_conges t ON t.id=b.type_conge_id',
            'conges' => 'SELECT CONCAT(UPPER(ag.matricule), "|", UPPER(t.code), "|", d.date_debut, "|", d.date_fin) AS k FROM demandes_conges d INNER JOIN agents ag ON ag.id=d.agent_id INNER JOIN types_conges t ON t.id=d.type_conge_id',
            'plannings' => 'SELECT CONCAT(UPPER(ag.matricule), "|", p.date_planning, "|", UPPER(h.code)) AS k FROM plannings p INNER JOIN agents ag ON ag.id=p.agent_id INNER JOIN horaires h ON h.id=p.horaire_id',
            'gardes' => 'SELECT CONCAT(UPPER(ag.matricule), "|", g.date_garde, "|", g.type_garde) AS k FROM gardes g INNER JOIN agents ag ON ag.id=g.agent_id',
        ];
        foreach ($queries as $sheet => $sql) {
            $keys[$sheet] = array_fill_keys($pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN), true);
        }
        $keys['conges_intervals'] = $pdo->query(
            'SELECT UPPER(a.matricule) AS agent, d.date_debut AS start_date, d.date_fin AS end_date
             FROM demandes_conges d
             INNER JOIN agents a ON a.id = d.agent_id
             WHERE d.statut IN ("en_attente", "approuvee")'
        )->fetchAll();
        $keys['conges_intervals'] = array_map(
            static fn(array $row): array => [
                'agent' => $row['agent'],
                'start' => $row['start_date'],
                'end' => $row['end_date'],
            ],
            $keys['conges_intervals']
        );

        return $keys;
    }

    private static function duplicateKey(string $sheet, array $row, array $maps): ?string
    {
        switch ($sheet) {
            case 'services':
            case 'categories':
            case 'fonctions':
                $key = strtoupper($row['Code']);
                return $key === '' ? null : $key;
            case 'agents':
                $key = strtoupper($row['Matricule']);
                return $key === '' ? null : $key;
            case 'affectations':
                return strtoupper($row['Matricule agent']) . '|' . $row['Date de début'];
            case 'presences':
                return strtoupper($row['Matricule agent']) . '|' . $row['Date'];
            case 'balances':
                return strtoupper($row['Matricule agent']) . '|' . strtoupper($row['Code type congé']) . '|' . $row['Année'];
            case 'conges':
                return strtoupper($row['Matricule agent']) . '|' . strtoupper($row['Code type congé']) . '|' . $row['Date de début'] . '|' . $row['Date de fin'];
            case 'plannings':
                return strtoupper($row['Matricule agent']) . '|' . $row['Date'] . '|' . strtoupper($row['Code horaire']);
            case 'gardes':
                return strtoupper($row['Matricule agent']) . '|' . $row['Date'] . '|' . $row['Type (jour/nuit)'];
        }

        return null;
    }

    private static function rememberRow(string $sheet, array $row, array &$maps, array &$seen): void
    {
        $key = self::duplicateKey($sheet, $row, $maps);
        if ($key !== null) {
            $seen[$sheet][$key] = true;
        }
        switch ($sheet) {
            case 'services':
                $code = strtoupper($row['Code']);
                $maps['services'][$code] = ['id' => null];
                if ($row['Statut'] === 'actif') {
                    $maps['services_active'][$code] = ['id' => null];
                }
                break;
            case 'categories':
                $maps['categories'][strtoupper($row['Code'])] = ['id' => null];
                break;
            case 'fonctions':
                $code = strtoupper($row['Code']);
                $maps['fonctions'][$code] = ['id' => null];
                if ($row['Statut'] === 'actif') {
                    $maps['fonctions_active'][$code] = ['id' => null];
                }
                break;
            case 'agents':
                $maps['agents'][strtoupper($row['Matricule'])] = ['id' => null, 'statut' => $row['Statut (actif/suspendu/conge/inactif)'], 'archived_at' => null];
                break;
            case 'conges':
                $seen['conges_intervals'][] = [
                    'agent' => strtoupper($row['Matricule agent']),
                    'start' => $row['Date de début'],
                    'end' => $row['Date de fin'],
                ];
                break;
        }
    }

    private static function normalizeRow(string $sheet, array $row): ?array
    {
        foreach ($row as $header => $value) {
            if (in_array($header, [
                'Date de naissance', 'Date recrutement', 'Date prise de fonction', 'Début contrat', 'Fin contrat',
                'Date de début', 'Date de fin', 'Date', 'Année',
            ], true) && $value !== null && $value !== '') {
                $normalized = self::normalizeDate($value, $header === 'Année');
                if ($normalized === null) {
                    return null;
                }
                $row[$header] = $normalized;
            } elseif (in_array($header, ['Heure arrivée', 'Heure départ', 'Heure début', 'Heure fin'], true)
                && $value !== null && $value !== '') {
                $normalized = self::normalizeTime($value);
                if ($normalized === null) {
                    return null;
                }
                $row[$header] = $normalized;
            } else {
                $row[$header] = trim((string) ($value ?? ''));
            }
        }
        foreach (['Code', 'Code catégorie', 'Code fonction', 'Code service', 'Code service destination', 'Code type congé', 'Code type absence', 'Code horaire', 'Matricule', 'Matricule agent'] as $field) {
            if (isset($row[$field])) {
                $row[$field] = strtoupper($row[$field]);
            }
        }

        return $row;
    }

    private static function normalizeDate(mixed $value, bool $yearOnly = false): ?string
    {
        if ($yearOnly && is_numeric($value) && (int) $value >= 1901 && (int) $value <= 2155) {
            return (string) (int) $value;
        }
        if (is_numeric($value) && (float) $value > 0) {
            try {
                $date = ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (Throwable) {
                return null;
            }
            return $yearOnly ? substr($date, 0, 4) : $date;
        }
        $value = trim((string) $value);
        if ($yearOnly && preg_match('/^\d{4}$/', $value) === 1) {
            return $value;
        }
        foreach (['!Y-m-d', '!d/m/Y', '!d-m-Y'] as $format) {
            $parsed = DateTimeImmutable::createFromFormat($format, $value);
            $errors = DateTimeImmutable::getLastErrors();
            if ($parsed !== false
                && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return $yearOnly ? $parsed->format('Y') : $parsed->format('Y-m-d');
            }
        }

        return null;
    }

    private static function normalizeTime(mixed $value): ?string
    {
        if (is_numeric($value)) {
            $seconds = (int) round(((float) $value - floor((float) $value)) * 86400);
            return sprintf('%02d:%02d', intdiv($seconds % 86400, 3600), intdiv($seconds % 3600, 60));
        }
        $value = trim((string) $value);
        foreach (['!H:i', '!H:i:s'] as $format) {
            $parsed = DateTimeImmutable::createFromFormat($format, $value);
            $errors = DateTimeImmutable::getLastErrors();
            if ($parsed !== false
                && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return $parsed->format('H:i');
            }
        }

        return null;
    }

    private static function lookupId(PDO $pdo, string $table, string $field, string $value): ?int
    {
        if ($value === '') {
            return null;
        }
        $allowed = [
            'categories_professionnelles' => 'code',
            'fonctions' => 'code',
            'services' => 'code',
            'agents' => 'matricule',
            'types_absences' => 'code',
            'types_conges' => 'code',
            'horaires' => 'code',
        ];
        if (($allowed[$table] ?? null) !== $field) {
            throw new InvalidArgumentException('Référence d’import non autorisée.');
        }
        $stmt = $pdo->prepare("SELECT id FROM {$table} WHERE UPPER({$field}) = :value LIMIT 1");
        $stmt->execute([':value' => strtoupper($value)]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    private static function validDate(string $value): bool
    {
        if ($value === '') {
            return false;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();

        return $date !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $date->format('Y-m-d') === $value;
    }

    private static function isEligibleAgent(array $maps, string $matricule): bool
    {
        $agent = $maps['agents'][strtoupper($matricule)] ?? null;

        return $agent !== null
            && $agent['archived_at'] === null
            && !in_array($agent['statut'], ['inactif', 'archive'], true);
    }

    private static function hasLeaveOverlap(array $row, array $seen): bool
    {
        foreach ($seen['conges_intervals'] ?? [] as $interval) {
            if ($interval['agent'] === strtoupper($row['Matricule agent'])
                && $row['Date de début'] <= $interval['end']
                && $row['Date de fin'] >= $interval['start']) {
                return true;
            }
        }

        return false;
    }

    private static function validYear(string $value): bool
    {
        return preg_match('/^\d{4}$/', $value) === 1 && (int) $value >= 1901 && (int) $value <= 2155;
    }

    private static function validTime(string $value): bool
    {
        return preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $value) === 1;
    }

    private static function validTimeOrEmpty(string $value): bool
    {
        return $value === '' || self::validTime($value);
    }

    private static function required(array $row, array $fields): bool
    {
        foreach ($fields as $field) {
            if (!isset($row[$field]) || $row[$field] === '') {
                return false;
            }
        }
        return true;
    }

    private static function lengths(array $row, array $limits): bool
    {
        foreach ($limits as $field => $limit) {
            if (mb_strlen($row[$field] ?? '') > $limit) {
                return false;
            }
        }
        return true;
    }

    private static function enum(string $value, array $allowed): bool
    {
        return in_array($value, $allowed, true);
    }

    private static function error(string $message): array
    {
        return ['state' => 'error', 'message' => $message];
    }

    private static function identity(string $sheet, array $row): string
    {
        foreach (['Matricule', 'Matricule agent', 'Code'] as $field) {
            if (!empty($row[$field])) {
                return (string) $row[$field];
            }
        }

        return match ($sheet) {
            'balances' => trim((string) ($row['Code type congé'] ?? '')),
            default => '',
        };
    }

    private static function describe(string $sheet, array $row): string
    {
        $fields = match ($sheet) {
            'services' => ['Code', 'Nom'],
            'categories', 'fonctions' => ['Code', 'Libellé', 'Code catégorie'],
            'agents' => ['Matricule', 'Nom', 'Prénom', 'Code service'],
            'affectations' => ['Matricule agent', 'Code service destination', 'Date de début'],
            'presences' => ['Matricule agent', 'Date', 'Statut'],
            'balances' => ['Matricule agent', 'Code type congé', 'Année', 'Jours acquis'],
            'conges' => ['Matricule agent', 'Code type congé', 'Date de début', 'Date de fin'],
            'plannings' => ['Matricule agent', 'Code service', 'Code horaire', 'Date'],
            'gardes' => ['Matricule agent', 'Code service', 'Date', 'Type (jour/nuit)'],
            default => [],
        };
        $parts = [];
        foreach ($fields as $field) {
            if (isset($row[$field]) && trim((string) $row[$field]) !== '') {
                $parts[] = $field . ': ' . trim((string) $row[$field]);
            }
        }

        return implode(' · ', $parts);
    }

    private static function findPreviewRow(array $rows, string $sheet, int $rowNumber): ?array
    {
        foreach ($rows as $row) {
            if ($row['sheet'] === $sheet && $row['row'] === $rowNumber) {
                return $row;
            }
        }

        return null;
    }
}
