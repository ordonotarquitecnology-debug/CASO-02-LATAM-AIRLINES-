<h1>Solicitud <?= $solicitud->id ?> · <?= $solicitud->estado ?> · versión <?= $solicitud->version ?></h1>
<?php if ($comprobante) : ?>
    <p class="aviso">Comprobante <?= $comprobante['codigo'] ?>: versión <?= $comprobante['version'] ?>, <?= $comprobante['estado'] ?>, total S/ <?= number_format($comprobante['total'], 2) ?></p>
<?php endif ?>
<h2>Datos originales y propuesta por versión</h2>
<table>
    <tr><th>Versión</th><th>Estado</th><th>Tramo</th><th>Original</th><th>Propuesto</th><th>Diferencia</th><th>Cargo</th><th>Total</th></tr>
    <?php foreach ($detalle as $d) : ?>
        <tr><?php foreach (['numero', 'estado', 'codigo', 'precio_anterior', 'precio_nuevo', 'diferencia', 'cargo', 'total'] as $c) : ?><td><?= htmlspecialchars((string) $d[$c]) ?></td><?php endforeach ?></tr>
    <?php endforeach ?>
</table>
<h2>Decisión e historial</h2>
<table>
    <tr><th>Fecha</th><th>Versión</th><th>Acción</th><th>Usuario</th><th>Motivo</th></tr>
    <?php foreach ($historial as $h) : ?>
        <tr><td><?= $h['fecha'] ?></td><td><?= $h['version'] ?></td><td><?= $h['accion'] ?></td><td><?= htmlspecialchars($h['cuenta']) ?></td><td><?= htmlspecialchars($h['motivo'] ?? '') ?></td></tr>
    <?php endforeach ?>
</table>
<?php
$campos = fn (string $accion) => '<input type="hidden" name="token" value="' . $token . '">'
    . '<input type="hidden" name="id" value="' . $solicitud->id . '">'
    . '<input type="hidden" name="version" value="' . $solicitud->version . '">'
    . '<input type="hidden" name="accion" value="' . $accion . '">'
    . '<input type="hidden" name="clave" value="' . bin2hex(random_bytes(16)) . '">';
?>
<?php if ($usuario->rol === 'supervisor' && $solicitud->estado === 'revision' && $usuario->id !== $solicitud->autorId) : ?>
    <h2>Revisión</h2>
    <form method="post" action="?r=procesar"><?= $campos('confirmar') ?><button>Confirmar</button></form>
    <form method="post" action="?r=procesar"><?= $campos('devolver') ?><label>Motivo <input name="motivo" maxlength="200" required></label><button>Devolver</button></form>
<?php endif ?>
<?php if ($usuario->id === $solicitud->autorId && in_array($solicitud->estado, ['borrador', 'devuelta'], true)) : ?>
    <h2>Corregir y enviar</h2>
    <form method="post" action="?r=procesar"><?= $campos('enviar') ?>
        <?php
        $porTramo = [];
        foreach ($cotizables as $c) {
            $porTramo[$c['tramo']][] = $c;
        }
        ?>
        <?php foreach ($porTramo as $tramo => $opciones) : ?>
            <label><?= htmlspecialchars($tramo) ?>
                <select name="cotizacion[]"><?php foreach ($opciones as $o) : ?><option value="<?= $o['cotizacion_id'] ?>">S/ <?= $o['nuevo'] ?></option><?php endforeach ?></select>
            </label>
        <?php endforeach ?>
        <button>Enviar a revisión</button>
    </form>
<?php endif ?>
