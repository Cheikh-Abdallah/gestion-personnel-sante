<?php
/** @var array $balances */
/** @var array $agents */
/** @var array $types */
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h1 class="mb-1" style="color: #123B5D;">Soldes de congés</h1>
        <p class="text-muted mb-0">Saisissez les jours acquis et reportés. Les jours approuvés sont débités automatiquement.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if (\App\Middleware\PermissionMiddleware::check('imports.voir')): ?>
            <a href="<?= url('imports/balances') ?>" class="btn btn-outline-success"><i class="bi bi-file-earmark-arrow-up"></i> Importer les soldes</a>
        <?php endif; ?>
        <a href="<?= url('conges') ?>" class="btn btn-outline-secondary">Retour aux demandes</a>
    </div>
</div>

<?php if ($err = flash('error')): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
<?php if ($ok = flash('success')): ?><div class="alert alert-success"><?= e($ok) ?></div><?php endif; ?>

<?php if (!$types): ?>
    <div class="alert alert-warning">Aucun type de congé actif n’est configuré. Configurez d’abord des types dans la table <code>types_conges</code>.</div>
<?php elseif (!$agents): ?>
    <div class="alert alert-warning">Aucun agent disponible.</div>
<?php else: ?>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white"><h2 class="h5 mb-0">Créer ou mettre à jour un solde</h2></div>
        <div class="card-body">
            <form method="POST" action="<?= url('conges/soldes') ?>" class="row g-3">
                <?= csrf_field() ?>
                <div class="col-md-4">
                    <label for="agent_id" class="form-label">Agent <span class="text-danger">*</span></label>
                    <select id="agent_id" name="agent_id" class="form-select" required>
                        <option value="">Sélectionner un agent</option>
                        <?php foreach ($agents as $agent): ?>
                            <option value="<?= (int) $agent['id'] ?>"><?= e($agent['prenom'] . ' ' . $agent['nom']) ?> — <?= e($agent['matricule']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="type_conge_id" class="form-label">Type de congé <span class="text-danger">*</span></label>
                    <select id="type_conge_id" name="type_conge_id" class="form-select" required>
                        <option value="">Sélectionner un type</option>
                        <?php foreach ($types as $type): ?>
                            <option value="<?= (int) $type['id'] ?>"><?= e($type['libelle']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="annee" class="form-label">Année <span class="text-danger">*</span></label>
                    <input type="number" id="annee" name="annee" class="form-control" min="1901" max="2155" value="<?= date('Y') ?>" required>
                </div>
                <div class="col-md-3">
                    <label for="jours_acquis" class="form-label">Jours acquis <span class="text-danger">*</span></label>
                    <input type="number" id="jours_acquis" name="jours_acquis" class="form-control" min="0" max="99999.9" step="0.1" value="0" required>
                </div>
                <div class="col-md-3">
                    <label for="jours_reportes" class="form-label">Jours reportés <span class="text-danger">*</span></label>
                    <input type="number" id="jours_reportes" name="jours_reportes" class="form-control" min="0" max="99999.9" step="0.1" value="0" required>
                </div>
                <div class="col-12 d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Enregistrer le solde</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?php if (!$balances): ?>
            <p class="text-muted text-center py-4 mb-0">Aucun solde configuré pour le moment.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Agent</th><th>Année</th><th>Type</th><th>Acquis</th><th>Reporté</th><th>Pris</th><th>Restant</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($balances as $balance): ?>
                        <tr>
                            <td><?= e($balance['agent_prenom'] . ' ' . $balance['agent_nom']) ?><div class="text-muted small"><?= e($balance['matricule']) ?></div></td>
                            <td><?= (int) $balance['annee'] ?></td>
                            <td><?= e($balance['type_conge_libelle']) ?></td>
                            <td><?= e(number_format((float) $balance['jours_acquis'], 1, ',', ' ')) ?></td>
                            <td><?= e(number_format((float) $balance['jours_reportes'], 1, ',', ' ')) ?></td>
                            <td><?= e(number_format((float) $balance['jours_pris'], 1, ',', ' ')) ?></td>
                            <td class="fw-semibold"><?= e(number_format((float) $balance['jours_restants'], 1, ',', ' ')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
