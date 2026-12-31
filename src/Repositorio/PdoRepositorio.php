<?php

declare(strict_types=1);

namespace App\Repositorio;

use App\Dominio\Cotizacion;
use App\Dominio\Solicitud;
use App\Dominio\Tramo;
use App\Dominio\Usuario;
use App\Dominio\VersionSolicitud;
use DateTimeImmutable;
use PDO;
use PDOStatement;
use App\Servicio\ErrorNegocio;
use RuntimeException;
use Throwable;

final class PdoRepositorio implements RepositorioLiquidacion
{
    public function __construct(private PDO $pdo, private bool $simularFallo = false)
    {
    }

    public function transaccion(callable $operacion): mixed
    {
        $this->pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $this->pdo->beginTransaction();
        try {
            $resultado = $operacion();
            $this->pdo->commit();

            return $resultado;
        } catch (Throwable $error) {
            $this->pdo->rollBack();
            throw $error;
        }
    }

    public function solicitud(int $id, bool $bloquear = false): ?Solicitud
    {
        $sql = 'SELECT s.*, b.sede_id FROM solicitud s JOIN boleto b ON b.id = s.boleto_id WHERE s.id = ?';
        $f = $this->ejecutar($sql . ($bloquear ? ' FOR UPDATE' : ''), [$id])->fetch();

        return $f ? new Solicitud((int) $f['id'], (int) $f['boleto_id'], (int) $f['sede_id'], (int) $f['autor_id'], $f['estado'], (int) $f['version']) : null;
    }

    public function envio(int $usuarioId, string $clave): ?array
    {
        return $this->ejecutar('SELECT * FROM envio WHERE usuario_id = ? AND clave = ?', [$usuarioId, $clave])->fetch() ?: null;
    }

    public function tramos(int $boletoId): array
    {
        $tramos = [];
        foreach ($this->ejecutar('SELECT * FROM tramo WHERE boleto_id = ? ORDER BY id FOR UPDATE', [$boletoId]) as $f) {
            $tramos[(int) $f['id']] = new Tramo((int) $f['id'], (int) $f['boleto_id'], $f['codigo'], $this->centimos($f['precio']));
        }

        return $tramos;
    }

    public function cotizaciones(int $boletoId, array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $tramos = $this->tramos($boletoId);
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $resultado = [];
        foreach ($this->ejecutar("SELECT * FROM cotizacion WHERE id IN ($marcas) ORDER BY id FOR UPDATE", array_values($ids)) as $f) {
            $tramo = $tramos[(int) $f['tramo_id']] ?? null;
            if ($tramo !== null) {
                $resultado[$tramo->id] = new Cotizacion((int) $f['id'], $tramo, $this->centimos($f['precio']), new DateTimeImmutable($f['vence_en']));
            }
        }

        return $resultado;
    }

    public function cotizacionesElegidas(int $solicitudId, int $version): array
    {
        $sql = 'SELECT d.cotizacion_id FROM version_detalle d JOIN solicitud_version v ON v.id = d.version_id
                WHERE v.solicitud_id = ? AND v.numero = ?';

        return array_map('intval', $this->ejecutar($sql, [$solicitudId, $version])->fetchAll(PDO::FETCH_COLUMN));
    }

    public function crearSolicitud(int $boletoId, int $autorId): Solicitud
    {
        // el bloqueo del boleto evita dos solicitudes abiertas a la vez
        $this->ejecutar('SELECT id FROM boleto WHERE id = ? FOR UPDATE', [$boletoId]);
        $abiertas = $this->ejecutar("SELECT COUNT(*) FROM solicitud WHERE boleto_id = ? AND estado <> 'confirmada'", [$boletoId])->fetchColumn();
        if ($abiertas > 0) {
            throw new ErrorNegocio('El boleto ya tiene una solicitud abierta.', 409);
        }
        $this->ejecutar("INSERT INTO solicitud (boleto_id, autor_id, estado, version) VALUES (?, ?, 'borrador', 0)", [$boletoId, $autorId]);

        return $this->solicitud((int) $this->pdo->lastInsertId(), true);
    }

