<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return Csrf::field();
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Csrf::token();
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): mixed
    {
        $data = Session::getFlash('_old') ?? [];
        return $data[$key] ?? $default;
    }
}

if (!function_exists('flash')) {
    function flash(string $key, mixed $value = null): mixed
    {
        if ($value !== null) {
            Session::flash($key, $value);
            return null;
        }
        return Session::getFlash($key);
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        $base = Request::baseUrl();
        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return url('assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('format_date')) {
    function format_date(?string $date, string $format = 'd/m/Y'): string
    {
        if (empty($date) || $date === '0000-00-00') return '—';
        try {
            return (new DateTime($date))->format($format);
        } catch (Exception) {
            return '—';
        }
    }
}

if (!function_exists('current_user')) {
    function current_user(): ?array
    {
        return \App\Core\Auth::user();
    }
}
if (!function_exists('upload_photo')) {
    /**
     * Gère l'upload d'une photo d'agent.
     * @return string|null Nom de fichier sauvegardé, ou null
     * @throws RuntimeException si erreur
     */
    function upload_photo(array $file, ?string $existing = null): ?string
    {
        if (empty($file['name']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return $existing;
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Erreur d\'upload (code ' . $file['error'] . ').');
        }

        $maxSize = (int) ($_ENV['UPLOAD_MAX_SIZE'] ?? 5242880);
        if ($file['size'] > $maxSize) {
            throw new RuntimeException('La photo dépasse ' . round($maxSize / 1048576) . ' Mo.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowedMimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($allowedMimes[$mime])) {
            throw new RuntimeException('Format de photo invalide (JPG, PNG, WEBP uniquement).');
        }

        $ext = $allowedMimes[$mime];
        $filename = 'photo_' . bin2hex(random_bytes(8)) . '.' . $ext;

        $dir = dirname(__DIR__, 2) . '/public/uploads/agents/photos';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
            throw new RuntimeException('Impossible d\'enregistrer la photo.');
        }

        // Supprimer l'ancienne photo si remplacée
        if ($existing && is_file($dir . '/' . $existing)) {
            @unlink($dir . '/' . $existing);
        }

        return $filename;
    }
}

if (!function_exists('photo_url')) {
    function photo_url(?string $photo): string
    {
        if (!$photo) {
            return asset('images/default-avatar.png');
        }
        return url('uploads/agents/photos/' . $photo);
    }
}

if (!function_exists('agent_statut_badge')) {
    function agent_statut_badge(string $statut): string
    {
        $map = [
            'actif'    => 'success',
            'suspendu' => 'warning text-dark',
            'conge'    => 'info text-dark',
            'inactif'  => 'secondary',
            'archive'  => 'dark',
        ];
        $cls = $map[$statut] ?? 'secondary';
        return '<span class="badge bg-' . $cls . '">' . e(ucfirst($statut)) . '</span>';
    }
}

if (!function_exists('upload_document')) {
    /**
     * Gère l'upload d'un document administratif.
     * @return array{chemin: string, mime: string, taille: int}
     * @throws RuntimeException si erreur
     */
    function upload_document(array $file, int $agentId): array
    {
        if (empty($file['name']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            throw new RuntimeException('Aucun fichier sélectionné.');
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Erreur d\'upload (code ' . $file['error'] . ').');
        }

        $maxSize = (int) ($_ENV['UPLOAD_MAX_SIZE'] ?? 5242880);
        if ($file['size'] > $maxSize) {
            throw new RuntimeException('Le fichier dépasse ' . round($maxSize / 1048576, 1) . ' Mo.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowed = [
            'application/pdf'                                                       => 'pdf',
            'image/jpeg'                                                            => 'jpg',
            'image/png'                                                             => 'png',
            'application/msword'                                                    => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        ];
        if (!isset($allowed[$mime])) {
            throw new RuntimeException('Type de fichier non autorisé (PDF, JPG, PNG, DOC, DOCX).');
        }

        $ext = $allowed[$mime];
        $filename = 'doc_' . date('Ymd') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;

        $dir = dirname(__DIR__, 2) . '/public/uploads/agents/documents/' . $agentId;
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
            throw new RuntimeException('Impossible d\'enregistrer le fichier.');
        }

        return [
            'chemin' => 'uploads/agents/documents/' . $agentId . '/' . $filename,
            'mime'   => $mime,
            'taille' => (int) $file['size'],
        ];
    }
}

if (!function_exists('human_filesize')) {
    function human_filesize(?int $bytes): string
    {
        if (!$bytes) return '—';
        $units = ['o', 'Ko', 'Mo', 'Go'];
        $i = 0;
        while ($bytes >= 1024 && $i < 3) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, 1) . ' ' . $units[$i];
    }
}

if (!function_exists('audit_action_label')) {
    function audit_action_label(string $action): string
    {
        $labels = [
            'agent.create'        => 'Création agent',
            'agent.update'        => 'Modification agent',
            'agent.archive'       => 'Archivage agent',
            'agent.reactivate'    => 'Réactivation agent',
            'agent.document.upload' => 'Ajout document',
            'agent.document.delete' => 'Suppression document',
            'agent.export.pdf'    => 'Export PDF fiche',
            'agent.export.excel'  => 'Export Excel liste',
            'service.create'      => 'Création service',
            'service.update'      => 'Modification service',
            'service.archive'     => 'Archivage service',
            'service.reactivate'  => 'Réactivation service',
            'categorie.create'    => 'Création catégorie',
            'categorie.update'    => 'Modification catégorie',
            'fonction.create'     => 'Création fonction',
            'fonction.update'     => 'Modification fonction',
            'fonction.archive'    => 'Archivage fonction',
            'fonction.reactivate' => 'Réactivation fonction',
            'affectation.create'  => 'Création affectation',
            'affectation.activate' => 'Activation affectation planifiée',
            'affectation.cancel'  => 'Annulation affectation planifiée',
            'presence.create'     => 'Saisie présence',
            'presence.update'     => 'Modification présence',
            'conge.create'        => 'Demande de congé',
            'conge.approve'       => 'Approbation congé',
            'conge.reject'        => 'Refus congé',
            'conge.cancel'        => 'Annulation congé',
            'conge.balance.update' => 'Mise à jour solde congé',
            'planning.create'     => 'Création planning',
            'planning.update'     => 'Modification planning',
            'planning.delete'     => 'Suppression planning',
            'garde.create'        => 'Planification garde',
            'garde.update'        => 'Modification garde',
            'garde.status'        => 'Changement statut garde',
            'rapport.export.csv'  => 'Export CSV des rapports',
            'user.create'         => 'Création utilisateur',
            'user.update'         => 'Modification utilisateur',
            'settings.general.update' => 'Modification paramètres établissement',
            'settings.holiday.create' => 'Ajout jour férié',
            'settings.holiday.update' => 'Modification jour férié',
            'settings.holiday.delete' => 'Suppression jour férié',
            'import.excel'        => 'Import Excel de données',
            'auth.login_failed'   => 'Échec de connexion',
        ];
        return $labels[$action] ?? $action;
    }
}