<h1>Ingresar</h1>
<?php if ($error) : ?><p class="aviso error"><?= htmlspecialchars($error) ?></p><?php endif ?>
<form method="post" action="?r=ingresar">
    <input type="hidden" name="token" value="<?= $token ?>">
    <label>Cuenta <input name="cuenta" required></label>
    <label>Clave <input type="password" name="clave" required></label>
    <button>Entrar</button>
</form>
