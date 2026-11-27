<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

final class AuthMiddleware
{
    public function handle(Request $request): void
    {
        if (!Auth::check()) {
            if ($request->isAjax()) {
                Response::json(['error' => 'Non authentifié'], 401);
            }
            Response::redirect('/login');
        }

        Auth::refresh();
        if (!Auth::check()) {
            if ($request->isAjax()) {
                Response::json(['error' => 'Non authentifié'], 401);
            }
            Response::redirect('/login');
        }
    }
}