<?php

declare(strict_types=1);

namespace App\Reporte;

final class ReporteCsv extends Reporte
{
    public function generar(): string
    {
        $salida = fopen('php://temp', 'r+');
        fputcsv($salida, self::COLUMNAS, ',', '"', '');
        foreach ($this->filas as $fila) {
            fputcsv($salida, array_map(fn (string $c) => $fila[$c], self::COLUMNAS), ',', '"', '');
        }
        $t = $this->totales();
        fputcsv($salida, ['TOTALES', "operaciones={$t['operaciones']}", "confirmadas={$t['confirmadas']}", '', '', '', '', $t['cargo'], $t['total']], ',', '"', '');
        rewind($salida);

        return stream_get_contents($salida);
    }
}
