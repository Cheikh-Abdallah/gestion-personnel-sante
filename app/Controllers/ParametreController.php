<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Middleware\PermissionMiddleware;
use App\Models\Parametre;
use DateTimeImmutable;
use InvalidArgumentException;
use OutOfBoundsException;

final class ParametreController
{
    public function index(Request $request): void
    {
        PermissionMiddleware::require('parametres.voir');
        View::render('parametres/index', [
            'title' => 'Paramètres',
            'settings' => Parametre::general(),
            'holidays' => Parametre::holidays(),
            'canEdit' => PermissionMiddleware::check('parametres.modifier'),
        ]);
    }

    public function saveGeneral(Request $request): void
    {
        PermissionMiddleware::require('parametres.modifier');
        $data = [
            'nom' => trim((string) $request->input('nom', '')),
            'email' => trim((string) $request->input('email', '')),
            'telephone' => trim((string) $request->input('telephone', '')),
            'adresse' => trim((string) $request->input('adresse', '')),
        ];
        if ($data['nom'] === '' || mb_strlen($data['nom']) > 150
            || mb_strlen($data['email']) > 150
            || ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL))
            || mb_strlen($data['telephone']) > 30 || mb_strlen($data['adresse']) > 255) {
            Session::flash('error', 'Vérifiez les champs : nom obligatoire, e-mail valide et longueurs autorisées.');
            Session::flash('_old', $data);
            Response::redirect('/parametres');
        }

        Parametre::saveGeneral($data);
        Audit::log('settings.general.update', 'parametres');
        Session::flash('success', 'Informations de l’établissement enregistrées.');
        Response::redirect('/parametres');
    }

    public function createHoliday(Request $request): void
    {
        PermissionMiddleware::require('parametres.modifier');
        View::render('parametres/holiday_form', [
            'title' => 'Ajouter un jour férié',
            'holiday' => null,
        ]);
    }

    public function editHoliday(Request $request, string $id): void
    {
        PermissionMiddleware::require('parametres.modifier');
        $holiday = Parametre::findHoliday((int) $id);
        if (!$holiday) {
            Response::abort(404);
        }
        View::render('parametres/holiday_form', [
            'title' => 'Modifier un jour férié',
            'holiday' => $holiday,
        ]);
    }

    public function storeHoliday(Request $request): void
    {
        PermissionMiddleware::require('parametres.modifier');
        $data = $this->holidayData($request);
        if ($message = $this->validateHoliday($data)) {
            $this->rejectHoliday($message, $data, '/parametres/jours-feries/create');
        }

        try {
            $id = Parametre::saveHoliday($data);
        } catch (InvalidArgumentException $e) {
            $this->rejectHoliday($e->getMessage(), $data, '/parametres/jours-feries/create');
        }
        Audit::log('settings.holiday.create', 'jours_feries', $id, [
            'date_ferie' => $data['date_ferie'],
            'recurrent' => $data['recurrent'],
        ]);
        Session::flash('success', 'Jour férié ajouté.');
        Response::redirect('/parametres');
    }

    public function updateHoliday(Request $request, string $id): void
    {
        PermissionMiddleware::require('parametres.modifier');
        $holiday = Parametre::findHoliday((int) $id);
        if (!$holiday) {
            Response::abort(404);
        }
        $data = $this->holidayData($request);
        if ($message = $this->validateHoliday($data)) {
            $this->rejectHoliday($message, $data, '/parametres/jours-feries/' . (int) $id . '/edit');
        }
        try {
            Parametre::saveHoliday($data, (int) $id);
        } catch (InvalidArgumentException $e) {
            $this->rejectHoliday($e->getMessage(), $data, '/parametres/jours-feries/' . (int) $id . '/edit');
        } catch (OutOfBoundsException) {
            Response::abort(404);
        }
        Audit::log('settings.holiday.update', 'jours_feries', (int) $id, [
            'date_ferie' => $data['date_ferie'],
            'recurrent' => $data['recurrent'],
        ]);
        Session::flash('success', 'Jour férié mis à jour.');
        Response::redirect('/parametres');
    }

    public function deleteHoliday(Request $request, string $id): void
    {
        PermissionMiddleware::require('parametres.modifier');
        $holiday = Parametre::findHoliday((int) $id);
        if (!$holiday) {
            Response::abort(404);
        }
        Parametre::deleteHoliday((int) $id);
        Audit::log('settings.holiday.delete', 'jours_feries', (int) $id, [
            'date_ferie' => $holiday['date_ferie'],
        ]);
        Session::flash('success', 'Jour férié supprimé.');
        Response::redirect('/parametres');
    }

    private function holidayData(Request $request): array
    {
        return [
            'date_ferie' => trim((string) $request->input('date_ferie', '')),
            'libelle' => trim((string) $request->input('libelle', '')),
            'recurrent' => (string) $request->input('recurrent', '') === '1' ? 1 : 0,
        ];
    }

    private function validateHoliday(array $data): ?string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $data['date_ferie']);
        $errors = DateTimeImmutable::getLastErrors();
        $validDate = $date !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $date->format('Y-m-d') === $data['date_ferie'];
        if (!$validDate) {
            return 'La date du jour férié est invalide.';
        }
        if ($data['libelle'] === '' || mb_strlen($data['libelle']) > 150) {
            return 'Le libellé est obligatoire et limité à 150 caractères.';
        }

        return null;
    }

    private function rejectHoliday(string $message, array $data, string $path): never
    {
        Session::flash('error', $message);
        Session::flash('_old', $data);
        Response::redirect($path);
    }
}
