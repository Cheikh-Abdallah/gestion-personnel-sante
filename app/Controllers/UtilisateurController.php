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
use App\Models\User;
use InvalidArgumentException;
use OutOfBoundsException;

final class UtilisateurController
{
    public function index(Request $request): void
    {
        PermissionMiddleware::require('utilisateurs.voir');
        $status = (string) $request->input('statut', '');
        if (!isset(User::STATUTS[$status])) {
            $status = '';
        }
        $filters = [
            'q' => trim((string) $request->input('q', '')),
            'statut' => $status,
        ];
        View::render('utilisateurs/index', [
            'title' => 'Utilisateurs',
            'users' => User::all($filters),
            'filters' => $filters,
            'statuses' => User::STATUTS,
            'canAdd' => PermissionMiddleware::check('utilisateurs.ajouter'),
            'canEdit' => PermissionMiddleware::check('utilisateurs.modifier'),
        ]);
    }

    public function create(Request $request): void
    {
        PermissionMiddleware::require('utilisateurs.ajouter');
        View::render('utilisateurs/form', [
            'title' => 'Créer un utilisateur',
            'user' => null,
            'roles' => User::roles(),
            'agents' => User::agents(),
            'statuses' => User::STATUTS,
            'canDisable' => PermissionMiddleware::check('utilisateurs.desactiver'),
        ]);
    }

    public function store(Request $request): void
    {
        PermissionMiddleware::require('utilisateurs.ajouter');
        $data = $this->formData($request, true);
        if ($message = $this->validate($data, true)) {
            $this->rejectForm($message, $data, '/utilisateurs/create');
        }
        $data['statut'] = 'actif';

        try {
            $id = User::create($data);
        } catch (InvalidArgumentException $e) {
            $this->rejectForm($e->getMessage(), $data, '/utilisateurs/create');
        }
        Audit::log('user.create', 'users', $id, [
            'role_id' => $data['role_id'],
            'statut' => $data['statut'],
        ]);
        Session::flash('success', 'Utilisateur créé. Communiquez son mot de passe de façon sécurisée.');
        Response::redirect('/utilisateurs');
    }

    public function edit(Request $request, string $id): void
    {
        PermissionMiddleware::require('utilisateurs.modifier');
        $user = User::find((int) $id);
        if (!$user) {
            Response::abort(404);
        }
        View::render('utilisateurs/form', [
            'title' => 'Modifier un utilisateur',
            'user' => $user,
            'roles' => User::roles(),
            'agents' => User::agents(),
            'statuses' => User::STATUTS,
            'canDisable' => PermissionMiddleware::check('utilisateurs.desactiver'),
        ]);
    }

    public function update(Request $request, string $id): void
    {
        PermissionMiddleware::require('utilisateurs.modifier');
        $user = User::find((int) $id);
        if (!$user) {
            Response::abort(404);
        }

        $data = $this->formData($request, false);
        if ($data['statut'] !== $user['statut']) {
            PermissionMiddleware::require('utilisateurs.desactiver');
        }
        if ($message = $this->validate($data, false)) {
            $this->rejectForm($message, $data, '/utilisateurs/' . (int) $id . '/edit');
        }

        if (Auth::id() === (int) $id
            && ($data['statut'] !== 'actif' || $data['role_id'] !== (int) $user['role_id'])) {
            $this->rejectForm('Vous ne pouvez pas désactiver votre compte ni modifier votre propre rôle.', $data, '/utilisateurs/' . (int) $id . '/edit');
        }

        try {
            User::update((int) $id, $data);
        } catch (InvalidArgumentException $e) {
            $this->rejectForm($e->getMessage(), $data, '/utilisateurs/' . (int) $id . '/edit');
        } catch (OutOfBoundsException) {
            Response::abort(404);
        }

        if (Auth::id() === (int) $id) {
            Auth::refresh();
        }
        Audit::log('user.update', 'users', (int) $id, [
            'role_id' => $data['role_id'],
            'statut' => $data['statut'],
            'password_changed' => $data['password'] !== null,
        ]);
        Session::flash('success', 'Utilisateur mis à jour.');
        Response::redirect('/utilisateurs');
    }

    private function formData(Request $request, bool $creating): array
    {
        return [
            'nom' => trim((string) $request->input('nom', '')),
            'prenom' => trim((string) $request->input('prenom', '')),
            'email' => mb_strtolower(trim((string) $request->input('email', ''))),
            'role_id' => (int) $request->input('role_id', 0),
            'agent_id' => (int) $request->input('agent_id', 0) ?: null,
            'statut' => $creating ? 'actif' : (string) $request->input('statut', 'actif'),
            'password' => (string) $request->input('password', ''),
            'password_confirmation' => (string) $request->input('password_confirmation', ''),
        ];
    }

    private function validate(array &$data, bool $creating): ?string
    {
        if ($data['nom'] === '' || $data['prenom'] === '' || $data['email'] === '') {
            return 'Le nom, le prénom et l’adresse e-mail sont obligatoires.';
        }
        if (mb_strlen($data['nom']) > 100 || mb_strlen($data['prenom']) > 100
            || mb_strlen($data['email']) > 150 || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return 'Vérifiez les longueurs et le format de l’adresse e-mail.';
        }
        if ($data['role_id'] < 1) {
            return 'Sélectionnez un rôle.';
        }
        if (!isset(User::STATUTS[$data['statut']])) {
            return 'Le statut choisi est invalide.';
        }
        if ($creating || $data['password'] !== '') {
            if (mb_strlen($data['password']) < 12 || strlen($data['password']) > 72) {
                return 'Le mot de passe doit contenir au moins 12 caractères et 72 octets maximum.';
            }
            if ($data['password'] !== $data['password_confirmation']) {
                return 'La confirmation du mot de passe ne correspond pas.';
            }
        } else {
            $data['password'] = null;
        }

        return null;
    }

    private function rejectForm(string $message, array $data, string $path): never
    {
        unset($data['password'], $data['password_confirmation']);
        Session::flash('error', $message);
        Session::flash('_old', $data);
        Response::redirect($path);
    }
}
