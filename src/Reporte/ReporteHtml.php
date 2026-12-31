<?php

declare(strict_types=1);

namespace App\Reporte;

final class ReporteHtml extends Reporte
{
    public function generar(): string
    {
        $html = '<table><tr><th>' . implode('</th><th>', self::COLUMNAS) . '</th></tr>';
        foreach ($this->filas as $fila) {
            $celdas = array_map(fn (string $c) => htmlspecialchars((string) $fila[$c]), self::COLUMNAS);
            $html .= '<tr><td>' . implode('</td><td>', $celdas) . '</td></tr>';
        }
        $t = $this->totales();

        return $html . "</table><p><strong>Operaciones: {$t['operaciones']} · Confirmadas: {$t['confirmadas']} · "
            . "Cargo: S/ {$t['cargo']} · Total confirmado: S/ {$t['total']}</strong></p>";
    }
}
