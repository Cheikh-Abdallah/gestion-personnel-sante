<?php $error = flash('error'); $success = flash('success'); ?>
<h2>Connexion</h2>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>

<form method="POST" action="<?= url('login') ?>" novalidate>
    <?= csrf_field() ?>
    <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input type="email" class="form-control" id="email" name="email"
               value="<?= e(old('email')) ?>" required autofocus>
    </div>
    <div class="mb-3">
        <label for="password" class="form-label">Mot de passe</label>
        <input type="password" class="form-control" id="password" name="password" required>
    </div>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="remember" name="remember">
            <label class="form-check-label small" for="remember">Se souvenir</label>
        </div>
        <a href="<?= url('forgot-password') ?>" class="small text-decoration-none">Mot de passe oublié ?</a>
    </div>
    <button type="submit" class="btn btn-primary w-100">SE CONNECTER</button>
</form>