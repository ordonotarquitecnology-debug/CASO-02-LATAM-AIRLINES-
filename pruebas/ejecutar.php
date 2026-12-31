<?php

declare(strict_types=1);

const BASE = 'http://127.0.0.1:8081/';
const CON_FALLO = 'http://127.0.0.1:8082/';

$raiz = dirname(__DIR__);
$config = require "$raiz/config/config.php";
@mkdir(__DIR__ . '/respuestas');

function servidor(int $puerto, array $entorno)
{
    $publico = dirname(__DIR__) . '/public';
    $nulo = [['pipe', 'r'], ['file', sys_get_temp_dir() . "/php$puerto.log", 'a'], ['file', sys_get_temp_dir() . "/php$puerto.log", 'a']];

    return proc_open([PHP_BINARY, '-S', "127.0.0.1:$puerto", '-t', $publico], $nulo, $t, null, $entorno + getenv());
}

function peticion(string $url, string $jar, ?array $post = null): CurlHandle
{
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $jar, CURLOPT_COOKIEJAR => $jar]);
    if ($post !== null) {
        curl_setopt($c, CURLOPT_POSTFIELDS, http_build_query($post));
    }

    return $c;
}

function pedir(string $url, string $jar, ?array $post = null): array
{
    $c = peticion($url, $jar, $post);
    $cuerpo = curl_exec($c);
    $codigo = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
    unset($c);

    return [$codigo, (string) $cuerpo];
}

function ingresar(string $cuenta): array
{
    $jar = tempnam(sys_get_temp_dir(), 'ses');
    [, $html] = pedir(BASE . '?r=ingresar', $jar);
    preg_match('/name="token" value="([a-f0-9]+)"/', $html, $m);
    pedir(BASE . '?r=ingresar', $jar, ['token' => $m[1], 'cuenta' => $cuenta, 'clave' => 'Prueba2026']);
    [, $html] = pedir(BASE . '?r=lista', $jar);
    preg_match('/name="token" value="([a-f0-9]+)"/', $html, $m);

    return ['jar' => $jar, 'token' => $m[1] ?? (preg_match('/value="([a-f0-9]{32})"/', $html, $n) ? $n[1] : '')];
}

function formulario(array $sesion, string $accion, string $clave, array $extra = []): array
{
    return $extra + ['token' => $sesion['token'], 'id' => 101, 'version' => 1, 'accion' => $accion, 'clave' => $clave];
}

function confirmar(array $s, string $clave, string $base = BASE): array
{
    return pedir($base . '?r=procesar', $s['jar'], formulario($s, 'confirmar', $clave));
}

function estado(PDO $pdo): array
{
    $consultas = [
        'SELECT id, estado, version FROM solicitud ORDER BY id',
        'SELECT codigo, precio FROM tramo WHERE boleto_id = 4 ORDER BY id',
        'SELECT (SELECT COUNT(*) FROM solicitud_version) versiones, (SELECT COUNT(*) FROM version_detalle) detalles, (SELECT COUNT(*) FROM historial) historial, (SELECT COUNT(*) FROM envio) envios',
    ];

    return array_map(fn (string $q) => ['sql' => $q, 'filas' => $pdo->query($q)->fetchAll(PDO::FETCH_ASSOC)], $consultas);
}

function guardar(string $nombre, string $cuerpo): void
{
    file_put_contents(__DIR__ . "/respuestas/$nombre.html", $cuerpo);
}

