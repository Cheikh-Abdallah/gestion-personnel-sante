<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Middleware\PermissionMiddleware;
use App\Models\Conge;
use DateTimeImmutable;
use InvalidArgumentException;
use OutOfBoundsException;
use RuntimeException;
use Throwable;

final class CongeController
{
    private const MAX_UPLOAD_SIZE = 5242880;

    public function index(Request $request): void
    {
        PermissionMiddleware::require('conges.voir');
        $ownAgentId = $this->ownAgentId();
        $isAgent = Auth::hasRole('agent');

        $filters = [
            'statut' => (string) $request->input('statut', ''),
            'q' => trim((string) $request->input('q', '')),
        ];
        if (!isset(Conge::STATUTS[$filters['statut']])) {
            $filters['statut'] = '';
        }

        View::render('conges/index', [
            'title' => 'Congés',
            'requests' => Conge::requests([
                'agent_id' => $isAgent ? ($ownAgentId ?? -1) : null,
                'statut' => $filters['statut'],
                'q' => $isAgent ? '' : $filters['q'],
            ]),
            'summary' => Conge::summary($isAgent ? ($ownAgentId ?? -1) : null),
            'balances' => $ownAgentId ? Conge::balances($ownAgentId) : [],
            'filters' => $filters,
            'statuts' => Conge::STATUTS,
            'canAdd' => PermissionMiddleware::check('conges.ajouter'),
            'canApprove' => PermissionMiddleware::check('conges.valider'),
            'canReject' => PermissionMiddleware::check('conges.rejeter'),
            'canCancel' => PermissionMiddleware::check('conges.annuler'),
            'canManageBalances' => PermissionMiddleware::check('conges.valider'),
            'isAgent' => $isAgent,
            'hasAgentProfile' => $ownAgentId !== null,
            'ownAgentId' => $ownAgentId,
            'typesAvailable' => Conge::activeTypes() !== [],
        ]);
    }

    public function create(Request $request): void
    {
        PermissionMiddleware::require('conges.ajouter');
        $isAgent = Auth::hasRole('agent');
        $ownAgentId = $this->ownAgentId();

        if ($isAgent && $ownAgentId === null) {
            Session::flash('error', 'Votre compte n’est pas associé à un dossier agent.');
            Response::redirect('/conges');
        }

        View::render('conges/create', [
            'title' => 'Nouvelle demande de congé',
            'types' => Conge::activeTypes(),
            'agents' => $isAgent ? [] : Conge::eligibleAgents(),
            'isAgent' => $isAgent,
            'ownAgentId' => $ownAgentId,
            'selectedAgentId' => $isAgent ? $ownAgentId : (int) $request->input('agent_id', 0),
        ]);
    }

    public function store(Request $request): void
    {
        PermissionMiddleware::require('conges.ajouter');
        $isAgent = Auth::hasRole('agent');
        $ownAgentId = $this->ownAgentId();
        if ($isAgent && $ownAgentId === null) {
            Session::flash('error', 'Votre compte n’est pas associé à un dossier agent.');
            Response::redirect('/conges');
        }

        $data = [
            'agent_id' => $isAgent ? (int) $ownAgentId : (int) $request->input('agent_id', 0),
            'type_conge_id' => (int) $request->input('type_conge_id', 0),
            'date_debut' => trim((string) $request->input('date_debut', '')),
            'date_fin' => trim((string) $request->input('date_fin', '')),
            'motif' => trim((string) $request->input('motif', '')),
            'justificatif_path' => null,
        ];

        if ($data['agent_id'] < 1 || $data['type_conge_id'] < 1) {
            $this->rejectForm('Sélectionnez un agent et un type de congé.', $data);
        }
        if (!$this->isValidDate($data['date_debut']) || !$this->isValidDate($data['date_fin'])) {
            $this->rejectForm('Les dates de la demande sont invalides.', $data);
        }
        if ($data['date_debut'] < date('Y-m-d') || $data['date_fin'] < $data['date_debut']) {
            $this->rejectForm('La période doit commencer aujourd’hui ou ultérieurement et se terminer après son début.', $data);
        }
        if (mb_strlen($data['motif']) > 2000) {
            $this->rejectForm('Le motif ne peut pas dépasser 2000 caractères.', $data);
        }

        $types = [];
        foreach (Conge::activeTypes() as $type) {
            $types[(int) $type['id']] = $type;
        }
        $selectedType = $types[$data['type_conge_id']] ?? null;
        if (!$selectedType) {
            $this->rejectForm('Le type de congé choisi est indisponible.', $data);
        }

        try {
            $data['justificatif_path'] = $this->storeAttachment(
                $_FILES['justificatif'] ?? [],
                (bool) $selectedType['justificatif_requis']
            );
            $id = Conge::createRequest($data);
        } catch (Throwable $e) {
            $this->deleteAttachment($data['justificatif_path']);
            if ($e instanceof RuntimeException || $e instanceof InvalidArgumentException) {
                $this->rejectForm($e->getMessage(), $data);
            }
            throw $e;
        }

        Audit::log('conge.create', 'agents', $data['agent_id'], [
            'demande_id' => $id,
            'type_conge_id' => $data['type_conge_id'],
            'date_debut' => $data['date_debut'],
            'date_fin' => $data['date_fin'],
        ]);
        Session::flash('success', 'Demande de congé envoyée pour validation.');
        Response::redirect('/conges');
    }

