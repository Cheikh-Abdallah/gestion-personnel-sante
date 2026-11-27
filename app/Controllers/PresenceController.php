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
use App\Models\Presence;
use DateTimeImmutable;
use InvalidArgumentException;
use OutOfBoundsException;

final class PresenceController
{
    public function index(Request $request): void
    {
        PermissionMiddleware::require('presences.voir');

        $date = trim((string) $request->input('date', date('Y-m-d')));
        if (!$this->isValidDate($date)) {
            $date = date('Y-m-d');
        }

        $filters = [
            'date' => $date,
            'service_id' => (int) $request->input('service_id', 0),
            'statut' => (string) $request->input('statut', ''),
            'q' => trim((string) $request->input('q', '')),
        ];
        if (!isset(Presence::STATUTS[$filters['statut']])) {
            $filters['statut'] = '';
        }

        View::render('presences/index', [
            'title' => 'Présences',
            'presences' => Presence::all($filters),
            'summary' => Presence::summary($date, $filters['service_id']),
            'services' => Presence::eligibleServices(),
            'filters' => $filters,
            'statuts' => Presence::STATUTS,
            'canAdd' => PermissionMiddleware::check('presences.ajouter'),
            'canModify' => PermissionMiddleware::check('presences.modifier'),
        ]);
    }

    public function create(Request $request): void
    {
        PermissionMiddleware::require('presences.ajouter');

        View::render('presences/form', [
            'title' => 'Saisir une présence',
            'record' => null,
            'agents' => Presence::eligibleAgents(),
            'services' => Presence::eligibleServices(),
            'absenceTypes' => Presence::absenceTypes(),
            'statuts' => Presence::STATUTS,
            'selectedAgentId' => (int) $request->input('agent_id', 0),
        ]);
    }

    public function store(Request $request): void
    {
        PermissionMiddleware::require('presences.ajouter');
        $data = $this->formData($request);

        if ($message = $this->validateData($data)) {
            $this->rejectForm($message, $data);
        }

        $data['saisi_par_user_id'] = Auth::id();
        try {
            $id = Presence::create($data);
        } catch (InvalidArgumentException $e) {
            $this->rejectForm($e->getMessage(), $data);
        }

        Audit::log('presence.create', 'agents', $data['agent_id'], [
            'presence_id' => $id,
            'date_presence' => $data['date_presence'],
            'statut' => $data['statut'],
        ]);
        Session::flash('success', 'Présence enregistrée.');
        Response::redirect('/presences?date=' . rawurlencode($data['date_presence']));
    }

    public function edit(Request $request, string $id): void
    {
        PermissionMiddleware::require('presences.modifier');
        $record = Presence::find((int) $id);
        if (!$record) {
            Response::abort(404);
        }

        View::render('presences/form', [
            'title' => 'Modifier une présence',
            'record' => $record,
            'agents' => [],
            'services' => Presence::eligibleServices(),
            'absenceTypes' => Presence::absenceTypes(),
            'statuts' => Presence::STATUTS,
            'selectedAgentId' => (int) $record['agent_id'],
        ]);
    }

    public function update(Request $request, string $id): void
    {
        PermissionMiddleware::require('presences.modifier');
        $record = Presence::find((int) $id);
        if (!$record) {
            Response::abort(404);
        }

        $data = $this->formData($request);
        $data['agent_id'] = (int) $record['agent_id'];
        $data['date_presence'] = $record['date_presence'];

        if ($message = $this->validateData($data)) {
            Session::flash('error', $message);
            Response::redirect('/presences/' . (int) $id . '/edit');
        }

        $data['saisi_par_user_id'] = Auth::id();
        try {
            Presence::update((int) $id, $data);
        } catch (OutOfBoundsException) {
            Response::abort(404);
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/presences/' . (int) $id . '/edit');
        }

        Audit::log('presence.update', 'agents', $data['agent_id'], [
            'presence_id' => (int) $id,
            'date_presence' => $data['date_presence'],
            'statut' => $data['statut'],
        ]);
        Session::flash('success', 'Présence mise à jour.');
        Response::redirect('/presences?date=' . rawurlencode($data['date_presence']));
    }

    private function formData(Request $request): array
    {
        $status = (string) $request->input('statut', '');
        $minutesLate = $status === 'retard' ? (int) $request->input('minutes_retard', 0) : 0;

        return [
            'agent_id' => (int) $request->input('agent_id', 0),
            'service_id' => (int) $request->input('service_id', 0) ?: null,
            'date_presence' => trim((string) $request->input('date_presence', '')),
            'statut' => $status,
            'heure_arrivee' => trim((string) $request->input('heure_arrivee', '')) ?: null,
            'heure_depart' => trim((string) $request->input('heure_depart', '')) ?: null,
            'minutes_retard' => $minutesLate,
            'type_absence_id' => (int) $request->input('type_absence_id', 0) ?: null,
            'justification' => trim((string) $request->input('justification', '')),
        ];
    }

    private function validateData(array $data): ?string
    {
        if ($data['agent_id'] < 1) {
            return 'Sélectionnez un agent.';
        }
        if (!$this->isValidDate($data['date_presence']) || $data['date_presence'] > date('Y-m-d')) {
            return 'La date de présence est invalide ou située dans le futur.';
        }
        if (!isset(Presence::STATUTS[$data['statut']])) {
            return 'Le statut de présence sélectionné est invalide.';
        }
        if ($data['minutes_retard'] < 0 || $data['minutes_retard'] > 1440) {
            return 'Le nombre de minutes de retard doit être compris entre 0 et 1440.';
        }
        if ($data['statut'] === 'retard' && ($data['minutes_retard'] < 1 || $data['heure_arrivee'] === null)) {
            return 'Pour un retard, indiquez une heure d’arrivée et un nombre de minutes supérieur à zéro.';
        }
        if ($data['statut'] === 'absent_justifie' && $data['justification'] === '') {
            return 'Précisez le motif de l’absence justifiée.';
        }
        if (mb_strlen($data['justification']) > 2000) {
            return 'La justification ne peut pas dépasser 2000 caractères.';
        }
        if (!$this->isValidTime($data['heure_arrivee']) || !$this->isValidTime($data['heure_depart'])) {
            return 'Une heure saisie est invalide.';
        }

        return null;
    }

    private function rejectForm(string $message, array $data): never
    {
        Session::flash('error', $message);
        Session::flash('_old', $data);
        $agentId = (int) ($data['agent_id'] ?? 0);
        Response::redirect('/presences/create' . ($agentId > 0 ? '?agent_id=' . $agentId : ''));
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

    private function isValidTime(?string $time): bool
    {
        if ($time === null) {
            return true;
        }

        $parsed = DateTimeImmutable::createFromFormat('!H:i', $time);
        $errors = DateTimeImmutable::getLastErrors();

        return $parsed !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $parsed->format('H:i') === $time;
    }
}
