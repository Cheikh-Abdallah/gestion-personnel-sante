<?php
/** @var array $users */
/** @var array $filters */
/** @var array $statuses */
/** @var bool $canAdd */
/** @var bool $canEdit */
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div><h1 class="mb-1" style="color:#123B5D;">Utilisateurs</h1><p class="text-muted mb-0">Comptes, rôles et accès à l’application.</p></div>
    <?php if ($canAdd): ?><a href="<?= url('utilisateurs/create') ?>" class="btn btn-primary"><i class="bi bi-person-plus"></i> Nouvel utilisateur</a><?php endif; ?>
</div>
<?php if ($err = flash('error')): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
<?php if ($ok = flash('success')): ?><div class="alert alert-success"><?= e($ok) ?></div><?php endif; ?>
<div class="card border-0 shadow-sm mb-3"><div class="card-body">
    <form method="GET" action="<?= url('utilisateurs') ?>" class="row g-2">
        <div class="col-md-7"><label class="visually-hidden" for="q">Recherche</label><input id="q" type="search" name="q" class="form-control" placeholder="Nom, prénom ou e-mail" value="<?= e($filters['q']) ?>"></div>
        <div class="col-md-3"><label class="visually-hidden" for="statut">Statut</label><select id="statut" name="statut" class="form-select"><option value="">Tous les statuts</option><?php foreach ($statuses as $code => $label): ?><option value="<?= e($code) ?>" <?= $filters['statut'] === $code ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><button type="submit" class="btn btn-outline-primary w-100"><i class="bi bi-search"></i> Filtrer</button></div>
    </form>
</div></div>
<div class="card border-0 shadow-sm"><div class="card-body">
    <?php if (!$users): ?><p class="text-muted text-center py-4 mb-0">Aucun utilisateur trouvé.</p>
    <?php else: ?><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Utilisateur</th><th>Rôle(s)</th><th>Agent associé</th><th>Statut</th><th>Dernière connexion</th><?php if ($canEdit): ?><th class="text-end">Action</th><?php endif; ?></tr></thead>
        <tbody><?php foreach ($users as $user): ?><tr>
            <td><strong><?= e($user['prenom'] . ' ' . $user['nom']) ?></strong><div class="small text-muted"><?= e($user['email']) ?></div></td>
            <td><?= e($user['role_labels'] ?? 'Aucun rôle') ?></td>
            <td><?= $user['agent_id'] ? e($user['agent_prenom'] . ' ' . $user['agent_nom'] . ' — ' . $user['matricule']) : '—' ?></td>
            <td><span class="badge bg-<?= $user['statut'] === 'actif' ? 'success' : ($user['statut'] === 'suspendu' ? 'warning text-dark' : 'secondary') ?>"><?= e($statuses[$user['statut']] ?? $user['statut']) ?></span></td>
            <td><?= $user['last_login_at'] ? e(format_date($user['last_login_at'], 'd/m/Y H:i')) : 'Jamais' ?></td>
            <?php if ($canEdit): ?><td class="text-end"><a href="<?= url('utilisateurs/' . (int) $user['id'] . '/edit') ?>" class="btn btn-sm btn-outline-secondary" title="Modifier"><i class="bi bi-pencil"></i></a></td><?php endif; ?>
        </tr><?php endforeach; ?></tbody>
    </table></div><?php endif; ?>
</div></div>
