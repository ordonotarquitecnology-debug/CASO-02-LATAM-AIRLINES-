<?php

declare(strict_types=1);

namespace App\Dominio;

final class Tramo
{
    public function __construct(
        public readonly int $id,
        public readonly int $boletoId,
        public readonly string $codigo,
        public readonly int $precio,
    ) {
    }
}
