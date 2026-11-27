<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

final class Auth
{
    private const SESSION_KEY = '_auth_user';

    public static function attempt(string $email, string $password): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT u.id, u.email, u.password_hash, u.nom, u.prenom, u.avatar,
                    u.statut, u.agent_id, r.code AS role_code, r.libelle AS role_libelle
             FROM users u
             INNER JOIN user_roles ur ON ur.user_id = u.id
             INNER JOIN roles r ON r.id = ur.role_id
             WHERE u.email = :email AND u.statut = "actif"
             ORDER BY r.id
             LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            self::logFailedAttempt($email);
            return false;
        }

        // Upgrade automatique du hash si l'algorithme par défaut a changé
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE users SET password_hash = :h WHERE id = :id')
                ->execute([':h' => $newHash, ':id' => $user['id']]);
        }

        unset($user['password_hash']);
        Session::regenerate();
        Session::set(self::SESSION_KEY, $user);

        $pdo->prepare('UPDATE users SET last_login_at = NOW(), last_login_ip = :ip WHERE id = :id')
            ->execute([':ip' => $_SERVER['REMOTE_ADDR'] ?? null, ':id' => $user['id']]);

        return true;
    }

    public static function check(): bool
    {
        return Session::has(self::SESSION_KEY);
    }

    public static function user(): ?array
    {
        return Session::get(self::SESSION_KEY);
    }

    public static function refresh(): void
    {
        $userId = self::id();
        if ($userId === null) {
            return;
        }

        $stmt = Database::getInstance()->prepare(
            'SELECT u.id, u.email, u.nom, u.prenom, u.avatar, u.statut, u.agent_id,
                    r.code AS role_code, r.libelle AS role_libelle
             FROM users u
             INNER JOIN user_roles ur ON ur.user_id = u.id
             INNER JOIN roles r ON r.id = ur.role_id
             WHERE u.id = :id AND u.statut = "actif"
             ORDER BY r.id
             LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch();
        if (!$user) {
            self::logout();
            return;
        }
        Session::set(self::SESSION_KEY, $user);
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    public static function role(): ?string
    {
        return self::user()['role_code'] ?? null;
    }

    public static function hasRole(string ...$roles): bool
    {
        return in_array(self::role(), $roles, true);
    }

    public static function logout(): void
    {
        Session::remove(self::SESSION_KEY);
        Session::destroy();
    }

    private static function logFailedAttempt(string $email): void
    {
        try {
            $pdo = Database::getInstance();
            $pdo->prepare(
                'INSERT INTO historique_actions (user_id, action, entite, entite_id, ip, user_agent, details, created_at)
                 VALUES (NULL, :action, :entite, NULL, :ip, :ua, :details, NOW())'
            )->execute([
                ':action'  => 'auth.login_failed',
                ':entite'  => 'users',
                ':ip'      => $_SERVER['REMOTE_ADDR'] ?? null,
                ':ua'      => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
                ':details' => json_encode(['email' => $email], JSON_UNESCAPED_UNICODE),
            ]);
        } catch (\Throwable) {
            // ne jamais bloquer le flux auth pour un échec de log
        }
    }
}