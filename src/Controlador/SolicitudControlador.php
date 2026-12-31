<?php

declare(strict_types=1);

namespace App\Controlador;

use App\Dominio\Usuario;
use App\Http\Sesion;
use App\Repositorio\PdoRepositorio;
use App\Servicio\LiquidacionService;

final class SolicitudControlador
{
    public function __construct(
        private LiquidacionService $servicio,
        private PdoRepositorio $repositorio,
        private Sesion $sesion,
    ) {
    }

    public function lista(Usuario $usuario): void
    {
        Vista::mostrar('lista', [
            'usuario' => $usuario,
            'token' => $this->sesion->token(),
            'solicitudes' => $this->repositorio->listar($usuario->sedeId),
            'cotizables' => $usuario->rol === 'operador' ? $this->repositorio->cotizables($usuario->sedeId) : [],
        ]);
    }

    public function ver(Usuario $usuario, int $id, ?array $comprobante = null): void
    {
        $solicitud = $this->servicio->autorizarConsulta($usuario, $this->repositorio->solicitud($id));
        Vista::mostrar('detalle', [
            'usuario' => $usuario,
            'token' => $this->sesion->token(),
            'solicitud' => $solicitud,
            'comprobante' => $comprobante,
            'detalle' => $this->repositorio->detalle($id),
            'historial' => $this->repositorio->historial($id),
            'cotizables' => array_filter($this->repositorio->cotizables($usuario->sedeId), fn (array $c) => (int) $c['boleto_id'] === $solicitud->boletoId),
        ]);
    }

    public function registrar(Usuario $usuario, array $datos): void
    {
        $boletoId = (int) ($datos['boleto_id'] ?? 0);
        $id = $this->servicio->registrar($usuario, $boletoId, $this->elegidas((array) ($datos['cotizacion'] ?? [])));
        header("Location: ?r=ver&id=$id", true, 303);
    }

    public function procesar(Usuario $usuario, array $datos): void
    {
        $id = (int) ($datos['id'] ?? 0);
        $comprobante = $this->servicio->procesar(
            $usuario,
            $id,
            (int) ($datos['version'] ?? 0),
            (string) ($datos['accion'] ?? ''),
            (string) ($datos['clave'] ?? ''),
            (string) ($datos['motivo'] ?? ''),
            $this->elegidas((array) ($datos['cotizacion'] ?? [])),
        );
        $this->ver($usuario, $id, $comprobante);
    }

    private function elegidas(array $valores): array
    {
        return array_values(array_filter(array_map('intval', $valores)));
    }
}
