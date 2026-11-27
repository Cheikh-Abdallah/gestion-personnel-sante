<h1 class="mb-1" style="color: #123B5D;">Nouvel agent</h1>
<p class="text-muted mb-4">Matricule généré : <span class="badge bg-info"><?= e($matricule) ?></span></p>

<?php if ($err = flash('error')): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>

<form method="POST" action="<?= url('agents') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <!-- IDENTIFICATION -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white"><h5 class="mb-0"><i class="bi bi-person-vcard"></i> Identification</h5></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Photo</label>
                    <input type="file" class="form-control" name="photo" accept="image/jpeg,image/png,image/webp">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Nom <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="nom" value="<?= e(old('nom')) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Prénom <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="prenom" value="<?= e(old('prenom')) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Sexe</label>
                    <select class="form-select" name="sexe">
                        <option value="">—</option>
                        <option value="M" <?= old('sexe') === 'M' ? 'selected' : '' ?>>Masculin</option>
                        <option value="F" <?= old('sexe') === 'F' ? 'selected' : '' ?>>Féminin</option>
                        <option value="autre" <?= old('sexe') === 'autre' ? 'selected' : '' ?>>Autre</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Date de naissance</label>
                    <input type="date" class="form-control" name="date_naissance" value="<?= e(old('date_naissance')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Lieu de naissance</label>
                    <input type="text" class="form-control" name="lieu_naissance" value="<?= e(old('lieu_naissance')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Nationalité</label>
                    <input type="text" class="form-control" name="nationalite" value="<?= e(old('nationalite')) ?>">
                </div>
                <div class="col-md-8">
                    <label class="form-label">Adresse</label>
                    <input type="text" class="form-control" name="adresse" value="<?= e(old('adresse')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Téléphone</label>
                    <input type="tel" class="form-control" name="telephone" value="<?= e(old('telephone')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" name="email" value="<?= e(old('email')) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Contact urgence (nom)</label>
                    <input type="text" class="form-control" name="contact_urgence_nom" value="<?= e(old('contact_urgence_nom')) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Contact urgence (tél)</label>
                    <input type="tel" class="form-control" name="contact_urgence_tel" value="<?= e(old('contact_urgence_tel')) ?>">
                </div>
            </div>
        </div>
    </div>

    <!-- INFORMATIONS PROFESSIONNELLES -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white"><h5 class="mb-0"><i class="bi bi-briefcase"></i> Informations professionnelles</h5></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Catégorie</label>
                    <select class="form-select" name="categorie_id">
                        <option value="">—</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= old('categorie_id') == $c['id'] ? 'selected' : '' ?>><?= e($c['libelle']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Fonction</label>
                    <select class="form-select" name="fonction_id">
                        <option value="">—</option>
                        <?php foreach ($fonctions as $f): ?>
                            <option value="<?= $f['id'] ?>" <?= old('fonction_id') == $f['id'] ? 'selected' : '' ?>><?= e($f['libelle']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Service d'affectation</label>
                    <select class="form-select" name="service_actuel_id">
                        <option value="">—</option>
                        <?php foreach ($services as $s): ?>
                            <option value="<?= $s['id'] ?>" <?= old('service_actuel_id') == $s['id'] ? 'selected' : '' ?>><?= e($s['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Spécialité</label>
                    <input type="text" class="form-control" name="specialite" value="<?= e(old('specialite')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">N° inscription pro.</label>
                    <input type="text" class="form-control" name="numero_inscription_pro" value="<?= e(old('numero_inscription_pro')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Matricule externe</label>
                    <input type="text" class="form-control" name="matricule_externe" value="<?= e(old('matricule_externe')) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Statut</label>
                    <select class="form-select" name="statut">
                        <?php foreach (\App\Models\Agent::STATUTS as $st): ?>
                            <?php if ($st === 'archive') continue; ?>
                            <option value="<?= $st ?>" <?= old('statut') === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Type de contrat</label>
                    <select class="form-select" name="type_contrat">
                        <option value="">—</option>
                        <?php foreach (\App\Models\Agent::TYPES_CONTRAT as $tc): ?>
                            <option value="<?= $tc ?>" <?= old('type_contrat') === $tc ? 'selected' : '' ?>><?= ucfirst($tc) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Date de recrutement</label>
                    <input type="date" class="form-control" name="date_recrutement" value="<?= e(old('date_recrutement')) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Date de prise de fonction</label>
                    <input type="date" class="form-control" name="date_prise_fonction" value="<?= e(old('date_prise_fonction')) ?>">
                </div>
            </div>
        </div>
    </div>

    <!-- CONTRAT -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white"><h5 class="mb-0"><i class="bi bi-file-earmark-text"></i> Contrat</h5></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Date de début</label>
                    <input type="date" class="form-control" name="date_debut_contrat" value="<?= e(old('date_debut_contrat')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Date de fin</label>
                    <input type="date" class="form-control" name="date_fin_contrat" value="<?= e(old('date_fin_contrat')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Situation administrative</label>
                    <input type="text" class="form-control" name="situation_administrative" value="<?= e(old('situation_administrative')) ?>">
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-4 mb-5">
        <a href="<?= url('agents') ?>" class="btn btn-outline-secondary">Annuler</a>
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Enregistrer</button>
    </div>
</form>