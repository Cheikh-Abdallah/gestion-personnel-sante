<?php /** @var array $categories */ /** @var array $fonctions */ ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="mb-1" style="color: #123B5D;">Fonctions & Catégories</h1>
        <p class="text-muted mb-0">Gérez les catégories professionnelles et les fonctions associées.</p>
    </div>
</div>

<?php if ($err = flash('error')): ?>
    <div class="alert alert-danger"><?= e($err) ?></div>
<?php endif; ?>
<?php if ($ok = flash('success')): ?>
    <div class="alert alert-success"><?= e($ok) ?></div>
<?php endif; ?>

<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-categories" type="button">
            <i class="bi bi-tags"></i> Catégories (<?= count($categories) ?>)
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-fonctions" type="button">
            <i class="bi bi-briefcase"></i> Fonctions (<?= count($fonctions) ?>)
        </button>
    </li>
</ul>

<div class="tab-content">
    <!-- CATÉGORIES -->
    <div class="tab-pane fade show active" id="tab-categories">
        <div class="d-flex justify-content-end mb-3">
            <?php if (\App\Middleware\PermissionMiddleware::check('imports.voir')): ?>
                <a href="<?= url('imports/categories') ?>" class="btn btn-outline-success me-2"><i class="bi bi-file-earmark-arrow-up"></i> Importer les catégories</a>
            <?php endif; ?>
            <a href="<?= url('fonctions/categories/create') ?>" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Nouvelle catégorie
            </a>
        </div>
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <table id="catTable" class="table table-hover align-middle mb-0" style="width:100%">
                    <thead class="table-light">
                        <tr>
                            <th>Code</th>
                            <th>Libellé</th>
                            <th>Description</th>
                            <th>Fonctions</th>
                            <th>Statut</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($categories as $c): ?>
                        <tr>
                            <td><span class="badge bg-secondary"><?= e($c['code']) ?></span></td>
                            <td><strong><?= e($c['libelle']) ?></strong></td>
                            <td class="text-muted small"><?= e($c['description'] ?? '—') ?></td>
                            <td><span class="badge bg-info"><?= (int) $c['nb_fonctions'] ?></span></td>
                            <td>
                                <?php if ($c['statut'] === 'actif'): ?>
                                    <span class="badge bg-success">Actif</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Inactif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="<?= url('fonctions/categories/' . $c['id'] . '/edit') ?>" class="btn btn-sm btn-outline-secondary" title="Modifier">
                                    <i class="bi bi-pencil"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- FONCTIONS -->
    <div class="tab-pane fade" id="tab-fonctions">
        <div class="d-flex justify-content-end mb-3">
            <?php if (\App\Middleware\PermissionMiddleware::check('imports.voir')): ?>
                <a href="<?= url('imports/fonctions') ?>" class="btn btn-outline-success me-2"><i class="bi bi-file-earmark-arrow-up"></i> Importer les fonctions</a>
            <?php endif; ?>
            <a href="<?= url('fonctions/fonctions/create') ?>" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Nouvelle fonction
            </a>
        </div>
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <table id="fonTable" class="table table-hover align-middle mb-0" style="width:100%">
                    <thead class="table-light">
                        <tr>
                            <th>Code</th>
                            <th>Libellé</th>
                            <th>Catégorie</th>
                            <th>Agents</th>
                            <th>Statut</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($fonctions as $f): ?>
                        <tr>
                            <td><span class="badge bg-secondary"><?= e($f['code']) ?></span></td>
                            <td><strong><?= e($f['libelle']) ?></strong></td>
                            <td><?= e($f['categorie_libelle'] ?? '—') ?></td>
                            <td><span class="badge bg-info"><?= (int) $f['nb_agents'] ?></span></td>
                            <td>
                                <?php if ($f['archived_at']): ?>
                                    <span class="badge bg-secondary">Archivée</span>
                                <?php elseif ($f['statut'] === 'actif'): ?>
                                    <span class="badge bg-success">Actif</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Inactif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="<?= url('fonctions/fonctions/' . $f['id'] . '/edit') ?>" class="btn btn-sm btn-outline-secondary" title="Modifier">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <?php if (!$f['archived_at']): ?>
                                    <button class="btn btn-sm btn-outline-danger btn-archive" data-id="<?= $f['id'] ?>" data-nom="<?= e($f['libelle']) ?>" title="Archiver">
                                        <i class="bi bi-archive"></i>
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-sm btn-outline-success btn-reactivate" data-id="<?= $f['id'] ?>" data-nom="<?= e($f['libelle']) ?>" title="Réactiver">
                                        <i class="bi bi-arrow-counterclockwise"></i>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const lang = { url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/fr-FR.json' };
    new DataTable('#catTable', { language: lang, pageLength: 25, order: [[1, 'asc']] });
    new DataTable('#fonTable', { language: lang, pageLength: 25, order: [[1, 'asc']] });

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    document.querySelectorAll('.btn-archive').forEach(btn => {
        btn.addEventListener('click', () => {
            Swal.fire({
                title: 'Archiver cette fonction ?',
                html: `<strong>${btn.dataset.nom}</strong> sera désactivée.`,
                icon: 'warning', showCancelButton: true,
                confirmButtonText: 'Oui, archiver', cancelButtonText: 'Annuler',
                confirmButtonColor: '#DC2626'
            }).then(r => {
                if (!r.isConfirmed) return;
                fetch(`<?= url('fonctions/fonctions') ?>/${btn.dataset.id}/archive`, {
                    method: 'POST',
                    headers: { 'X-CSRF-Token': csrfToken, 'X-Requested-With': 'XMLHttpRequest' }
                }).then(() => {
                    Swal.fire({ icon: 'success', title: 'Archivée', timer: 1000, showConfirmButton: false })
                        .then(() => location.reload());
                });
            });
        });
    });

    document.querySelectorAll('.btn-reactivate').forEach(btn => {
        btn.addEventListener('click', () => {
            Swal.fire({
                title: 'Réactiver cette fonction ?',
                icon: 'question', showCancelButton: true,
                confirmButtonText: 'Oui, réactiver', cancelButtonText: 'Annuler'
            }).then(r => {
                if (!r.isConfirmed) return;
                fetch(`<?= url('fonctions/fonctions') ?>/${btn.dataset.id}/reactivate`, {
                    method: 'POST',
                    headers: { 'X-CSRF-Token': csrfToken, 'X-Requested-With': 'XMLHttpRequest' }
                }).then(() => {
                    Swal.fire({ icon: 'success', title: 'Réactivée', timer: 1000, showConfirmButton: false })
                        .then(() => location.reload());
                });
            });
        });
    });
});
</script>