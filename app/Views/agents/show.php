<div class="d-flex justify-content-between align-items-start mb-4">
    <div class="d-flex gap-3 align-items-center">
        <img src="<?= e(photo_url($agent['photo'])) ?>" style="width:80px;height:80px;border-radius:50%;object-fit:cover;background:#E2E8F0">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="<?= url('agents') ?>">Agents</a></li>
                    <li class="breadcrumb-item active"><?= e($agent['matricule']) ?></li>
                </ol>
            </nav>
            <h1 style="color: #123B5D;" class="mb-0"><?= e($agent['prenom'] . ' ' . $agent['nom']) ?></h1>
            <div class="mt-2">
                <span class="badge bg-secondary"><?= e($agent['matricule']) ?></span>
                <?= agent_statut_badge($agent['statut']) ?>
                <?php if ($agent['fonction_libelle']): ?><span class="text-muted small">· <?= e($agent['fonction_libelle']) ?></span><?php endif; ?>
                <?php if ($agent['service_nom']): ?><span class="text-muted small">· <?= e($agent['service_nom']) ?></span><?php endif; ?>
            </div>
        </div>
    </div>
    <div>
        <a href="<?= url('agents/' . $agent['id'] . '/edit') ?>" class="btn btn-outline-primary">
            <i class="bi bi-pencil"></i> Modifier
        </a>
            <a href="<?= url('agents/' . $agent['id'] . '/export/pdf') ?>" class="btn btn-outline-danger">
        <i class="bi bi-file-earmark-pdf"></i> PDF
    </a>
    </div>
    
</div>

<?php if ($ok = flash('success')): ?><div class="alert alert-success"><?= e($ok) ?></div><?php endif; ?>

