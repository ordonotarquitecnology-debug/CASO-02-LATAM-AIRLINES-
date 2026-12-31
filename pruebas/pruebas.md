# Pruebas

Commit probado: `1908328`. Datos restaurados antes de cada prueba. Ejecución: `php pruebas/ejecutar.php`.

## P01 · Confirmación

- **Cuenta:** supervisor_centro
- **Pasos:** Abrir la solicitud 101 y confirmar.
- **Entrada:** Versión 1, cotizaciones 120 y 115.
- **Esperado:** Diferencias 30 y 0, total S/ 55, dos tramos actualizados, versión 2.
- **Resultado real:** HTTP 200, versión 2, cargo 25.00, total 55.00 (cumple)
- **Commit:** 1908328

**SQL antes**

```
SELECT id, estado, version FROM solicitud ORDER BY id
  id=101, estado=revision, version=1

SELECT codigo, precio FROM tramo WHERE boleto_id = 4 ORDER BY id
  codigo=T1, precio=90.00
  codigo=T2, precio=140.00

SELECT (SELECT COUNT(*) FROM solicitud_version) versiones, (SELECT COUNT(*) FROM version_detalle) detalles, (SELECT COUNT(*) FROM historial) historial, (SELECT COUNT(*) FROM envio) envios
  versiones=1, detalles=2, historial=1, envios=0
```

**SQL después**

```
SELECT id, estado, version FROM solicitud ORDER BY id
  id=101, estado=confirmada, version=2

SELECT codigo, precio FROM tramo WHERE boleto_id = 4 ORDER BY id
  codigo=T1, precio=120.00
  codigo=T2, precio=115.00

SELECT (SELECT COUNT(*) FROM solicitud_version) versiones, (SELECT COUNT(*) FROM version_detalle) detalles, (SELECT COUNT(*) FROM historial) historial, (SELECT COUNT(*) FROM envio) envios
  versiones=2, detalles=4, historial=2, envios=1
```

![P01](capturas/P01.png)

## P02 · Variante

- **Cuenta:** supervisor_centro
- **Pasos:** Cambiar cotizaciones a 90 y 130; confirmar.
- **Entrada:** Versión 1.
- **Esperado:** Total 0, sin cargo de gestión, versión 2.
- **Resultado real:** HTTP 200, versión 2, cargo 0.00, total 0.00 (cumple)
- **Commit:** 1908328

**SQL antes**

```
SELECT id, estado, version FROM solicitud ORDER BY id
  id=101, estado=revision, version=1

SELECT codigo, precio FROM tramo WHERE boleto_id = 4 ORDER BY id
  codigo=T1, precio=90.00
  codigo=T2, precio=140.00

SELECT (SELECT COUNT(*) FROM solicitud_version) versiones, (SELECT COUNT(*) FROM version_detalle) detalles, (SELECT COUNT(*) FROM historial) historial, (SELECT COUNT(*) FROM envio) envios
  versiones=1, detalles=2, historial=1, envios=0
```

**SQL después**

```
SELECT id, estado, version FROM solicitud ORDER BY id
  id=101, estado=confirmada, version=2

SELECT codigo, precio FROM tramo WHERE boleto_id = 4 ORDER BY id
  codigo=T1, precio=90.00
  codigo=T2, precio=130.00

SELECT (SELECT COUNT(*) FROM solicitud_version) versiones, (SELECT COUNT(*) FROM version_detalle) detalles, (SELECT COUNT(*) FROM historial) historial, (SELECT COUNT(*) FROM envio) envios
  versiones=2, detalles=4, historial=2, envios=1
```

![P02](capturas/P02.png)

## P03 · Conflicto

- **Cuenta:** supervisor_centro
- **Pasos:** Vencer la segunda cotización; confirmar.
- **Entrada:** Versión 1.
- **Esperado:** HTTP 409 y ambos precios conservados.
- **Resultado real:** HTTP 409, sin cambios (cumple)
- **Commit:** 1908328

**SQL antes**

```
SELECT id, estado, version FROM solicitud ORDER BY id
  id=101, estado=revision, version=1

SELECT codigo, precio FROM tramo WHERE boleto_id = 4 ORDER BY id
  codigo=T1, precio=90.00
  codigo=T2, precio=140.00

SELECT (SELECT COUNT(*) FROM solicitud_version) versiones, (SELECT COUNT(*) FROM version_detalle) detalles, (SELECT COUNT(*) FROM historial) historial, (SELECT COUNT(*) FROM envio) envios
  versiones=1, detalles=2, historial=1, envios=0
```

**SQL después**

