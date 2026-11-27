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
use App\Models\Agent;
use App\Models\Affectation;
use App\Models\Categorie;
use App\Models\Conge;
use App\Models\Fonction;
use App\Models\Garde;
use App\Models\Planning;
use App\Models\Presence;
use App\Models\Service;
use App\Models\Document;
use App\Models\Historique;

final class AgentController
{
    public function index(Request $request): void
    {
        PermissionMiddleware::require('agents.voir');

        $filters = [
            'q'             => (string) $request->input('q', ''),
            'service_id'    => (int) $request->input('service_id', 0),
            'categorie_id'  => (int) $request->input('categorie_id', 0),
            'fonction_id'   => (int) $request->input('fonction_id', 0),
            'statut'        => (string) $request->input('statut', ''),
            'include_archived' => (bool) $request->input('archived', false),
        ];

        View::render('agents/index', [
            'title'      => 'Agents',
            'agents'     => Agent::all($filters),
            'filters'    => $filters,
            'services'   => Service::all(),
            'categories' => Categorie::all(true),
            'fonctions'  => Fonction::all(),
            'counts'     => Agent::countsByStatut(),
        ]);
    }

    public function create(Request $request): void
    {
        PermissionMiddleware::require('agents.ajouter');

        View::render('agents/create', [
            'title'      => 'Nouvel agent',
            'matricule'  => Agent::generateMatricule(),
            'services'   => Service::all(),
            'categories' => Categorie::all(true),
            'fonctions'  => Fonction::all(),
        ]);
    }

    public function store(Request $request): void
    {
        PermissionMiddleware::require('agents.ajouter');

        $data = $this->extractData($request);
        $data['matricule'] = Agent::generateMatricule();

        $v = (new Validator($data))
            ->required('nom', 'Nom')
            ->required('prenom', 'Prénom')
            ->in('statut', Agent::STATUTS);

        if ($v->failed()) {
            Session::flash('error', $v->firstError());
            Session::flash('_old', $data);
            Response::redirect('/agents/create');
        }

        try {
            $data['photo'] = upload_photo($_FILES['photo'] ?? []);
        } catch (\RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            Session::flash('_old', $data);
            Response::redirect('/agents/create');
        }

        $id = Agent::create($data);
        Audit::log('agent.create', 'agents', $id, ['matricule' => $data['matricule']]);

        Session::flash('success', "Agent {$data['prenom']} {$data['nom']} créé (matricule : {$data['matricule']}).");
        Response::redirect('/agents/' . $id);
    }

    public function show(Request $request, string $id): void
    {
        PermissionMiddleware::require('agents.voir');

        $agent = Agent::find((int) $id);
        if (!$agent) {
            Response::abort(404, 'Agent introuvable.');
        }

        $canViewAffectations = PermissionMiddleware::check('affectations.voir');
        $canViewPresences = PermissionMiddleware::check('presences.voir');
        $canViewConges = PermissionMiddleware::check('conges.voir');
        $canViewPlannings = PermissionMiddleware::check('plannings.voir');
        $canViewGardes = PermissionMiddleware::check('gardes.voir');
        View::render('agents/show', [
            'title'      => $agent['prenom'] . ' ' . $agent['nom'],
            'agent'      => $agent,
            'documents'  => Document::byAgent((int) $id),
            'historique' => Historique::forEntity('agents', (int) $id, 50),
            'affectations' => $canViewAffectations ? Affectation::forAgent((int) $id) : [],
            'canViewAffectations' => $canViewAffectations,
            'canAddAffectations' => PermissionMiddleware::check('affectations.ajouter'),
            'presences' => $canViewPresences ? Presence::forAgent((int) $id) : [],
            'canViewPresences' => $canViewPresences,
            'canAddPresences' => PermissionMiddleware::check('presences.ajouter'),
            'canModifyPresences' => PermissionMiddleware::check('presences.modifier'),
            'conges' => $canViewConges ? Conge::forAgent((int) $id) : [],
            'canViewConges' => $canViewConges,
            'canAddConges' => PermissionMiddleware::check('conges.ajouter'),
            'plannings' => $canViewPlannings ? Planning::forAgent((int) $id) : [],
            'canViewPlannings' => $canViewPlannings,
            'gardes' => $canViewGardes ? Garde::forAgent((int) $id) : [],
            'canViewGardes' => $canViewGardes,
        ]);
    }

