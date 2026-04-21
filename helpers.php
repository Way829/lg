<?php
declare(strict_types=1);

function h(string|int|float|null $value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function post_string(string $key, string $default = ''): string {
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function arr_get(array $array, string $key, mixed $default = null): mixed {
    return array_key_exists($key, $array) ? $array[$key] : $default;
}
