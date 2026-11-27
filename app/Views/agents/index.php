<?php /** @var array $agents */ /** @var array $filters */ ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="mb-1" style="color: #123B5D;">Agents</h1>
        <p class="text-muted mb-0">
            <?= count($agents) ?> agent(s) — 
            <?= (int)$counts['actif'] ?> actif(s), <?= (int)$counts['suspendu'] ?> suspendu(s),
            <?= (int)$counts['conge'] ?> en congé
        </p>
    </div>
    <!-- <a href="<?= url('agents/create') ?>" class="btn btn-primary">
        <i class="bi bi-person-plus"></i> Nouvel agent
    </a> -->
        <div class="d-flex gap-2">
        <a href="<?= url('agents/export/excel') . '?' . http_build_query(array_filter([
            'q'            => $filters['q'],
            'service_id'   => $filters['service_id'] ?: null,
            'categorie_id' => $filters['categorie_id'] ?: null,
            'statut'       => $filters['statut'] ?: null,
        ])) ?>" class="btn btn-outline-success">
            <i class="bi bi-file-earmark-excel"></i> Export Excel
        </a>
        <?php if (\App\Middleware\PermissionMiddleware::check('imports.voir')): ?>
            <a href="<?= url('imports/agents') ?>" class="btn btn-outline-primary"><i class="bi bi-file-earmark-arrow-up"></i> Importer Excel</a>
        <?php endif; ?>
        <a href="<?= url('agents/create') ?>" class="btn btn-primary">
            <i class="bi bi-person-plus"></i> Nouvel agent
        </a>
    </div>
</div>

<?php if ($err = flash('error')): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
<?php if ($ok = flash('success')): ?><div class="alert alert-success"><?= e($ok) ?></div><?php endif; ?>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="<?= url('agents') ?>" class="row g-2">
            <div class="col-md-3">
                <input type="text" name="q" class="form-control" placeholder="Nom, prénom, matricule…" value="<?= e($filters['q']) ?>">
            </div>
            <div class="col-md-2">
                <select name="service_id" class="form-select">
                    <option value="">Tous services</option>
                    <?php foreach ($services as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= $filters['service_id'] == $s['id'] ? 'selected' : '' ?>><?= e($s['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="categorie_id" class="form-select">
                    <option value="">Toutes catégories</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $filters['categorie_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['libelle']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="statut" class="form-select">
                    <option value="">Tous statuts</option>
                    <?php foreach (\App\Models\Agent::STATUTS as $st): ?>
                        <option value="<?= $st ?>" <?= $filters['statut'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-outline-primary w-100">
                    <i class="bi bi-search"></i> Filtrer
                </button>
            </div>
            <div class="col-md-1">
                <a href="<?= url('agents') ?>" class="btn btn-outline-secondary w-100" title="Réinitialiser">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <table id="agentsTable" class="table table-hover align-middle mb-0" style="width:100%">
            <thead class="table-light">
                <tr>
                    <th>Photo</th>
                    <th>Matricule</th>
                    <th>Nom complet</th>
                    <th>Fonction</th>
                    <th>Service</th>
                    <th>Statut</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($agents as $a): ?>
                <tr>
                    <td>
                        <img src="<?= e(photo_url($a['photo'])) ?>" alt=""
                             style="width:38px;height:38px;border-radius:50%;object-fit:cover;background:#E2E8F0">
                    </td>
                    <td><span class="badge bg-secondary"><?= e($a['matricule']) ?></span></td>
                    <td>
                        <a href="<?= url('agents/' . $a['id']) ?>" class="text-decoration-none fw-semibold">
                            <?= e($a['prenom'] . ' ' . $a['nom']) ?>
                        </a>
                    </td>
                    <td><?= e($a['fonction_libelle'] ?? '—') ?></td>
                    <td><?= e($a['service_nom'] ?? '—') ?></td>
                    <td><?= agent_statut_badge($a['statut']) ?></td>
                    <td class="text-end">
                        <a href="<?= url('agents/' . $a['id']) ?>" class="btn btn-sm btn-outline-primary" title="Voir">
                            <i class="bi bi-eye"></i>
                        </a>
                        <a href="<?= url('agents/' . $a['id'] . '/edit') ?>" class="btn btn-sm btn-outline-secondary" title="Modifier">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <?php if (!$a['archived_at']): ?>
                            <button class="btn btn-sm btn-outline-danger btn-archive" data-id="<?= $a['id'] ?>" data-nom="<?= e($a['prenom'] . ' ' . $a['nom']) ?>">
                                <i class="bi bi-archive"></i>
                            </button>
                        <?php else: ?>
                            <button class="btn btn-sm btn-outline-success btn-reactivate" data-id="<?= $a['id'] ?>" data-nom="<?= e($a['prenom'] . ' ' . $a['nom']) ?>">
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
    new DataTable('#agentsTable', {
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/fr-FR.json' },
        pageLength: 25,
        order: [[2, 'asc']],
    });

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    document.querySelectorAll('.btn-archive').forEach(btn => {
        btn.addEventListener('click', () => {
            Swal.fire({
                title: 'Archiver cet agent ?',
                html: `<strong>${btn.dataset.nom}</strong> sera archivé.`,
                icon: 'warning', showCancelButton: true,
                confirmButtonText: 'Oui, archiver', cancelButtonText: 'Annuler',
                confirmButtonColor: '#DC2626'
            }).then(r => {
                if (!r.isConfirmed) return;
                fetch(`<?= url('agents') ?>/${btn.dataset.id}/archive`, {
                    method: 'POST',
                    headers: { 'X-CSRF-Token': csrfToken, 'X-Requested-With': 'XMLHttpRequest' }
                }).then(() => {
                    Swal.fire({ icon: 'success', title: 'Archivé', timer: 1000, showConfirmButton: false })
                        .then(() => location.reload());
                });
            });
        });
    });

    document.querySelectorAll('.btn-reactivate').forEach(btn => {
        btn.addEventListener('click', () => {
            Swal.fire({
                title: 'Réactiver cet agent ?', icon: 'question',
                showCancelButton: true, confirmButtonText: 'Oui', cancelButtonText: 'Annuler'
            }).then(r => {
                if (!r.isConfirmed) return;
                fetch(`<?= url('agents') ?>/${btn.dataset.id}/reactivate`, {
                    method: 'POST',
                    headers: { 'X-CSRF-Token': csrfToken, 'X-Requested-With': 'XMLHttpRequest' }
                }).then(() => {
                    Swal.fire({ icon: 'success', title: 'Réactivé', timer: 1000, showConfirmButton: false })
                        .then(() => location.reload());
                });
            });
        });
    });
});
</script>

