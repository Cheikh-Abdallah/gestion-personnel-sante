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
use App\Models\Garde;
use DateTimeImmutable;
use InvalidArgumentException;
use OutOfBoundsException;

final class GardeController
{
    public function index(Request $request): void
    {
        PermissionMiddleware::require('gardes.voir');
        $today = date('Y-m-d');
        $dateFrom = trim((string) $request->input('date_from', $today));
        $dateTo = trim((string) $request->input('date_to', $today));
        if (!$this->isValidDate($dateFrom)) {
            $dateFrom = $today;
        }
        if (!$this->isValidDate($dateTo) || $dateTo < $dateFrom) {
            $dateTo = $dateFrom;
        }
        $filters = [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'service_id' => (int) $request->input('service_id', 0),
            'statut' => (string) $request->input('statut', ''),
            'q' => trim((string) $request->input('q', '')),
        ];
        if (!isset(Garde::STATUTS[$filters['statut']])) {
            $filters['statut'] = '';
        }
        View::render('gardes/index', [
            'title' => 'Gardes',
            'gardes' => Garde::all($filters),
            'services' => Garde::activeServices(),
            'filters' => $filters,
            'statuts' => Garde::STATUTS,
            'types' => Garde::TYPES,
            'canAdd' => PermissionMiddleware::check('gardes.ajouter'),
            'canModify' => PermissionMiddleware::check('gardes.modifier'),
        ]);
    }

    public function create(Request $request): void
    {
        PermissionMiddleware::require('gardes.ajouter');
        View::render('gardes/form', [
            'title' => 'Planifier une garde',
            'record' => null,
            'agents' => Garde::activeAgents(),
            'services' => Garde::activeServices(),
            'selectedAgentId' => (int) $request->input('agent_id', 0),
        ]);
    }

    public function store(Request $request): void
    {
        PermissionMiddleware::require('gardes.ajouter');
        $data = $this->formData($request);
        if ($message = $this->validate($data)) {
            $this->rejectForm($message, $data);
        }
        $data['responsable_user_id'] = Auth::id();
        try {
            $id = Garde::save($data);
        } catch (InvalidArgumentException $e) {
            $this->rejectForm($e->getMessage(), $data);
        }
        Audit::log('garde.create', 'gardes', $id, [
            'agent_id' => $data['agent_id'],
            'date_garde' => $data['date_garde'],
            'type_garde' => $data['type_garde'],
        ]);
        Session::flash('success', 'Garde planifiée.');
        Response::redirect('/gardes?date_from=' . rawurlencode($data['date_garde']) . '&date_to=' . rawurlencode($data['date_garde']));
    }

    public function edit(Request $request, string $id): void
    {
        PermissionMiddleware::require('gardes.modifier');
        $record = Garde::find((int) $id);
        if (!$record) {
            Response::abort(404);
        }
        View::render('gardes/form', [
            'title' => 'Modifier une garde',
            'record' => $record,
            'agents' => Garde::activeAgents(),
            'services' => Garde::activeServices(),
            'selectedAgentId' => (int) $record['agent_id'],
        ]);
    }

    public function update(Request $request, string $id): void
    {
        PermissionMiddleware::require('gardes.modifier');
        $record = Garde::find((int) $id);
        if (!$record) {
            Response::abort(404);
        }
        if ($record['statut'] !== 'planifiee') {
            Session::flash('error', 'Seule une garde planifiée peut être modifiée.');
            Response::redirect('/gardes');
        }
        $data = $this->formData($request);
        if ($message = $this->validate($data)) {
            Session::flash('error', $message);
            Response::redirect('/gardes/' . (int) $id . '/edit');
        }
        $data['responsable_user_id'] = Auth::id();
        try {
            Garde::save($data, (int) $id);
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/gardes/' . (int) $id . '/edit');
        }
        Audit::log('garde.update', 'gardes', (int) $id, [
            'agent_id' => $data['agent_id'],
            'date_garde' => $data['date_garde'],
        ]);
        Session::flash('success', 'Garde mise à jour.');
        Response::redirect('/gardes?date_from=' . rawurlencode($data['date_garde']) . '&date_to=' . rawurlencode($data['date_garde']));
    }

    public function updateStatus(Request $request, string $id): void
    {
        PermissionMiddleware::require('gardes.modifier');
        $status = (string) $request->input('statut', '');
        try {
            $guard = Garde::updateStatus((int) $id, $status);
        } catch (OutOfBoundsException) {
            Response::abort(404);
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/gardes');
        }
        Audit::log('garde.status', 'gardes', (int) $id, ['statut' => $status]);
        Session::flash('success', 'Statut de la garde mis à jour.');
        Response::redirect('/gardes?date_from=' . rawurlencode($guard['date_garde']) . '&date_to=' . rawurlencode($guard['date_garde']));
    }

    private function formData(Request $request): array
    {
        return [
            'agent_id' => (int) $request->input('agent_id', 0),
            'service_id' => (int) $request->input('service_id', 0),
            'date_garde' => trim((string) $request->input('date_garde', '')),
            'heure_debut' => trim((string) $request->input('heure_debut', '')),
            'heure_fin' => trim((string) $request->input('heure_fin', '')),
            'type_garde' => (string) $request->input('type_garde', ''),
            'notes' => trim((string) $request->input('notes', '')),
        ];
    }

    private function validate(array $data): ?string
    {
        if ($data['agent_id'] < 1 || $data['service_id'] < 1) {
            return 'Sélectionnez un agent et un service.';
        }
        if (!$this->isValidDate($data['date_garde'])) {
            return 'La date de garde est invalide.';
        }
        if (!isset(Garde::TYPES[$data['type_garde']])) {
            return 'Le type de garde est invalide.';
        }
        if (!$this->isValidTime($data['heure_debut']) || !$this->isValidTime($data['heure_fin'])
            || $data['heure_debut'] === $data['heure_fin']) {
            return 'Les heures de début et de fin sont invalides ou identiques.';
        }
        if (mb_strlen($data['notes']) > 2000) {
            return 'Les notes ne peuvent pas dépasser 2000 caractères.';
        }
        return null;
    }

    private function rejectForm(string $message, array $data): never
    {
        Session::flash('error', $message);
        Session::flash('_old', $data);
        Response::redirect('/gardes/create' . (!empty($data['agent_id']) ? '?agent_id=' . (int) $data['agent_id'] : ''));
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

    private function isValidTime(string $time): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!H:i', $time);
        $errors = DateTimeImmutable::getLastErrors();
        return $parsed !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $parsed->format('H:i') === $time;
    }
}
