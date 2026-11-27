<?php
/** @var array $requests */
/** @var array $summary */
/** @var array $balances */
/** @var array $filters */
/** @var array $statuts */
/** @var bool $canAdd */
/** @var bool $canApprove */
/** @var bool $canReject */
/** @var bool $canCancel */
/** @var bool $canManageBalances */
/** @var bool $isAgent */
/** @var bool $hasAgentProfile */
/** @var int|null $ownAgentId */
/** @var bool $typesAvailable */
$statusColors = [
    'en_attente' => 'warning text-dark',
    'approuvee' => 'success',
    'refusee' => 'danger',
    'annulee' => 'secondary',
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h1 class="mb-1" style="color: #123B5D;">Congés</h1>
        <p class="text-muted mb-0"><?= $isAgent ? 'Vos demandes de congé et soldes.' : 'Demandes de congé et circuit de validation.' ?></p>
    </div>
    <div class="d-flex gap-2">
        <?php if ($canManageBalances): ?>
            <a href="<?= url('conges/soldes') ?>" class="btn btn-outline-primary">
                <i class="bi bi-wallet2"></i> Gérer les soldes
            </a>
        <?php endif; ?>
        <?php if (\App\Middleware\PermissionMiddleware::check('imports.voir')): ?>
            <a href="<?= url('imports/conges') ?>" class="btn btn-outline-success"><i class="bi bi-file-earmark-arrow-up"></i> Importer les demandes</a>
        <?php endif; ?>
        <?php if ($canAdd && (!$isAgent || $hasAgentProfile)): ?>
            <a href="<?= url('conges/create') ?>" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Nouvelle demande
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($err = flash('error')): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
<?php if ($ok = flash('success')): ?><div class="alert alert-success"><?= e($ok) ?></div><?php endif; ?>
<?php if ($isAgent && !$hasAgentProfile): ?>
    <div class="alert alert-warning">Votre compte n’est pas encore associé à un dossier agent. Vous ne pouvez pas consulter ou créer des demandes.</div>
<?php endif; ?>
<?php if (!$typesAvailable && $canAdd): ?>
    <div class="alert alert-warning">Aucun type de congé actif n’est configuré. Un gestionnaire doit ajouter les types autorisés dans la table <code>types_conges</code>.</div>
<?php endif; ?>

<?php if ($balances): ?>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white"><h2 class="h5 mb-0">Mes soldes de congés</h2></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Année</th><th>Type</th><th>Acquis</th><th>Reporté</th><th>Pris</th><th>Restant</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($balances as $balance): ?>
                        <tr>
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
        </div>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <?php foreach ([
        ['En attente', $summary['en_attente'], 'warning'],
        ['Approuvées', $summary['approuvee'], 'success'],
        ['Refusées', $summary['refusee'], 'danger'],
        ['Annulées', $summary['annulee'], 'secondary'],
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
        <form method="GET" action="<?= url('conges') ?>" class="row g-2">
            <?php if (!$isAgent): ?>
                <div class="col-md-5">
                    <input type="search" name="q" class="form-control" placeholder="Nom, prénom, matricule…" value="<?= e($filters['q']) ?>">
                </div>
            <?php endif; ?>
            <div class="col-md-<?= $isAgent ? '10' : '5' ?>">
                <select name="statut" class="form-select">
                    <option value="">Tous les statuts</option>
                    <?php foreach ($statuts as $code => $label): ?>
                        <option value="<?= e($code) ?>" <?= $filters['statut'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-outline-primary w-100"><i class="bi bi-search"></i> Filtrer</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?php if (!$requests): ?>
            <p class="text-muted text-center py-4 mb-0">Aucune demande de congé pour ces critères.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <?php if (!$isAgent): ?><th>Agent</th><?php endif; ?>
                            <th>Type</th>
                            <th>Période</th>
                            <th>Jours ouvrés</th>
                            <th>Motif / justificatif</th>
                            <th>Statut</th>
                            <?php if ($canApprove || $canReject || $canCancel || $canAdd): ?><th class="text-end">Actions</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($requests as $leave): ?>
                        <tr>
                            <?php if (!$isAgent): ?>
                                <td>
                                    <a class="fw-semibold text-decoration-none" href="<?= url('agents/' . (int) $leave['agent_id']) ?>">
                                        <?= e($leave['agent_prenom'] . ' ' . $leave['agent_nom']) ?>
                                    </a>
                                    <div class="text-muted small"><?= e($leave['matricule']) ?></div>
                                </td>
                            <?php endif; ?>
                            <td>
                                <?= e($leave['type_conge_libelle']) ?>
                                <div class="text-muted small"><?= (int) $leave['paye'] ? 'Payé' : 'Non payé' ?></div>
                            </td>
                            <td>
                                <?= format_date($leave['date_debut']) ?>
                                <div class="text-muted small">au <?= format_date($leave['date_fin']) ?></div>
                            </td>
                            <td><?= e(number_format((float) $leave['nb_jours'], 1, ',', ' ')) ?></td>
                            <td>
                                <?= e($leave['motif'] ?? '—') ?>
                                <?php if ($leave['justificatif_path']): ?>
                                    <div><a href="<?= url('conges/' . (int) $leave['id'] . '/justificatif') ?>">Télécharger le justificatif</a></div>
                                <?php endif; ?>
                                <?php if ($leave['statut'] === 'refusee' && $leave['motif_rejet']): ?>
                                    <div class="text-danger small">Refus : <?= e($leave['motif_rejet']) ?></div>
                                <?php endif; ?>
                                <?php if ($leave['valideur_nom']): ?>
                                    <div class="text-muted small"><?= e($leave['valideur_nom']) ?> · <?= format_date($leave['date_validation'], 'd/m/Y H:i') ?></div>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge bg-<?= e($statusColors[$leave['statut']] ?? 'secondary') ?>"><?= e($statuts[$leave['statut']] ?? $leave['statut']) ?></span></td>
                            <?php if ($canApprove || $canReject || $canCancel || $canAdd): ?>
                                <td class="text-end">
                                    <div class="d-flex flex-wrap justify-content-end gap-1">
                                        <?php if ($leave['statut'] === 'en_attente' && $canApprove): ?>
                                            <form method="POST" action="<?= url('conges/' . (int) $leave['id'] . '/approve') ?>"
                                                  onsubmit="return confirm('Approuver cette demande et débiter le solde de congés ?')">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-outline-success">Approuver</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($leave['statut'] === 'en_attente' && $canReject): ?>
                                            <form method="POST" action="<?= url('conges/' . (int) $leave['id'] . '/reject') ?>"
                                                  onsubmit="const reason = prompt('Motif du refus :'); if (!reason || !reason.trim()) return false; this.elements.motif_rejet.value = reason.trim(); return true;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="motif_rejet" value="">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Refuser</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php
                                        $isOwner = $isAgent && (int) ($leave['agent_id'] ?? 0) === (int) ($ownAgentId ?? -1);
                                        $canCancelRequest = $canCancel
                                            || ($leave['statut'] === 'en_attente' && $isOwner && $canAdd);
                                        ?>
                                        <?php if (($leave['statut'] === 'en_attente'
                                                || ($leave['statut'] === 'approuvee' && $canCancel && $leave['date_debut'] > date('Y-m-d')))
                                            && $canCancelRequest): ?>
                                            <form method="POST" action="<?= url('conges/' . (int) $leave['id'] . '/cancel') ?>"
                                                  onsubmit="return confirm('Annuler cette demande de congé ?')">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-outline-secondary">Annuler</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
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
