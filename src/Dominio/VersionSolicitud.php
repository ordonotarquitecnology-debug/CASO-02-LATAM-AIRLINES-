<?php

declare(strict_types=1);

namespace App\Dominio;

use DateTimeImmutable;
use DomainException;

final class VersionSolicitud
{
    // importes en céntimos
    public const CARGO_GESTION = 2500;

    /** @var DetalleVersion[] */
    private array $detalles = [];

    public function __construct(
        public readonly int $solicitudId,
        public readonly int $numero,
        public readonly string $estado,
    ) {
    }

    public function agregar(Tramo $tramo, Cotizacion $cotizacion, DateTimeImmutable $ahora): void
    {
        if (isset($this->detalles[$tramo->id]) || !$cotizacion->vigentePara($tramo, $ahora)) {
            throw new DomainException("La cotización del tramo {$tramo->codigo} no está vigente.");
        }
        // el detalle nace dentro de la versión y no se comparte
        $this->detalles[$tramo->id] = new DetalleVersion($tramo->id, $cotizacion->id, $tramo->precio, $cotizacion->precio);
    }

    /** @return DetalleVersion[] */
    public function detalles(): array
    {
        return array_values($this->detalles);
    }

    public function cargo(): int
    {
        // se evalúa fuera de la suma, así se cobra una sola vez
        foreach ($this->detalles as $detalle) {
            if ($detalle->diferencia() > 0) {
                return self::CARGO_GESTION;
            }
        }

        return 0;
    }

    public function total(): int
    {
        return array_sum(array_map(fn (DetalleVersion $d) => $d->diferencia(), $this->detalles)) + $this->cargo();
    }
}
