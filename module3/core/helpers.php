<?php

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}


function url(string $c = '', string $a = 'index', array $params = [], ?string $espace = null): string
{
    $espace = $espace ?? (defined('ESPACE') ? ESPACE : 'front');
    $dossier = $espace === 'back' ? 'BackOffice' : 'FrontOffice';
    $query  = $c === '' ? [] : array_merge(['c' => $c, 'a' => $a], $params);
    return APP_BASE_URL . '/views/' . $dossier . '/rendez-vous.php' . ($query ? '?' . http_build_query($query) : '');
}

function asset(string $path): string
{
    return APP_BASE_URL . '/module3/assets/' . ltrim($path, '/');
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $message];
}

function flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}


function val(array $old, string $key, $default = ''): string
{
    return e($old[$key] ?? $default);
}


function inv(array $errors, string $key): string
{
    return isset($errors[$key]) ? ' is-invalid' : '';
}


function fb(array $errors, string $key): string
{
    return '<div class="invalid-feedback">' . e($errors[$key] ?? '') . '</div>';
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(Csrf::token()) . '">';
}

function fmt_date(string $dt): string
{
    return date('d/m/Y', strtotime($dt));
}

function fmt_heure(string $dt): string
{
    return date('H:i', strtotime($dt));
}

function fmt_dt(string $dt): string
{
    return date('d/m/Y à H:i', strtotime($dt));
}

function badge_statut(string $statut, bool $pro = false): string
{
    $labels = $pro ? STATUTS_PRO : STATUTS_RDV;
    return '<span class="vv-badge vv-' . e($statut) . '">' . e($labels[$statut] ?? $statut) . '</span>';
}
