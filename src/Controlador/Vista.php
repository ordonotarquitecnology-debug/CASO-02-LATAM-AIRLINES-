<?php

declare(strict_types=1);

namespace App\Controlador;

final class Vista
{
    public static function mostrar(string $nombre, array $datos = []): void
    {
        extract($datos);
        ob_start();
        require __DIR__ . "/../../vistas/$nombre.php";
        $contenido = ob_get_clean();
        require __DIR__ . '/../../vistas/plantilla.php';
    }
}
