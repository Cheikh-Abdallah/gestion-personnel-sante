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
use App\Models\Planning;
use DateTimeImmutable;
use InvalidArgumentException;
use OutOfBoundsException;

final class PlanningController
{
    public function index(Request $request): void
    {
        PermissionMiddleware::require('plannings.voir');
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
            'q' => trim((string) $request->input('q', '')),
        ];
        View::render('plannings/index', [
            'title' => 'Plannings',
            'plannings' => Planning::all($filters),
            'services' => Planning::eligibleServices(),
            'filters' => $filters,
            'canAdd' => PermissionMiddleware::check('plannings.ajouter'),
            'canModify' => PermissionMiddleware::check('plannings.modifier'),
        ]);
    }

    public function create(Request $request): void
    {
        PermissionMiddleware::require('plannings.ajouter');
        View::render('plannings/form', [
            'title' => 'Ajouter au planning',
            'record' => null,
            'agents' => Planning::eligibleAgents(),
            'services' => Planning::eligibleServices(),
            'hours' => Planning::activeHours(),
            'selectedAgentId' => (int) $request->input('agent_id', 0),
        ]);
    }

    public function store(Request $request): void
    {
        PermissionMiddleware::require('plannings.ajouter');
        $data = $this->formData($request);
        if ($message = $this->validate($data)) {
            $this->rejectForm($message, $data);
        }
        $data['created_by_user_id'] = Auth::id();

        try {
            $id = Planning::save($data);
        } catch (InvalidArgumentException $e) {
            $this->rejectForm($e->getMessage(), $data);
        }

        Audit::log('planning.create', 'plannings', $id, [
            'agent_id' => $data['agent_id'],
            'date_planning' => $data['date_planning'],
            'horaire_id' => $data['horaire_id'],
        ]);
        Session::flash('success', 'Planning enregistré.');
        Response::redirect('/plannings?date_from=' . rawurlencode($data['date_planning']) . '&date_to=' . rawurlencode($data['date_planning']));
    }

    public function edit(Request $request, string $id): void
    {
        PermissionMiddleware::require('plannings.modifier');
        $record = Planning::find((int) $id);
        if (!$record) {
            Response::abort(404);
        }
        View::render('plannings/form', [
            'title' => 'Modifier un planning',
            'record' => $record,
            'agents' => Planning::eligibleAgents(),
            'services' => Planning::eligibleServices(),
            'hours' => Planning::activeHours(),
            'selectedAgentId' => (int) $record['agent_id'],
        ]);
    }

    public function update(Request $request, string $id): void
    {
        PermissionMiddleware::require('plannings.modifier');
        if (!Planning::find((int) $id)) {
            Response::abort(404);
        }
        $data = $this->formData($request);
        if ($message = $this->validate($data)) {
            Session::flash('error', $message);
            Response::redirect('/plannings/' . (int) $id . '/edit');
        }
        $data['created_by_user_id'] = Auth::id();
        try {
            Planning::save($data, (int) $id);
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/plannings/' . (int) $id . '/edit');
        }
        Audit::log('planning.update', 'plannings', (int) $id, [
            'agent_id' => $data['agent_id'],
            'date_planning' => $data['date_planning'],
            'horaire_id' => $data['horaire_id'],
        ]);
        Session::flash('success', 'Planning mis à jour.');
        Response::redirect('/plannings?date_from=' . rawurlencode($data['date_planning']) . '&date_to=' . rawurlencode($data['date_planning']));
    }

    public function delete(Request $request, string $id): void
    {
        PermissionMiddleware::require('plannings.modifier');
        $planning = Planning::find((int) $id);
        if (!$planning) {
            Response::abort(404);
        }
        Planning::delete((int) $id);
        Audit::log('planning.delete', 'plannings', (int) $id, [
            'agent_id' => (int) $planning['agent_id'],
            'date_planning' => $planning['date_planning'],
        ]);
        Session::flash('success', 'Planning supprimé.');
        Response::redirect('/plannings?date_from=' . rawurlencode($planning['date_planning']) . '&date_to=' . rawurlencode($planning['date_planning']));
    }

    private function formData(Request $request): array
    {
        return [
            'agent_id' => (int) $request->input('agent_id', 0),
            'service_id' => (int) $request->input('service_id', 0),
            'horaire_id' => (int) $request->input('horaire_id', 0),
            'date_planning' => trim((string) $request->input('date_planning', '')),
            'equipe' => trim((string) $request->input('equipe', '')),
            'notes' => trim((string) $request->input('notes', '')),
        ];
    }

    private function validate(array $data): ?string
    {
        if ($data['agent_id'] < 1 || $data['service_id'] < 1 || $data['horaire_id'] < 1) {
            return 'Sélectionnez un agent, un service et un horaire.';
        }
        if (!$this->isValidDate($data['date_planning'])) {
            return 'La date du planning est invalide.';
        }
        if (mb_strlen($data['equipe']) > 50 || mb_strlen($data['notes']) > 2000) {
            return 'Le nom de l’équipe ou les notes dépassent la longueur autorisée.';
        }
        return null;
    }

    private function rejectForm(string $message, array $data): never
    {
        Session::flash('error', $message);
        Session::flash('_old', $data);
        Response::redirect('/plannings/create' . (!empty($data['agent_id']) ? '?agent_id=' . (int) $data['agent_id'] : ''));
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