<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-general" type="button"><i class="bi bi-person"></i> Général</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-pro" type="button"><i class="bi bi-briefcase"></i> Pro</button></li>
    <?php if ($canViewAffectations): ?>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-affectations" type="button"><i class="bi bi-arrow-left-right"></i> Affectations</button></li>
    <?php endif; ?>
    <?php if ($canViewPresences): ?>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-presences" type="button"><i class="bi bi-check2-square"></i> Présences</button></li>
    <?php endif; ?>
    <?php if ($canViewConges): ?>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-conges" type="button"><i class="bi bi-calendar-heart"></i> Congés</button></li>
    <?php endif; ?>
    <?php if ($canViewPlannings): ?>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-planning" type="button"><i class="bi bi-calendar-week"></i> Planning</button></li>
    <?php endif; ?>
    <?php if ($canViewGardes): ?>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-gardes" type="button"><i class="bi bi-shield-plus"></i> Gardes</button></li>
    <?php endif; ?>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-documents" type="button"><i class="bi bi-folder"></i> Documents</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-historique" type="button"><i class="bi bi-clock-history"></i> Historique</button></li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="tab-general">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-3">Nom</dt><dd class="col-sm-9"><?= e($agent['nom']) ?></dd>
                    <dt class="col-sm-3">Prénom</dt><dd class="col-sm-9"><?= e($agent['prenom']) ?></dd>
                    <dt class="col-sm-3">Sexe</dt><dd class="col-sm-9"><?= e($agent['sexe'] ?? '—') ?></dd>
                    <dt class="col-sm-3">Date de naissance</dt><dd class="col-sm-9"><?= format_date($agent['date_naissance']) ?></dd>
                    <dt class="col-sm-3">Lieu de naissance</dt><dd class="col-sm-9"><?= e($agent['lieu_naissance'] ?? '—') ?></dd>
                    <dt class="col-sm-3">Nationalité</dt><dd class="col-sm-9"><?= e($agent['nationalite'] ?? '—') ?></dd>
                    <dt class="col-sm-3">Adresse</dt><dd class="col-sm-9"><?= e($agent['adresse'] ?? '—') ?></dd>
                    <dt class="col-sm-3">Téléphone</dt><dd class="col-sm-9"><?= e($agent['telephone'] ?? '—') ?></dd>
                    <dt class="col-sm-3">Email</dt><dd class="col-sm-9"><?= e($agent['email'] ?? '—') ?></dd>
                    <dt class="col-sm-3">Contact urgence</dt>
                    <dd class="col-sm-9">
                        <?= e($agent['contact_urgence_nom'] ?? '—') ?>
                        <?php if ($agent['contact_urgence_tel']): ?> — <?= e($agent['contact_urgence_tel']) ?><?php endif; ?>
                    </dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tab-pro">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-3">Catégorie</dt><dd class="col-sm-9"><?= e($agent['categorie_libelle'] ?? '—') ?></dd>
                    <dt class="col-sm-3">Fonction</dt><dd class="col-sm-9"><?= e($agent['fonction_libelle'] ?? '—') ?></dd>
                    <dt class="col-sm-3">Spécialité</dt><dd class="col-sm-9"><?= e($agent['specialite'] ?? '—') ?></dd>
                    <dt class="col-sm-3">Service actuel</dt><dd class="col-sm-9"><?= e($agent['service_nom'] ?? '—') ?></dd>
                    <dt class="col-sm-3">Type de contrat</dt><dd class="col-sm-9"><?= e(ucfirst($agent['type_contrat'] ?? '—')) ?></dd>
                    <dt class="col-sm-3">Date de recrutement</dt><dd class="col-sm-9"><?= format_date($agent['date_recrutement']) ?></dd>
                    <dt class="col-sm-3">Date de prise de fonction</dt><dd class="col-sm-9"><?= format_date($agent['date_prise_fonction']) ?></dd>
                    <dt class="col-sm-3">N° inscription pro.</dt><dd class="col-sm-9"><?= e($agent['numero_inscription_pro'] ?? '—') ?></dd>
                    <dt class="col-sm-3">Matricule externe</dt><dd class="col-sm-9"><?= e($agent['matricule_externe'] ?? '—') ?></dd>
                    <dt class="col-sm-3">Début contrat</dt><dd class="col-sm-9"><?= format_date($agent['date_debut_contrat']) ?></dd>
                    <dt class="col-sm-3">Fin contrat</dt><dd class="col-sm-9"><?= format_date($agent['date_fin_contrat']) ?></dd>
                    <dt class="col-sm-3">Situation administrative</dt><dd class="col-sm-9"><?= e($agent['situation_administrative'] ?? '—') ?></dd>
                </dl>
            </div>
        </div>
    </div>

    <?php if ($canViewAffectations): ?>
        <div class="tab-pane fade" id="tab-affectations">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0" style="color: #123B5D;">Historique des affectations</h2>
                <?php if ($canAddAffectations): ?>
                    <a href="<?= url('affectations/create?agent_id=' . (int) $agent['id']) ?>" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-lg"></i> Nouvelle affectation
                    </a>
                <?php endif; ?>
            </div>
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <?php if (!$affectations): ?>
                        <p class="text-muted text-center py-4 mb-0">Aucune affectation enregistrée.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Service</th>
                                        <th>Fonction</th>
                                        <th>Date d’effet</th>
                                        <th>État</th>
                                        <th>Motif / référence</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($affectations as $affectation): ?>
                                    <?php
                                    $etat = [
                                        'planifiee' => ['À venir', 'warning text-dark'],
                                        'en_cours' => ['En cours', 'success'],
                                        'terminee' => ['Terminée', 'secondary'],
                                    ][$affectation['etat']];
                                    ?>
                                    <tr>
                                        <td>
                                            <?= e($affectation['service_origine_nom'] ?? '—') ?>
                                            <i class="bi bi-arrow-right mx-1 text-muted"></i>
                                            <strong><?= e($affectation['service_destination_nom']) ?></strong>
                                        </td>
                                        <td><?= e($affectation['fonction_libelle'] ?? '—') ?></td>
                                        <td>
                                            <?= format_date($affectation['date_debut']) ?>
                                            <?php if ($affectation['date_fin']): ?>
                                                <div class="text-muted small">au <?= format_date($affectation['date_fin']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge bg-<?= e($etat[1]) ?>"><?= e($etat[0]) ?></span></td>
                                        <td>
                                            <?= e($affectation['motif'] ?? '—') ?>
                                            <?php if ($affectation['decision_reference']): ?>
                                                <div class="text-muted small"><?= e($affectation['decision_reference']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
    <?php if ($canViewPresences): ?>
        <div class="tab-pane fade" id="tab-presences">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0" style="color: #123B5D;">Historique des présences</h2>
                <?php if ($canAddPresences): ?>
                    <a href="<?= url('presences/create?agent_id=' . (int) $agent['id']) ?>" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-lg"></i> Saisir une présence
                    </a>
                <?php endif; ?>
            </div>
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <?php if (!$presences): ?>
                        <p class="text-muted text-center py-4 mb-0">Aucune présence enregistrée.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date</th>
                                        <th>Service</th>
                                        <th>Statut</th>
                                        <th>Arrivée</th>
                                        <th>Départ</th>
                                        <th>Retard</th>
                                        <?php if ($canModifyPresences): ?><th class="text-end">Action</th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($presences as $presence): ?>
                                    <tr>
                                        <td><?= format_date($presence['date_presence']) ?></td>
                                        <td><?= e($presence['service_nom'] ?? '—') ?></td>
                                        <td><?= e(\App\Models\Presence::STATUTS[$presence['statut']] ?? $presence['statut']) ?></td>
                                        <td><?= e($presence['heure_arrivee'] ? substr($presence['heure_arrivee'], 0, 5) : '—') ?></td>
                                        <td><?= e($presence['heure_depart'] ? substr($presence['heure_depart'], 0, 5) : '—') ?></td>
                                        <td><?= (int) $presence['minutes_retard'] > 0 ? (int) $presence['minutes_retard'] . ' min' : '—' ?></td>
                                        <?php if ($canModifyPresences): ?>
                                            <td class="text-end">
                                                <a href="<?= url('presences/' . (int) $presence['id'] . '/edit') ?>" class="btn btn-sm btn-outline-secondary" title="Modifier">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
    <?php if ($canViewConges): ?>
        <div class="tab-pane fade" id="tab-conges">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0" style="color: #123B5D;">Demandes de congé</h2>
                <?php if ($canAddConges): ?>
                    <a href="<?= url('conges/create?agent_id=' . (int) $agent['id']) ?>" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-lg"></i> Nouvelle demande
                    </a>
                <?php endif; ?>
            </div>
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <?php if (!$conges): ?>
                        <p class="text-muted text-center py-4 mb-0">Aucune demande de congé.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Type</th><th>Période</th><th>Jours ouvrés</th><th>Motif</th><th>Statut</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($conges as $leave): ?>
                                    <?php
                                    $leaveStatus = [
                                        'en_attente' => ['En attente', 'warning text-dark'],
                                        'approuvee' => ['Approuvée', 'success'],
                                        'refusee' => ['Refusée', 'danger'],
                                        'annulee' => ['Annulée', 'secondary'],
                                    ][$leave['statut']];
                                    ?>
                                    <tr>
                                        <td><?= e($leave['type_conge_libelle']) ?></td>
                                        <td><?= format_date($leave['date_debut']) ?> au <?= format_date($leave['date_fin']) ?></td>
                                        <td><?= e(number_format((float) $leave['nb_jours'], 1, ',', ' ')) ?></td>
                                        <td>
                                            <?= e($leave['motif'] ?? '—') ?>
                                            <?php if ($leave['justificatif_path']): ?>
                                                <div><a href="<?= url('conges/' . (int) $leave['id'] . '/justificatif') ?>">Justificatif</a></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= e($leaveStatus[1]) ?>"><?= e($leaveStatus[0]) ?></span>
                                            <?php if ($leave['statut'] === 'refusee' && $leave['motif_rejet']): ?>
                                                <div class="text-danger small"><?= e($leave['motif_rejet']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
    <?php if ($canViewPlannings): ?>
        <div class="tab-pane fade" id="tab-planning">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0" style="color:#123B5D;">Planning de l’agent</h2>
                <a href="<?= url('plannings') ?>" class="btn btn-sm btn-outline-primary">Voir tous les plannings</a>
            </div>
            <div class="card border-0 shadow-sm"><div class="card-body">
                <?php if (!$plannings): ?>
                    <p class="text-muted text-center py-4 mb-0">Aucun horaire planifié.</p>
                <?php else: ?>
                    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                        <thead class="table-light"><tr><th>Date</th><th>Service</th><th>Horaire</th><th>Équipe</th></tr></thead>
                        <tbody><?php foreach ($plannings as $planning): ?><tr>
                            <td><?= format_date($planning['date_planning']) ?></td>
                            <td><?= e($planning['service_nom']) ?></td>
                            <td><?= e($planning['horaire_libelle']) ?> · <?= e(substr($planning['heure_debut'], 0, 5) . '–' . substr($planning['heure_fin'], 0, 5)) ?></td>
                            <td><?= e($planning['equipe'] ?? '—') ?></td>
                        </tr><?php endforeach; ?></tbody>
                    </table></div>
                <?php endif; ?>
            </div></div>
        </div>
    <?php endif; ?>
    <?php if ($canViewGardes): ?>
        <div class="tab-pane fade" id="tab-gardes">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0" style="color:#123B5D;">Gardes de l’agent</h2>
                <a href="<?= url('gardes') ?>" class="btn btn-sm btn-outline-primary">Voir toutes les gardes</a>
            </div>
            <div class="card border-0 shadow-sm"><div class="card-body">
                <?php if (!$gardes): ?>
                    <p class="text-muted text-center py-4 mb-0">Aucune garde enregistrée.</p>
                <?php else: ?>
                    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
                        <thead class="table-light"><tr><th>Date</th><th>Service</th><th>Type</th><th>Horaire</th><th>Statut</th></tr></thead>
                        <tbody><?php foreach ($gardes as $garde): ?><tr>
                            <td><?= format_date($garde['date_garde']) ?></td>
                            <td><?= e($garde['service_nom']) ?></td>
                            <td><?= e(\App\Models\Garde::TYPES[$garde['type_garde']] ?? $garde['type_garde']) ?></td>
                            <td><?= e(substr($garde['heure_debut'], 0, 5) . '–' . substr($garde['heure_fin'], 0, 5)) ?></td>
                            <td><?= e(\App\Models\Garde::STATUTS[$garde['statut']] ?? $garde['statut']) ?></td>
                        </tr><?php endforeach; ?></tbody>
                    </table></div>
                <?php endif; ?>
            </div></div>
        </div>
    <?php endif; ?>
        <div class="tab-pane fade" id="tab-documents">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-cloud-upload"></i> Ajouter un document</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= url('agents/' . $agent['id'] . '/documents') ?>" enctype="multipart/form-data" class="row g-3">
                    <?= csrf_field() ?>
                    <div class="col-md-3">
                        <label class="form-label">Type <span class="text-danger">*</span></label>
                        <select class="form-select" name="type_document" required>
                            <option value="">—</option>
                            <?php foreach (\App\Models\Document::TYPES as $k => $lbl): ?>
                                <option value="<?= $k ?>"><?= e($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Titre <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="titre" required maxlength="150">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Fichier <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" name="fichier" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-upload"></i> Envoyer
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-folder2-open"></i> Documents (<?= count($documents) ?>)</h5>
            </div>
            <div class="card-body">
                <?php if (empty($documents)): ?>
                    <p class="text-muted text-center py-4 mb-0">Aucun document pour cet agent.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Type</th>
                                    <th>Titre</th>
                                    <th>Taille</th>
                                    <th>Ajouté par</th>
                                    <th>Date</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($documents as $d): ?>
                                <tr>
                                    <td><span class="badge bg-secondary"><?= e(\App\Models\Document::TYPES[$d['type_document']] ?? $d['type_document']) ?></span></td>
                                    <td><?= e($d['titre']) ?></td>
                                    <td><?= human_filesize((int) $d['taille_octets']) ?></td>
                                    <td><?= e($d['uploade_par'] ?? '—') ?></td>
                                    <td><?= format_date($d['created_at'], 'd/m/Y H:i') ?></td>
                                    <td class="text-end">
                                        <a href="<?= url($d['chemin_fichier']) ?>" target="_blank" class="btn btn-sm btn-outline-primary" title="Télécharger">
                                            <i class="bi bi-download"></i>
                                        </a>
                                        <button class="btn btn-sm btn-outline-danger btn-delete-doc"
                                                data-doc-id="<?= $d['id'] ?>" data-titre="<?= e($d['titre']) ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tab-historique">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <?php if (empty($historique)): ?>
                    <p class="text-muted text-center py-4 mb-0">Aucun historique.</p>
                <?php else: ?>
                    <ul class="list-unstyled mb-0">
                    <?php foreach ($historique as $h): ?>
                        <li class="d-flex gap-3 py-2 border-bottom">
                            <i class="bi bi-clock-history text-primary mt-1"></i>
                            <div class="flex-grow-1">
                                <div class="fw-semibold"><?= e(audit_action_label($h['action'])) ?></div>
                                <div class="text-muted small">
                                    <?= format_date($h['created_at'], 'd/m/Y H:i') ?>
                                    <?php if ($h['user_nom']): ?>· <?= e($h['user_nom']) ?><?php endif; ?>
                                    <?php if ($h['ip']): ?>· IP <?= e($h['ip']) ?><?php endif; ?>
                                </div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    document.querySelectorAll('.btn-delete-doc').forEach(btn => {
        btn.addEventListener('click', () => {
            const docId = btn.dataset.docId;
            const titre = btn.dataset.titre;
            Swal.fire({
                title: 'Supprimer ce document ?',
                html: `<strong>${titre}</strong> sera définitivement supprimé.`,
                icon: 'warning', showCancelButton: true,
                confirmButtonText: 'Oui, supprimer', cancelButtonText: 'Annuler',
                confirmButtonColor: '#DC2626'
            }).then(r => {
                if (!r.isConfirmed) return;
                fetch(`<?= url('agents/' . $agent['id'] . '/documents') ?>/${docId}/delete`, {
                    method: 'POST',
                    headers: { 'X-CSRF-Token': csrfToken, 'X-Requested-With': 'XMLHttpRequest' }
                }).then(res => res.json()).then(() => {
                    Swal.fire({ icon: 'success', title: 'Supprimé', timer: 900, showConfirmButton: false })
                        .then(() => location.reload());
                }).catch(() => Swal.fire({ icon: 'error', title: 'Erreur' }));
            });
        });
    });
});
</script>