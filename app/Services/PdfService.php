<?php
declare(strict_types=1);

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

final class PdfService
{
    public function generateFicheAgent(array $agent): string
    {
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);

        $html = $this->renderFiche($agent);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    private function renderFiche(array $agent): string
    {
        $e = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
        $fmtDate = function (?string $d): string {
            if (!$d || $d === '0000-00-00') return '—';
            try { return (new \DateTime($d))->format('d/m/Y'); } catch (\Exception) { return '—'; }
        };

        $structName = 'STRUCTURE SANITAIRE'; // À remplacer par un paramètre en Phase 11
        $logoUrl = '';

        $sexeLabel = ['M' => 'Masculin', 'F' => 'Féminin', 'autre' => 'Autre'][$agent['sexe'] ?? ''] ?? '—';

        return <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<style>
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 11pt; color: #263445; }
    h1 { color: #123B5D; font-size: 16pt; margin: 0 0 4px 0; }
    h2 { color: #123B5D; font-size: 12pt; margin: 20px 0 6px 0; border-bottom: 2px solid #1976D2; padding-bottom: 4px; }
    .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #123B5D; padding-bottom: 10px; }
    .header .struct { font-size: 13pt; font-weight: bold; color: #123B5D; }
    .header .subtitle { font-size: 10pt; color: #6B7A8F; margin-top: 4px; }
    .ref { text-align: right; font-size: 9pt; color: #6B7A8F; margin: 4px 0; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    td { padding: 5px 8px; vertical-align: top; }
    .label { width: 32%; font-weight: bold; color: #123B5D; background: #F4F7FB; }
    .value { width: 68%; }
    .badge { display: inline-block; padding: 2px 8px; border-radius: 4px; background: #1976D2; color: #fff; font-size: 9pt; }
    .footer { position: fixed; bottom: 0; left: 0; right: 0; text-align: center; font-size: 8pt; color: #6B7A8F; border-top: 1px solid #E2E8F0; padding-top: 4px; }
    .statut-actif { color: #10B981; font-weight: bold; }
</style>
</head>
<body>

<div class="header">
    <div class="struct">{$structName}</div>
    <div class="subtitle">Fiche administrative de l'agent</div>
</div>

<div class="ref">
    Matricule : <strong>{$e($agent['matricule'])}</strong><br>
    Généré le : {$fmtDate(date('Y-m-d'))} à {$e(date('H:i'))}
</div>

<h1>{$e($agent['prenom'])} {$e($agent['nom'])}</h1>
<span class="badge">Statut : {$e(ucfirst($agent['statut']))}</span>

<h2>Identification</h2>
<table>
    <tr><td class="label">Nom</td><td class="value">{$e($agent['nom'])}</td></tr>
    <tr><td class="label">Prénom</td><td class="value">{$e($agent['prenom'])}</td></tr>
    <tr><td class="label">Sexe</td><td class="value">{$e($sexeLabel)}</td></tr>
    <tr><td class="label">Date de naissance</td><td class="value">{$fmtDate($agent['date_naissance'])}</td></tr>
    <tr><td class="label">Lieu de naissance</td><td class="value">{$e($agent['lieu_naissance'] ?? '—')}</td></tr>
    <tr><td class="label">Nationalité</td><td class="value">{$e($agent['nationalite'] ?? '—')}</td></tr>
    <tr><td class="label">Adresse</td><td class="value">{$e($agent['adresse'] ?? '—')}</td></tr>
    <tr><td class="label">Téléphone</td><td class="value">{$e($agent['telephone'] ?? '—')}</td></tr>
    <tr><td class="label">Email</td><td class="value">{$e($agent['email'] ?? '—')}</td></tr>
    <tr><td class="label">Contact d'urgence</td><td class="value">{$e($agent['contact_urgence_nom'] ?? '—')} — {$e($agent['contact_urgence_tel'] ?? '—')}</td></tr>
</table>

<h2>Situation professionnelle</h2>
<table>
    <tr><td class="label">Catégorie</td><td class="value">{$e($agent['categorie_libelle'] ?? '—')}</td></tr>
    <tr><td class="label">Fonction</td><td class="value">{$e($agent['fonction_libelle'] ?? '—')}</td></tr>
    <tr><td class="label">Spécialité</td><td class="value">{$e($agent['specialite'] ?? '—')}</td></tr>
    <tr><td class="label">Service actuel</td><td class="value">{$e($agent['service_nom'] ?? '—')}</td></tr>
    <tr><td class="label">Type de contrat</td><td class="value">{$e(ucfirst($agent['type_contrat'] ?? '—'))}</td></tr>
    <tr><td class="label">Date de recrutement</td><td class="value">{$fmtDate($agent['date_recrutement'])}</td></tr>
    <tr><td class="label">Date de prise de fonction</td><td class="value">{$fmtDate($agent['date_prise_fonction'])}</td></tr>
    <tr><td class="label">N° inscription pro.</td><td class="value">{$e($agent['numero_inscription_pro'] ?? '—')}</td></tr>
    <tr><td class="label">Matricule externe</td><td class="value">{$e($agent['matricule_externe'] ?? '—')}</td></tr>
</table>

<h2>Contrat</h2>
<table>
    <tr><td class="label">Date de début</td><td class="value">{$fmtDate($agent['date_debut_contrat'])}</td></tr>
    <tr><td class="label">Date de fin</td><td class="value">{$fmtDate($agent['date_fin_contrat'])}</td></tr>
    <tr><td class="label">Situation administrative</td><td class="value">{$e($agent['situation_administrative'] ?? '—')}</td></tr>
</table>

<div class="footer">
    Document généré par GESTION RH SANTE — Usage interne — Ne pas diffuser sans autorisation
</div>

</body>
</html>
HTML;
    }
}