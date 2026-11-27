<?php
/** @var array $module */
/** @var bool $canImport */
/** @var array|null $preview */
/** @var array|null $result */
$states = [
    'ready' => ['Prête', 'primary'],
    'duplicate' => ['Doublon ignoré', 'secondary'],
    'error' => ['Erreur', 'danger'],
    'imported' => ['Importée', 'success'],
];
$displayRows = $result['rows'] ?? $preview['rows'] ?? [];
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <a href="<?= url('imports') ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> Tous les imports</a>
        <h1 class="mt-2 mb-1" style="color:#123B5D;">Import Excel — <?= e($module['title']) ?></h1>
        <p class="text-muted mb-0">Ce modèle et ce téléversement concernent uniquement le module <?= e(mb_strtolower($module['title'])) ?>.</p>
    </div>
    <a href="<?= url('imports/' . $module['key'] . '/modele') ?>" class="btn btn-outline-primary">
        <i class="bi bi-download"></i> Télécharger le modèle <?= e(mb_strtolower($module['title'])) ?>
    </a>
</div>
<?php if ($err = flash('error')): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>

<?php if ($result): ?>
    <div class="alert alert-info">
        Import terminé : <strong><?= (int) $result['counts']['imported'] ?></strong> ligne(s) importée(s),
        <strong><?= (int) $result['counts']['duplicate'] ?></strong> doublon(s) ignoré(s),
        <strong><?= (int) $result['counts']['error'] ?></strong> erreur(s).
    </div>
<?php elseif ($preview): ?>
    <div class="alert alert-info">
        Aperçu : <strong><?= (int) $preview['counts']['ready'] ?></strong> ligne(s) prêtes,
        <strong><?= (int) $preview['counts']['duplicate'] ?></strong> doublon(s) ignoré(s),
        <strong><?= (int) $preview['counts']['error'] ?></strong> erreur(s).
        Les contrôles seront exécutés à nouveau pendant l’import.
    </div>
<?php endif; ?>

<?php if ($canImport && !$preview): ?>
    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h2 class="h5">Téléverser un fichier pour <?= e(mb_strtolower($module['title'])) ?></h2>
        <p class="text-muted">Sélectionnez un fichier Excel basé sur le modèle de ce module. Formats .xlsx ou .xls, maximum 10 Mo. Rien n’est enregistré avant votre confirmation.</p>
        <form method="POST" action="<?= url('imports/' . $module['key'] . '/preview') ?>" enctype="multipart/form-data" class="row g-2 align-items-end">
            <?= csrf_field() ?>
            <div class="col-md-9"><label for="fichier" class="form-label">Fichier Excel — <?= e($module['title']) ?></label><input type="file" id="fichier" name="fichier" class="form-control" accept=".xlsx,.xls" required></div>
            <div class="col-md-3"><button type="submit" class="btn btn-primary w-100"><i class="bi bi-eye"></i> Vérifier le fichier</button></div>
        </form>
    </div></div>
<?php elseif (!$canImport): ?>
    <div class="alert alert-warning">Votre compte ne dispose pas de l’autorisation nécessaire pour importer des données.</div>
<?php endif; ?>

<?php if ($preview): ?>
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h5 mb-0">Résultat de la vérification</h2>
        <div class="d-flex gap-2">
            <a href="<?= url('imports/' . $module['key']) ?>" class="btn btn-outline-secondary">Annuler et recommencer</a>
            <?php if ($canImport && $preview['counts']['ready'] > 0): ?>
                <form method="POST" action="<?= url('imports/' . $module['key'] . '/commit') ?>" onsubmit="return confirm('Importer les lignes valides du module <?= e($module['title']) ?> ? Les doublons seront ignorés et aucune fiche existante ne sera remplacée.')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="token" value="<?= e($preview['token']) ?>">
                    <button class="btn btn-success" type="submit"><i class="bi bi-database-check"></i> Importer <?= (int) $preview['counts']['ready'] ?> ligne(s) valides</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if ($displayRows): ?>
    <div class="card border-0 shadow-sm"><div class="card-body">
        <div class="table-responsive"><table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Ligne Excel</th><th>Identifiant</th><th>Données principales</th><th>Résultat</th><th>Contrôle</th></tr></thead>
            <tbody><?php foreach ($displayRows as $row): $state = $states[$row['state']] ?? ['Inconnu', 'dark']; ?><tr>
                <td><?= (int) $row['row'] ?></td>
                <td><?= e($row['identity']) ?></td>
                <td><?= e($row['details'] ?? '') ?></td>
                <td><span class="badge bg-<?= e($state[1]) ?>"><?= e($state[0]) ?></span></td>
                <td><?= e($row['message']) ?></td>
            </tr><?php endforeach; ?></tbody>
        </table></div>
    </div></div>
<?php elseif ($result): ?>
    <div class="card border-0 shadow-sm"><div class="card-body text-muted text-center py-4">Aucune ligne de données n’était présente dans le fichier.</div></div>
<?php endif; ?>

<div class="card border-0 shadow-sm mt-4"><div class="card-body">
    <h2 class="h5">À retenir</h2>
    <ul class="text-muted mb-0">
        <li>Le classeur doit contenir la feuille et les en-têtes du modèle « <?= e($module['title']) ?> ».</li>
        <li>Les références par code ou matricule doivent déjà exister. Importez d’abord les services, catégories et fonctions nécessaires.</li>
        <li>Les doublons sont ignorés et les données déjà présentes ne sont jamais remplacées.</li>
        <li>Chaque ligne valide est ajoutée seulement après confirmation de l’aperçu.</li>
    </ul>
</div></div>
