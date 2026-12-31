<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cambio de itinerario</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
<header>
    <strong>Liquidación por cambio de itinerario</strong>
    <?php if (isset($usuario)) : ?>
        <nav>
            <span><?= htmlspecialchars($usuario->cuenta) ?> (<?= $usuario->rol ?>)</span>
            <a href="?r=lista">Solicitudes</a>
            <?php if ($usuario->rol === 'auditor') : ?><a href="?r=auditoria">Auditoría</a><?php endif ?>
        </nav>
    <?php endif ?>
</header>
<main><?= $contenido ?></main>
</body>
</html>
