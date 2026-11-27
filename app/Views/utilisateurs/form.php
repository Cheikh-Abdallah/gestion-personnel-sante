<?php
/** @var array|null $user */
/** @var array $roles */
/** @var array $agents */
/** @var array $statuses */
/** @var bool $canDisable */
$editing = $user !== null;
$value = static fn(string $key, mixed $default = ''): mixed => old($key, $user[$key] ?? $default);
?>
<div class="mb-4"><h1 class="mb-1" style="color:#123B5D;"><?= e($title) ?></h1><p class="text-muted mb-0">Les mots de passe sont stockés sous forme hachée et ne sont jamais réaffichés.</p></div>
<?php if ($err = flash('error')): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
<div class="card border-0 shadow-sm"><div class="card-body">
    <form method="POST" action="<?= $editing ? url('utilisateurs/' . (int) $user['id']) : url('utilisateurs') ?>">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-6"><label for="prenom" class="form-label">Prénom <span class="text-danger">*</span></label><input id="prenom" name="prenom" class="form-control" maxlength="100" value="<?= e($value('prenom')) ?>" required></div>
            <div class="col-md-6"><label for="nom" class="form-label">Nom <span class="text-danger">*</span></label><input id="nom" name="nom" class="form-control" maxlength="100" value="<?= e($value('nom')) ?>" required></div>
            <div class="col-md-6"><label for="email" class="form-label">E-mail <span class="text-danger">*</span></label><input type="email" id="email" name="email" class="form-control" maxlength="150" value="<?= e($value('email')) ?>" required></div>
            <div class="col-md-6"><label for="role_id" class="form-label">Rôle <span class="text-danger">*</span></label><select id="role_id" name="role_id" class="form-select" required><option value="">Sélectionner un rôle</option><?php foreach ($roles as $role): ?><option value="<?= (int) $role['id'] ?>" <?= (int) $value('role_id', $user['role_id'] ?? 0) === (int) $role['id'] ? 'selected' : '' ?>><?= e($role['libelle']) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label for="agent_id" class="form-label">Fiche agent associée</label><select id="agent_id" name="agent_id" class="form-select"><option value="">Aucun lien</option><?php foreach ($agents as $agent): ?><option value="<?= (int) $agent['id'] ?>" <?= (int) $value('agent_id', $user['agent_id'] ?? 0) === (int) $agent['id'] ? 'selected' : '' ?>><?= e($agent['prenom'] . ' ' . $agent['nom']) ?> — <?= e($agent['matricule']) ?> (<?= e($agent['statut']) ?>)</option><?php endforeach; ?></select><div class="form-text">Obligatoire pour le rôle Agent afin de limiter l’accès à sa propre fiche.</div></div>
            <?php if ($editing && $canDisable): ?>
                <div class="col-md-6"><label for="statut" class="form-label">Statut</label><select id="statut" name="statut" class="form-select"><?php foreach ($statuses as $code => $label): ?><option value="<?= e($code) ?>" <?= $value('statut', $user['statut']) === $code ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
            <?php elseif ($editing): ?>
                <input type="hidden" name="statut" value="<?= e($user['statut']) ?>">
                <div class="col-md-6"><label class="form-label">Statut</label><div class="form-control-plaintext"><?= e($statuses[$user['statut']] ?? $user['statut']) ?></div></div>
            <?php endif; ?>
            <div class="col-md-6"><label for="password" class="form-label"><?= $editing ? 'Nouveau mot de passe' : 'Mot de passe' ?><?= $editing ? '' : ' <span class="text-danger">*</span>' ?></label><input type="password" id="password" name="password" class="form-control" minlength="12" maxlength="72" autocomplete="new-password" <?= $editing ? '' : 'required' ?>><div class="form-text"><?= $editing ? 'Laissez vide pour conserver le mot de passe actuel.' : '12 caractères minimum, 72 octets maximum.' ?></div></div>
            <div class="col-md-6"><label for="password_confirmation" class="form-label">Confirmation du mot de passe<?= $editing ? '' : ' <span class="text-danger">*</span>' ?></label><input type="password" id="password_confirmation" name="password_confirmation" class="form-control" minlength="12" maxlength="72" autocomplete="new-password" <?= $editing ? '' : 'required' ?>></div>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-4"><a href="<?= url('utilisateurs') ?>" class="btn btn-outline-secondary">Annuler</a><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Enregistrer</button></div>
    </form>
</div></div>
