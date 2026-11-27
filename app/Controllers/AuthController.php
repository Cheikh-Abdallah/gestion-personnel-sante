<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;

final class AuthController
{
    public function showLogin(Request $request): void
    {
        View::render('auth/login', [
            'title' => 'Connexion',
        ], 'layouts/guest');
    }

    public function login(Request $request): void
    {
        $data = [
            'email'    => trim((string) $request->input('email', '')),
            'password' => (string) $request->input('password', ''),
        ];

        $validator = (new Validator($data))
            ->required('email', 'Email')
            ->email('email', 'Email')
            ->required('password', 'Mot de passe');

        if ($validator->failed()) {
            if ($request->isAjax()) {
                Response::json(['error' => $validator->firstError()], 422);
            }
            Session::flash('_old', ['email' => $data['email']]);
            Session::flash('error', $validator->firstError());
            Response::redirect('/login');
        }

        if (!Auth::attempt($data['email'], $data['password'])) {
            if ($request->isAjax()) {
                Response::json(['error' => 'Identifiants incorrects.'], 401);
            }
            Session::flash('_old', ['email' => $data['email']]);
            Session::flash('error', 'Identifiants incorrects.');
            Response::redirect('/login');
        }

        Session::flash('success', 'Bienvenue ' . (Auth::user()['prenom'] ?? '') . ' !');

        if ($request->isAjax()) {
            Response::json(['redirect' => url('/dashboard')]);
        }
        Response::redirect('/dashboard');
    }

    public function logout(Request $request): void
    {
        Auth::logout();
        Session::start((require dirname(__DIR__, 2) . '/config/app.php')['session']);
        Session::flash('success', 'Vous êtes déconnecté.');
        Response::redirect('/login');
    }
}