function preparar(): PDO
{
    global $config;
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/reiniciar.php'), $salida, $fallo);
    if ($fallo) {
        exit("no se pudo reiniciar la base\n");
    }

    return new PDO($config['dsn'], $config['usuario'], $config['clave'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
}

$servidores = [
    servidor(8081, ['PHP_CLI_SERVER_WORKERS' => '4', 'SIMULAR_FALLO' => '0']),
    servidor(8082, ['SIMULAR_FALLO' => '1']),
];
sleep(1);
$resultados = [];
$anotar = function (string $id, array $antes, PDO $pdo, string $real, bool $ok) use (&$resultados): void {
    $resultados[$id] = ['antes' => $antes, 'despues' => estado($pdo), 'real' => $real, 'ok' => $ok];
    echo ($ok ? 'OK    ' : 'FALLA ') . "$id $real\n";
};

foreach (['P01', 'P02'] as $id) {
    $pdo = preparar();
    if ($id === 'P02') {
        $pdo->exec('UPDATE cotizacion SET precio = IF(id = 1, 90, 130) WHERE id IN (1, 2)');
    }
    $antes = estado($pdo);
    [$http, $html] = confirmar(ingresar('supervisor_centro'), "clave-$id-0001");
    guardar($id, $html);
    $fila = $pdo->query('SELECT v.numero, v.cargo, v.total FROM solicitud_version v ORDER BY v.id DESC LIMIT 1')->fetch(PDO::FETCH_NUM);
    $esperado = $id === 'P01' ? ['2', '25.00', '55.00'] : ['2', '0.00', '0.00'];
    $anotar($id, $antes, $pdo, "HTTP $http, versión {$fila[0]}, cargo {$fila[1]}, total {$fila[2]}", $http === 200 && array_map('strval', $fila) === $esperado);
}

$pdo = preparar();
$pdo->exec('UPDATE cotizacion SET vence_en = NOW() - INTERVAL 2 DAY WHERE id = 2');
$antes = estado($pdo);
[$http, $html] = confirmar(ingresar('supervisor_centro'), 'clave-P03-0001');
guardar('P03', $html);
$anotar('P03', $antes, $pdo, "HTTP $http, sin cambios", $http === 409 && estado($pdo) === $antes);

$pdo = preparar();
$antes = estado($pdo);
[$sur, $html] = confirmar(ingresar('supervisor_sur'), 'clave-P04-0001');
guardar('P04', $html);
$pdo->exec("UPDATE usuario SET rol = 'supervisor' WHERE id = 1");
[$autor, $html] = confirmar(ingresar('operador_centro'), 'clave-P04-0002');
guardar('P04_autor', $html);
[, $csv] = pedir(BASE . '?r=csv', ingresar('auditor_sur')['jar']);
file_put_contents(__DIR__ . '/respuestas/P04_sur.csv', $csv);
$anotar('P04', $antes, $pdo, "Sur HTTP $sur, autor HTTP $autor, CSV de Sur sin la solicitud 101", $sur === 403 && $autor === 403 && !preg_match('/^101,/m', $csv) && estado($pdo) === $antes);

$pdo = preparar();
$antes = estado($pdo);
$s = ingresar('supervisor_centro');
[$falla, $html] = confirmar($s, 'clave-P05-0001', CON_FALLO);
guardar('P05_fallo', $html);
$revertido = estado($pdo) === $antes;
[$http, $html] = confirmar($s, 'clave-P05-0001');
guardar('P05', $html);
$total = $pdo->query('SELECT total FROM solicitud_version ORDER BY id DESC LIMIT 1')->fetchColumn();
$anotar('P05', $antes, $pdo, "fallo HTTP $falla, revertido " . ($revertido ? 'sí' : 'no') . ", reintento HTTP $http, total $total", $falla === 500 && $revertido && $http === 200 && $total === '55.00');

$pdo = preparar();
$antes = estado($pdo);
$s = ingresar('supervisor_centro');
[, $primera] = confirmar($s, 'clave-P06-0001');
$medio = estado($pdo);
[$igual, $html] = confirmar($s, 'clave-P06-0001');
guardar('P06', $html);
preg_match('/Comprobante ([A-F0-9]+)/', $primera, $a);
preg_match('/Comprobante ([A-F0-9]+)/', $html, $b);
[$distinto, $html] = pedir(BASE . '?r=procesar', $s['jar'], formulario($s, 'devolver', 'clave-P06-0001', ['motivo' => 'otro contenido']));
guardar('P06_conflicto', $html);
$anotar('P06', $antes, $pdo, "reenvío HTTP $igual comprobante " . ($b[1] ?? '?') . ", contenido distinto HTTP $distinto", $igual === 200 && ($a[1] ?? 'x') === ($b[1] ?? 'y') && $distinto === 409 && estado($pdo) === $medio);

$pdo = preparar();
$antes = estado($pdo);
$multi = curl_multi_init();
$manejadores = [];
foreach (['supervisor_centro', 'supervisor2_centro'] as $i => $cuenta) {
    $s = ingresar($cuenta);
    $manejadores[$i] = peticion(BASE . '?r=procesar', $s['jar'], formulario($s, 'confirmar', "clave-P07-000$i"));
    curl_multi_add_handle($multi, $manejadores[$i]);
}
do {
    curl_multi_exec($multi, $activos);
    curl_multi_select($multi);
} while ($activos);
$codigos = [];
foreach ($manejadores as $i => $c) {
    $codigos[] = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
    guardar('P07_' . ($i + 1), (string) curl_multi_getcontent($c));
}
$auditor = ingresar('auditor_centro');
[, $html] = pedir(BASE . '?r=auditoria', $auditor['jar']);
guardar('P07_html', $html);
[, $csv] = pedir(BASE . '?r=csv', $auditor['jar']);
file_put_contents(__DIR__ . '/respuestas/P07.csv', $csv);
sort($codigos);
$confirmaciones = $pdo->query("SELECT COUNT(*) FROM historial WHERE accion = 'confirmar'")->fetchColumn();
$anotar('P07', $antes, $pdo, 'HTTP ' . implode(' y ', $codigos) . ", $confirmaciones confirmación en historial, HTML y CSV con total 55.00", $codigos === [200, 409] && (int) $confirmaciones === 1 && str_contains($html, '55.00') && str_contains($csv, '55.00'));

// recorrido completo: registrar, enviar, devolver, corregir y confirmar
$pdo = preparar();
$antes = estado($pdo);
$op = ingresar('operador_centro');
$sup = ingresar('supervisor_centro');
pedir(BASE . '?r=registrar', $op['jar'], ['token' => $op['token'], 'boleto_id' => 5, 'cotizacion' => [3]]);
$id = (int) $pdo->query('SELECT MAX(id) FROM solicitud')->fetchColumn();
$paso = function (array $s, string $accion, int $version, array $extra = []) use ($id): int {
    return pedir(BASE . '?r=procesar', $s['jar'], $extra + ['token' => $s['token'], 'id' => $id, 'version' => $version, 'accion' => $accion, 'clave' => "flujo-$accion-$version"])[0];
};
$codigos = [$paso($op, 'enviar', 1), $paso($sup, 'devolver', 2, ['motivo' => 'Revisar la tarifa']), $paso($op, 'enviar', 3, ['cotizacion' => [3]]), $paso($sup, 'confirmar', 4)];
[, $html] = pedir(BASE . "?r=ver&id=$id", $sup['jar']);
guardar('F01', $html);
$anotar('F01', $antes, $pdo, 'HTTP ' . implode(', ', $codigos) . ', versiones 1 a 5 conservadas', $codigos === [200, 200, 200, 200] && (int) $pdo->query("SELECT COUNT(*) FROM solicitud_version WHERE solicitud_id = $id")->fetchColumn() === 5);

foreach ($servidores as $p) {
    proc_terminate($p);
}
preparar();
file_put_contents(__DIR__ . '/resultados.json', json_encode($resultados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
exit(in_array(false, array_column($resultados, 'ok'), true) ? 1 : 0);
