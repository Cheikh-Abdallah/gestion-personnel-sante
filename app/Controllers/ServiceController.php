<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Models\Service;
use App\Models\User;
use App\Middleware\PermissionMiddleware;

final class ServiceController
{
    public function index(Request $request): void
    {
        PermissionMiddleware::require('services.voir');

        View::render('services/index', [
            'title'    => 'Services',
            'services' => Service::all(true),
        ]);
    }

    public function create(Request $request): void
    {
        PermissionMiddleware::require('services.ajouter');

        View::render('services/create', [
            'title'  => 'Nouveau service',
            'users'  => User::allActive(),
        ]);
    }

    public function store(Request $request): void
    {
        PermissionMiddleware::require('services.ajouter');

        $data = [
            'code'               => strtoupper(trim((string) $request->input('code', ''))),
            'nom'                => trim((string) $request->input('nom', '')),
            'description'        => trim((string) $request->input('description', '')),
            'localisation'       => trim((string) $request->input('localisation', '')),
            'responsable_user_id'=> (int) $request->input('responsable_user_id', 0),
            'statut'             => (string) $request->input('statut', 'actif'),
        ];

        $v = (new Validator($data))
            ->required('code', 'Code')
            ->required('nom', 'Nom')
            ->minLength('code', 2, 'Code')
            ->minLength('nom', 3, 'Nom')
            ->in('statut', ['actif', 'inactif'], 'Statut');

        if ($v->failed()) {
            if ($request->isAjax()) {
                Response::json(['error' => $v->firstError()], 422);
            }
            Session::flash('error', $v->firstError());
            Response::redirect('/services/create');
        }

        if (Service::findByCode($data['code'])) {
            $msg = "Un service avec le code « {$data['code']} » existe déjà.";
            if ($request->isAjax()) {
                Response::json(['error' => $msg], 409);
            }
            Session::flash('error', $msg);
            Response::redirect('/services/create');
        }

        $id = Service::create($data);

        \App\Core\Audit::log('service.create', 'services', $id, ['code' => $data['code']]);
        Session::flash('success', "Service « {$data['nom']} » créé.");

        if ($request->isAjax()) {
            Response::json(['success' => true, 'redirect' => '/services']);
        }
        Response::redirect('/services');
    }

    public function show(Request $request, string $id): void
    {
        PermissionMiddleware::require('services.voir');

        $service = Service::find((int) $id);
        if (!$service) {
            Response::abort(404, 'Service introuvable.');
        }

        View::render('services/show', [
            'title'   => $service['nom'],
            'service' => $service,
        ]);
    }

    public function edit(Request $request, string $id): void
    {
        PermissionMiddleware::require('services.modifier');

        $service = Service::find((int) $id);
        if (!$service) {
            Response::abort(404, 'Service introuvable.');
        }

        View::render('services/edit', [
            'title'   => 'Modifier : ' . $service['nom'],
            'service' => $service,
            'users'   => User::allActive(),
        ]);
    }

    public function update(Request $request, string $id): void
    {
        PermissionMiddleware::require('services.modifier');

        $service = Service::find((int) $id);
        if (!$service) {
            Response::abort(404, 'Service introuvable.');
        }

        $data = [
            'code'               => strtoupper(trim((string) $request->input('code', ''))),
            'nom'                => trim((string) $request->input('nom', '')),
            'description'        => trim((string) $request->input('description', '')),
            'localisation'       => trim((string) $request->input('localisation', '')),
            'responsable_user_id'=> (int) $request->input('responsable_user_id', 0),
            'statut'             => (string) $request->input('statut', 'actif'),
        ];

        $v = (new Validator($data))
            ->required('code')->required('nom')
            ->in('statut', ['actif', 'inactif']);

        if ($v->failed()) {
            Session::flash('error', $v->firstError());
            Response::redirect('/services/' . $id . '/edit');
        }

        $existing = Service::findByCode($data['code']);
        if ($existing && (int) $existing['id'] !== (int) $id) {
            Session::flash('error', "Le code « {$data['code']} » est déjà utilisé par un autre service.");
            Response::redirect('/services/' . $id . '/edit');
        }

        Service::update((int) $id, $data);

        \App\Core\Audit::log('service.update', 'services', (int) $id, ['code' => $data['code']]);
        Session::flash('success', 'Service mis à jour.');
        Response::redirect('/services');
    }

    public function archive(Request $request, string $id): void
    {
        PermissionMiddleware::require('services.desactiver');

        $service = Service::find((int) $id);
        if (!$service) {
            Response::abort(404);
        }

        Service::archive((int) $id);
        \App\Core\Audit::log('service.archive', 'services', (int) $id);
        Session::flash('success', "Service « {$service['nom']} » archivé.");

        if ($request->isAjax()) {
            Response::json(['success' => true]);
        }
        Response::redirect('/services');
    }

    public function reactivate(Request $request, string $id): void
    {
        PermissionMiddleware::require('services.modifier');

        Service::reactivate((int) $id);
        \App\Core\Audit::log('service.reactivate', 'services', (int) $id);
        Session::flash('success', 'Service réactivé.');

        if ($request->isAjax()) {
            Response::json(['success' => true]);
        }
        Response::redirect('/services');
    }
}