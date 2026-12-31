<?php

declare(strict_types=1);

use App\Controlador\AuditoriaControlador;
use App\Controlador\SolicitudControlador;
use App\Controlador\Vista;
use App\Http\Sesion;
use App\Repositorio\PdoRepositorio;
use App\Servicio\ErrorNegocio;
use App\Servicio\LiquidacionService;

require __DIR__ . '/../vendor/autoload.php';

date_default_timezone_set('America/Lima');

$config = require __DIR__ . '/../config/config.php';
$sesion = new Sesion();
$ruta = $_GET['r'] ?? 'lista';

try {
    $pdo = new PDO($config['dsn'], $config['usuario'], $config['clave'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '-05:00'",
    ]);
    $repositorio = new PdoRepositorio($pdo, $config['simular_fallo']);
    $esPost = $_SERVER['REQUEST_METHOD'] === 'POST';

    // toda modificación viaja por post con token
    if ($esPost && !$sesion->tokenValido($_POST['token'] ?? null)) {
        throw new ErrorNegocio('Formulario caducado.', 403);
    }

    if ($ruta === 'ingresar') {
        $error = null;
        if ($esPost) {
            $usuario = $repositorio->autenticar((string) ($_POST['cuenta'] ?? ''), (string) ($_POST['clave'] ?? ''));
            if ($usuario !== null) {
                $sesion->iniciar($usuario->id);
                header('Location: ?r=lista', true, 303);
                exit;
            }
            $error = 'Cuenta o clave incorrecta.';
        }
        Vista::mostrar('ingresar', ['token' => $sesion->token(), 'error' => $error]);
        exit;
    }

    $usuario = $sesion->usuarioId() ? $repositorio->usuario($sesion->usuarioId()) : null;
    if ($usuario === null) {
        header('Location: ?r=ingresar', true, 303);
        exit;
    }

    $solicitudes = new SolicitudControlador(new LiquidacionService($repositorio), $repositorio, $sesion);
    $auditoria = new AuditoriaControlador($repositorio);

    match (($esPost ? 'POST ' : 'GET ') . $ruta) {
        'GET lista' => $solicitudes->lista($usuario),
        'GET ver' => $solicitudes->ver($usuario, (int) ($_GET['id'] ?? 0)),
        'POST registrar' => $solicitudes->registrar($usuario, $_POST),
        'POST procesar' => $solicitudes->procesar($usuario, $_POST),
        'GET auditoria' => $auditoria->consultar($usuario, $_GET, false),
        'GET csv' => $auditoria->consultar($usuario, $_GET, true),
        'POST salir' => [$sesion->cerrar(), header('Location: ?r=ingresar', true, 303)],
        default => throw new ErrorNegocio('Página no encontrada.', 404),
    };
} catch (Throwable $error) {
    $codigo = 500;
    $mensaje = 'No se pudo completar la operación. No se guardó ningún cambio.';
    if ($error instanceof ErrorNegocio) {
        $codigo = $error->getCode();
        $mensaje = $error->getMessage();
    } else {
        error_log($error->getMessage());
    }
    http_response_code($codigo);
    Vista::mostrar('error', ['codigo' => $codigo, 'mensaje' => $mensaje]);
}