    public function edit(Request $request, string $id): void
    {
        PermissionMiddleware::require('agents.modifier');

        $agent = Agent::find((int) $id);
        if (!$agent) {
            Response::abort(404);
        }

        View::render('agents/edit', [
            'title'      => 'Modifier : ' . $agent['prenom'] . ' ' . $agent['nom'],
            'agent'      => $agent,
            'services'   => Service::all(),
            'categories' => Categorie::all(true),
            'fonctions'  => Fonction::all(),
            'canAddAffectations' => PermissionMiddleware::check('affectations.ajouter'),
        ]);
    }

    public function update(Request $request, string $id): void
    {
        PermissionMiddleware::require('agents.modifier');

        $agent = Agent::find((int) $id);
        if (!$agent) {
            Response::abort(404);
        }

        $data = $this->extractData($request);
        $data['matricule'] = $agent['matricule'];

        if ((int) $data['service_actuel_id'] !== (int) ($agent['service_actuel_id'] ?? 0)
            || (int) $data['fonction_id'] !== (int) ($agent['fonction_id'] ?? 0)) {
            Session::flash('error', 'Les changements de service ou de fonction doivent être enregistrés dans le module Affectations.');
            Response::redirect("/agents/$id/edit");
        }

        $v = (new Validator($data))
            ->required('nom')->required('prenom')
            ->in('statut', Agent::STATUTS);

        if ($v->failed()) {
            Session::flash('error', $v->firstError());
            Response::redirect("/agents/$id/edit");
        }

        try {
            $data['photo'] = upload_photo($_FILES['photo'] ?? [], $agent['photo']);
        } catch (\RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect("/agents/$id/edit");
        }

        Agent::update((int) $id, $data);
        Audit::log('agent.update', 'agents', (int) $id);
        Session::flash('success', 'Agent mis à jour.');
        Response::redirect('/agents/' . $id);
    }

    public function archive(Request $request, string $id): void
    {
        PermissionMiddleware::require('agents.archiver');

        Agent::archive((int) $id);
        Audit::log('agent.archive', 'agents', (int) $id);
        Session::flash('success', 'Agent archivé.');

        if ($request->isAjax()) Response::json(['success' => true]);
        Response::redirect('/agents');
    }

    public function reactivate(Request $request, string $id): void
    {
        PermissionMiddleware::require('agents.archiver');

        Agent::reactivate((int) $id);
        Audit::log('agent.reactivate', 'agents', (int) $id);
        Session::flash('success', 'Agent réactivé.');

        if ($request->isAjax()) Response::json(['success' => true]);
        Response::redirect('/agents');
    }


        // ===== Documents =====
    public function uploadDocument(Request $request, string $id): void
    {
        PermissionMiddleware::require('agents.modifier');

        $agent = Agent::find((int) $id);
        if (!$agent) {
            Response::abort(404);
        }

        $type = (string) $request->input('type_document', '');
        $titre = trim((string) $request->input('titre', ''));

        if (!isset(Document::TYPES[$type])) {
            Session::flash('error', 'Type de document invalide.');
            Response::redirect('/agents/' . $id . '#documents');
        }
        if ($titre === '') {
            Session::flash('error', 'Le titre est obligatoire.');
            Response::redirect('/agents/' . $id . '#documents');
        }

        try {
            $uploaded = upload_document($_FILES['fichier'] ?? [], (int) $id);
        } catch (\RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/agents/' . $id . '#documents');
        }

        $docId = Document::create([
            'agent_id'             => (int) $id,
            'type_document'        => $type,
            'titre'                => $titre,
            'chemin_fichier'       => $uploaded['chemin'],
            'mime_type'            => $uploaded['mime'],
            'taille_octets'        => $uploaded['taille'],
            'uploaded_by_user_id'  => \App\Core\Auth::id(),
        ]);

        Audit::log('agent.document.upload', 'agents', (int) $id, ['document_id' => $docId, 'titre' => $titre]);
        Session::flash('success', 'Document ajouté.');
        Response::redirect('/agents/' . $id . '#documents');
    }

