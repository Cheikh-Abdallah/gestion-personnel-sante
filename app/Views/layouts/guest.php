<?php
/** @var string $content */
$appName = $_ENV['APP_NAME'] ?? 'GESTION RH SANTE';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="<?= asset('favicon.svg') ?>">
    <title><?= e($title ?? 'Connexion') ?> — <?= e($appName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --blue-dark: #123B5D;
            --blue: #1976D2;
            --turquoise: #16A6A1;
            --bg: #F4F7FB;
            --text: #263445;
        }
        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            margin: 0;
        }
        .auth-wrapper { display: flex; min-height: 100vh; }
        .auth-brand {
            flex: 1;
            background: linear-gradient(135deg, var(--blue-dark), var(--blue));
            color: #fff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 3rem;
        }
        .auth-brand h1 { font-weight: 700; font-size: 2.2rem; }
        .auth-brand p { opacity: .85; font-size: 1.05rem; }
        .auth-brand ul { list-style: none; padding: 0; margin-top: 2rem; }
        .auth-brand li { margin-bottom: .5rem; }
        .auth-form-wrap {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        .auth-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,.06);
            padding: 2.5rem;
            width: 100%;
            max-width: 420px;
        }
        .auth-card h2 { font-weight: 700; margin-bottom: 1.5rem; color: var(--blue-dark); }
        .form-control { border-color: #E2E8F0; padding: .75rem 1rem; border-radius: 8px; }
        .form-control:focus {
            border-color: var(--blue);
            box-shadow: 0 0 0 3px rgba(25,118,210,.15);
        }
        .btn-primary {
            background: var(--blue);
            border-color: var(--blue);
            padding: .75rem;
            font-weight: 600;
            border-radius: 8px;
        }
        .btn-primary:hover { background: #1565C0; border-color: #1565C0; }
        .form-label { font-weight: 500; font-size: .9rem; }
        @media (max-width: 768px) {
            .auth-brand { display: none; }
        }
    </style>
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-brand">
            <h1><i class="bi bi-hospital"></i> GESTION RH SANTÉ</h1>
            <p class="mt-3">La gestion du personnel au service des soins.</p>
            <ul>
                <li><i class="bi bi-check-circle-fill me-2"></i> Dossiers centralisés</li>
                <li><i class="bi bi-check-circle-fill me-2"></i> Plannings & gardes</li>
                <li><i class="bi bi-check-circle-fill me-2"></i> Rapports instantanés</li>
            </ul>
            <small class="mt-5 opacity-75">© <?= date('Y') ?> — v<?= e($_ENV['APP_VERSION'] ?? '1.0.0') ?></small>
        </div>
        <div class="auth-form-wrap">
            <div class="auth-card">
                <?= $content ?>
            </div>
        </div>
    </div>
</body>
</html>