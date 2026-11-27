<?php
/** @var array $gardes */
/** @var array $services */
/** @var array $filters */
/** @var array $statuts */
/** @var array $types */
/** @var bool $canAdd */
/** @var bool $canModify */
$colors = ['planifiee' => 'warning text-dark', 'effectuee' => 'success', 'annulee' => 'secondary'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div><h1 class="mb-1" style="color:#123B5D;">Gardes</h1><p class="text-muted mb-0">Planification des gardes de jour et de nuit.</p></div>
    <div class="d-flex gap-2">
        <?php if (\App\Middleware\PermissionMiddleware::check('imports.voir')): ?>
            <a href="<?= url('imports/gardes') ?>" class="btn btn-outline-success"><i class="bi bi-file-earmark-arrow-up"></i> Importer Excel</a>
        <?php endif; ?>
        <?php if ($canAdd): ?><a href="<?= url('gardes/create') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Planifier une garde</a><?php endif; ?>
    </div>
</div>
<?php if ($err = flash('error')): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
<?php if ($ok = flash('success')): ?><div class="alert alert-success"><?= e($ok) ?></div><?php endif; ?>
<div class="card border-0 shadow-sm mb-3"><div class="card-body">
    <form method="GET" action="<?= url('gardes') ?>" class="row g-2">
        <div class="col-md-2"><input type="date" name="date_from" class="form-control" aria-label="Du" value="<?= e($filters['date_from']) ?>"></div>
        <div class="col-md-2"><input type="date" name="date_to" class="form-control" aria-label="Au" value="<?= e($filters['date_to']) ?>"></div>
        <div class="col-md-3"><input type="search" name="q" class="form-control" placeholder="Agent, matricule…" value="<?= e($filters['q']) ?>"></div>
        <div class="col-md-2"><select name="service_id" class="form-select"><option value="">Tous les services</option><?php foreach ($services as $service): ?><option value="<?= (int) $service['id'] ?>" <?= $filters['service_id'] === (int) $service['id'] ? 'selected' : '' ?>><?= e($service['nom']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><select name="statut" class="form-select"><option value="">Tous les statuts</option><?php foreach ($statuts as $code => $label): ?><option value="<?= e($code) ?>" <?= $filters['statut'] === $code ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-1"><button type="submit" class="btn btn-outline-primary w-100"><i class="bi bi-search"></i></button></div>
    </form>
</div></div>
<div class="card border-0 shadow-sm"><div class="card-body">
    <?php if (!$gardes): ?><p class="text-muted text-center py-4 mb-0">Aucune garde pour ces critères.</p>
    <?php else: ?><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Date</th><th>Agent</th><th>Service</th><th>Horaire</th><th>Type</th><th>Responsable</th><th>Statut</th><?php if ($canModify): ?><th class="text-end">Actions</th><?php endif; ?></tr></thead>
        <tbody><?php foreach ($gardes as $garde): ?><tr>
            <td><?= format_date($garde['date_garde']) ?></td>
            <td><a class="fw-semibold text-decoration-none" href="<?= url('agents/' . (int) $garde['agent_id']) ?>"><?= e($garde['agent_prenom'] . ' ' . $garde['agent_nom']) ?></a><div class="text-muted small"><?= e($garde['matricule']) ?></div></td>
            <td><?= e($garde['service_nom']) ?></td>
            <td><?= e(substr($garde['heure_debut'], 0, 5) . ' – ' . substr($garde['heure_fin'], 0, 5)) ?></td>
            <td><?= e($types[$garde['type_garde']] ?? $garde['type_garde']) ?></td>
            <td><?= e($garde['responsable_nom'] ?? '—') ?></td>
            <td><span class="badge bg-<?= e($colors[$garde['statut']] ?? 'secondary') ?>"><?= e($statuts[$garde['statut']] ?? $garde['statut']) ?></span></td>
            <?php if ($canModify): ?><td class="text-end text-nowrap">
                <?php if ($garde['statut'] === 'planifiee'): ?>
                    <a href="<?= url('gardes/' . (int) $garde['id'] . '/edit') ?>" class="btn btn-sm btn-outline-secondary" title="Modifier"><i class="bi bi-pencil"></i></a>
                    <form method="POST" action="<?= url('gardes/' . (int) $garde['id'] . '/status') ?>" class="d-inline"><input type="hidden" name="statut" value="effectuee"><?= csrf_field() ?><button type="submit" class="btn btn-sm btn-outline-success" <?= $garde['date_garde'] > date('Y-m-d') ? 'disabled title="Pas encore échue"' : '' ?>>Effectuée</button></form>
                    <form method="POST" action="<?= url('gardes/' . (int) $garde['id'] . '/status') ?>" class="d-inline" onsubmit="return confirm('Annuler cette garde ?')"><input type="hidden" name="statut" value="annulee"><?= csrf_field() ?><button type="submit" class="btn btn-sm btn-outline-danger">Annuler</button></form>
                <?php endif; ?>
            </td><?php endif; ?>
        </tr><?php endforeach; ?></tbody>
    </table></div><?php endif; ?>
</div></div>
