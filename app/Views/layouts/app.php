<?php /** @var string $content */ ?>
<?php $currentPath = (new \App\Core\Request())->path; ?>
<?php $institutionName = \App\Models\Parametre::get('etablissement.nom', 'RH Santé'); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <link rel="icon" type="image/svg+xml" href="<?= asset('favicon.svg') ?>">
    <title><?= e($title ?? '') ?> — GESTION RH SANTE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: Inter, system-ui, sans-serif; background: #F4F7FB; color: #263445; margin: 0; }
        .sidebar { width: 260px; min-height: 100vh; background: #123B5D; color: #fff; padding: 1.5rem; }
        .sidebar .nav-link { color: rgba(255,255,255,.75); padding: .65rem .9rem; border-radius: 8px; margin-bottom: 2px; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(255,255,255,.1); color: #fff; }
        .sidebar .nav-link.active { background: #1976D2; }
        .main-content { flex: 1; padding: 2rem; }
    </style>
</head>
<body>
    <div class="d-flex">
        <aside class="sidebar">
            <h4 class="mb-4"><i class="bi bi-hospital"></i> <?= e($institutionName) ?></h4>
            <nav class="nav flex-column">
                <a class="nav-link" href="<?= url('dashboard') ?>"><i class="bi bi-house"></i> Tableau de bord</a>
                <?php if (\App\Middleware\PermissionMiddleware::check('imports.voir')): ?>
                    <a class="nav-link <?= str_starts_with($currentPath, '/imports') ? 'active' : '' ?>" href="<?= url('imports') ?>"><i class="bi bi-file-earmark-arrow-up"></i> Imports Excel</a>
                <?php endif; ?>
                <a class="nav-link <?= str_starts_with($currentPath, '/agents') ? 'active' : '' ?>" href="<?= url('agents') ?>"><i class="bi bi-people"></i> Agents</a>
                <a class="nav-link <?= str_starts_with($currentPath, '/services') ? 'active' : '' ?>" href="<?= url('services') ?>"><i class="bi bi-building"></i> Services</a>
                <a class="nav-link" href="<?= url('fonctions') ?>"><i class="bi bi-briefcase"></i> Fonctions</a>
                <a class="nav-link <?= str_starts_with($currentPath, '/affectations') ? 'active' : '' ?>" href="<?= url('affectations') ?>"><i class="bi bi-arrow-left-right"></i> Affectations</a>
                <a class="nav-link <?= str_starts_with($currentPath, '/presences') ? 'active' : '' ?>" href="<?= url('presences') ?>"><i class="bi bi-check2-square"></i> Présences</a>
                <a class="nav-link <?= str_starts_with($currentPath, '/conges') ? 'active' : '' ?>" href="<?= url('conges') ?>"><i class="bi bi-calendar-heart"></i> Congés</a>
                <a class="nav-link <?= str_starts_with($currentPath, '/plannings') ? 'active' : '' ?>" href="<?= url('plannings') ?>"><i class="bi bi-calendar-week"></i> Plannings</a>
                <a class="nav-link <?= str_starts_with($currentPath, '/gardes') ? 'active' : '' ?>" href="<?= url('gardes') ?>"><i class="bi bi-shield-plus"></i> Gardes</a>
                <a class="nav-link <?= str_starts_with($currentPath, '/rapports') ? 'active' : '' ?>" href="<?= url('rapports') ?>"><i class="bi bi-bar-chart"></i> Rapports</a>
                <?php if (\App\Middleware\PermissionMiddleware::check('utilisateurs.voir')): ?>
                    <a class="nav-link <?= str_starts_with($currentPath, '/utilisateurs') ? 'active' : '' ?>" href="<?= url('utilisateurs') ?>"><i class="bi bi-person-gear"></i> Utilisateurs</a>
                <?php endif; ?>
                <?php if (\App\Middleware\PermissionMiddleware::check('parametres.voir')): ?>
                    <a class="nav-link <?= str_starts_with($currentPath, '/parametres') ? 'active' : '' ?>" href="<?= url('parametres') ?>"><i class="bi bi-sliders"></i> Paramètres</a>
                <?php endif; ?>
            </nav>
            <hr style="border-color: rgba(255,255,255,.2)">
            <form method="POST" action="<?= url('logout') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-light btn-sm w-100">
                    <i class="bi bi-box-arrow-right"></i> Déconnexion
                </button>
            </form>
        </aside>
        <main class="main-content">
            <?= $content ?>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <?= $scripts ?? '' ?>
</body>
</html>