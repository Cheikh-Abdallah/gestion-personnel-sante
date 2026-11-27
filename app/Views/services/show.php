<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1">
                <li class="breadcrumb-item"><a href="<?= url('services') ?>">Services</a></li>
                <li class="breadcrumb-item active"><?= e($service['nom']) ?></li>
            </ol>
        </nav>
        <h1 style="color: #123B5D;" class="mb-0"><?= e($service['nom']) ?></h1>
        <span class="badge bg-secondary mt-2"><?= e($service['code']) ?></span>
        <?php if ($service['statut'] === 'actif'): ?>
            <span class="badge bg-success mt-2">Actif</span>
        <?php else: ?>
            <span class="badge bg-warning text-dark mt-2">Inactif</span>
        <?php endif; ?>
    </div>
    <div>
        <a href="<?= url('services/' . $service['id'] . '/edit') ?>" class="btn btn-outline-primary">
            <i class="bi bi-pencil"></i> Modifier
        </a>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title mb-3">Informations</h5>
                <dl class="row mb-0">
                    <dt class="col-sm-4">Description</dt>
                    <dd class="col-sm-8"><?= e($service['description'] ?? '—') ?></dd>
                    <dt class="col-sm-4">Localisation</dt>
                    <dd class="col-sm-8"><?= e($service['localisation'] ?? '—') ?></dd>
                    <dt class="col-sm-4">Responsable</dt>
                    <dd class="col-sm-8"><?= e($service['responsable_nom'] ?? '—') ?></dd>
                    <dt class="col-sm-4">Effectif actif</dt>
                    <dd class="col-sm-8"><span class="badge bg-info"><?= (int) ($service['effectif'] ?? 0) ?></span></dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h5 class="card-title mb-3">Métadonnées</h5>
                <dl class="row mb-0 small">
                    <dt class="col-5">Créé le</dt>
                    <dd class="col-7"><?= format_date($service['created_at'], 'd/m/Y H:i') ?></dd>
                    <dt class="col-5">Modifié le</dt>
                    <dd class="col-7"><?= format_date($service['updated_at'], 'd/m/Y H:i') ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>