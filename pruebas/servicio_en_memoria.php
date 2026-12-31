<?php

declare(strict_types=1);

use App\Dominio\Cotizacion;
use App\Dominio\Solicitud;
use App\Dominio\Tramo;
use App\Dominio\Usuario;
use App\Dominio\VersionSolicitud;
use App\Repositorio\RepositorioLiquidacion;
use App\Servicio\LiquidacionService;

require __DIR__ . '/../vendor/autoload.php';

// sustituto del repositorio pdo, sin base de datos
final class RepositorioEnMemoria implements RepositorioLiquidacion
{
    public array $precios = [1 => 9000, 2 => 14000];
    public array $envios = [];
    public ?VersionSolicitud $guardada = null;

    public function transaccion(callable $operacion): mixed
    {
        return $operacion();
    }

    public function solicitud(int $id, bool $bloquear = false): ?Solicitud
    {
        return new Solicitud(101, 4, 1, 1, $this->guardada?->estado ?? 'revision', $this->guardada?->numero ?? 1);
    }

    public function envio(int $usuarioId, string $clave): ?array
    {
        return $this->envios[$clave] ?? null;
    }

    public function tramos(int $boletoId): array
    {
        return [1 => new Tramo(1, 4, 'T1', $this->precios[1]), 2 => new Tramo(2, 4, 'T2', $this->precios[2])];
    }

    public function cotizaciones(int $boletoId, array $ids): array
    {
        $tramos = $this->tramos($boletoId);
        $vence = new DateTimeImmutable('+1 day');

        return [1 => new Cotizacion(1, $tramos[1], 12000, $vence), 2 => new Cotizacion(2, $tramos[2], 11500, $vence)];
    }

    public function cotizacionesElegidas(int $solicitudId, int $version): array
    {
        return [1, 2];
    }

    public function crearSolicitud(int $boletoId, int $autorId): Solicitud
    {
        return new Solicitud(102, $boletoId, 1, $autorId, 'borrador', 0);
    }

    public function guardarVersion(VersionSolicitud $version): void
    {
        $this->guardada = $version;
    }

    public function sustituirPrecio(int $tramoId, int $precio): void
    {
        $this->precios[$tramoId] = $precio;
    }

    public function registrarHistorial(int $solicitudId, int $version, string $accion, int $usuarioId, ?string $motivo): void
    {
    }

    public function guardarEnvio(int $usuarioId, string $clave, int $solicitudId, string $huella, array $comprobante): void
    {
        $this->envios[$clave] = ['huella' => $huella, 'comprobante' => json_encode($comprobante)];
    }
}

$repositorio = new RepositorioEnMemoria();
$supervisor = new Usuario(2, 'supervisor_centro', 'supervisor', 1);
$r = (new LiquidacionService($repositorio))->procesar($supervisor, 101, 1, 'confirmar', 'prueba-memoria');

$correcto = $r['total'] == 55 && $r['version'] === 2 && $repositorio->precios === [1 => 12000, 2 => 11500];
echo ($correcto ? 'OK' : 'FALLA') . " total={$r['total']} version={$r['version']}\n";
exit($correcto ? 0 : 1);
