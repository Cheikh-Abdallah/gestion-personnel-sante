<?php
/** @var array|null $record */
/** @var array $agents */
/** @var array $services */
/** @var array $hours */
/** @var int $selectedAgentId */
$editing = $record !== null;
$val = static fn(string $field, mixed $default = ''): mixed => $record[$field] ?? $default;
$action = $editing ? url('plannings/' . (int) $record['id']) : url('plannings');
?>
<div class="mb-4"><h1 class="mb-1" style="color:#123B5D;"><?= e($title) ?></h1><p class="text-muted mb-0">Les chevauchements avec un autre horaire, une garde ou un congé approuvé sont refusés.</p></div>
<?php if ($err = flash('error')): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
<?php if (!$agents || !$services || !$hours): ?>
    <div class="alert alert-warning">Pour créer un planning, il faut au moins un agent, un service actif et un horaire actif.</div>
<?php else: ?>
<div class="card border-0 shadow-sm"><div class="card-body">
    <form method="POST" action="<?= $action ?>">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-6"><label for="agent_id" class="form-label">Agent <span class="text-danger">*</span></label>
                <select id="agent_id" name="agent_id" class="form-select" required><option value="">Sélectionner un agent</option>
                    <?php foreach ($agents as $agent): ?><option value="<?= (int) $agent['id'] ?>" <?= (int) old('agent_id', $selectedAgentId) === (int) $agent['id'] ? 'selected' : '' ?>><?= e($agent['prenom'] . ' ' . $agent['nom']) ?> — <?= e($agent['matricule']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6"><label for="service_id" class="form-label">Service <span class="text-danger">*</span></label>
                <select id="service_id" name="service_id" class="form-select" required><option value="">Sélectionner un service</option>
                    <?php foreach ($services as $service): ?><option value="<?= (int) $service['id'] ?>" <?= (int) old('service_id', $val('service_id')) === (int) $service['id'] ? 'selected' : '' ?>><?= e($service['nom']) ?> (<?= e($service['code']) ?>)</option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6"><label for="horaire_id" class="form-label">Horaire <span class="text-danger">*</span></label>
                <select id="horaire_id" name="horaire_id" class="form-select" required><option value="">Sélectionner un horaire</option>
                    <?php foreach ($hours as $hour): ?><option value="<?= (int) $hour['id'] ?>" <?= (int) old('horaire_id', $val('horaire_id')) === (int) $hour['id'] ? 'selected' : '' ?>><?= e($hour['libelle']) ?> · <?= e(substr($hour['heure_debut'], 0, 5) . '–' . substr($hour['heure_fin'], 0, 5)) ?> (<?= e($hour['type']) ?>)</option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6"><label for="date_planning" class="form-label">Date <span class="text-danger">*</span></label>
                <input type="date" id="date_planning" name="date_planning" class="form-control" value="<?= e(old('date_planning', $val('date_planning', date('Y-m-d')))) ?>" required>
            </div>
            <div class="col-md-6"><label for="equipe" class="form-label">Équipe</label><input type="text" id="equipe" name="equipe" class="form-control" maxlength="50" value="<?= e(old('equipe', $val('equipe'))) ?>"></div>
            <div class="col-12"><label for="notes" class="form-label">Notes</label><textarea id="notes" name="notes" class="form-control" rows="3" maxlength="2000"><?= e(old('notes', $val('notes'))) ?></textarea></div>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-4"><a href="<?= url('plannings') ?>" class="btn btn-outline-secondary">Annuler</a><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Enregistrer</button></div>
    </form>
</div></div>
<?php endif; ?>
