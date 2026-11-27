<?php
/** @var array $overview */
/** @var array $headcount */
/** @var array $attendance */
/** @var array $leaves */
/** @var array $plannings */
/** @var array $guards */
/** @var array $presenceStatuses */
/** @var array $leaveStatuses */
/** @var string $dateFrom */
/** @var string $dateTo */
/** @var bool $canExport */
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h1 class="mb-1" style="color:#123B5D;">Rapports</h1>
        <p class="text-muted mb-0">Synthèse des effectifs et de l’activité du personnel.</p>
    </div>
    <?php if ($canExport): ?>
        <a href="<?= url('rapports/export?' . http_build_query(['date_from' => $dateFrom, 'date_to' => $dateTo])) ?>" class="btn btn-outline-success">
            <i class="bi bi-file-earmark-spreadsheet"></i> Exporter en CSV
        </a>
    <?php endif; ?>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="<?= url('rapports') ?>" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="date_from" class="form-label">Du</label>
                <input type="date" id="date_from" name="date_from" class="form-control" value="<?= e($dateFrom) ?>">
            </div>
            <div class="col-md-4">
                <label for="date_to" class="form-label">Au</label>
                <input type="date" id="date_to" name="date_to" class="form-control" value="<?= e($dateTo) ?>">
            </div>
            <div class="col-md-4"><button type="submit" class="btn btn-primary w-100"><i class="bi bi-filter"></i> Afficher</button></div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <?php foreach ([
        ['Agents actifs', $overview['agents_actifs'], 'bi-people', 'primary'],
        ['Services actifs', $overview['services_actifs'], 'bi-building', 'info'],
        ['Présences saisies', $overview['presences'], 'bi-check2-square', 'success'],
        ['Absences enregistrées', $overview['absences'], 'bi-person-x', 'danger'],
        ['Congés en attente', $overview['conges_en_attente'], 'bi-calendar-heart', 'warning'],
        ['Horaires planifiés', $overview['horaires_planifies'], 'bi-calendar-week', 'secondary'],
        ['Gardes planifiées', $overview['gardes_planifiees'], 'bi-shield-plus', 'dark'],
    ] as [$label, $count, $icon, $color]): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body d-flex align-items-center gap-3">
                <span class="rounded-circle bg-<?= e($color) ?> bg-opacity-10 text-<?= e($color) ?> d-inline-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="bi <?= e($icon) ?> fs-5"></i></span>
                <div><div class="text-muted small"><?= e($label) ?></div><div class="fs-4 fw-semibold"><?= (int) $count ?></div></div>
            </div></div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <h2 class="h5 mb-3">Effectif par service</h2>
            <?php if (!$headcount): ?><p class="text-muted mb-0">Aucun service actif.</p>
            <?php else: ?><div class="table-responsive"><table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr><th>Service</th><th class="text-end">Agents actifs</th></tr></thead>
                <tbody><?php foreach ($headcount as $row): ?><tr><td><?= e($row['service_nom']) ?></td><td class="text-end"><?= (int) $row['effectif'] ?></td></tr><?php endforeach; ?></tbody>
            </table></div><?php endif; ?>
        </div></div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <h2 class="h5 mb-3">Présences par service</h2>
            <?php if (!$attendance): ?><p class="text-muted mb-0">Aucune présence sur cette période.</p>
            <?php else: ?><div class="table-responsive"><table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr><th>Service</th><th>Statut</th><th class="text-end">Nombre</th></tr></thead>
                <tbody><?php foreach ($attendance as $row): ?><tr>
                    <td><?= e($row['service_nom']) ?></td>
                    <td><?= e($presenceStatuses[$row['statut']] ?? $row['statut']) ?></td>
                    <td class="text-end"><?= (int) $row['total'] ?></td>
                </tr><?php endforeach; ?></tbody>
            </table></div><?php endif; ?>
        </div></div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <h2 class="h5 mb-3">Congés par type et statut</h2>
            <?php if (!$leaves): ?><p class="text-muted mb-0">Aucune demande sur cette période.</p>
            <?php else: ?><div class="table-responsive"><table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr><th>Type</th><th>Statut</th><th class="text-end">Demandes</th><th class="text-end">Jours</th></tr></thead>
                <tbody><?php foreach ($leaves as $row): ?><tr>
                    <td><?= e($row['type_conge']) ?></td>
                    <td><?= e($leaveStatuses[$row['statut']] ?? $row['statut']) ?></td>
                    <td class="text-end"><?= (int) $row['demandes'] ?></td>
                    <td class="text-end"><?= e(number_format((float) $row['jours_demandes'], 1, ',', ' ')) ?></td>
                </tr><?php endforeach; ?></tbody>
            </table></div><?php endif; ?>
        </div></div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <h2 class="h5 mb-3">Horaires planifiés par service</h2>
            <?php if (!$plannings): ?><p class="text-muted mb-0">Aucun horaire sur cette période.</p>
            <?php else: ?><div class="table-responsive"><table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr><th>Service</th><th>Horaire</th><th>Type</th><th class="text-end">Nombre</th></tr></thead>
                <tbody><?php foreach ($plannings as $row): ?><tr>
                    <td><?= e($row['service_nom']) ?></td><td><?= e($row['horaire']) ?></td><td><?= e($row['type_horaire']) ?></td><td class="text-end"><?= (int) $row['total'] ?></td>
                </tr><?php endforeach; ?></tbody>
            </table></div><?php endif; ?>
        </div></div>
    </div>
    <div class="col-12">
        <div class="card border-0 shadow-sm"><div class="card-body">
            <h2 class="h5 mb-3">Gardes par service</h2>
            <?php if (!$guards): ?><p class="text-muted mb-0">Aucune garde sur cette période.</p>
            <?php else: ?><div class="table-responsive"><table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr><th>Service</th><th>Type</th><th>Statut</th><th class="text-end">Nombre</th></tr></thead>
                <tbody><?php foreach ($guards as $row): ?><tr>
                    <td><?= e($row['service_nom']) ?></td>
                    <td><?= e(\App\Models\Garde::TYPES[$row['type_garde']] ?? $row['type_garde']) ?></td>
                    <td><?= e(\App\Models\Garde::STATUTS[$row['statut']] ?? $row['statut']) ?></td>
                    <td class="text-end"><?= (int) $row['total'] ?></td>
                </tr><?php endforeach; ?></tbody>
            </table></div><?php endif; ?>
        </div></div>
    </div>
</div>
