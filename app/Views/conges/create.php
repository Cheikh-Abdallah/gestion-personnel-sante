<?php
/** @var array $types */
/** @var array $agents */
/** @var bool $isAgent */
/** @var int|null $ownAgentId */
/** @var int $selectedAgentId */
?>
<div class="mb-4">
    <h1 class="mb-1" style="color: #123B5D;">Nouvelle demande de congé</h1>
    <p class="text-muted mb-0">Les jours ouvrés sont calculés automatiquement (lundi-vendredi, hors jours fériés enregistrés).</p>
</div>

<?php if ($err = flash('error')): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>

<?php if (!$types): ?>
    <div class="alert alert-warning">Aucun type de congé actif n’est configuré. Contactez un gestionnaire.</div>
<?php elseif (!$isAgent && !$agents): ?>
    <div class="alert alert-warning">Aucun agent disponible pour une demande de congé.</div>
<?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form method="POST" action="<?= url('conges') ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="row g-3">
                    <?php if ($isAgent): ?>
                        <input type="hidden" name="agent_id" value="<?= (int) $ownAgentId ?>">
                        <div class="col-md-6">
                            <label class="form-label">Agent</label>
                            <input type="text" class="form-control" value="<?= e(\App\Core\Auth::user()['prenom'] . ' ' . \App\Core\Auth::user()['nom']) ?>" disabled>
                        </div>
                    <?php else: ?>
                        <div class="col-md-6">
                            <label for="agent_id" class="form-label">Agent <span class="text-danger">*</span></label>
                            <select id="agent_id" name="agent_id" class="form-select" required>
                                <option value="">Sélectionner un agent</option>
                                <?php foreach ($agents as $agent): ?>
                                    <option value="<?= (int) $agent['id'] ?>" <?= (int) old('agent_id', $selectedAgentId) === (int) $agent['id'] ? 'selected' : '' ?>>
                                        <?= e($agent['prenom'] . ' ' . $agent['nom']) ?> — <?= e($agent['matricule']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="col-md-6">
                        <label for="type_conge_id" class="form-label">Type de congé <span class="text-danger">*</span></label>
                        <select id="type_conge_id" name="type_conge_id" class="form-select" required>
                            <option value="">Sélectionner un type</option>
                            <?php foreach ($types as $type): ?>
                                <option value="<?= (int) $type['id'] ?>"
                                        data-justificatif="<?= (int) $type['justificatif_requis'] ?>"
                                    <?= (int) old('type_conge_id') === (int) $type['id'] ? 'selected' : '' ?>>
                                    <?= e($type['libelle']) ?><?= $type['jours_max_annuel'] ? ' — plafond annuel : ' . (int) $type['jours_max_annuel'] . ' jours' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="date_debut" class="form-label">Date de début <span class="text-danger">*</span></label>
                        <input type="date" id="date_debut" name="date_debut" class="form-control"
                               min="<?= e(date('Y-m-d')) ?>" value="<?= e(old('date_debut')) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="date_fin" class="form-label">Date de fin <span class="text-danger">*</span></label>
                        <input type="date" id="date_fin" name="date_fin" class="form-control"
                               min="<?= e(date('Y-m-d')) ?>" value="<?= e(old('date_fin')) ?>" required>
                    </div>
                    <div class="col-12">
                        <label for="motif" class="form-label">Motif ou précision</label>
                        <textarea id="motif" name="motif" class="form-control" rows="3" maxlength="2000"><?= e(old('motif')) ?></textarea>
                    </div>
                    <div class="col-12">
                        <label for="justificatif" class="form-label">Justificatif</label>
                        <input type="file" id="justificatif" name="justificatif" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                        <small class="text-muted">PDF, JPG ou PNG — maximum 5 Mo. Certains types de congé l’exigent.</small>
                    </div>
                </div>
                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="<?= url('conges') ?>" class="btn btn-outline-secondary">Annuler</a>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-send"></i> Envoyer la demande</button>
                </div>
            </form>
        </div>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const typeSelect = document.getElementById('type_conge_id');
        const fileInput = document.getElementById('justificatif');
        typeSelect.addEventListener('change', () => {
            fileInput.required = typeSelect.selectedOptions[0]?.dataset.justificatif === '1';
        });
        typeSelect.dispatchEvent(new Event('change'));
    });
    </script>
<?php endif; ?>
