<?php
/** @var array $plannings */
/** @var array $services */
/** @var array $filters */
/** @var bool $canAdd */
/** @var bool $canModify */
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h1 class="mb-1" style="color: #123B5D;">Plannings</h1>
        <p class="text-muted mb-0">Horaires prévus par agent et par service.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if (\App\Middleware\PermissionMiddleware::check('imports.voir')): ?>
            <a href="<?= url('imports/plannings') ?>" class="btn btn-outline-success"><i class="bi bi-file-earmark-arrow-up"></i> Importer Excel</a>
        <?php endif; ?>
        <?php if ($canAdd): ?>
            <a href="<?= url('plannings/create') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Ajouter un horaire</a>
        <?php endif; ?>
    </div>
</div>
<?php if ($err = flash('error')): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
<?php if ($ok = flash('success')): ?><div class="alert alert-success"><?= e($ok) ?></div><?php endif; ?>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="<?= url('plannings') ?>" class="row g-2">
            <div class="col-md-2"><label class="visually-hidden" for="date_from">Du</label><input id="date_from" type="date" name="date_from" class="form-control" value="<?= e($filters['date_from']) ?>"></div>
            <div class="col-md-2"><label class="visually-hidden" for="date_to">Au</label><input id="date_to" type="date" name="date_to" class="form-control" value="<?= e($filters['date_to']) ?>"></div>
            <div class="col-md-3"><input type="search" name="q" class="form-control" placeholder="Agent, matricule…" value="<?= e($filters['q']) ?>"></div>
            <div class="col-md-3">
                <select name="service_id" class="form-select">
                    <option value="">Tous les services</option>
                    <?php foreach ($services as $service): ?>
                        <option value="<?= (int) $service['id'] ?>" <?= $filters['service_id'] === (int) $service['id'] ? 'selected' : '' ?>><?= e($service['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2"><button type="submit" class="btn btn-outline-primary w-100"><i class="bi bi-search"></i> Filtrer</button></div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?php if (!$plannings): ?>
            <p class="text-muted text-center py-4 mb-0">Aucun horaire planifié pour ces critères.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Date</th><th>Agent</th><th>Service</th><th>Horaire</th><th>Équipe</th><th>Notes</th><?php if ($canModify): ?><th class="text-end">Actions</th><?php endif; ?></tr></thead>
                    <tbody>
                    <?php foreach ($plannings as $planning): ?>
                        <tr>
                            <td><?= format_date($planning['date_planning']) ?></td>
                            <td><a class="fw-semibold text-decoration-none" href="<?= url('agents/' . (int) $planning['agent_id']) ?>"><?= e($planning['agent_prenom'] . ' ' . $planning['agent_nom']) ?></a><div class="text-muted small"><?= e($planning['matricule']) ?></div></td>
                            <td><?= e($planning['service_nom']) ?></td>
                            <td><?= e($planning['horaire_libelle']) ?><div class="text-muted small"><?= e(substr($planning['heure_debut'], 0, 5) . ' – ' . substr($planning['heure_fin'], 0, 5)) ?> · <?= e($planning['horaire_type']) ?></div></td>
                            <td><?= e($planning['equipe'] ?? '—') ?></td>
                            <td><?= e($planning['notes'] ?? '—') ?></td>
                            <?php if ($canModify): ?>
                                <td class="text-end text-nowrap">
                                    <a href="<?= url('plannings/' . (int) $planning['id'] . '/edit') ?>" class="btn btn-sm btn-outline-secondary" title="Modifier"><i class="bi bi-pencil"></i></a>
                                    <form method="POST" action="<?= url('plannings/' . (int) $planning['id'] . '/delete') ?>" class="d-inline" onsubmit="return confirm('Supprimer cet horaire du planning ?')">
                                        <?= csrf_field() ?><button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
                                    </form>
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
