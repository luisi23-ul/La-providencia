<?php

class NominaModel {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function obtenerTrabajadores() {
        $sql = "SELECT cedula, CONCAT(nombre, ' ', apellido) AS nombre_completo, codigo_rol, telefono 
                FROM usuarios 
                WHERE estado = 1 AND cedula NOT IN ('SIN_USUARIO', 'raiz')
                ORDER BY nombre ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_OBJ);
    }

    public function obtenerConceptos() {
        $sql = "SELECT * FROM nomina_conceptos WHERE estado = 1 ORDER BY nombre ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_OBJ);
    }

    public function registrarActividad($datos) {
        $cantidad = (float)$datos['cantidad'];
        $base     = (float)$datos['monto_referencia_usd'];
        $porc     = (float)$datos['porcentaje_aplicado'];
        $tarifa   = (float)$datos['tarifa_unitaria_usd'];

        // Si se aplica porcentaje sobre un monto base (ej. 15% de un servicio de $100)
        if ($porc > 0 && $base > 0) {
            $subtotal = round(($base * ($porc / 100)) * $cantidad, 2);
        } else {
            $subtotal = round($tarifa * $cantidad, 2);
        }

        $sql = "INSERT INTO nomina_actividades 
                (cedula_trabajador, id_concepto, descripcion_labor, fecha_labor, cantidad, 
                 monto_referencia_usd, porcentaje_aplicado, tarifa_unitaria_usd, subtotal_usd, registrado_por)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $datos['cedula_trabajador'],
            !empty($datos['id_concepto']) ? $datos['id_concepto'] : null,
            $datos['descripcion_labor'],
            $datos['fecha_labor'],
            $cantidad,
            $base,
            $porc,
            $tarifa,
            $subtotal,
            $datos['registrado_por']
        ]);
    }

    public function obtenerPendientesPorTrabajador($cedula, $desde = null, $hasta = null) {
        $where = ["na.cedula_trabajador = ?", "na.estado = 'pendiente'"];
        $params = [$cedula];

        if (!empty($desde)) {
            $where[] = "na.fecha_labor >= ?";
            $params[] = $desde;
        }
        if (!empty($hasta)) {
            $where[] = "na.fecha_labor <= ?";
            $params[] = $hasta;
        }

        $sql = "SELECT na.*, COALESCE(nc.nombre, 'Personalizado') AS concepto_nombre
                FROM nomina_actividades na
                LEFT JOIN nomina_conceptos nc ON na.id_concepto = nc.id_concepto
                WHERE " . implode(' AND ', $where) . "
                ORDER BY na.fecha_labor ASC, na.id_actividad ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    public function procesarLiquidacion($datos, $idsActividades) {
        try {
            $this->db->beginTransaction();

            // Generar correlativo NOM-000001
            $lastId = (int)$this->db->query("SELECT COALESCE(MAX(id_liquidacion), 0) FROM nomina_liquidaciones")->fetchColumn();
            $codigoRecibo = 'NOM-' . str_pad($lastId + 1, 6, '0', STR_PAD_LEFT);

            $tasa = (float)$datos['tasa_cambio'];
            $netoUsd = (float)$datos['neto_pagar_usd'];
            $netoBs  = round($netoUsd * $tasa, 2);

            $sql = "INSERT INTO nomina_liquidaciones 
                    (codigo_recibo, cedula_trabajador, periodo_inicio, periodo_fin, fecha_pago,
                     total_asignaciones_usd, bonos_usd, deducciones_usd, nota_deducciones,
                     neto_pagar_usd, tasa_cambio, neto_pagar_bs,
                     pagado_usd, metodo_usd, referencia_usd,
                     pagado_bs, metodo_bs, banco_bs, referencia_bs,
                     observaciones, procesado_por)
                    VALUES (?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                $codigoRecibo,
                $datos['cedula_trabajador'],
                $datos['periodo_inicio'],
                $datos['periodo_fin'],
                $datos['total_asignaciones_usd'],
                $datos['bonos_usd'],
                $datos['deducciones_usd'],
                $datos['nota_deducciones'] ?? '',
                $netoUsd,
                $tasa,
                $netoBs,
                $datos['pagado_usd'],
                $datos['metodo_usd'] ?? null,
                $datos['referencia_usd'] ?? null,
                $datos['pagado_bs'],
                $datos['metodo_bs'] ?? null,
                $datos['banco_bs'] ?? null,
                $datos['referencia_bs'] ?? null,
                $datos['observaciones'] ?? '',
                $datos['procesado_por']
            ]);

            $idLiquidacion = $this->db->lastInsertId();

            // Marcar actividades como liquidadas
            if (!empty($idsActividades)) {
                $placeholders = implode(',', array_fill(0, count($idsActividades), '?'));
                $sqlUpd = "UPDATE nomina_actividades 
                           SET estado = 'liquidado', id_liquidacion = ? 
                           WHERE id_actividad IN ($placeholders) AND cedula_trabajador = ?";
                $paramsUpd = array_merge([$idLiquidacion], $idsActividades, [$datos['cedula_trabajador']]);
                $this->db->prepare($sqlUpd)->execute($paramsUpd);
            }

            $this->db->commit();
            return ['ok' => true, 'id_liquidacion' => $idLiquidacion, 'codigo_recibo' => $codigoRecibo];
        } catch (Throwable $e) {
            $this->db->rollBack();
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function guardarConcepto($datos) {
        if (!empty($datos['id_concepto'])) {$sql = "UPDATE nomina_conceptos SET nombre = ?, tipo_calculo = ?, valor_defecto = ?, estado = ? WHERE id_concepto = ?";
            return $this->db->prepare($sql)->execute([$datos['nombre'],
                $datos['tipo_calculo'],$datos['valor_defecto'],
                $datos['estado'] ?? 1,$datos['id_concepto']
            ]);
        }
        $sql = "INSERT INTO nomina_conceptos (nombre, tipo_calculo, valor_defecto, estado) VALUES (?, ?, ?, 1)";
        return $this->db->prepare($sql)->execute([$datos['nombre'],
            $datos['tipo_calculo'],$datos['valor_defecto']
        ]);
    }

    public function anularActividad($idActividad) {$sql = "UPDATE nomina_actividades SET estado = 'anulado' WHERE id_actividad = ? AND estado = 'pendiente'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idActividad]);
        return $stmt->rowCount() > 0;
    }

    public function listarActividades($desde,$hasta, $cedula = '') {$where = ["na.fecha_labor BETWEEN ? AND ?"];
        $params = [$desde,$hasta];

        if ($cedula !== '') {$where[] = "na.cedula_trabajador = ?";
            $params[] =$cedula;
        }

        $sql = "SELECT na.*, 
                       CONCAT(u.nombre, ' ', u.apellido) AS trabajador_nombre,
                       COALESCE(nc.nombre, 'Personalizado') AS concepto_nombre
                FROM nomina_actividades na
                INNER JOIN usuarios u ON na.cedula_trabajador = u.cedula
                LEFT JOIN nomina_conceptos nc ON na.id_concepto = nc.id_concepto
                WHERE " . implode(' AND ', $where) . "
                ORDER BY na.fecha_labor DESC, na.id_actividad DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    public function listarLiquidaciones($desde,$hasta, $cedula = '') {$where = ["DATE(nl.fecha_pago) BETWEEN ? AND ?"];
        $params = [$desde,$hasta];

        if ($cedula !== '') {$where[] = "nl.cedula_trabajador = ?";
            $params[] =$cedula;
        }

        $sql = "SELECT nl.*, CONCAT(u.nombre, ' ', u.apellido) AS trabajador_nombre
                FROM nomina_liquidaciones nl
                INNER JOIN usuarios u ON nl.cedula_trabajador = u.cedula
                WHERE " . implode(' AND ', $where) . "
                ORDER BY nl.id_liquidacion DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    public function obtenerDetalleRecibo($idLiquidacion) {$sql = "SELECT nl.*, 
                       CONCAT(u.nombre, ' ', u.apellido) AS trabajador_nombre,
                       u.telefono AS trabajador_telefono,
                       u.codigo_rol AS trabajador_cargo,
                       CONCAT(up.nombre, ' ', up.apellido) AS pagado_por_nombre
                FROM nomina_liquidaciones nl
                INNER JOIN usuarios u ON nl.cedula_trabajador = u.cedula
                LEFT JOIN usuarios up ON nl.procesado_por = up.cedula
                WHERE nl.id_liquidacion = ? LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idLiquidacion]);
        $recibo =$stmt->fetch(PDO::FETCH_OBJ);

        if (!$recibo) return null;

        $stAct =$this->db->prepare("
            SELECT na.*, COALESCE(nc.nombre, 'Personalizado') AS concepto_nombre
            FROM nomina_actividades na
            LEFT JOIN nomina_conceptos nc ON na.id_concepto = nc.id_concepto
            WHERE na.id_liquidacion = ?
            ORDER BY na.fecha_labor ASC
        ");
        $stAct->execute([$idLiquidacion]);
        $recibo->actividades =$stAct->fetchAll(PDO::FETCH_OBJ);

        return $recibo;
    }
}