```
SELECT id, estado, version FROM solicitud ORDER BY id
  id=101, estado=revision, version=1

SELECT codigo, precio FROM tramo WHERE boleto_id = 4 ORDER BY id
  codigo=T1, precio=90.00
  codigo=T2, precio=140.00

SELECT (SELECT COUNT(*) FROM solicitud_version) versiones, (SELECT COUNT(*) FROM version_detalle) detalles, (SELECT COUNT(*) FROM historial) historial, (SELECT COUNT(*) FROM envio) envios
  versiones=1, detalles=2, historial=1, envios=0
```

![P03](capturas/P03.png)

## P04 · Permisos

- **Cuenta:** supervisor_sur, operador_centro como supervisor, auditor_sur
- **Pasos:** Confirmar con cada supervisor y descargar el CSV de Sur.
- **Entrada:** Versión 1.
- **Esperado:** 403, 403 y CSV sin la solicitud 101.
- **Resultado real:** Sur HTTP 403, autor HTTP 403, CSV de Sur sin la solicitud 101 (cumple)
- **Commit:** 1908328

**SQL antes**

```
SELECT id, estado, version FROM solicitud ORDER BY id
  id=101, estado=revision, version=1

SELECT codigo, precio FROM tramo WHERE boleto_id = 4 ORDER BY id
  codigo=T1, precio=90.00
  codigo=T2, precio=140.00

SELECT (SELECT COUNT(*) FROM solicitud_version) versiones, (SELECT COUNT(*) FROM version_detalle) detalles, (SELECT COUNT(*) FROM historial) historial, (SELECT COUNT(*) FROM envio) envios
  versiones=1, detalles=2, historial=1, envios=0
```

**SQL después**

```
SELECT id, estado, version FROM solicitud ORDER BY id
  id=101, estado=revision, version=1

SELECT codigo, precio FROM tramo WHERE boleto_id = 4 ORDER BY id
  codigo=T1, precio=90.00
  codigo=T2, precio=140.00

SELECT (SELECT COUNT(*) FROM solicitud_version) versiones, (SELECT COUNT(*) FROM version_detalle) detalles, (SELECT COUNT(*) FROM historial) historial, (SELECT COUNT(*) FROM envio) envios
  versiones=1, detalles=2, historial=1, envios=0
```

![P04](capturas/P04.png)

![P04_autor](capturas/P04_autor.png)

![P04_sur_csv](capturas/P04_sur_csv.png)

## P05 · Fallo parcial

- **Cuenta:** supervisor_centro
- **Pasos:** Confirmar en un servidor con SIMULAR_FALLO=1; reintentar con la misma clave.
- **Entrada:** clave-P05-0001
- **Esperado:** Primer intento revertido; el reintento cumple P01.
- **Resultado real:** fallo HTTP 500, revertido sí, reintento HTTP 200, total 55.00 (cumple)
- **Commit:** 1908328

**SQL antes**

```
SELECT id, estado, version FROM solicitud ORDER BY id
  id=101, estado=revision, version=1

SELECT codigo, precio FROM tramo WHERE boleto_id = 4 ORDER BY id
  codigo=T1, precio=90.00
  codigo=T2, precio=140.00

SELECT (SELECT COUNT(*) FROM solicitud_version) versiones, (SELECT COUNT(*) FROM version_detalle) detalles, (SELECT COUNT(*) FROM historial) historial, (SELECT COUNT(*) FROM envio) envios
  versiones=1, detalles=2, historial=1, envios=0
```

**SQL después**

```
SELECT id, estado, version FROM solicitud ORDER BY id
  id=101, estado=confirmada, version=2

SELECT codigo, precio FROM tramo WHERE boleto_id = 4 ORDER BY id
  codigo=T1, precio=120.00
  codigo=T2, precio=115.00

SELECT (SELECT COUNT(*) FROM solicitud_version) versiones, (SELECT COUNT(*) FROM version_detalle) detalles, (SELECT COUNT(*) FROM historial) historial, (SELECT COUNT(*) FROM envio) envios
  versiones=2, detalles=4, historial=2, envios=1
```

![P05_fallo](capturas/P05_fallo.png)

![P05](capturas/P05.png)

## P06 · Reenvío

- **Cuenta:** supervisor_centro
- **Pasos:** Confirmar, reenviar igual y reenviar con otro contenido.
- **Entrada:** clave-P06-0001
- **Esperado:** Mismo comprobante; 409 sin escrituras.
- **Resultado real:** reenvío HTTP 200 comprobante 0D6C65F33E, contenido distinto HTTP 409 (cumple)
- **Commit:** 1908328

**SQL antes**

