<?php
/** @var array|null $record */
/** @var array $agents */
/** @var array $services */
/** @var int $selectedAgentId */
$editing = $record !== null;
$val = static fn(string $field, mixed $default = ''): mixed => $record[$field] ?? $default;
$action = $editing ? url('gardes/' . (int) $record['id']) : url('gardes');
?>
<div class="mb-4"><h1 class="mb-1" style="color:#123B5D;"><?= e($title) ?></h1><p class="text-muted mb-0">Les conflits avec les autres gardes, les plannings et les congés approuvés sont refusés.</p></div>
<?php if ($err = flash('error')): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
<?php if (!$agents || !$services): ?><div class="alert alert-warning">Il faut au moins un agent et un service actif pour planifier une garde.</div>
<?php else: ?><div class="card border-0 shadow-sm"><div class="card-body">
    <form method="POST" action="<?= $action ?>"><?= csrf_field() ?><div class="row g-3">
        <div class="col-md-6"><label for="agent_id" class="form-label">Agent <span class="text-danger">*</span></label><select id="agent_id" name="agent_id" class="form-select" required><option value="">Sélectionner un agent</option><?php foreach ($agents as $agent): ?><option value="<?= (int) $agent['id'] ?>" <?= (int) old('agent_id', $selectedAgentId) === (int) $agent['id'] ? 'selected' : '' ?>><?= e($agent['prenom'] . ' ' . $agent['nom']) ?> — <?= e($agent['matricule']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-6"><label for="service_id" class="form-label">Service <span class="text-danger">*</span></label><select id="service_id" name="service_id" class="form-select" required><option value="">Sélectionner un service</option><?php foreach ($services as $service): ?><option value="<?= (int) $service['id'] ?>" <?= (int) old('service_id', $val('service_id')) === (int) $service['id'] ? 'selected' : '' ?>><?= e($service['nom']) ?> (<?= e($service['code']) ?>)</option><?php endforeach; ?></select></div>
        <div class="col-md-4"><label for="date_garde" class="form-label">Date <span class="text-danger">*</span></label><input type="date" id="date_garde" name="date_garde" class="form-control" value="<?= e(old('date_garde', $val('date_garde', date('Y-m-d')))) ?>" required></div>
        <div class="col-md-4"><label for="type_garde" class="form-label">Type <span class="text-danger">*</span></label><select id="type_garde" name="type_garde" class="form-select" required><?php foreach (\App\Models\Garde::TYPES as $code => $label): ?><option value="<?= e($code) ?>" <?= old('type_garde', $val('type_garde', 'jour')) === $code ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label for="heure_debut" class="form-label">Début <span class="text-danger">*</span></label><input type="time" id="heure_debut" name="heure_debut" class="form-control" value="<?= e(old('heure_debut', $val('heure_debut', '08:00') ? substr($val('heure_debut', '08:00'), 0, 5) : '08:00')) ?>" required></div>
        <div class="col-md-2"><label for="heure_fin" class="form-label">Fin <span class="text-danger">*</span></label><input type="time" id="heure_fin" name="heure_fin" class="form-control" value="<?= e(old('heure_fin', $val('heure_fin', '20:00') ? substr($val('heure_fin', '20:00'), 0, 5) : '20:00')) ?>" required></div>
        <div class="col-12"><label for="notes" class="form-label">Notes</label><textarea id="notes" name="notes" class="form-control" rows="3" maxlength="2000"><?= e(old('notes', $val('notes'))) ?></textarea></div>
    </div><div class="d-flex justify-content-end gap-2 mt-4"><a href="<?= url('gardes') ?>" class="btn btn-outline-secondary">Annuler</a><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Enregistrer</button></div></form>
</div></div><?php endif; ?>
