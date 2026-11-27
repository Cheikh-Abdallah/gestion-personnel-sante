<?php
/** @var array $settings */
/** @var array $holidays */
/** @var bool $canEdit */
?>
<div class="mb-4"><h1 class="mb-1" style="color:#123B5D;">Paramètres</h1><p class="text-muted mb-0">Identité de l’établissement et calendrier des jours fériés.</p></div>
<?php if ($err = flash('error')): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
<?php if ($ok = flash('success')): ?><div class="alert alert-success"><?= e($ok) ?></div><?php endif; ?>

<div class="card border-0 shadow-sm mb-4"><div class="card-body">
    <h2 class="h5 mb-3">Établissement</h2>
    <form method="POST" action="<?= url('parametres') ?>"><?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-6"><label for="nom" class="form-label">Nom de l’établissement <span class="text-danger">*</span></label><input id="nom" name="nom" class="form-control" maxlength="150" value="<?= e(old('nom', $settings['nom'])) ?>" required <?= $canEdit ? '' : 'disabled' ?>></div>
            <div class="col-md-6"><label for="email" class="form-label">E-mail de contact</label><input type="email" id="email" name="email" class="form-control" maxlength="150" value="<?= e(old('email', $settings['email'])) ?>" <?= $canEdit ? '' : 'disabled' ?>></div>
            <div class="col-md-6"><label for="telephone" class="form-label">Téléphone</label><input id="telephone" name="telephone" class="form-control" maxlength="30" value="<?= e(old('telephone', $settings['telephone'])) ?>" <?= $canEdit ? '' : 'disabled' ?>></div>
            <div class="col-md-6"><label for="adresse" class="form-label">Adresse</label><input id="adresse" name="adresse" class="form-control" maxlength="255" value="<?= e(old('adresse', $settings['adresse'])) ?>" <?= $canEdit ? '' : 'disabled' ?>></div>
        </div>
        <?php if ($canEdit): ?><div class="text-end mt-3"><button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Enregistrer</button></div><?php endif; ?>
    </form>
</div></div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h2 class="h5 mb-1">Jours fériés</h2><p class="text-muted small mb-0">Les dates enregistrées sont exclues du calcul des jours ouvrés de congé. Les jours récurrents s’appliquent chaque année.</p></div>
    <?php if ($canEdit): ?><a href="<?= url('parametres/jours-feries/create') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Ajouter un jour férié</a><?php endif; ?>
</div>
<div class="card border-0 shadow-sm"><div class="card-body">
    <?php if (!$holidays): ?><p class="text-muted text-center py-4 mb-0">Aucun jour férié enregistré.</p>
    <?php else: ?><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Date</th><th>Libellé</th><th>Récurrence</th><?php if ($canEdit): ?><th class="text-end">Actions</th><?php endif; ?></tr></thead>
        <tbody><?php foreach ($holidays as $holiday): ?><tr>
            <td><?= format_date($holiday['date_ferie']) ?></td><td><?= e($holiday['libelle']) ?></td>
            <td><?= (int) $holiday['recurrent'] === 1 ? 'Chaque année' : 'Cette année uniquement' ?></td>
            <?php if ($canEdit): ?><td class="text-end text-nowrap">
                <a href="<?= url('parametres/jours-feries/' . (int) $holiday['id'] . '/edit') ?>" class="btn btn-sm btn-outline-secondary" title="Modifier"><i class="bi bi-pencil"></i></a>
                <form method="POST" action="<?= url('parametres/jours-feries/' . (int) $holiday['id'] . '/delete') ?>" class="d-inline" onsubmit="return confirm('Supprimer ce jour férié ?')"><?= csrf_field() ?><button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button></form>
            </td><?php endif; ?>
        </tr><?php endforeach; ?></tbody>
    </table></div><?php endif; ?>
</div></div>
