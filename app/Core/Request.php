<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    public readonly string $method;
    public readonly string $path;
    public readonly array  $query;
    public readonly array  $body;
    public readonly array  $files;
    public readonly array  $headers;

    public function __construct()
    {
        $this->method  = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri           = $_SERVER['REQUEST_URI'] ?? '/';
        $path          = parse_url($uri, PHP_URL_PATH) ?: '/';

        $basePath = self::basePath();
        if ($basePath !== '' && ($path === $basePath || str_starts_with($path, $basePath . '/'))) {
            $path = substr($path, strlen($basePath)) ?: '/';
        }

        $this->path    = '/' . trim($path, '/');
        $this->query   = $_GET    ?? [];
        $this->body    = $_POST   ?? [];
        $this->files   = $_FILES  ?? [];
        $this->headers = $this->extractHeaders();
    }

    public static function basePath(): string
    {
        $configuredPath = parse_url($_ENV['APP_URL'] ?? '', PHP_URL_PATH);
        if (is_string($configuredPath) && trim($configuredPath, '/') !== '') {
            return '/' . trim($configuredPath, '/');
        }

        $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
        $applicationRoot = realpath(dirname(__DIR__, 2));
        if ($documentRoot === false || $applicationRoot === false) {
            return '';
        }

        $documentRoot = rtrim($documentRoot, DIRECTORY_SEPARATOR);
        if (strcasecmp($applicationRoot, $documentRoot) === 0) {
            return '';
        }

        $documentPrefix = $documentRoot . DIRECTORY_SEPARATOR;
        if (stripos($applicationRoot, $documentPrefix) !== 0) {
            return '';
        }

        $relativePath = substr($applicationRoot, strlen($documentPrefix));
        return '/' . str_replace(DIRECTORY_SEPARATOR, '/', $relativePath);
    }

    public static function baseUrl(): string
    {
        $baseUrl = rtrim($_ENV['APP_URL'] ?? 'http://localhost', '/');
        $configuredPath = parse_url($baseUrl, PHP_URL_PATH);
        if (!is_string($configuredPath) || trim($configuredPath, '/') === '') {
            $baseUrl .= self::basePath();
        }

        return $baseUrl;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->query, $this->body);
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function isAjax(): bool
    {
        return strtolower($this->headers['x-requested-with'] ?? '') === 'xmlhttprequest'
            || str_contains(strtolower($this->headers['accept'] ?? ''), 'application/json');
    }

    public function ip(): string
    {
        return $_SERVER['HTTP_X_FORWARDED_FOR']
            ?? $_SERVER['REMOTE_ADDR']
            ?? '0.0.0.0';
    }

    public function userAgent(): string
    {
        return $_SERVER['HTTP_USER_AGENT'] ?? '';
    }

    private function extractHeaders(): array
    {
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$name] = $value;
            }
        }
        return $headers;
    }
}