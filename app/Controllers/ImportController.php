<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Middleware\PermissionMiddleware;
use App\Services\ExcelImportService;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

final class ImportController
{
    private const MAX_FILE_SIZE = 10485760;

    public function index(Request $request): void
    {
        PermissionMiddleware::require('imports.voir');
        $this->cleanupStaleStages();
        View::render('imports/index', [
            'title' => 'Imports Excel',
            'modules' => ExcelImportService::modules(),
            'canImport' => PermissionMiddleware::check('imports.executer'),
        ]);
    }

    public function showModule(Request $request, string $moduleKey): void
    {
        $module = $this->moduleOr404($moduleKey);
        PermissionMiddleware::require('imports.voir');
        $this->cleanupStaleStages();
        $preview = Session::getFlash('_excel_import_preview');
        $result = Session::getFlash('_excel_import_result');

        View::render('imports/module', [
            'title' => 'Import — ' . $module['title'],
            'module' => $module,
            'canImport' => PermissionMiddleware::check('imports.executer'),
            'preview' => is_array($preview) && ($preview['module'] ?? null) === $moduleKey ? $preview : null,
            'result' => is_array($result) && ($result['module'] ?? null) === $moduleKey ? $result : null,
        ]);
    }

    public function downloadTemplate(Request $request, string $moduleKey): void
    {
        $module = $this->moduleOr404($moduleKey);
        PermissionMiddleware::require('imports.voir');
        $spreadsheet = ExcelImportService::createTemplate($moduleKey);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="modele_import_' . $moduleKey . '.xlsx"');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        (new Xlsx($spreadsheet))->save('php://output');
        $spreadsheet->disconnectWorksheets();
        exit;
    }

    public function preview(Request $request, string $moduleKey): void
    {
        $module = $this->moduleOr404($moduleKey);
        PermissionMiddleware::require('imports.executer');
        $redirect = '/imports/' . $moduleKey;
        $file = $request->files['fichier'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Session::flash('error', 'Sélectionnez un fichier Excel valide à téléverser.');
            Response::redirect($redirect);
        }
        if (($file['size'] ?? 0) < 1 || $file['size'] > self::MAX_FILE_SIZE) {
            Session::flash('error', 'Le fichier est vide ou dépasse la limite de 10 Mo.');
            Response::redirect($redirect);
        }
        $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($extension, ['xlsx', 'xls'], true)) {
            Session::flash('error', 'Formats autorisés : .xlsx ou .xls.');
            Response::redirect($redirect);
        }
        if (!is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            Session::flash('error', 'Le téléversement du fichier a échoué.');
            Response::redirect($redirect);
        }

        $directory = dirname(__DIR__, 2) . '/storage/imports';
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException('Impossible de préparer le stockage privé des imports.');
        }
        $this->cleanupPreviousStage($directory);
        $token = bin2hex(random_bytes(32));
        $path = $directory . DIRECTORY_SEPARATOR . $token . '.' . $extension;
        if (!move_uploaded_file($file['tmp_name'], $path)) {
            throw new RuntimeException('Impossible d’enregistrer temporairement le fichier téléversé.');
        }
        chmod($path, 0600);

        try {
            $preview = ExcelImportService::preview($path, $moduleKey);
        } catch (InvalidArgumentException $e) {
            $this->deleteStage($path);
            Session::remove('_excel_import_token');
            Session::remove('_excel_import_module');
            Session::flash('error', $e->getMessage());
            Response::redirect($redirect);
        } catch (\Throwable $e) {
            $this->deleteStage($path);
            Session::remove('_excel_import_token');
            Session::remove('_excel_import_module');
            throw $e;
        }

        Session::set('_excel_import_token', $token . '.' . $extension);
        Session::set('_excel_import_module', $moduleKey);
        Session::flash('_excel_import_preview', [
            'module' => $moduleKey,
            'token' => $token . '.' . $extension,
            'rows' => $preview['rows'],
            'counts' => $preview['counts'],
        ]);
        Response::redirect($redirect);
    }

    public function commit(Request $request, string $moduleKey): void
    {
        $module = $this->moduleOr404($moduleKey);
        PermissionMiddleware::require('imports.executer');
        $token = (string) $request->input('token', '');
        $sessionToken = (string) Session::get('_excel_import_token', '');
        $sessionModule = (string) Session::get('_excel_import_module', '');
        $redirect = '/imports/' . $moduleKey;
        if ($sessionModule !== $moduleKey || $token === '' || !hash_equals($sessionToken, $token)
            || preg_match('/^[a-f0-9]{64}\.(xlsx|xls)$/', $token) !== 1) {
            Session::flash('error', 'Aperçu expiré ou invalide. Téléversez à nouveau le fichier.');
            Response::redirect($redirect);
        }
        $path = dirname(__DIR__, 2) . '/storage/imports/' . $token;
        if (!is_file($path)) {
            Session::remove('_excel_import_token');
            Session::remove('_excel_import_module');
            Session::flash('error', 'Le fichier temporaire n’est plus disponible. Téléversez-le à nouveau.');
            Response::redirect($redirect);
        }

        try {
            $result = ExcelImportService::import($path, $moduleKey, (int) Auth::id());
        } catch (InvalidArgumentException $e) {
            $this->deleteStage($path);
            Session::remove('_excel_import_token');
            Session::remove('_excel_import_module');
            Session::flash('error', $e->getMessage());
            Response::redirect($redirect);
        }

        $this->deleteStage($path);
        Session::remove('_excel_import_token');
        Session::remove('_excel_import_module');
        Audit::log('import.excel', 'imports', null, [
            'module' => $moduleKey,
            'counts' => $result['counts'],
        ]);
        Session::flash('_excel_import_result', ['module' => $moduleKey] + $result);
        Response::redirect($redirect);
    }

    private function moduleOr404(string $moduleKey): array
    {
        $module = ExcelImportService::getModule($moduleKey);
        if ($module === null) {
            Response::abort(404);
        }

        return $module;
    }

    private function cleanupPreviousStage(string $directory): void
    {
        $previous = (string) Session::get('_excel_import_token', '');
        if (preg_match('/^[a-f0-9]{64}\.(xlsx|xls)$/', $previous) === 1) {
            $this->deleteStage($directory . DIRECTORY_SEPARATOR . $previous);
        }
        Session::remove('_excel_import_token');
        Session::remove('_excel_import_module');

        foreach (new \DirectoryIterator($directory) as $entry) {
            if ($entry->isFile()
                && preg_match('/^[a-f0-9]{64}\.(xlsx|xls)$/', $entry->getFilename()) === 1
                && $entry->getMTime() < time() - 7200) {
                $this->deleteStage($entry->getPathname());
            }
        }
    }

    private function cleanupStaleStages(): void
    {
        $directory = dirname(__DIR__, 2) . '/storage/imports';
        if (!is_dir($directory)) {
            return;
        }
        foreach (new \DirectoryIterator($directory) as $entry) {
            if ($entry->isFile()
                && preg_match('/^[a-f0-9]{64}\.(xlsx|xls)$/', $entry->getFilename()) === 1
                && $entry->getMTime() < time() - 7200) {
                $this->deleteStage($entry->getPathname());
                if (Session::get('_excel_import_token') === $entry->getFilename()) {
                    Session::remove('_excel_import_token');
                    Session::remove('_excel_import_module');
                }
            }
        }
    }

    private function deleteStage(string $path): void
    {
        if (is_file($path) && !unlink($path)) {
            error_log('Impossible de supprimer un fichier temporaire d’import : ' . $path);
        }
    }
}
