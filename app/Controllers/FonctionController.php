<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Middleware\PermissionMiddleware;
use App\Models\Categorie;
use App\Models\Fonction;

final class FonctionController
{
    // ===== Onglets =====
    public function index(Request $request): void
    {
        PermissionMiddleware::require('fonctions.voir');

        View::render('fonctions/index', [
            'title'      => 'Fonctions & Catégories',
            'categories' => Categorie::all(),
            'fonctions'  => Fonction::all(true),
        ]);
    }

    // ===== Catégories =====
    public function createCategorie(Request $request): void
    {
        PermissionMiddleware::require('fonctions.ajouter');
        View::render('fonctions/categories_create', ['title' => 'Nouvelle catégorie']);
    }

    public function storeCategorie(Request $request): void
    {
        PermissionMiddleware::require('fonctions.ajouter');

        $data = [
            'code'        => strtoupper(trim((string) $request->input('code', ''))),
            'libelle'     => trim((string) $request->input('libelle', '')),
            'description' => trim((string) $request->input('description', '')),
            'statut'      => (string) $request->input('statut', 'actif'),
        ];

        $v = (new Validator($data))
            ->required('code')->required('libelle')
            ->minLength('code', 2)->minLength('libelle', 3)
            ->in('statut', ['actif', 'inactif']);

        if ($v->failed()) {
            Session::flash('error', $v->firstError());
            Response::redirect('/fonctions/categories/create');
        }

        if (Categorie::findByCode($data['code'])) {
            Session::flash('error', "Code catégorie « {$data['code']} » déjà utilisé.");
            Response::redirect('/fonctions/categories/create');
        }

        $id = Categorie::create($data);
        Audit::log('categorie.create', 'categories_professionnelles', $id);
        Session::flash('success', "Catégorie « {$data['libelle']} » créée.");
        Response::redirect('/fonctions');
    }

    public function editCategorie(Request $request, string $id): void
    {
        PermissionMiddleware::require('fonctions.modifier');

        $cat = Categorie::find((int) $id);
        if (!$cat) {
            Response::abort(404);
        }

        View::render('fonctions/categories_edit', [
            'title'     => 'Modifier : ' . $cat['libelle'],
            'categorie' => $cat,
        ]);
    }

    public function updateCategorie(Request $request, string $id): void
    {
        PermissionMiddleware::require('fonctions.modifier');

        $cat = Categorie::find((int) $id);
        if (!$cat) {
            Response::abort(404);
        }

        $data = [
            'code'        => strtoupper(trim((string) $request->input('code', ''))),
            'libelle'     => trim((string) $request->input('libelle', '')),
            'description' => trim((string) $request->input('description', '')),
            'statut'      => (string) $request->input('statut', 'actif'),
        ];

        $v = (new Validator($data))->required('code')->required('libelle')
            ->in('statut', ['actif', 'inactif']);
        if ($v->failed()) {
            Session::flash('error', $v->firstError());
            Response::redirect("/fonctions/categories/$id/edit");
        }

        $existing = Categorie::findByCode($data['code']);
        if ($existing && (int) $existing['id'] !== (int) $id) {
            Session::flash('error', "Code « {$data['code']} » déjà utilisé par une autre catégorie.");
            Response::redirect("/fonctions/categories/$id/edit");
        }

        Categorie::update((int) $id, $data);
        Audit::log('categorie.update', 'categories_professionnelles', (int) $id);
        Session::flash('success', 'Catégorie mise à jour.');
        Response::redirect('/fonctions');
    }

    // ===== Fonctions =====
    public function createFonction(Request $request): void
    {
        PermissionMiddleware::require('fonctions.ajouter');
        View::render('fonctions/fonctions_create', [
            'title'      => 'Nouvelle fonction',
            'categories' => Categorie::all(true),
        ]);
    }

    public function storeFonction(Request $request): void
    {
        PermissionMiddleware::require('fonctions.ajouter');

        $data = [
            'code'         => strtoupper(trim((string) $request->input('code', ''))),
            'libelle'      => trim((string) $request->input('libelle', '')),
            'description'  => trim((string) $request->input('description', '')),
            'categorie_id' => (int) $request->input('categorie_id', 0),
            'statut'       => (string) $request->input('statut', 'actif'),
        ];

        $v = (new Validator($data))
            ->required('code')->required('libelle')
            ->in('statut', ['actif', 'inactif']);

        if ($v->failed()) {
            Session::flash('error', $v->firstError());
            Response::redirect('/fonctions/fonctions/create');
        }

        if (Fonction::findByCode($data['code'])) {
            Session::flash('error', "Code fonction « {$data['code']} » déjà utilisé.");
            Response::redirect('/fonctions/fonctions/create');
        }

        $id = Fonction::create($data);
        Audit::log('fonction.create', 'fonctions', $id);
        Session::flash('success', "Fonction « {$data['libelle']} » créée.");
        Response::redirect('/fonctions');
    }

    public function editFonction(Request $request, string $id): void
    {
        PermissionMiddleware::require('fonctions.modifier');

        $f = Fonction::find((int) $id);
        if (!$f) {
            Response::abort(404);
        }

        View::render('fonctions/fonctions_edit', [
            'title'      => 'Modifier : ' . $f['libelle'],
            'fonction'   => $f,
            'categories' => Categorie::all(true),
        ]);
    }

    public function updateFonction(Request $request, string $id): void
    {
        PermissionMiddleware::require('fonctions.modifier');

        $f = Fonction::find((int) $id);
        if (!$f) {
            Response::abort(404);
        }

        $data = [
            'code'         => strtoupper(trim((string) $request->input('code', ''))),
            'libelle'      => trim((string) $request->input('libelle', '')),
            'description'  => trim((string) $request->input('description', '')),
            'categorie_id' => (int) $request->input('categorie_id', 0),
            'statut'       => (string) $request->input('statut', 'actif'),
        ];

        $v = (new Validator($data))->required('code')->required('libelle')
            ->in('statut', ['actif', 'inactif']);
        if ($v->failed()) {
            Session::flash('error', $v->firstError());
            Response::redirect("/fonctions/fonctions/$id/edit");
        }

        $existing = Fonction::findByCode($data['code']);
        if ($existing && (int) $existing['id'] !== (int) $id) {
            Session::flash('error', "Code « {$data['code']} » déjà utilisé.");
            Response::redirect("/fonctions/fonctions/$id/edit");
        }

        Fonction::update((int) $id, $data);
        Audit::log('fonction.update', 'fonctions', (int) $id);
        Session::flash('success', 'Fonction mise à jour.');
        Response::redirect('/fonctions');
    }

    public function archiveFonction(Request $request, string $id): void
    {
        PermissionMiddleware::require('fonctions.modifier');

        Fonction::archive((int) $id);
        Audit::log('fonction.archive', 'fonctions', (int) $id);
        Session::flash('success', 'Fonction archivée.');

        if ($request->isAjax()) Response::json(['success' => true]);
        Response::redirect('/fonctions');
    }

    public function reactivateFonction(Request $request, string $id): void
    {
        PermissionMiddleware::require('fonctions.modifier');

        Fonction::reactivate((int) $id);
        Audit::log('fonction.reactivate', 'fonctions', (int) $id);
        Session::flash('success', 'Fonction réactivée.');

        if ($request->isAjax()) Response::json(['success' => true]);
        Response::redirect('/fonctions');
    }
}