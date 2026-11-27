<h1 class="mb-1" style="color: #123B5D;">Modifier : <?= e($agent['prenom'] . ' ' . $agent['nom']) ?></h1>
<p class="text-muted mb-4">Matricule : <span class="badge bg-secondary"><?= e($agent['matricule']) ?></span></p>

<?php if ($err = flash('error')): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>

<form method="POST" action="<?= url('agents/' . $agent['id']) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white"><h5 class="mb-0"><i class="bi bi-person-vcard"></i> Identification</h5></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Photo actuelle</label><br>
                    <img src="<?= e(photo_url($agent['photo'])) ?>" style="width:64px;height:64px;border-radius:50%;object-fit:cover">
                    <input type="file" class="form-control mt-2" name="photo" accept="image/jpeg,image/png,image/webp">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Nom <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="nom" value="<?= e($agent['nom']) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Prénom <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="prenom" value="<?= e($agent['prenom']) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Sexe</label>
                    <select class="form-select" name="sexe">
                        <option value="">—</option>
                        <?php foreach (['M' => 'Masculin', 'F' => 'Féminin', 'autre' => 'Autre'] as $v => $l): ?>
                            <option value="<?= $v ?>" <?= $agent['sexe'] === $v ? 'selected' : '' ?>><?= $l ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Date de naissance</label>
                    <input type="date" class="form-control" name="date_naissance" value="<?= e($agent['date_naissance']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Lieu de naissance</label>
                    <input type="text" class="form-control" name="lieu_naissance" value="<?= e($agent['lieu_naissance']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Nationalité</label>
                    <input type="text" class="form-control" name="nationalite" value="<?= e($agent['nationalite']) ?>">
                </div>
                <div class="col-md-8">
                    <label class="form-label">Adresse</label>
                    <input type="text" class="form-control" name="adresse" value="<?= e($agent['adresse']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Téléphone</label>
                    <input type="tel" class="form-control" name="telephone" value="<?= e($agent['telephone']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" name="email" value="<?= e($agent['email']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Contact urgence (nom)</label>
                    <input type="text" class="form-control" name="contact_urgence_nom" value="<?= e($agent['contact_urgence_nom']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Contact urgence (tél)</label>
                    <input type="tel" class="form-control" name="contact_urgence_tel" value="<?= e($agent['contact_urgence_tel']) ?>">
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white"><h5 class="mb-0"><i class="bi bi-briefcase"></i> Informations professionnelles</h5></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Catégorie</label>
                    <select class="form-select" name="categorie_id">
                        <option value="">—</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= (int)$agent['categorie_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['libelle']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Fonction actuelle</label>
                    <input type="hidden" name="fonction_id" value="<?= (int) ($agent['fonction_id'] ?? 0) ?>">
                    <input type="text" class="form-control" value="<?= e($agent['fonction_libelle'] ?? '—') ?>" disabled>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Service actuel</label>
                    <input type="hidden" name="service_actuel_id" value="<?= (int) ($agent['service_actuel_id'] ?? 0) ?>">
                    <input type="text" class="form-control" value="<?= e($agent['service_nom'] ?? '—') ?>" disabled>
                    <?php if ($canAddAffectations): ?>
                        <a class="small" href="<?= url('affectations/create?agent_id=' . (int) $agent['id']) ?>">Enregistrer un transfert</a>
                    <?php else: ?>
                        <small class="text-muted">Les transferts se gèrent dans le module Affectations.</small>
                    <?php endif; ?>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Spécialité</label>
                    <input type="text" class="form-control" name="specialite" value="<?= e($agent['specialite']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">N° inscription pro.</label>
                    <input type="text" class="form-control" name="numero_inscription_pro" value="<?= e($agent['numero_inscription_pro']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Matricule externe</label>
                    <input type="text" class="form-control" name="matricule_externe" value="<?= e($agent['matricule_externe']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Statut</label>
                    <select class="form-select" name="statut">
                        <?php foreach (\App\Models\Agent::STATUTS as $st): ?>
                            <?php if ($st === 'archive') continue; ?>
                            <option value="<?= $st ?>" <?= $agent['statut'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Type de contrat</label>
                    <select class="form-select" name="type_contrat">
                        <option value="">—</option>
                        <?php foreach (\App\Models\Agent::TYPES_CONTRAT as $tc): ?>
                            <option value="<?= $tc ?>" <?= $agent['type_contrat'] === $tc ? 'selected' : '' ?>><?= ucfirst($tc) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Date de recrutement</label>
                    <input type="date" class="form-control" name="date_recrutement" value="<?= e($agent['date_recrutement']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Date de prise de fonction</label>
                    <input type="date" class="form-control" name="date_prise_fonction" value="<?= e($agent['date_prise_fonction']) ?>">
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white"><h5 class="mb-0"><i class="bi bi-file-earmark-text"></i> Contrat</h5></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Date de début</label>
                    <input type="date" class="form-control" name="date_debut_contrat" value="<?= e($agent['date_debut_contrat']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Date de fin</label>
                    <input type="date" class="form-control" name="date_fin_contrat" value="<?= e($agent['date_fin_contrat']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Situation administrative</label>
                    <input type="text" class="form-control" name="situation_administrative" value="<?= e($agent['situation_administrative']) ?>">
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-4 mb-5">
        <a href="<?= url('agents/' . $agent['id']) ?>" class="btn btn-outline-secondary">Annuler</a>
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Mettre à jour</button>
    </div>
</form>