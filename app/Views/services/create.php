<h1 class="mb-1" style="color: #123B5D;">Nouveau service</h1>
<p class="text-muted mb-4">Créer un service rattaché à votre structure sanitaire.</p>

<?php if ($err = flash('error')): ?>
    <div class="alert alert-danger"><?= e($err) ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST" action="<?= url('services') ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="code" class="form-label">Code <span class="text-danger">*</span></label>
                    <input type="text" class="form-control text-uppercase" id="code" name="code" value="<?= e(old('code')) ?>" required maxlength="20">
                    <small class="text-muted">Ex : MED, CHIR, MAT, URG</small>
                </div>
                <div class="col-md-8">
                    <label for="nom" class="form-label">Nom <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="nom" name="nom" value="<?= e(old('nom')) ?>" required maxlength="150">
                </div>
                <div class="col-md-6">
                    <label for="localisation" class="form-label">Localisation</label>
                    <input type="text" class="form-control" id="localisation" name="localisation" value="<?= e(old('localisation')) ?>" maxlength="150">
                </div>
                <div class="col-md-6">
                    <label for="responsable_user_id" class="form-label">Responsable</label>
                    <select class="form-select" id="responsable_user_id" name="responsable_user_id">
                        <option value="">— Aucun —</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= $u['id'] ?>"><?= e($u['prenom'] . ' ' . $u['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="statut" class="form-label">Statut</label>
                    <select class="form-select" id="statut" name="statut">
                        <option value="actif">Actif</option>
                        <option value="inactif">Inactif</option>
                    </select>
                </div>
                <div class="col-12">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="3"><?= e(old('description')) ?></textarea>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="<?= url('services') ?>" class="btn btn-outline-secondary">Annuler</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg"></i> Enregistrer
                </button>
            </div>
        </form>
    </div>
</div>