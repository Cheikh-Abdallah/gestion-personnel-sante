<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;

final class PermissionMiddleware
{
    public static function require(string $permission): void
    {
        if (!self::check($permission)) {
            $request = new Request();
            if ($request->isAjax()) {
                Response::json(['error' => 'Accès refusé.'], 403);
            }
            Response::abort(403, 'Accès refusé.');
        }
    }

    public static function check(string $permission): bool
    {
        if (!Auth::check()) {
            return false;
        }

        $userId = Auth::id();
        $stmt = Database::getInstance()->prepare(
            'SELECT COUNT(*) FROM user_roles ur
             INNER JOIN role_permissions rp ON rp.role_id = ur.role_id
             INNER JOIN permissions p ON p.id = rp.permission_id
             WHERE ur.user_id = :u AND p.code = :p'
        );
        $stmt->execute([':u' => $userId, ':p' => $permission]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function handle(Request $request): void
    {
        // Pas utilisé comme middleware pipeline ; utilisation statique
    }
}