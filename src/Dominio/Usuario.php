<?php

declare(strict_types=1);

namespace App\Dominio;

final class Usuario
{
    public function __construct(
        public readonly int $id,
        public readonly string $cuenta,
        public readonly string $rol,
        public readonly int $sedeId,
    ) {
    }
}
