<h1 class="mb-1" style="color: #123B5D;">Modifier : <?= e($fonction['libelle']) ?></h1>

<?php if ($err = flash('error')): ?>
    <div class="alert alert-danger"><?= e($err) ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST" action="<?= url('fonctions/fonctions/' . $fonction['id']) ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Code <span class="text-danger">*</span></label>
                    <input type="text" class="form-control text-uppercase" name="code" value="<?= e($fonction['code']) ?>" required>
                </div>
                <div class="col-md-9">
                    <label class="form-label">Libellé <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="libelle" value="<?= e($fonction['libelle']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Catégorie</label>
                    <select class="form-select" name="categorie_id">
                        <option value="">— Aucune —</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= (int)$fonction['categorie_id'] === (int)$c['id'] ? 'selected' : '' ?>>
                                <?= e($c['libelle']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Statut</label>
                    <select class="form-select" name="statut">
                        <option value="actif" <?= $fonction['statut'] === 'actif' ? 'selected' : '' ?>>Actif</option>
                        <option value="inactif" <?= $fonction['statut'] === 'inactif' ? 'selected' : '' ?>>Inactif</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" name="description" rows="3"><?= e($fonction['description'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="<?= url('fonctions') ?>" class="btn btn-outline-secondary">Annuler</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Mettre à jour</button>
            </div>
        </form>
    </div>
</div>