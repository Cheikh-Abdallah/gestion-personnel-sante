<?php
/** @var array $affectations */
/** @var array $summary */
/** @var array $services */
/** @var array $filters */
/** @var bool $canAdd */
$etatLabels = [
    'planifiee' => ['À venir', 'warning text-dark'],
    'en_cours' => ['En cours', 'success'],
    'terminee' => ['Terminée', 'secondary'],
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h1 class="mb-1" style="color: #123B5D;">Affectations</h1>
        <p class="text-muted mb-0">Historique et transferts planifiés du personnel.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if (\App\Middleware\PermissionMiddleware::check('imports.voir')): ?>
            <a href="<?= url('imports/affectations') ?>" class="btn btn-outline-success"><i class="bi bi-file-earmark-arrow-up"></i> Importer Excel</a>
        <?php endif; ?>
        <?php if ($canAdd): ?>
            <a href="<?= url('affectations/create') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nouvelle affectation</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($err = flash('error')): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
<?php if ($ok = flash('success')): ?><div class="alert alert-success"><?= e($ok) ?></div><?php endif; ?>

<div class="row g-3 mb-4">
    <?php foreach ([
        ['Planifiées', $summary['planifiees'], 'warning'],
        ['En cours', $summary['en_cours'], 'success'],
        ['Terminées', $summary['terminees'], 'secondary'],
    ] as [$label, $count, $color]): ?>
        <div class="col-12 col-sm-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted small"><?= e($label) ?></div>
                    <div class="fs-3 fw-bold text-<?= e($color) ?>"><?= (int) $count ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="<?= url('affectations') ?>" class="row g-2">
            <div class="col-md-3">
                <input type="search" name="q" class="form-control" placeholder="Agent, matricule…" value="<?= e($filters['q']) ?>">
            </div>
            <div class="col-md-3">
                <select name="service_id" class="form-select">
                    <option value="">Tous les services de destination</option>
                    <?php foreach ($services as $service): ?>
                        <option value="<?= (int) $service['id'] ?>" <?= $filters['service_id'] === (int) $service['id'] ? 'selected' : '' ?>>
                            <?= e($service['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="etat" class="form-select">
                    <option value="">Tous les états</option>
                    <option value="planifiee" <?= $filters['etat'] === 'planifiee' ? 'selected' : '' ?>>À venir</option>
                    <option value="en_cours" <?= $filters['etat'] === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                    <option value="terminee" <?= $filters['etat'] === 'terminee' ? 'selected' : '' ?>>Terminées</option>
                </select>
            </div>
            <div class="col-md-2">
                <input type="date" name="date_from" class="form-control" aria-label="Date d’effet à partir du" value="<?= e($filters['date_from']) ?>">
            </div>
            <div class="col-md-2">
                <input type="date" name="date_to" class="form-control" aria-label="Date d’effet jusqu’au" value="<?= e($filters['date_to']) ?>">
            </div>
            <div class="col-12 d-flex gap-2 justify-content-end">
                <a href="<?= url('affectations') ?>" class="btn btn-outline-secondary">Réinitialiser</a>
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Filtrer</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?php if (!$affectations): ?>
            <p class="text-muted text-center py-4 mb-0">Aucune affectation ne correspond à ces critères.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Agent</th>
                            <th>Service</th>
                            <th>Fonction</th>
                            <th>Date d’effet</th>
                            <th>État</th>
                            <th>Motif / référence</th>
                            <?php if ($canAdd): ?><th class="text-end">Action</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($affectations as $affectation): ?>
                        <?php [$etatLabel, $etatColor] = $etatLabels[$affectation['etat']]; ?>
                        <tr>
                            <td>
                                <a class="fw-semibold text-decoration-none" href="<?= url('agents/' . (int) $affectation['agent_id']) ?>">
                                    <?= e($affectation['agent_prenom'] . ' ' . $affectation['agent_nom']) ?>
                                </a>
                                <div class="text-muted small"><?= e($affectation['matricule']) ?></div>
                            </td>
                            <td>
                                <span><?= e($affectation['service_origine_nom'] ?? '—') ?></span>
                                <i class="bi bi-arrow-right mx-1 text-muted"></i>
                                <span class="fw-semibold"><?= e($affectation['service_destination_nom']) ?></span>
                            </td>
                            <td><?= e($affectation['fonction_libelle'] ?? '—') ?></td>
                            <td>
                                <?= format_date($affectation['date_debut']) ?>
                                <?php if ($affectation['date_fin']): ?>
                                    <div class="text-muted small">au <?= format_date($affectation['date_fin']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge bg-<?= e($etatColor) ?>"><?= e($etatLabel) ?></span></td>
                            <td>
                                <?= e($affectation['motif'] ?? '—') ?>
                                <?php if ($affectation['decision_reference']): ?>
                                    <div class="text-muted small"><?= e($affectation['decision_reference']) ?></div>
                                <?php endif; ?>
                            </td>
                            <?php if ($canAdd): ?>
                                <td class="text-end">
                                    <?php if ($affectation['etat'] === 'planifiee'): ?>
                                        <form method="POST" action="<?= url('affectations/' . (int) $affectation['id'] . '/cancel') ?>"
                                              onsubmit="return confirm('Annuler cette affectation planifiée ?')">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Annuler</button>
                                        </form>
                                    <?php endif; ?>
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
