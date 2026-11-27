<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\View;
use App\Middleware\PermissionMiddleware;
use App\Models\Agent;
use App\Models\Dashboard;
use App\Models\Service;

final class DashboardController
{
    public function index(Request $request): void
    {
        PermissionMiddleware::require('dashboard.voir');

        $canViewAgents = PermissionMiddleware::check('agents.voir');
        $canCreateAgent = PermissionMiddleware::check('agents.ajouter');
        $canViewServices = PermissionMiddleware::check('services.voir');
        $canViewLeaveRequests = PermissionMiddleware::check('conges.voir');
        $canViewPresences = PermissionMiddleware::check('presences.voir');

        $cards = [];
        $agentsByService = [];

        if ($canViewAgents) {
            $agentCounts = Agent::countsByStatut();
            $cards[] = [
                'label' => 'Agents actifs',
                'value' => $agentCounts['actif'],
                'icon' => 'people',
                'color' => 'primary',
                'url' => '/agents',
            ];
            $cards[] = [
                'label' => 'Agents en congé',
                'value' => $agentCounts['conge'],
                'icon' => 'calendar-heart',
                'color' => 'info',
                'url' => '/agents?statut=conge',
            ];
            $agentsByService = Dashboard::agentsByService();
        }

        if ($canViewServices) {
            $cards[] = [
                'label' => 'Services actifs',
                'value' => Service::countActive(),
                'icon' => 'building',
                'color' => 'success',
                'url' => '/services',
            ];
        }

        if ($canViewLeaveRequests) {
            $cards[] = [
                'label' => 'Demandes de congé en attente',
                'value' => Dashboard::pendingLeaveRequests(),
                'icon' => 'hourglass-split',
                'color' => 'warning',
                'url' => null,
            ];
        }

        if ($canViewPresences) {
            $cards[] = [
                'label' => 'Présences saisies aujourd’hui',
                'value' => Dashboard::todayPresenceCount(),
                'icon' => 'check2-square',
                'color' => 'secondary',
                'url' => null,
            ];
        }

        View::render('dashboard/index', [
            'title' => 'Tableau de bord',
            'user' => Auth::user(),
            'cards' => $cards,
            'agentsByService' => $agentsByService,
            'canViewAgents' => $canViewAgents,
            'canCreateAgent' => $canCreateAgent,
        ]);
    }
}