    public function approve(Request $request, string $id): void
    {
        PermissionMiddleware::require('conges.valider');
        try {
            $leave = Conge::approve((int) $id, (int) Auth::id());
        } catch (OutOfBoundsException) {
            Response::abort(404);
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/conges');
        }

        Audit::log('conge.approve', 'agents', (int) $leave['agent_id'], [
            'demande_id' => (int) $id,
            'type_conge_id' => (int) $leave['type_conge_id'],
            'nb_jours' => (float) $leave['nb_jours'],
        ]);
        Session::flash('success', 'Demande de congé approuvée et débitée du solde.');
        Response::redirect('/conges');
    }

    public function reject(Request $request, string $id): void
    {
        PermissionMiddleware::require('conges.rejeter');
        $reason = trim((string) $request->input('motif_rejet', ''));
        if ($reason === '' || mb_strlen($reason) > 2000) {
            Session::flash('error', 'Un motif de refus est obligatoire et ne doit pas dépasser 2000 caractères.');
            Response::redirect('/conges');
        }

        try {
            $leave = Conge::reject((int) $id, (int) Auth::id(), $reason);
        } catch (OutOfBoundsException) {
            Response::abort(404);
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/conges');
        }

        Audit::log('conge.reject', 'agents', (int) $leave['agent_id'], [
            'demande_id' => (int) $id,
            'motif_rejet' => $reason,
        ]);
        Session::flash('success', 'Demande de congé refusée.');
        Response::redirect('/conges');
    }

    public function cancel(Request $request, string $id): void
    {
        $canCancelAny = PermissionMiddleware::check('conges.annuler');
        if (!$canCancelAny) {
            PermissionMiddleware::require('conges.ajouter');
        }
        $ownerAgentId = Auth::hasRole('agent') ? $this->ownAgentId() : null;

        try {
            $leave = Conge::cancel((int) $id, (int) Auth::id(), $canCancelAny, $ownerAgentId);
        } catch (OutOfBoundsException) {
            Response::abort(404);
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/conges');
        }

        Audit::log('conge.cancel', 'agents', (int) $leave['agent_id'], [
            'demande_id' => (int) $id,
            'ancien_statut' => $leave['statut'],
        ]);
        Session::flash('success', 'Demande de congé annulée.');
        Response::redirect('/conges');
    }

    public function balances(Request $request): void
    {
        PermissionMiddleware::require('conges.valider');
        View::render('conges/balances', [
            'title' => 'Soldes de congés',
            'balances' => Conge::balances(),
            'agents' => Conge::eligibleAgents(),
            'types' => Conge::activeTypes(),
        ]);
    }

