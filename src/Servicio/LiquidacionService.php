<?php

declare(strict_types=1);

namespace App\Servicio;

use App\Dominio\Solicitud;
use App\Dominio\Usuario;
use App\Repositorio\RepositorioLiquidacion;
use DateTimeImmutable;
use DomainException;

final class LiquidacionService
{
    public function __construct(private RepositorioLiquidacion $repositorio)
    {
    }

    public function registrar(Usuario $usuario, int $boletoId, array $cotizacionIds): int
    {
        $this->exigir($usuario->rol === 'operador', 'Solo un operador registra propuestas.');

        return $this->repositorio->transaccion(function () use ($usuario, $boletoId, $cotizacionIds): int {
            $solicitud = $this->repositorio->crearSolicitud($boletoId, $usuario->id);
            $this->exigir($solicitud->sedeId === $usuario->sedeId, 'El boleto es de otra sede.');
            $this->versionar($solicitud, 'borrador', $cotizacionIds);
            $this->repositorio->registrarHistorial($solicitud->id, 1, 'registrar', $usuario->id, null);

            return $solicitud->id;
        });
    }

    public function procesar(Usuario $usuario, int $id, int $version, string $accion, string $clave, ?string $motivo = null, array $cotizacionIds = []): array
    {
        // el acceso se comprueba antes de mostrar cualquier comprobante
        $this->autorizar($usuario, $this->repositorio->solicitud($id), $accion);
        if (!preg_match('/^[A-Za-z0-9\-]{8,64}$/', $clave)) {
            throw new ErrorNegocio('Clave de envío no válida.', 422);
        }
        $motivo = trim((string) $motivo) ?: null;
        if ($accion === 'devolver' && ($motivo === null || mb_strlen($motivo) > 200)) {
            throw new ErrorNegocio('Indica un motivo de hasta 200 caracteres.', 422);
        }
        sort($cotizacionIds);
        $huella = hash('sha256', json_encode([$id, $version, $accion, $motivo, $cotizacionIds]));

        return $this->repositorio->transaccion(function () use ($usuario, $id, $version, $accion, $clave, $motivo, $cotizacionIds, $huella): array {
            $solicitud = $this->repositorio->solicitud($id, true);
            $this->autorizar($usuario, $solicitud, $accion);

            // un reenvío se reconoce antes de revisar la versión
            $previo = $this->repositorio->envio($usuario->id, $clave);
            if ($previo !== null) {
                if (!hash_equals($previo['huella'], $huella)) {
                    throw new ErrorNegocio('La clave ya se usó con otros datos.', 409);
                }

                return json_decode($previo['comprobante'], true);
            }

            if ($solicitud->version !== $version) {
                throw new ErrorNegocio('La solicitud cambió. Vuelve a cargarla.', 409);
            }
            $permitidos = $accion === 'enviar' ? ['borrador', 'devuelta'] : ['revision'];
            if (!in_array($solicitud->estado, $permitidos, true)) {
                throw new ErrorNegocio('El estado actual no permite esta acción.', 409);
            }

            $estado = ['enviar' => 'revision', 'confirmar' => 'confirmada', 'devolver' => 'devuelta'][$accion];
            $ids = $accion === 'enviar' && $cotizacionIds !== [] ? $cotizacionIds : $this->repositorio->cotizacionesElegidas($id, $version);
            $nueva = $this->versionar($solicitud, $estado, $ids, $accion !== 'devolver');
            $this->repositorio->registrarHistorial($id, $nueva['version'], $accion, $usuario->id, $motivo);
            $comprobante = ['solicitud' => $id, 'estado' => $estado, ...$nueva, 'codigo' => strtoupper(substr($huella, 0, 10))];
            $this->repositorio->guardarEnvio($usuario->id, $clave, $id, $huella, $comprobante);

            return $comprobante;
        });
    }

    public function autorizarConsulta(Usuario $usuario, ?Solicitud $solicitud): Solicitud
    {
        if ($solicitud === null) {
            throw new ErrorNegocio('Solicitud no encontrada.', 404);
        }
        $this->exigir($solicitud->sedeId === $usuario->sedeId, 'No tienes acceso a esta sede.');

        return $solicitud;
    }

    private function autorizar(Usuario $usuario, ?Solicitud $solicitud, string $accion): void
    {
        $solicitud = $this->autorizarConsulta($usuario, $solicitud);
        match ($accion) {
            'enviar' => $this->exigir($usuario->rol === 'operador' && $usuario->id === $solicitud->autorId, 'Solo el autor envía la propuesta.'),
            'confirmar', 'devolver' => $this->exigir($usuario->rol === 'supervisor' && $usuario->id !== $solicitud->autorId, 'Decide un supervisor distinto del autor.'),
            default => throw new ErrorNegocio('Acción desconocida.', 422),
        };
    }

    private function versionar(Solicitud $solicitud, string $estado, array $cotizacionIds, bool $exigirVigencia = true): array
    {
        $tramos = $this->repositorio->tramos($solicitud->boletoId);
        $cotizaciones = $this->repositorio->cotizaciones($solicitud->boletoId, $cotizacionIds);
        if ($cotizaciones === [] || count($cotizaciones) !== count($cotizacionIds)) {
            throw new ErrorNegocio('Elige una cotización por tramo de este boleto.', 422);
        }

        $version = $solicitud->nuevaVersion($estado);
        // una devolución procede aunque la cotización haya vencido
        $ahora = $exigirVigencia ? new DateTimeImmutable() : new DateTimeImmutable('@0');
        try {
            foreach ($cotizaciones as $tramoId => $cotizacion) {
                $version->agregar($tramos[$tramoId], $cotizacion, $ahora);
            }
        } catch (DomainException $error) {
            throw new ErrorNegocio($error->getMessage(), 409);
        }
        $this->repositorio->guardarVersion($version);

        if ($estado === 'confirmada') {
            foreach ($version->detalles() as $detalle) {
                $this->repositorio->sustituirPrecio($detalle->tramoId, $detalle->precioNuevo);
            }
        }

        return ['version' => $version->numero, 'cargo' => $version->cargo() / 100, 'total' => $version->total() / 100];
    }

    private function exigir(bool $condicion, string $mensaje): void
    {
        if (!$condicion) {
            throw new ErrorNegocio($mensaje, 403);
        }
    }
}