    public function guardarVersion(VersionSolicitud $version): void
    {
        $this->ejecutar(
            'INSERT INTO solicitud_version (solicitud_id, numero, estado, cargo, total, creada_en) VALUES (?, ?, ?, ?, ?, NOW())',
            [$version->solicitudId, $version->numero, $version->estado, $this->decimal($version->cargo()), $this->decimal($version->total())]
        );
        $versionId = (int) $this->pdo->lastInsertId();
        if ($this->simularFallo) {
            throw new RuntimeException('Fallo simulado tras la primera escritura.');
        }
        foreach ($version->detalles() as $d) {
            $this->ejecutar(
                'INSERT INTO version_detalle (version_id, tramo_id, cotizacion_id, precio_anterior, precio_nuevo, diferencia) VALUES (?, ?, ?, ?, ?, ?)',
                [$versionId, $d->tramoId, $d->cotizacionId, $this->decimal($d->precioAnterior), $this->decimal($d->precioNuevo), $this->decimal($d->diferencia())]
            );
        }
        $this->ejecutar('UPDATE solicitud SET estado = ?, version = ? WHERE id = ?', [$version->estado, $version->numero, $version->solicitudId]);
    }

    public function sustituirPrecio(int $tramoId, int $precio): void
    {
        $this->ejecutar('UPDATE tramo SET precio = ? WHERE id = ?', [$this->decimal($precio), $tramoId]);
    }

    public function registrarHistorial(int $solicitudId, int $version, string $accion, int $usuarioId, ?string $motivo): void
    {
        $this->ejecutar(
            'INSERT INTO historial (solicitud_id, version, accion, usuario_id, motivo, fecha) VALUES (?, ?, ?, ?, ?, NOW())',
            [$solicitudId, $version, $accion, $usuarioId, $motivo]
        );
    }

    public function guardarEnvio(int $usuarioId, string $clave, int $solicitudId, string $huella, array $comprobante): void
    {
        $this->ejecutar('INSERT INTO envio VALUES (?, ?, ?, ?, ?)', [$usuarioId, $clave, $solicitudId, $huella, json_encode($comprobante)]);
    }

    public function autenticar(string $cuenta, string $clave): ?Usuario
    {
        $f = $this->ejecutar('SELECT * FROM usuario WHERE cuenta = ?', [$cuenta])->fetch();

        return $f && password_verify($clave, $f['clave_hash'])
            ? new Usuario((int) $f['id'], $f['cuenta'], $f['rol'], (int) $f['sede_id'])
            : null;
    }

    public function usuario(int $id): ?Usuario
    {
        $f = $this->ejecutar('SELECT * FROM usuario WHERE id = ?', [$id])->fetch();

        return $f ? new Usuario((int) $f['id'], $f['cuenta'], $f['rol'], (int) $f['sede_id']) : null;
    }

    public function listar(int $sedeId): array
    {
        return $this->ejecutar('SELECT s.*, b.codigo AS boleto FROM solicitud s JOIN boleto b ON b.id = s.boleto_id WHERE b.sede_id = ? ORDER BY s.id', [$sedeId])->fetchAll();
    }

    public function cotizables(int $sedeId): array
    {
        $sql = 'SELECT b.id AS boleto_id, b.codigo AS boleto, t.id AS tramo_id, t.codigo AS tramo, t.precio,
                       c.id AS cotizacion_id, c.precio AS nuevo, c.vence_en
                FROM boleto b JOIN tramo t ON t.boleto_id = b.id JOIN cotizacion c ON c.tramo_id = t.id
                WHERE b.sede_id = ? AND c.vence_en > NOW() ORDER BY b.id, t.id, c.id';

        return $this->ejecutar($sql, [$sedeId])->fetchAll();
    }

    public function detalle(int $solicitudId): array
    {
        $sql = 'SELECT v.numero, v.estado, v.cargo, v.total, t.codigo, d.precio_anterior, d.precio_nuevo, d.diferencia
                FROM solicitud_version v JOIN version_detalle d ON d.version_id = v.id JOIN tramo t ON t.id = d.tramo_id
                WHERE v.solicitud_id = ? ORDER BY v.numero DESC, t.codigo';

        return $this->ejecutar($sql, [$solicitudId])->fetchAll();
    }

    public function historial(int $solicitudId): array
    {
        $sql = 'SELECT h.*, u.cuenta FROM historial h JOIN usuario u ON u.id = h.usuario_id WHERE h.solicitud_id = ? ORDER BY h.id';

        return $this->ejecutar($sql, [$solicitudId])->fetchAll();
    }

    public function resumen(int $sedeId, string $desde, string $hasta): array
    {
        $consulta = $this->ejecutar('CALL sp_resumen(?, ?, ?)', [$sedeId, $desde, $hasta]);
        $filas = $consulta->fetchAll();
        $consulta->closeCursor();

        return $filas;
    }

    private function ejecutar(string $sql, array $parametros): PDOStatement
    {
        $consulta = $this->pdo->prepare($sql);
        $consulta->execute($parametros);

        return $consulta;
    }

    private function centimos(string $importe): int
    {
        return (int) round((float) $importe * 100);
    }

    private function decimal(int $centimos): string
    {
        return number_format($centimos / 100, 2, '.', '');
    }
}
