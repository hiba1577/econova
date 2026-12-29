<?php

class Validator
{
    private array $errors = [];

    public function __construct(private array $data) {}

    private function get(string $f): string
    {
        $value = $this->data[$f] ?? '';
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function fail(string $f, string $msg): void
    {
        if (!isset($this->errors[$f])) {
            $this->errors[$f] = $msg;
        }
    }

    public function required(string $f, string $label): self
    {
        if ($this->get($f) === '') {
            $this->fail($f, "$label est obligatoire.");
        }
        return $this;
    }

    public function length(string $f, string $label, int $min, int $max): self
    {
        $v = $this->get($f);
        if ($v !== '') {
            $n = mb_strlen($v);
            if ($n < $min) $this->fail($f, "$label doit contenir au moins $min caractères.");
            if ($n > $max) $this->fail($f, "$label ne doit pas dépasser $max caractères.");
        }
        return $this;
    }

    public function name(string $f, string $label): self
    {
        $v = $this->get($f);
        if ($v !== '' && !preg_match("/^[\p{L}][\p{L}\s'\-]*$/u", $v)) {
            $this->fail($f, "$label ne doit contenir que des lettres.");
        }
        return $this;
    }

    public function email(string $f, string $label): self
    {
        $v = $this->get($f);
        if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
            $this->fail($f, "$label n'est pas une adresse e-mail valide.");
        }
        return $this;
    }

    
    public function phone(string $f, string $label): self
    {
        $v = $this->get($f);
        if ($v !== '' && !preg_match('/^[2-579]\d{7}$/', $v)) {
            $this->fail($f, "$label doit contenir 8 chiffres (ex. 98123456).");
        }
        return $this;
    }

    public function in(string $f, string $label, array $allowed): self
    {
        $v = $this->get($f);
        if ($v !== '' && !in_array($v, $allowed, true)) {
            $this->fail($f, "$label contient une valeur non autorisée.");
        }
        return $this;
    }

    public function number(string $f, string $label, float $min, float $max): self
    {
        $v = $this->get($f);
        if ($v !== '') {
            if (!is_numeric($v)) {
                $this->fail($f, "$label doit être un nombre.");
            } elseif ((float) $v < $min || (float) $v > $max) {
                $this->fail($f, "$label doit être compris entre $min et $max.");
            }
        }
        return $this;
    }

    public function date(string $f, string $label): self
    {
        $v = $this->get($f);
        if ($v !== '') {
            $d = DateTime::createFromFormat('Y-m-d', $v);
            if (!$d || $d->format('Y-m-d') !== $v) {
                $this->fail($f, "$label n'est pas une date valide.");
            }
        }
        return $this;
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
