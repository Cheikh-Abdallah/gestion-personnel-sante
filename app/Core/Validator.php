<?php
declare(strict_types=1);

namespace App\Core;

final class Validator
{
    private array $errors = [];

    public function __construct(private readonly array $data) {}

    public function required(string $field, string $label = null): self
    {
        $label = $label ?? $field;
        $value = $this->data[$field] ?? null;
        if (is_string($value)) {
            $value = trim($value);
        }
        if ($value === null || $value === '' || (is_array($value) && $value === [])) {
            $this->errors[$field] = "Le champ « {$label} » est obligatoire.";
        }
        return $this;
    }

    public function email(string $field, string $label = null): self
    {
        if (isset($this->errors[$field])) return $this;
        $value = $this->data[$field] ?? '';
        if ($value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = "Le champ « " . ($label ?? $field) . " » doit être une adresse email valide.";
        }
        return $this;
    }

    public function minLength(string $field, int $min, string $label = null): self
    {
        if (isset($this->errors[$field])) return $this;
        $value = (string) ($this->data[$field] ?? '');
        if ($value !== '' && mb_strlen($value) < $min) {
            $this->errors[$field] = "Le champ « " . ($label ?? $field) . " » doit contenir au moins {$min} caractères.";
        }
        return $this;
    }

    public function in(string $field, array $allowed, string $label = null): self
    {
        if (isset($this->errors[$field])) return $this;
        $value = $this->data[$field] ?? null;
        if (!in_array($value, $allowed, true)) {
            $this->errors[$field] = "La valeur du champ « " . ($label ?? $field) . " » est invalide.";
        }
        return $this;
    }

    public function failed(): bool
    {
        return !empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        return $this->errors ? reset($this->errors) : null;
    }
}