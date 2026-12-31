<?php

declare(strict_types=1);

namespace App\Reporte;

abstract class Reporte
{
    protected const COLUMNAS = ['solicitud', 'boleto', 'estado', 'version', 'fecha', 'tramos', 'diferencias', 'cargo', 'total'];

    public function __construct(protected readonly array $filas)
    {
    }

    // ambas salidas totalizan las mismas filas
    public function totales(): array
    {
        $confirmadas = array_filter($this->filas, fn (array $f) => $f['estado'] === 'confirmada');

        return [
            'operaciones' => count($this->filas),
            'confirmadas' => count($confirmadas),
            'cargo' => number_format((float) array_sum(array_column($confirmadas, 'cargo')), 2, '.', ''),
            'total' => number_format((float) array_sum(array_column($confirmadas, 'total')), 2, '.', ''),
        ];
    }

    abstract public function generar(): string;
}
