INSERT INTO sede VALUES (1,'Centro'),(2,'Sur');

INSERT INTO usuario (id,cuenta,clave_hash,rol,sede_id) VALUES
(1,'operador_centro','$2y$10$ijWADffJSFzEiuQBPSAnDeTCyV31dCQFloqqVCcjdrHychsXAUatu','operador',1),
(2,'supervisor_centro','$2y$10$ijWADffJSFzEiuQBPSAnDeTCyV31dCQFloqqVCcjdrHychsXAUatu','supervisor',1),
(3,'supervisor2_centro','$2y$10$ijWADffJSFzEiuQBPSAnDeTCyV31dCQFloqqVCcjdrHychsXAUatu','supervisor',1),
(4,'supervisor_sur','$2y$10$ijWADffJSFzEiuQBPSAnDeTCyV31dCQFloqqVCcjdrHychsXAUatu','supervisor',2),
(5,'auditor_centro','$2y$10$ijWADffJSFzEiuQBPSAnDeTCyV31dCQFloqqVCcjdrHychsXAUatu','auditor',1),
(6,'auditor_sur','$2y$10$ijWADffJSFzEiuQBPSAnDeTCyV31dCQFloqqVCcjdrHychsXAUatu','auditor',2);

INSERT INTO boleto VALUES (4,'B4',1),(5,'B5',1);
INSERT INTO tramo VALUES (1,4,'T1',90),(2,4,'T2',140),(3,5,'T1',200);
INSERT INTO cotizacion VALUES
(1,1,120,NOW() + INTERVAL 30 DAY),
(2,2,115,NOW() + INTERVAL 30 DAY),
(3,3,230,NOW() + INTERVAL 30 DAY);

INSERT INTO solicitud VALUES (101,4,1,'revision',1);
INSERT INTO solicitud_version VALUES (1,101,1,'revision',25,55,NOW());
INSERT INTO version_detalle (version_id,tramo_id,cotizacion_id,precio_anterior,precio_nuevo,diferencia) VALUES
(1,1,1,90,120,30),(1,2,2,140,115,0);
INSERT INTO historial (solicitud_id,version,accion,usuario_id,motivo,fecha) VALUES (101,1,'enviar',1,NULL,NOW());
