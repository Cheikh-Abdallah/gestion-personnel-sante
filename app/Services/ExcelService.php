<?php
declare(strict_types=1);

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

final class ExcelService
{
    public function exportAgents(array $agents): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Agents');

        $headers = [
            'A' => 'Matricule',
            'B' => 'Nom',
            'C' => 'Prénom',
            'D' => 'Sexe',
            'E' => 'Date naissance',
            'F' => 'Catégorie',
            'G' => 'Fonction',
            'H' => 'Service',
            'I' => 'Type contrat',
            'J' => 'Date recrutement',
            'K' => 'Statut',
            'L' => 'Téléphone',
            'M' => 'Email',
        ];

        foreach ($headers as $col => $label) {
            $sheet->setCellValue($col . '1', $label);
        }

        // Style de l'en-tête
        $headerRange = 'A1:M1';
        $sheet->getStyle($headerRange)->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFFFF'));
        $sheet->getStyle($headerRange)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('123B5D');
        $sheet->getStyle($headerRange)->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(22);

        $row = 2;
        foreach ($agents as $a) {
            $sheet->setCellValue('A' . $row, $a['matricule']);
            $sheet->setCellValue('B' . $row, $a['nom']);
            $sheet->setCellValue('C' . $row, $a['prenom']);
            $sheet->setCellValue('D' . $row, $a['sexe'] ?? '');
            $sheet->setCellValue('E' . $row, $this->fmtDate($a['date_naissance']));
            $sheet->setCellValue('F' . $row, $a['categorie_libelle'] ?? '');
            $sheet->setCellValue('G' . $row, $a['fonction_libelle'] ?? '');
            $sheet->setCellValue('H' . $row, $a['service_nom'] ?? '');
            $sheet->setCellValue('I' . $row, ucfirst($a['type_contrat'] ?? ''));
            $sheet->setCellValue('J' . $row, $this->fmtDate($a['date_recrutement']));
            $sheet->setCellValue('K' . $row, ucfirst($a['statut']));
            $sheet->setCellValue('L' . $row, $a['telephone'] ?? '');
            $sheet->setCellValue('M' . $row, $a['email'] ?? '');
            $row++;
        }

        $lastRow = $row - 1;
        if ($lastRow >= 2) {
            $sheet->getStyle('A2:M' . $lastRow)->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)
                ->getColor()->setRGB('E2E8F0');
        }

        // Ajuster les largeurs
        foreach (range('A', 'M') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Filtre automatique
        if ($lastRow >= 1) {
            $sheet->setAutoFilter('A1:M' . $lastRow);
        }

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        return ob_get_clean() ?: '';
    }

    private function fmtDate(?string $d): string
    {
        if (!$d || $d === '0000-00-00') return '';
        try {
            return (new \DateTime($d))->format('d/m/Y');
        } catch (\Exception) {
            return '';
        }
    }
}