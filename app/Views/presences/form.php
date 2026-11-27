<?php
/** @var array|null $record */
/** @var array $agents */
/** @var array $services */
/** @var array $absenceTypes */
/** @var array $statuts */
/** @var int $selectedAgentId */
$editing = $record !== null;
$value = static fn(string $field, mixed $default = ''): mixed => $record[$field] ?? $default;
$action = $editing ? url('presences/' . (int) $record['id']) : url('presences');
?>
<div class="mb-4">
    <h1 class="mb-1" style="color: #123B5D;"><?= e($title) ?></h1>
    <p class="text-muted mb-0">
        <?= $editing
            ? e($record['agent_prenom'] . ' ' . $record['agent_nom'] . ' — ' . format_date($record['date_presence']))
            : 'Une seule présence peut être enregistrée par agent et par jour.' ?>
    </p>
</div>

<?php if ($err = flash('error')): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST" action="<?= $action ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <?php if ($editing): ?>
                    <div class="col-md-6">
                        <label class="form-label">Agent</label>
                        <input type="text" class="form-control" value="<?= e($record['agent_prenom'] . ' ' . $record['agent_nom'] . ' — ' . $record['matricule']) ?>" disabled>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Date</label>
                        <input type="text" class="form-control" value="<?= e(format_date($record['date_presence'])) ?>" disabled>
                    </div>
                <?php else: ?>
                    <div class="col-md-6">
                        <label for="agent_id" class="form-label">Agent <span class="text-danger">*</span></label>
                        <select id="agent_id" name="agent_id" class="form-select" required>
                            <option value="">Sélectionner un agent</option>
                            <?php foreach ($agents as $agent): ?>
                                <option value="<?= (int) $agent['id'] ?>"
                                        data-service-id="<?= (int) ($agent['service_actuel_id'] ?? 0) ?>"
                                    <?= (int) old('agent_id', $selectedAgentId) === (int) $agent['id'] ? 'selected' : '' ?>>
                                    <?= e($agent['prenom'] . ' ' . $agent['nom']) ?> — <?= e($agent['matricule']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="date_presence" class="form-label">Date <span class="text-danger">*</span></label>
                        <input type="date" id="date_presence" name="date_presence" class="form-control"
                               max="<?= e(date('Y-m-d')) ?>" value="<?= e(old('date_presence', date('Y-m-d'))) ?>" required>
                    </div>
                <?php endif; ?>
                <div class="col-md-6">
                    <label for="service_id" class="form-label">Service</label>
                    <select id="service_id" name="service_id" class="form-select">
                        <option value="">Non précisé</option>
                        <?php if ($editing && $record['service_id'] && !in_array((int) $record['service_id'], array_map('intval', array_column($services, 'id')), true)): ?>
                            <option value="<?= (int) $record['service_id'] ?>" selected><?= e($record['service_nom'] ?? 'Service inactif') ?> (inactif)</option>
                        <?php endif; ?>
                        <?php foreach ($services as $service): ?>
                            <option value="<?= (int) $service['id'] ?>"
                                <?= (int) old('service_id', $value('service_id')) === (int) $service['id'] ? 'selected' : '' ?>>
                                <?= e($service['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="statut" class="form-label">Statut <span class="text-danger">*</span></label>
                    <select id="statut" name="statut" class="form-select" required>
                        <?php foreach ($statuts as $code => $label): ?>
                            <option value="<?= e($code) ?>"
                                <?= old('statut', $value('statut', 'present')) === $code ? 'selected' : '' ?>>
                                <?= e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="heure_arrivee" class="form-label">Heure d’arrivée</label>
                    <input type="time" id="heure_arrivee" name="heure_arrivee" class="form-control"
                           value="<?= e(old('heure_arrivee', $value('heure_arrivee') ? substr($value('heure_arrivee'), 0, 5) : '')) ?>">
                </div>
                <div class="col-md-3">
                    <label for="heure_depart" class="form-label">Heure de départ</label>
                    <input type="time" id="heure_depart" name="heure_depart" class="form-control"
                           value="<?= e(old('heure_depart', $value('heure_depart') ? substr($value('heure_depart'), 0, 5) : '')) ?>">
                </div>
                <div class="col-md-3">
                    <label for="minutes_retard" class="form-label">Retard (minutes)</label>
                    <input type="number" id="minutes_retard" name="minutes_retard" class="form-control"
                           min="0" max="1440" value="<?= e(old('minutes_retard', $value('minutes_retard', 0))) ?>">
                </div>
                <div class="col-md-3">
                    <label for="type_absence_id" class="form-label">Type d’absence</label>
                    <select id="type_absence_id" name="type_absence_id" class="form-select">
                        <option value="">—</option>
                        <?php if ($editing && $record['type_absence_id'] && !in_array((int) $record['type_absence_id'], array_map('intval', array_column($absenceTypes, 'id')), true)): ?>
                            <option value="<?= (int) $record['type_absence_id'] ?>" selected><?= e($record['type_absence_libelle'] ?? 'Type d’absence inactif') ?> (inactif)</option>
                        <?php endif; ?>
                        <?php foreach ($absenceTypes as $type): ?>
                            <option value="<?= (int) $type['id'] ?>"
                                <?= (int) old('type_absence_id', $value('type_absence_id')) === (int) $type['id'] ? 'selected' : '' ?>>
                                <?= e($type['libelle']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label for="justification" class="form-label">Justification / commentaire</label>
                    <textarea id="justification" name="justification" class="form-control" rows="3" maxlength="2000"><?= e(old('justification', $value('justification'))) ?></textarea>
                    <small class="text-muted">Obligatoire pour le statut « Absent justifié ».</small>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="<?= url('presences') ?>" class="btn btn-outline-secondary">Annuler</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg"></i> <?= $editing ? 'Mettre à jour' : 'Enregistrer' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<?php if (!$editing): ?>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const agentSelect = document.getElementById('agent_id');
        const serviceSelect = document.getElementById('service_id');
        agentSelect.addEventListener('change', () => {
            const serviceId = agentSelect.selectedOptions[0]?.dataset.serviceId || '';
            if (serviceId && !serviceSelect.value) serviceSelect.value = serviceId;
        });
        if (agentSelect.value && !serviceSelect.value) agentSelect.dispatchEvent(new Event('change'));
    });
    </script>
<?php endif; ?>
