<?php
/** @var array $agents */
/** @var array $services */
/** @var array $fonctions */
/** @var int $selectedAgentId */
?>
<div class="mb-4">
    <h1 class="mb-1" style="color: #123B5D;">Nouvelle affectation</h1>
    <p class="text-muted mb-0">Une date future crée une affectation planifiée, appliquée au premier accès à l’application à partir de cette date.</p>
</div>

<?php if ($err = flash('error')): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>

<?php if (!$agents): ?>
    <div class="alert alert-warning">Aucun agent disponible pour une affectation.</div>
<?php elseif (!$services): ?>
    <div class="alert alert-warning">Aucun service actif n’est disponible comme destination.</div>
<?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form method="POST" action="<?= url('affectations') ?>">
                <?= csrf_field() ?>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="agent_id" class="form-label">Agent <span class="text-danger">*</span></label>
                        <select id="agent_id" name="agent_id" class="form-select" required>
                            <option value="">Sélectionner un agent</option>
                            <?php foreach ($agents as $agent): ?>
                                <option value="<?= (int) $agent['id'] ?>"
                                    <?= (int) old('agent_id', $selectedAgentId) === (int) $agent['id'] ? 'selected' : '' ?>>
                                    <?= e($agent['prenom'] . ' ' . $agent['nom']) ?> — <?= e($agent['matricule']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="service_destination_id" class="form-label">Service de destination <span class="text-danger">*</span></label>
                        <select id="service_destination_id" name="service_destination_id" class="form-select" required>
                            <option value="">Sélectionner un service</option>
                            <?php foreach ($services as $service): ?>
                                <option value="<?= (int) $service['id'] ?>"
                                    <?= (int) old('service_destination_id') === (int) $service['id'] ? 'selected' : '' ?>>
                                    <?= e($service['nom']) ?> (<?= e($service['code']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="fonction_id" class="form-label">Fonction à exercer</label>
                        <select id="fonction_id" name="fonction_id" class="form-select">
                            <option value="">Conserver / ne pas préciser</option>
                            <?php foreach ($fonctions as $fonction): ?>
                                <option value="<?= (int) $fonction['id'] ?>"
                                    <?= (int) old('fonction_id') === (int) $fonction['id'] ? 'selected' : '' ?>>
                                    <?= e($fonction['libelle']) ?> (<?= e($fonction['code']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="date_debut" class="form-label">Date d’effet <span class="text-danger">*</span></label>
                        <input type="date" id="date_debut" name="date_debut" class="form-control"
                               value="<?= e(old('date_debut', date('Y-m-d'))) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="decision_reference" class="form-label">Référence de décision</label>
                        <input type="text" id="decision_reference" name="decision_reference" class="form-control"
                               maxlength="80" value="<?= e(old('decision_reference')) ?>">
                    </div>
                    <div class="col-12">
                        <label for="motif" class="form-label">Motif</label>
                        <textarea id="motif" name="motif" class="form-control" rows="3" maxlength="255"><?= e(old('motif')) ?></textarea>
                    </div>
                </div>
                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="<?= url('affectations') ?>" class="btn btn-outline-secondary">Annuler</a>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>
