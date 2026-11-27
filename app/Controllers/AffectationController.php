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
use App\Models\Affectation;
use DateTimeImmutable;
use InvalidArgumentException;
use OutOfBoundsException;

final class AffectationController
{
    public function index(Request $request): void
    {
        PermissionMiddleware::require('affectations.voir');

        $filters = [
            'q' => trim((string) $request->input('q', '')),
            'service_id' => (int) $request->input('service_id', 0),
            'etat' => (string) $request->input('etat', ''),
            'date_from' => (string) $request->input('date_from', ''),
            'date_to' => (string) $request->input('date_to', ''),
        ];
        if (!in_array($filters['etat'], ['planifiee', 'en_cours', 'terminee'], true)) {
            $filters['etat'] = '';
        }
        foreach (['date_from', 'date_to'] as $dateField) {
            if (!$this->isValidDate($filters[$dateField])) {
                $filters[$dateField] = '';
            }
        }

        View::render('affectations/index', [
            'title' => 'Affectations',
            'affectations' => Affectation::all($filters),
            'summary' => Affectation::summary(),
            'services' => Affectation::eligibleServices(),
            'filters' => $filters,
            'canAdd' => PermissionMiddleware::check('affectations.ajouter'),
        ]);
    }

    public function create(Request $request): void
    {
        PermissionMiddleware::require('affectations.ajouter');

        View::render('affectations/create', [
            'title' => 'Nouvelle affectation',
            'agents' => Affectation::eligibleAgents(),
            'services' => Affectation::eligibleServices(),
            'fonctions' => Affectation::eligibleFonctions(),
            'selectedAgentId' => (int) $request->input('agent_id', 0),
        ]);
    }

    public function store(Request $request): void
    {
        PermissionMiddleware::require('affectations.ajouter');

        $data = [
            'agent_id' => (int) $request->input('agent_id', 0),
            'service_destination_id' => (int) $request->input('service_destination_id', 0),
            'fonction_id' => (int) $request->input('fonction_id', 0) ?: null,
            'date_debut' => trim((string) $request->input('date_debut', '')),
            'motif' => trim((string) $request->input('motif', '')),
            'decision_reference' => trim((string) $request->input('decision_reference', '')),
        ];

        if ($data['agent_id'] < 1 || $data['service_destination_id'] < 1) {
            $this->rejectForm('Sélectionnez un agent et un service de destination.', $data);
        }
        if (!$this->isValidDate($data['date_debut'])) {
            $this->rejectForm('La date d’effet est invalide.', $data);
        }
        if (mb_strlen($data['motif']) > 255 || mb_strlen($data['decision_reference']) > 80) {
            $this->rejectForm('Le motif ou la référence dépasse la longueur autorisée.', $data);
        }

        $data['valide_par_user_id'] = Auth::id();

        try {
            $id = Affectation::create($data);
        } catch (InvalidArgumentException $e) {
            $this->rejectForm($e->getMessage(), $data);
        }

        Audit::log('affectation.create', 'agents', $data['agent_id'], [
            'affectation_id' => $id,
            'service_destination_id' => $data['service_destination_id'],
            'fonction_id' => $data['fonction_id'],
            'date_debut' => $data['date_debut'],
        ]);

        $isPlanned = $data['date_debut'] > date('Y-m-d');
        Session::flash(
            'success',
            $isPlanned
                ? 'Affectation planifiée. Elle sera appliquée au premier accès à l’application à partir de sa date d’effet.'
                : 'Affectation enregistrée et appliquée à la fiche de l’agent.'
        );
        Response::redirect('/affectations');
    }

    public function cancel(Request $request, string $id): void
    {
        PermissionMiddleware::require('affectations.ajouter');

        try {
            $affectation = Affectation::cancelPlanned((int) $id);
        } catch (OutOfBoundsException) {
            Response::abort(404);
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/affectations');
        }

        Audit::log('affectation.cancel', 'agents', (int) $affectation['agent_id'], [
            'affectation_id' => (int) $affectation['id'],
            'service_destination_id' => (int) $affectation['service_destination_id'],
            'date_debut' => $affectation['date_debut'],
        ]);
        Session::flash('success', 'Affectation planifiée annulée.');
        Response::redirect('/affectations');
    }

    private function rejectForm(string $message, array $data): never
    {
        Session::flash('error', $message);
        Session::flash('_old', $data);
        Response::redirect('/affectations/create');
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
