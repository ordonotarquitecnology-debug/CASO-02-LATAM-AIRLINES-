<?php

declare(strict_types=1);

namespace App\Controlador;

use App\Dominio\Usuario;
use App\Reporte\ReporteCsv;
use App\Reporte\ReporteHtml;
use App\Repositorio\PdoRepositorio;
use App\Servicio\ErrorNegocio;
use DateTimeImmutable;

final class AuditoriaControlador
{
    public function __construct(private PdoRepositorio $repositorio)
    {
    }

    public function consultar(Usuario $usuario, array $filtro, bool $csv): void
    {
        $sede = (int) ($filtro['sede'] ?? $usuario->sedeId);
        if ($usuario->rol !== 'auditor' || $sede !== $usuario->sedeId) {
            throw new ErrorNegocio('Consulta reservada a auditoría de la sede.', 403);
        }
        $desde = $this->fecha($filtro['desde'] ?? date('Y-m-01'));
        $hasta = $this->fecha($filtro['hasta'] ?? date('Y-m-d'));
        $filas = $this->repositorio->resumen($sede, $desde, $hasta);

        if ($csv) {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="resumen.csv"');
            echo (new ReporteCsv($filas))->generar();

            return;
        }
        Vista::mostrar('auditoria', [
            'usuario' => $usuario,
            'sede' => $sede,
            'desde' => $desde,
            'hasta' => $hasta,
            'tabla' => (new ReporteHtml($filas))->generar(),
        ]);
    }

    private function fecha(mixed $valor): string
    {
        $fecha = is_string($valor) ? DateTimeImmutable::createFromFormat('!Y-m-d', $valor) : false;
        if ($fecha === false || $fecha->format('Y-m-d') !== $valor) {
            throw new ErrorNegocio('Fecha no válida.', 422);
        }

        return $valor;
    }
}
