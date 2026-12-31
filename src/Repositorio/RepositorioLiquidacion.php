<?php

declare(strict_types=1);

namespace App\Repositorio;

use App\Dominio\Solicitud;
use App\Dominio\VersionSolicitud;

interface RepositorioLiquidacion
{
    public function transaccion(callable $operacion): mixed;

    public function solicitud(int $id, bool $bloquear = false): ?Solicitud;

    public function envio(int $usuarioId, string $clave): ?array;

    /** @return \App\Dominio\Tramo[] indexados por id y bloqueados */
    public function tramos(int $boletoId): array;

    /** @return \App\Dominio\Cotizacion[] indexadas por id de tramo y bloqueadas */
    public function cotizaciones(int $boletoId, array $ids): array;

    public function cotizacionesElegidas(int $solicitudId, int $version): array;

    public function crearSolicitud(int $boletoId, int $autorId): Solicitud;

    public function guardarVersion(VersionSolicitud $version): void;

    public function sustituirPrecio(int $tramoId, int $precio): void;

    public function registrarHistorial(int $solicitudId, int $version, string $accion, int $usuarioId, ?string $motivo): void;

    public function guardarEnvio(int $usuarioId, string $clave, int $solicitudId, string $huella, array $comprobante): void;
}
