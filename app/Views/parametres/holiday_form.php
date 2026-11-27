<?php
/** @var array|null $holiday */
$editing = $holiday !== null;
$value = static fn(string $key, mixed $default = ''): mixed => old($key, $holiday[$key] ?? $default);
?>
<div class="mb-4"><h1 class="mb-1" style="color:#123B5D;"><?= e($title) ?></h1><p class="text-muted mb-0">Les jours fériés sont exclus du calcul des congés en jours ouvrés.</p></div>
<?php if ($err = flash('error')): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
<div class="card border-0 shadow-sm"><div class="card-body">
    <form method="POST" action="<?= $editing ? url('parametres/jours-feries/' . (int) $holiday['id']) : url('parametres/jours-feries') ?>"><?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-6"><label for="date_ferie" class="form-label">Date <span class="text-danger">*</span></label><input type="date" id="date_ferie" name="date_ferie" class="form-control" value="<?= e($value('date_ferie', date('Y-m-d'))) ?>" required></div>
            <div class="col-md-6"><label for="libelle" class="form-label">Libellé <span class="text-danger">*</span></label><input id="libelle" name="libelle" class="form-control" maxlength="150" value="<?= e($value('libelle')) ?>" required></div>
            <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="recurrent" name="recurrent" value="1" <?= (int) $value('recurrent', 0) === 1 ? 'checked' : '' ?>><label class="form-check-label" for="recurrent">Répéter cette date chaque année</label></div><div class="form-text">Les dates récurrentes du 29 février ne s’appliquent que les années bissextiles.</div></div>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-4"><a href="<?= url('parametres') ?>" class="btn btn-outline-secondary">Annuler</a><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Enregistrer</button></div>
    </form>
</div></div>
