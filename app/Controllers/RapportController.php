<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Request;
use App\Core\View;
use App\Middleware\PermissionMiddleware;
use App\Models\Conge;
use App\Models\Presence;
use App\Models\Rapport;
use DateTimeImmutable;

final class RapportController
{
    public function index(Request $request): void
    {
        PermissionMiddleware::require('rapports.voir');
        [$dateFrom, $dateTo] = $this->dateRange($request);

        View::render('rapports/index', [
            'title' => 'Rapports',
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'overview' => Rapport::overview($dateFrom, $dateTo),
            'headcount' => Rapport::headcountByService(),
            'attendance' => Rapport::attendanceByService($dateFrom, $dateTo),
            'leaves' => Rapport::leavesByType($dateFrom, $dateTo),
            'plannings' => Rapport::planningByService($dateFrom, $dateTo),
            'guards' => Rapport::guardsByService($dateFrom, $dateTo),
            'presenceStatuses' => Presence::STATUTS,
            'leaveStatuses' => Conge::STATUTS,
            'canExport' => PermissionMiddleware::check('rapports.exporter'),
        ]);
    }

    public function exportCsv(Request $request): void
    {
        PermissionMiddleware::require('rapports.exporter');
        [$dateFrom, $dateTo] = $this->dateRange($request);

        $sections = [
            ['Effectif par service', ['Service', 'Effectif'], Rapport::headcountByService(), static fn(array $row): array => [$row['service_nom'], $row['effectif']]],
            ['Présences par service', ['Service', 'Statut', 'Nombre'], Rapport::attendanceByService($dateFrom, $dateTo), static fn(array $row): array => [$row['service_nom'], Presence::STATUTS[$row['statut']] ?? $row['statut'], $row['total']]],
            ['Congés par type', ['Type', 'Statut', 'Demandes', 'Jours demandés'], Rapport::leavesByType($dateFrom, $dateTo), static fn(array $row): array => [$row['type_conge'], Conge::STATUTS[$row['statut']] ?? $row['statut'], $row['demandes'], $row['jours_demandes']]],
            ['Plannings par service', ['Service', 'Horaire', 'Type', 'Nombre'], Rapport::planningByService($dateFrom, $dateTo), static fn(array $row): array => [$row['service_nom'], $row['horaire'], $row['type_horaire'], $row['total']]],
            ['Gardes par service', ['Service', 'Type', 'Statut', 'Nombre'], Rapport::guardsByService($dateFrom, $dateTo), static fn(array $row): array => [$row['service_nom'], $row['type_garde'], $row['statut'], $row['total']]],
        ];

        Audit::log('rapport.export.csv', 'rapports', null, [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ]);

        $filename = 'rapports_' . $dateFrom . '_' . $dateTo . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        $output = fopen('php://output', 'wb');
        if ($output === false) {
            throw new \RuntimeException('Impossible de générer le fichier CSV.');
        }
        fwrite($output, "\xEF\xBB\xBF");
        foreach ($sections as [$title, $headers, $rows, $mapRow]) {
            fputcsv($output, [$title, $dateFrom, $dateTo], ';', '"', '\\');
            fputcsv($output, $headers, ';', '"', '\\');
            foreach ($rows as $row) {
                fputcsv($output, array_map([$this, 'safeCsvCell'], $mapRow($row)), ';', '"', '\\');
            }
            fputcsv($output, [], ';', '"', '\\');
        }
        fclose($output);
        exit;
    }

    private function dateRange(Request $request): array
    {
        $today = new DateTimeImmutable('today');
        $defaultFrom = $today->modify('first day of this month')->format('Y-m-d');
        $defaultTo = $today->format('Y-m-d');
        $dateFrom = trim((string) $request->input('date_from', $defaultFrom));
        $dateTo = trim((string) $request->input('date_to', $defaultTo));

        if (!$this->isValidDate($dateFrom)) {
            $dateFrom = $defaultFrom;
        }
        if (!$this->isValidDate($dateTo) || $dateTo < $dateFrom) {
            $dateTo = $defaultTo >= $dateFrom ? $defaultTo : $dateFrom;
        }

        return [$dateFrom, $dateTo];
    }

    private function isValidDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = DateTimeImmutable::getLastErrors();

        return $parsed !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $parsed->format('Y-m-d') === $date;
    }

    private function safeCsvCell(mixed $value): mixed
    {
        if (!is_string($value)) {
            return $value;
        }
        if (preg_match('/^[\s]*[=+\-@]/u', $value) === 1) {
            return "'" . $value;
        }

        return $value;
    }
}
