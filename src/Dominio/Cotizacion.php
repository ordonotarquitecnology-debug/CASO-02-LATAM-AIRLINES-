<?php

declare(strict_types=1);

namespace App\Dominio;

use DateTimeImmutable;

final class Cotizacion
{
    // asociación: muchas cotizaciones apuntan a un tramo
    public function __construct(
        public readonly int $id,
        public readonly Tramo $tramo,
        public readonly int $precio,
        public readonly DateTimeImmutable $venceEn,
    ) {
    }

    public function vigentePara(Tramo $tramo, DateTimeImmutable $ahora): bool
    {
        return $this->tramo->id === $tramo->id && $this->venceEn > $ahora;
    }
}
