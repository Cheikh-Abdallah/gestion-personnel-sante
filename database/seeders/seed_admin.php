<?php
declare(strict_types=1);

/**
 * Script de seeding initial.
 * Usage CLI :
 *   php database/seeders/seed_admin.php admin@structure.sn "MonMotDePasse!2026"
 */

if (PHP_SAPI !== 'cli') {
    die("Ce script ne s'exécute qu'en ligne de commande.\n");
}

require dirname(__DIR__, 2) . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable(dirname(__DIR__, 2))->safeLoad();

use App\Core\Database;

$email    = $argv[1] ?? 'admin@structure.sn';
$password = $argv[2] ?? null;

if (!$password || strlen($password) < 8) {
    fwrite(STDERR, "Usage : php seed_admin.php <email> <password ≥ 8 caractères>\n");
    exit(1);
}

$pdo = Database::getInstance();

// ---- 1. Rôles ----
$roles = [
    ['administrateur', 'Administrateur', 'Accès complet à l\'application'],
    ['directeur',      'Directeur',      'Consultation et validation'],
    ['responsable_rh', 'Responsable RH', 'Gestion opérationnelle du personnel'],
    ['chef_service',   'Chef de service','Gestion de son service'],
    ['agent',          'Agent',          'Consultation de son profil'],
];

$insertRole = $pdo->prepare(
    'INSERT INTO roles (code, libelle, description) VALUES (:c, :l, :d)
     ON DUPLICATE KEY UPDATE libelle = VALUES(libelle)'
);
foreach ($roles as [$code, $lib, $desc]) {
    $insertRole->execute([':c' => $code, ':l' => $lib, ':d' => $desc]);
}

// ---- 2. Permissions (par module) ----
$modules = [
    'dashboard'     => ['voir'],
    'agents'        => ['voir','ajouter','modifier','archiver','exporter','imprimer'],
    'services'      => ['voir','ajouter','modifier','desactiver','exporter'],
    'fonctions'     => ['voir','ajouter','modifier'],
    'affectations'  => ['voir','ajouter','exporter','imprimer'],
    'presences'     => ['voir','ajouter','modifier','valider','exporter'],
    'conges'        => ['voir','ajouter','valider','rejeter','annuler','exporter'],
    'plannings'     => ['voir','ajouter','modifier','imprimer'],
    'gardes'        => ['voir','ajouter','modifier','exporter'],
    'rapports'      => ['voir','exporter','imprimer'],
    'utilisateurs'  => ['voir','ajouter','modifier','desactiver'],
    'parametres'    => ['voir','modifier'],
    'imports'       => ['voir','executer'],
];

$insertPerm = $pdo->prepare(
    'INSERT INTO permissions (code, libelle, module) VALUES (:c, :l, :m)
     ON DUPLICATE KEY UPDATE libelle = VALUES(libelle)'
);
foreach ($modules as $mod => $actions) {
    foreach ($actions as $action) {
        $insertPerm->execute([
            ':c' => "{$mod}.{$action}",
            ':l' => ucfirst($action) . ' — ' . $mod,
            ':m' => $mod,
        ]);
    }
}

// ---- 3. Attribution permissions aux rôles ----
$roleId = fn(string $code) => (int) $pdo->query(
    "SELECT id FROM roles WHERE code = " . $pdo->quote($code)
)->fetchColumn();

$permIds = fn(array $codes) => (array) $pdo->query(
    "SELECT id FROM permissions WHERE code IN (" .
    implode(',', array_map([$pdo, 'quote'], $codes)) . ")"
)->fetchAll(PDO::FETCH_COLUMN);

$assign = $pdo->prepare(
    'INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (:r, :p)'
);

$assignMap = [
    'administrateur' => array_keys(array_merge(...array_map(
        fn($m, $acts) => array_fill_keys(array_map(fn($a) => "$m.$a", $acts), true),
        array_keys($modules), $modules
    ))),
    'directeur' => ['dashboard.voir','agents.voir','rapports.voir','rapports.exporter','rapports.imprimer','conges.valider','conges.voir'],
    'responsable_rh' => [
        'dashboard.voir',
        'agents.voir','agents.ajouter','agents.modifier','agents.archiver','agents.exporter','agents.imprimer',
        'services.voir','services.ajouter','services.modifier',
        'fonctions.voir','fonctions.ajouter','fonctions.modifier',
        'affectations.voir','affectations.ajouter','affectations.exporter','affectations.imprimer',
        'presences.voir','presences.ajouter','presences.modifier','presences.valider','presences.exporter',
        'conges.voir','conges.ajouter','conges.valider','conges.rejeter','conges.exporter',
        'plannings.voir','plannings.ajouter','plannings.modifier','plannings.imprimer',
        'gardes.voir','gardes.ajouter','gardes.modifier','gardes.exporter',
        'rapports.voir','rapports.exporter','rapports.imprimer',
        'imports.voir','imports.executer',
    ],
    'chef_service' => [
        'dashboard.voir','agents.voir','presences.voir','presences.ajouter','presences.valider',
        'conges.voir','conges.valider','plannings.voir','plannings.ajouter','gardes.voir','rapports.voir',
    ],
    'agent' => ['dashboard.voir','conges.voir','conges.ajouter','plannings.voir'],
];

foreach ($assignMap as $roleCode => $codes) {
    foreach ($permIds($codes) as $pid) {
        $assign->execute([':r' => $roleId($roleCode), ':p' => (int) $pid]);
    }
}

// ---- 4. Admin initial ----
$hash = password_hash($password, PASSWORD_DEFAULT);

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare(
        'INSERT INTO users (email, password_hash, nom, prenom, statut)
         VALUES (:e, :h, :n, :p, "actif")
         ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash)'
    );
    $stmt->execute([
        ':e' => $email,
        ':h' => $hash,
        ':n' => 'Administrateur',
        ':p' => 'Système',
    ]);

    $userId = (int) $pdo->query(
        "SELECT id FROM users WHERE email = " . $pdo->quote($email)
    )->fetchColumn();

    $pdo->prepare(
        'INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (:u, :r)'
    )->execute([':u' => $userId, ':r' => $roleId('administrateur')]);

    $pdo->commit();
    echo "✅ Administrateur créé : {$email}\n";
} catch (\Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, "❌ Erreur : " . $e->getMessage() . "\n");
    exit(1);
}