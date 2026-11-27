<?php
declare(strict_types=1);

namespace App\Core;

final class Audit
{
    public static function log(string $action, ?string $entite = null, ?int $entiteId = null, array $details = []): void
    {
        try {
            $stmt = Database::getInstance()->prepare(
                'INSERT INTO historique_actions (user_id, action, entite, entite_id, ip, user_agent, details)
                 VALUES (:u, :a, :e, :eid, :ip, :ua, :d)'
            );
            $stmt->execute([
                ':u'   => Auth::id(),
                ':a'   => $action,
                ':e'   => $entite,
                ':eid' => $entiteId,
                ':ip'  => $_SERVER['REMOTE_ADDR'] ?? null,
                ':ua'  => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
                ':d'   => $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
            ]);
        } catch (\Throwable) {
            // ne jamais bloquer pour un échec de log
        }
    }
}