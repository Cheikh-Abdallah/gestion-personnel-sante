<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;

final class CsrfMiddleware
{
    public function handle(Request $request): void
    {
        if (in_array($request->method, ['POST', 'PUT', 'DELETE'], true)) {
            $token = $request->input('_token')
                ?? $request->headers['x-csrf-token']
                ?? null;

            if (!Csrf::verify($token)) {
                if ($request->isAjax()) {
                    Response::json(['error' => 'Jeton CSRF invalide.'], 419);
                }
                Response::abort(419, 'Jeton CSRF invalide.');
            }
        }
    }
}