    public function deleteDocument(Request $request, string $id, string $docId): void
    {
        PermissionMiddleware::require('agents.modifier');

        $doc = Document::find((int) $docId);
        if (!$doc || (int) $doc['agent_id'] !== (int) $id) {
            Response::abort(404);
        }

        Document::delete((int) $docId);
        Audit::log('agent.document.delete', 'agents', (int) $id, ['document_id' => (int) $docId]);

        if ($request->isAjax()) {
            Response::json(['success' => true]);
        }
        Session::flash('success', 'Document supprimé.');
        Response::redirect('/agents/' . $id . '#documents');
    }

    // ===== Exports =====
    public function exportPdf(Request $request, string $id): void
    {
        PermissionMiddleware::require('agents.exporter');

        $agent = Agent::find((int) $id);
        if (!$agent) {
            Response::abort(404);
        }

        try {
            $pdf = new \App\Services\PdfService();
            $output = $pdf->generateFicheAgent($agent);
        } catch (\Throwable $e) {
            Session::flash('error', 'Erreur PDF : ' . $e->getMessage());
            Response::redirect('/agents/' . $id);
        }

        Audit::log('agent.export.pdf', 'agents', (int) $id);

        $filename = 'fiche_' . $agent['matricule'] . '_' . date('Ymd') . '.pdf';
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($output));
        echo $output;
        exit;
    }

    public function exportExcel(Request $request): void
    {
        PermissionMiddleware::require('agents.exporter');

        $filters = [
            'q'            => (string) $request->input('q', ''),
            'service_id'   => (int) $request->input('service_id', 0),
            'categorie_id' => (int) $request->input('categorie_id', 0),
            'statut'       => (string) $request->input('statut', ''),
        ];
        $agents = Agent::all($filters);

        try {
            $excel = new \App\Services\ExcelService();
            $output = $excel->exportAgents($agents);
        } catch (\Throwable $e) {
            Session::flash('error', 'Erreur Excel : ' . $e->getMessage());
            Response::redirect('/agents');
        }

        Audit::log('agent.export.excel', 'agents', null, ['count' => count($agents)]);

        $filename = 'agents_' . date('Ymd_His') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($output));
        echo $output;
        exit;
    }

    private function extractData(Request $request): array
    {
        return [
            'nom'                      => trim((string) $request->input('nom', '')),
            'prenom'                   => trim((string) $request->input('prenom', '')),
            'date_naissance'           => (string) $request->input('date_naissance', ''),
            'lieu_naissance'           => trim((string) $request->input('lieu_naissance', '')),
            'sexe'                     => (string) $request->input('sexe', ''),
            'nationalite'              => trim((string) $request->input('nationalite', '')),
            'adresse'                  => trim((string) $request->input('adresse', '')),
            'telephone'                => trim((string) $request->input('telephone', '')),
            'email'                    => trim((string) $request->input('email', '')),
            'contact_urgence_nom'      => trim((string) $request->input('contact_urgence_nom', '')),
            'contact_urgence_tel'      => trim((string) $request->input('contact_urgence_tel', '')),
            'categorie_id'             => (int) $request->input('categorie_id', 0),
            'fonction_id'              => (int) $request->input('fonction_id', 0),
            'specialite'               => trim((string) $request->input('specialite', '')),
            'service_actuel_id'        => (int) $request->input('service_actuel_id', 0),
            'type_contrat'             => (string) $request->input('type_contrat', ''),
            'date_recrutement'         => (string) $request->input('date_recrutement', ''),
            'date_prise_fonction'      => (string) $request->input('date_prise_fonction', ''),
            'matricule_externe'        => trim((string) $request->input('matricule_externe', '')),
            'numero_inscription_pro'   => trim((string) $request->input('numero_inscription_pro', '')),
            'statut'                   => (string) $request->input('statut', 'actif'),
            'date_debut_contrat'       => (string) $request->input('date_debut_contrat', ''),
            'date_fin_contrat'         => (string) $request->input('date_fin_contrat', ''),
            'situation_administrative' => trim((string) $request->input('situation_administrative', '')),
        ];
    }
}