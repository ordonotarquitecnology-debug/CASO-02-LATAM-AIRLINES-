<?php

declare(strict_types=1);

namespace App\Dominio;

final class Solicitud
{
    public function __construct(
        public readonly int $id,
        public readonly int $boletoId,
        public readonly int $sedeId,
        public readonly int $autorId,
        public readonly string $estado,
        public readonly int $version,
    ) {
    }

    public function nuevaVersion(string $estado): VersionSolicitud
    {
        return new VersionSolicitud($this->id, $this->version + 1, $estado);
    }
}
