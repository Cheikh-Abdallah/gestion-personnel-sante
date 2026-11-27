<h1 class="mb-1" style="color: #123B5D;">Nouvelle catégorie</h1>
<p class="text-muted mb-4">Créer une catégorie professionnelle.</p>

<?php if ($err = flash('error')): ?>
    <div class="alert alert-danger"><?= e($err) ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST" action="<?= url('fonctions/categories') ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Code <span class="text-danger">*</span></label>
                    <input type="text" class="form-control text-uppercase" name="code" value="<?= e(old('code')) ?>" required maxlength="20">
                    <small class="text-muted">Ex : MED, INF, SF</small>
                </div>
                <div class="col-md-9">
                    <label class="form-label">Libellé <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="libelle" value="<?= e(old('libelle')) ?>" required maxlength="150">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Statut</label>
                    <select class="form-select" name="statut">
                        <option value="actif">Actif</option>
                        <option value="inactif">Inactif</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" name="description" rows="3"><?= e(old('description')) ?></textarea>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="<?= url('fonctions') ?>" class="btn btn-outline-secondary">Annuler</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Enregistrer</button>
            </div>
        </form>
    </div>
</div>