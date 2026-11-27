<?php
/** @var array $presences */
/** @var array $summary */
/** @var array $services */
/** @var array $filters */
/** @var array $statuts */
/** @var bool $canAdd */
/** @var bool $canModify */
$statusColors = [
    'present' => 'success',
    'retard' => 'warning text-dark',
    'absent_justifie' => 'info text-dark',
    'absent_non_justifie' => 'danger',
    'mission' => 'primary',
    'conge' => 'secondary',
    'repos' => 'light text-dark',
    'garde' => 'dark',
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h1 class="mb-1" style="color: #123B5D;">Présences</h1>
        <p class="text-muted mb-0">Pointages du <?= e(format_date($filters['date'])) ?>.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if (\App\Middleware\PermissionMiddleware::check('imports.voir')): ?>
            <a href="<?= url('imports/presences') ?>" class="btn btn-outline-success"><i class="bi bi-file-earmark-arrow-up"></i> Importer Excel</a>
        <?php endif; ?>
        <?php if ($canAdd): ?>
            <a href="<?= url('presences/create') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Saisir une présence</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($err = flash('error')): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
<?php if ($ok = flash('success')): ?><div class="alert alert-success"><?= e($ok) ?></div><?php endif; ?>

<div class="row g-3 mb-4">
    <?php foreach ([
        ['Pointages', $summary['total'], 'primary'],
        ['Présents', $summary['presents'], 'success'],
        ['Retards', $summary['retards'], 'warning'],
        ['Absences', $summary['absents'], 'danger'],
    ] as [$label, $count, $color]): ?>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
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
        <form method="GET" action="<?= url('presences') ?>" class="row g-2">
            <div class="col-md-2">
                <label for="date-filter" class="visually-hidden">Date</label>
                <input id="date-filter" type="date" name="date" class="form-control" value="<?= e($filters['date']) ?>">
            </div>
            <div class="col-md-3">
                <input type="search" name="q" class="form-control" placeholder="Agent, matricule…" value="<?= e($filters['q']) ?>">
            </div>
            <div class="col-md-3">
                <select name="service_id" class="form-select">
                    <option value="">Tous les services</option>
                    <?php foreach ($services as $service): ?>
                        <option value="<?= (int) $service['id'] ?>" <?= $filters['service_id'] === (int) $service['id'] ? 'selected' : '' ?>>
                            <?= e($service['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="statut" class="form-select">
                    <option value="">Tous les statuts</option>
                    <?php foreach ($statuts as $code => $label): ?>
                        <option value="<?= e($code) ?>" <?= $filters['statut'] === $code ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-outline-primary w-100">
                    <i class="bi bi-search"></i> Filtrer
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?php if (!$presences): ?>
            <p class="text-muted text-center py-4 mb-0">Aucune présence saisie pour ces critères.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Agent</th>
                            <th>Service</th>
                            <th>Statut</th>
                            <th>Arrivée</th>
                            <th>Départ</th>
                            <th>Retard</th>
                            <th>Justification</th>
                            <?php if ($canModify): ?><th class="text-end">Action</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($presences as $presence): ?>
                        <tr>
                            <td>
                                <a class="fw-semibold text-decoration-none" href="<?= url('agents/' . (int) $presence['agent_id']) ?>">
                                    <?= e($presence['agent_prenom'] . ' ' . $presence['agent_nom']) ?>
                                </a>
                                <div class="text-muted small"><?= e($presence['matricule']) ?></div>
                            </td>
                            <td><?= e($presence['service_nom'] ?? '—') ?></td>
                            <td><span class="badge bg-<?= e($statusColors[$presence['statut']] ?? 'secondary') ?>"><?= e($statuts[$presence['statut']] ?? $presence['statut']) ?></span></td>
                            <td><?= e($presence['heure_arrivee'] ? substr($presence['heure_arrivee'], 0, 5) : '—') ?></td>
                            <td><?= e($presence['heure_depart'] ? substr($presence['heure_depart'], 0, 5) : '—') ?></td>
                            <td><?= (int) $presence['minutes_retard'] > 0 ? (int) $presence['minutes_retard'] . ' min' : '—' ?></td>
                            <td>
                                <?= e($presence['type_absence_libelle'] ?? $presence['justification'] ?? '—') ?>
                                <?php if ($presence['type_absence_libelle'] && $presence['justification']): ?>
                                    <div class="text-muted small"><?= e($presence['justification']) ?></div>
                                <?php endif; ?>
                            </td>
                            <?php if ($canModify): ?>
                                <td class="text-end">
                                    <a href="<?= url('presences/' . (int) $presence['id'] . '/edit') ?>" class="btn btn-sm btn-outline-secondary" title="Modifier">
                                        <i class="bi bi-pencil"></i>
                                    </a>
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
