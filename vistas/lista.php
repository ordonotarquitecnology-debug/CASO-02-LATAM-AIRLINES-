<h1>Solicitudes de la sede</h1>
<table>
    <tr><th>Solicitud</th><th>Boleto</th><th>Estado</th><th>Versión</th></tr>
    <?php foreach ($solicitudes as $s) : ?>
        <tr><td><a href="?r=ver&amp;id=<?= $s['id'] ?>"><?= $s['id'] ?></a></td><td><?= htmlspecialchars($s['boleto']) ?></td><td><?= $s['estado'] ?></td><td><?= $s['version'] ?></td></tr>
    <?php endforeach ?>
</table>
<?php
$ocupados = array_column(array_filter($solicitudes, fn (array $s) => $s['estado'] !== 'confirmada'), 'boleto_id');
$boletos = [];
foreach ($cotizables as $c) {
    if (!in_array($c['boleto_id'], $ocupados)) {
        $boletos[$c['boleto_id']][$c['tramo_id']][] = $c;
    }
}
?>
<?php foreach ($boletos as $boletoId => $tramos) : ?>
    <h2>Nueva propuesta</h2>
    <form method="post" action="?r=registrar">
        <input type="hidden" name="token" value="<?= $token ?>">
        <input type="hidden" name="boleto_id" value="<?= $boletoId ?>">
        <?php foreach ($tramos as $opciones) : ?>
            <label><?= htmlspecialchars($opciones[0]['boleto'] . ' ' . $opciones[0]['tramo']) ?> (S/ <?= $opciones[0]['precio'] ?>)
                <select name="cotizacion[]">
                    <option value="">sin cambio</option>
                    <?php foreach ($opciones as $o) : ?><option value="<?= $o['cotizacion_id'] ?>">S/ <?= $o['nuevo'] ?></option><?php endforeach ?>
                </select>
            </label>
        <?php endforeach ?>
        <button>Registrar</button>
    </form>
<?php endforeach ?>
<form method="post" action="?r=salir"><input type="hidden" name="token" value="<?= $token ?>"><button>Cerrar sesión</button></form>
