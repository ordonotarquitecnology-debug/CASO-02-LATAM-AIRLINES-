<?php

declare(strict_types=1);

namespace App\Http;

final class Sesion
{
    public function __construct()
    {
        session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict', 'use_strict_mode' => true]);
        $_SESSION['token'] ??= bin2hex(random_bytes(16));
    }

    public function usuarioId(): ?int
    {
        return $_SESSION['usuario_id'] ?? null;
    }

    public function iniciar(int $usuarioId): void
    {
        session_regenerate_id(true);
        $_SESSION['usuario_id'] = $usuarioId;
    }

    public function cerrar(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    public function token(): string
    {
        return $_SESSION['token'];
    }

    public function tokenValido(mixed $token): bool
    {
        return is_string($token) && hash_equals($_SESSION['token'], $token);
    }
}
