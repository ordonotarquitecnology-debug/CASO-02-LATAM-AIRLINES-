<?php

declare(strict_types=1);

namespace App\Dominio;

final class DetalleVersion
{
    public function __construct(
        public readonly int $tramoId,
        public readonly int $cotizacionId,
        public readonly int $precioAnterior,
        public readonly int $precioNuevo,
    ) {
    }

    public function diferencia(): int
    {
        // una rebaja no compensa otro aumento
        return max(0, $this->precioNuevo - $this->precioAnterior);
    }
}
