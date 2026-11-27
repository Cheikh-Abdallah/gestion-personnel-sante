<?php
/** @var array $modules */
/** @var bool $canImport */
?>
<div class="mb-4">
    <h1 class="mb-1" style="color:#123B5D;">Imports Excel par module</h1>
    <p class="text-muted mb-0">Choisissez une catégorie de données pour télécharger son modèle ou importer son propre fichier Excel.</p>
</div>
<?php if ($err = flash('error')): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>

<div class="row g-3">
    <?php foreach ($modules as $module): ?>
        <div class="col-12 col-md-6 col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex flex-column">
                    <h2 class="h5"><?= e($module['title']) ?></h2>
                    <p class="text-muted small"><?= count($module['headers']) ?> colonnes dans le modèle dédié.</p>
                    <div class="d-flex flex-wrap gap-2 mt-auto">
                        <a href="<?= url('imports/' . $module['key']) ?>" class="btn btn-primary">
                            <i class="bi bi-upload"></i> Ouvrir l’import
                        </a>
                        <a href="<?= url('imports/' . $module['key'] . '/modele') ?>" class="btn btn-outline-primary">
                            <i class="bi bi-download"></i> Modèle Excel
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php if (!$canImport): ?>
    <div class="alert alert-info mt-4 mb-0">Votre compte peut télécharger les modèles, mais ne dispose pas de l’autorisation pour téléverser des fichiers.</div>
<?php endif; ?>
