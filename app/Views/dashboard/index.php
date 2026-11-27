<?php
/** @var array $cards */
/** @var array $agentsByService */
/** @var bool $canViewAgents */
/** @var bool $canCreateAgent */
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h1 class="mb-1" style="color: #123B5D;">
            Bonjour<?= !empty($user['prenom']) ? ', ' . e($user['prenom']) : '' ?>
        </h1>
        <p class="text-muted mb-0">Vue d’ensemble des ressources humaines — <?= e(format_date(date('Y-m-d'))) ?></p>
    </div>
    <?php if ($canCreateAgent): ?>
        <a href="<?= url('agents/create') ?>" class="btn btn-primary">
            <i class="bi bi-person-plus"></i> Nouvel agent
        </a>
    <?php endif; ?>
</div>

<?php if ($cards): ?>
    <div class="row g-3 mb-4">
        <?php foreach ($cards as $card): ?>
            <div class="col-12 col-sm-6 col-xl-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-<?= e($card['color']) ?> bg-opacity-10 text-<?= e($card['color']) ?> d-flex align-items-center justify-content-center"
                             style="width: 52px; height: 52px; flex: 0 0 52px;">
                            <i class="bi bi-<?= e($card['icon']) ?> fs-4"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="text-muted small"><?= e($card['label']) ?></div>
                            <div class="fs-3 fw-bold" style="color: #123B5D;"><?= (int) $card['value'] ?></div>
                        </div>
                        <?php if ($card['url']): ?>
                            <a href="<?= url($card['url']) ?>" class="stretched-link" aria-label="Voir : <?= e($card['label']) ?>"></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="alert alert-info">
        Aucun indicateur n’est disponible pour votre compte. Contactez un administrateur si vous pensez qu’il s’agit d’une erreur.
    </div>
<?php endif; ?>

<?php if ($canViewAgents): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-0 pt-3 px-3">
            <h2 class="h5 mb-0" style="color: #123B5D;">Effectifs par service</h2>
        </div>
        <div class="card-body">
            <?php if ($agentsByService): ?>
                <?php $maxEffectif = max(array_map(static fn(array $service): int => (int) $service['effectif'], $agentsByService)); ?>
                <?php foreach ($agentsByService as $service): ?>
                    <?php $effectif = (int) $service['effectif']; ?>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span><?= e($service['nom']) ?></span>
                            <span class="text-muted"><?= $effectif ?></span>
                        </div>
                        <div class="progress" role="progressbar" aria-label="<?= e($service['nom']) ?>"
                             aria-valuenow="<?= $effectif ?>" aria-valuemin="0" aria-valuemax="<?= $maxEffectif ?>" style="height: 8px;">
                            <div class="progress-bar" style="width: <?= (int) round($effectif / $maxEffectif * 100) ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-muted mb-0">Aucun agent actif n’est affecté à un service actif.</p>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
