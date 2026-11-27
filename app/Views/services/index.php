<?php /** @var array $services */ ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="mb-1" style="color: #123B5D;">Services</h1>
        <p class="text-muted mb-0">Gestion des services de la structure sanitaire.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if (\App\Middleware\PermissionMiddleware::check('imports.voir')): ?>
            <a href="<?= url('imports/services') ?>" class="btn btn-outline-success"><i class="bi bi-file-earmark-arrow-up"></i> Importer Excel</a>
        <?php endif; ?>
        <a href="<?= url('services/create') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nouveau service</a>
    </div>
</div>

<?php if ($err = flash('error')): ?>
    <div class="alert alert-danger"><?= e($err) ?></div>
<?php endif; ?>
<?php if ($ok = flash('success')): ?>
    <div class="alert alert-success"><?= e($ok) ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <table id="servicesTable" class="table table-hover align-middle mb-0" style="width:100%">
            <thead class="table-light">
                <tr>
                    <th>Code</th>
                    <th>Nom</th>
                    <th>Localisation</th>
                    <th>Responsable</th>
                    <th>Effectif</th>
                    <th>Statut</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($services as $s): ?>
                <tr>
                    <td><span class="badge bg-secondary"><?= e($s['code']) ?></span></td>
                    <td><strong><?= e($s['nom']) ?></strong></td>
                    <td><?= e($s['localisation'] ?? '—') ?></td>
                    <td><?= e($s['responsable_nom'] ?? '—') ?></td>
                    <td><span class="badge bg-info"><?= (int) $s['effectif'] ?></span></td>
                    <td>
                        <?php if ($s['archived_at']): ?>
                            <span class="badge bg-secondary">Archivé</span>
                        <?php elseif ($s['statut'] === 'actif'): ?>
                            <span class="badge bg-success">Actif</span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark">Inactif</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end">
                        <a href="<?= url('services/' . $s['id']) ?>" class="btn btn-sm btn-outline-primary" title="Voir">
                            <i class="bi bi-eye"></i>
                        </a>
                        <a href="<?= url('services/' . $s['id'] . '/edit') ?>" class="btn btn-sm btn-outline-secondary" title="Modifier">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <?php if (!$s['archived_at']): ?>
                            <button type="button" class="btn btn-sm btn-outline-danger btn-archive" data-id="<?= $s['id'] ?>" data-nom="<?= e($s['nom']) ?>" title="Archiver">
                                <i class="bi bi-archive"></i>
                            </button>
                        <?php else: ?>
                            <button type="button" class="btn btn-sm btn-outline-success btn-reactivate" data-id="<?= $s['id'] ?>" data-nom="<?= e($s['nom']) ?>" title="Réactiver">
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

<script>
document.addEventListener('DOMContentLoaded', () => {
    new DataTable('#servicesTable', {
        language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/fr-FR.json'
        },
        pageLength: 25,
        order: [[1, 'asc']],
    });

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    document.querySelectorAll('.btn-archive').forEach(btn => {
        btn.addEventListener('click', () => {
            const id = btn.dataset.id;
            const nom = btn.dataset.nom;
            Swal.fire({
                title: 'Archiver ce service ?',
                html: `Le service <strong>${nom}</strong> sera désactivé.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Oui, archiver',
                cancelButtonText: 'Annuler',
                confirmButtonColor: '#DC2626'
            }).then(r => {
                if (!r.isConfirmed) return;
                fetch(`<?= url('services') ?>/${id}/archive`, {
                    method: 'POST',
                    headers: { 'X-CSRF-Token': csrfToken, 'X-Requested-With': 'XMLHttpRequest' }
                }).then(res => res.json()).then(() => {
                    Swal.fire({ icon: 'success', title: 'Archivé', timer: 1200, showConfirmButton: false })
                        .then(() => location.reload());
                }).catch(() => Swal.fire({ icon: 'error', title: 'Erreur' }));
            });
        });
    });

    document.querySelectorAll('.btn-reactivate').forEach(btn => {
        btn.addEventListener('click', () => {
            const id = btn.dataset.id;
            Swal.fire({
                title: 'Réactiver ce service ?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Oui, réactiver',
                cancelButtonText: 'Annuler'
            }).then(r => {
                if (!r.isConfirmed) return;
                fetch(`<?= url('services') ?>/${id}/reactivate`, {
                    method: 'POST',
                    headers: { 'X-CSRF-Token': csrfToken, 'X-Requested-With': 'XMLHttpRequest' }
                }).then(() => {
                    Swal.fire({ icon: 'success', title: 'Réactivé', timer: 1200, showConfirmButton: false })
                        .then(() => location.reload());
                });
            });
        });
    });
});
</script>