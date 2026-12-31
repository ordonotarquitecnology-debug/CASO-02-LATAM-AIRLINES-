<?php

declare(strict_types=1);

use App\Reporte\ReporteCsv;
use App\Reporte\ReporteHtml;

require __DIR__ . '/../vendor/autoload.php';

$filas = [['solicitud' => 101, 'boleto' => 'B4', 'estado' => 'confirmada', 'version' => 2, 'fecha' => '2026-12-30 10:00:00',
    'tramos' => 2, 'diferencias' => 'T1:30.00 T2:0.00', 'cargo' => '25.00', 'total' => '55.00']];
$html = new ReporteHtml($filas);
$csv = new ReporteCsv($filas);

$correcto = $html->totales() === $csv->totales()
    && str_contains($html->generar(), 'T1:30.00 T2:0.00')
    && str_contains($csv->generar(), '"T1:30.00 T2:0.00"')
    && $csv->totales()['total'] === '55.00';
echo ($correcto ? 'OK' : 'FALLA') . ' ' . json_encode($csv->totales()) . "\n";
exit($correcto ? 0 : 1);