    public function saveBalance(Request $request): void
    {
        PermissionMiddleware::require('conges.valider');
        $data = [
            'agent_id' => (int) $request->input('agent_id', 0),
            'type_conge_id' => (int) $request->input('type_conge_id', 0),
            'annee' => (int) $request->input('annee', 0),
            'jours_acquis' => $this->parseDays($request->input('jours_acquis', '')),
            'jours_reportes' => $this->parseDays($request->input('jours_reportes', '')),
        ];

        if ($data['agent_id'] < 1 || $data['type_conge_id'] < 1) {
            $this->rejectBalance('Sélectionnez un agent et un type de congé.');
        }
        if ($data['annee'] < 1901 || $data['annee'] > 2155
            || $data['jours_acquis'] === null || $data['jours_reportes'] === null) {
            $this->rejectBalance('L’année ou le nombre de jours est invalide.');
        }

        try {
            Conge::saveBalance($data);
        } catch (InvalidArgumentException $e) {
            $this->rejectBalance($e->getMessage());
        }

        Audit::log('conge.balance.update', 'agents', $data['agent_id'], [
            'type_conge_id' => $data['type_conge_id'],
            'annee' => $data['annee'],
            'jours_acquis' => $data['jours_acquis'],
            'jours_reportes' => $data['jours_reportes'],
        ]);
        Session::flash('success', 'Solde de congé enregistré.');
        Response::redirect('/conges/soldes');
    }

    public function downloadAttachment(Request $request, string $id): never
    {
        PermissionMiddleware::require('conges.voir');
        $leave = Conge::find((int) $id);
        if (!$leave) {
            Response::abort(404);
        }
        if (Auth::hasRole('agent') && (int) $leave['agent_id'] !== (int) $this->ownAgentId()) {
            Response::abort(404);
        }
        if (!$leave['justificatif_path']) {
            Response::abort(404);
        }

        $path = dirname(__DIR__, 2) . '/storage/conges/justificatifs/' . basename($leave['justificatif_path']);
        if (!is_file($path)) {
            Response::abort(404);
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
            Response::abort(404);
        }

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($path));
        header('Content-Disposition: attachment; filename="justificatif_demande_' . (int) $id . '.' . $this->extensionForMime($mime) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    private function storeAttachment(array $file, bool $required): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            if ($required) {
                throw new RuntimeException('Un justificatif est obligatoire pour ce type de congé.');
            }
            return null;
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Le justificatif n’a pas pu être téléversé.');
        }
        $maxSize = (int) ($_ENV['UPLOAD_MAX_SIZE'] ?? self::MAX_UPLOAD_SIZE);
        if ((int) ($file['size'] ?? 0) > $maxSize) {
            throw new RuntimeException('Le justificatif dépasse la taille maximale de ' . round($maxSize / 1048576, 1) . ' Mo.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $extensions = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
        if (!isset($extensions[$mime])) {
            throw new RuntimeException('Format de justificatif invalide (PDF, JPG ou PNG uniquement).');
        }

        $directory = dirname(__DIR__, 2) . '/storage/conges/justificatifs';
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException('Impossible de créer le répertoire des justificatifs.');
        }

        $filename = 'conge_' . bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
        if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
            throw new RuntimeException('Impossible d’enregistrer le justificatif.');
        }

        return $filename;
    }

    private function deleteAttachment(?string $filename): void
    {
        if ($filename === null) {
            return;
        }
        $path = dirname(__DIR__, 2) . '/storage/conges/justificatifs/' . basename($filename);
        if (is_file($path) && !unlink($path)) {
            error_log('Impossible de supprimer le justificatif temporaire de congé : ' . $path);
        }
    }

    private function extensionForMime(string $mime): string
    {
        return ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'][$mime];
    }

    private function rejectForm(string $message, array $data): never
    {
        Session::flash('error', $message);
        Session::flash('_old', $data);
        Response::redirect('/conges/create' . (!empty($data['agent_id']) ? '?agent_id=' . (int) $data['agent_id'] : ''));
    }

    private function rejectBalance(string $message): never
    {
        Session::flash('error', $message);
        Response::redirect('/conges/soldes');
    }

    private function ownAgentId(): ?int
    {
        $id = Auth::user()['agent_id'] ?? null;
        return $id ? (int) $id : null;
    }

    private function parseDays(mixed $value): ?float
    {
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            return null;
        }
        $value = str_replace(',', '.', trim((string) $value));
        if ($value === '' || !is_numeric($value) || (float) $value < 0 || !preg_match('/^\d{1,5}(?:\.\d)?$/', $value)) {
            return null;
        }

        return (float) $value;
    }

    private function isValidDate(string $date): bool
    {
        if ($date === '') {
            return false;
        }
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = DateTimeImmutable::getLastErrors();

        return $parsed !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $parsed->format('Y-m-d') === $date;
    }
}
