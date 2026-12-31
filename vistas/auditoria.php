<h1>Resumen por sede y fecha</h1>
<form method="get">
    <input type="hidden" name="r" value="auditoria">
    <label>Desde <input type="date" name="desde" value="<?= $desde ?>"></label>
    <label>Hasta <input type="date" name="hasta" value="<?= $hasta ?>"></label>
    <button>Consultar</button>
</form>
<?= $tabla ?>
<p><a href="?r=csv&amp;sede=<?= $sede ?>&amp;desde=<?= $desde ?>&amp;hasta=<?= $hasta ?>">Descargar CSV</a></p>