```
SELECT id, estado, version FROM solicitud ORDER BY id
  id=101, estado=revision, version=1

SELECT codigo, precio FROM tramo WHERE boleto_id = 4 ORDER BY id
  codigo=T1, precio=90.00
  codigo=T2, precio=140.00

SELECT (SELECT COUNT(*) FROM solicitud_version) versiones, (SELECT COUNT(*) FROM version_detalle) detalles, (SELECT COUNT(*) FROM historial) historial, (SELECT COUNT(*) FROM envio) envios
  versiones=1, detalles=2, historial=1, envios=0
```

**SQL después**

```
SELECT id, estado, version FROM solicitud ORDER BY id
  id=101, estado=confirmada, version=2

SELECT codigo, precio FROM tramo WHERE boleto_id = 4 ORDER BY id
  codigo=T1, precio=120.00
  codigo=T2, precio=115.00

SELECT (SELECT COUNT(*) FROM solicitud_version) versiones, (SELECT COUNT(*) FROM version_detalle) detalles, (SELECT COUNT(*) FROM historial) historial, (SELECT COUNT(*) FROM envio) envios
  versiones=2, detalles=4, historial=2, envios=1
```

![P06](capturas/P06.png)

![P06_conflicto](capturas/P06_conflicto.png)

## P07 · Concurrencia

- **Cuenta:** supervisor_centro y supervisor2_centro
- **Pasos:** Enviar la versión 1 a la vez con claves distintas.
- **Entrada:** clave-P07-0000 y clave-P07-0001
- **Esperado:** Una confirmación y un 409.
- **Resultado real:** HTTP 200 y 409, 1 confirmación en historial, HTML y CSV con total 55.00 (cumple)
- **Commit:** 1908328

**SQL antes**

```
SELECT id, estado, version FROM solicitud ORDER BY id
  id=101, estado=revision, version=1

SELECT codigo, precio FROM tramo WHERE boleto_id = 4 ORDER BY id
  codigo=T1, precio=90.00
  codigo=T2, precio=140.00

SELECT (SELECT COUNT(*) FROM solicitud_version) versiones, (SELECT COUNT(*) FROM version_detalle) detalles, (SELECT COUNT(*) FROM historial) historial, (SELECT COUNT(*) FROM envio) envios
  versiones=1, detalles=2, historial=1, envios=0
```

**SQL después**

```
SELECT id, estado, version FROM solicitud ORDER BY id
  id=101, estado=confirmada, version=2

SELECT codigo, precio FROM tramo WHERE boleto_id = 4 ORDER BY id
  codigo=T1, precio=120.00
  codigo=T2, precio=115.00

SELECT (SELECT COUNT(*) FROM solicitud_version) versiones, (SELECT COUNT(*) FROM version_detalle) detalles, (SELECT COUNT(*) FROM historial) historial, (SELECT COUNT(*) FROM envio) envios
  versiones=2, detalles=4, historial=2, envios=1
```

![P07_1](capturas/P07_1.png)

![P07_2](capturas/P07_2.png)

![P07_html](capturas/P07_html.png)

![P07_csv](capturas/P07_csv.png)

## F01 · Devolución y corrección

- **Cuenta:** operador_centro y supervisor_centro
- **Pasos:** Registrar el boleto B5, enviar, devolver, corregir, reenviar y confirmar.
- **Entrada:** Cotización 3; motivo: Revisar la tarifa.
- **Esperado:** Cinco versiones conservadas.
- **Resultado real:** HTTP 200, 200, 200, 200, versiones 1 a 5 conservadas (cumple)
- **Commit:** 1908328

**SQL antes**

```
SELECT id, estado, version FROM solicitud ORDER BY id
  id=101, estado=revision, version=1

SELECT codigo, precio FROM tramo WHERE boleto_id = 4 ORDER BY id
  codigo=T1, precio=90.00
  codigo=T2, precio=140.00

SELECT (SELECT COUNT(*) FROM solicitud_version) versiones, (SELECT COUNT(*) FROM version_detalle) detalles, (SELECT COUNT(*) FROM historial) historial, (SELECT COUNT(*) FROM envio) envios
  versiones=1, detalles=2, historial=1, envios=0
```

**SQL después**

```
SELECT id, estado, version FROM solicitud ORDER BY id
  id=101, estado=revision, version=1
  id=102, estado=confirmada, version=5

SELECT codigo, precio FROM tramo WHERE boleto_id = 4 ORDER BY id
  codigo=T1, precio=90.00
  codigo=T2, precio=140.00

SELECT (SELECT COUNT(*) FROM solicitud_version) versiones, (SELECT COUNT(*) FROM version_detalle) detalles, (SELECT COUNT(*) FROM historial) historial, (SELECT COUNT(*) FROM envio) envios
  versiones=6, detalles=7, historial=6, envios=4
```

![F01](capturas/F01.png)
