<?php

class NominaController {
    private $db;
    private $model;

    public function __construct($db) {
        $this->db = $db;
        require_once "models/NominaModel.php";
        $this->model = new NominaModel($this->db);
    }

    private function verificarPermiso(string $permisoRequerido = 'ver_nomina') {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $permisos = $_SESSION['usuario']['permisos'] ?? $_SESSION['permisos'] ?? [];
        $rol = strtolower($_SESSION['usuario']['codigo_rol'] ?? $_SESSION['usuario']['rol'] ?? $_SESSION['rol'] ?? '');

        if (in_array($rol, ['master', 'administrador'], true) || in_array($permisoRequerido, $permisos, true)) {
            return true;
        }

        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || isset($_GET['ajax'])) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'error', 'message' => "Acceso denegado: falta permiso '$permisoRequerido'."]);
            exit;
        }

        http_response_code(403);
        die("Acceso denegado: No cuenta con el permiso '$permisoRequerido' para acceder a este módulo.");
    }

    private function obtenerTasaActual(): float {
        try {
            $st = $this->db->query("SELECT valor FROM tasas_dolar ORDER BY id_tasa DESC LIMIT 1");
            $val = $st ? (float)$st->fetchColumn() : 0;
            return $val > 0 ? $val : 1.00;
        } catch (Throwable $e) {
            return 1.00;
        }
    }

    private function getCedulaSesion(): string {
        return (string)($_SESSION['usuario']['cedula'] ?? $_SESSION['cedula'] ?? 'ADMIN');
    }

    // =========================================================================
    // VISTA PRINCIPAL DE NÓMINA
    // =========================================================================
    public function index() {
        $this->verificarPermiso('ver_nomina');

        $desde        = trim((string)($_GET['desde'] ?? date('Y-m-01')));
        $hasta        = trim((string)($_GET['hasta'] ?? date('Y-m-d')));
        $cedulaFiltro = trim((string)($_GET['trabajador'] ?? ''));

        $tasaActual    = $this->obtenerTasaActual();
        $trabajadores  = $this->model->obtenerTrabajadores();
        $conceptos     = $this->model->obtenerConceptos();
        $actividades   = $this->model->listarActividades($desde, $hasta, $cedulaFiltro);
        $liquidaciones = $this->model->listarLiquidaciones($desde, $hasta, $cedulaFiltro);

        $metodosPago = [];
        try {
            $stM = $this->db->query("SELECT codigo_metodo, nombre, moneda FROM metodos_pago WHERE estado = 1 ORDER BY nombre ASC");
            $metodosPago = $stM ? $stM->fetchAll(PDO::FETCH_OBJ) : [];
        } catch (Throwable $e) {}

        require_once "views/nomina/index.php";
    }

    // =========================================================================
    // GESTIÓN DE CONCEPTOS / TARIFAS / PORCENTAJES
    // =========================================================================
    public function guardarConcepto() {
        $this->verificarPermiso('gestionar_nomina');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?action=nomina");
            exit;
        }

        $datos = [
            'id_concepto'   => (int)($_POST['id_concepto'] ?? 0),
            'nombre'        => trim((string)($_POST['nombre'] ?? '')),
            'tipo_calculo'  => trim((string)($_POST['tipo_calculo'] ?? 'monto_fijo')), // 'monto_fijo' o 'porcentaje'
            'valor_defecto' => (float)($_POST['valor_defecto'] ?? 0),
            'estado'        => isset($_POST['estado']) ? (int)$_POST['estado'] : 1
        ];

        if ($datos['nombre'] === '' || $datos['valor_defecto'] <= 0) {
            $_SESSION['alerta'] = ['tipo' => 'error', 'titulo' => 'Datos inválidos', 'mensaje' => 'Indica el nombre del concepto y un valor mayor a 0.'];
            header("Location: index.php?action=nomina&tab=conceptos");
            exit;
        }

        $ok = $this->model->guardarConcepto($datos);
        $_SESSION['alerta'] = $ok
            ? ['tipo' => 'success', 'titulo' => 'Concepto guardado', 'mensaje' => 'Tarifa actualizada correctamente.']
            : ['tipo' => 'error', 'titulo' => 'Error', 'mensaje' => 'No se pudo guardar el concepto.'];

        header("Location: index.php?action=nomina&tab=conceptos");
        exit;
    }

    // =========================================================================
    // REGISTRAR LABOR / ACTIVIDAD / COMISIÓN REALIZADA
    // =========================================================================
    public function registrarActividad() {
        $this->verificarPermiso('gestionar_nomina');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?action=nomina");
            exit;
        }

        $datos = [
            'cedula_trabajador'    => trim((string)($_POST['cedula_trabajador'] ?? '')),
            'id_concepto'          => trim((string)($_POST['id_concepto'] ?? '')),
            'descripcion_labor'    => trim((string)($_POST['descripcion_labor'] ?? '')),
            'fecha_labor'          => trim((string)($_POST['fecha_labor'] ?? date('Y-m-d'))),
            'cantidad'             => max(0.01, (float)($_POST['cantidad'] ?? 1)),
            'monto_referencia_usd' => max(0, (float)($_POST['monto_referencia_usd'] ?? 0)),
            'porcentaje_aplicado'  => max(0, (float)($_POST['porcentaje_aplicado'] ?? 0)),
            'tarifa_unitaria_usd'  => max(0, (float)($_POST['tarifa_unitaria_usd'] ?? 0)),
            'registrado_por'       => $this->getCedulaSesion()
        ];

        if ($datos['cedula_trabajador'] === '' || $datos['descripcion_labor'] === '') {
            $_SESSION['alerta'] = ['tipo' => 'error', 'titulo' => 'Campos requeridos', 'mensaje' => 'Selecciona un trabajador y describe la actividad realizada.'];
            header("Location: index.php?action=nomina");
            exit;
        }

        $ok = $this->model->registrarActividad($datos);
        $_SESSION['alerta'] = $ok
            ? ['tipo' => 'success', 'titulo' => 'Labor registrada', 'mensaje' => 'Actividad cargada al trabajador correctamente.']
            : ['tipo' => 'error', 'titulo' => 'Error', 'mensaje' => 'No se pudo registrar la actividad.'];

        header("Location: index.php?action=nomina");
        exit;
    }

    public function anularActividad() {
        $this->verificarPermiso('gestionar_nomina');
        $id = (int)($_GET['id'] ?? 0);

        if ($id > 0) {
            $ok = $this->model->anularActividad($id);
            $_SESSION['alerta'] = $ok
                ? ['tipo' => 'success', 'titulo' => 'Anulada', 'mensaje' => 'Actividad pendiente anulada.']
                : ['tipo' => 'error', 'titulo' => 'Error', 'mensaje' => 'No se puede anular una actividad ya liquidada.'];
        }

        header("Location: index.php?action=nomina");
        exit;
    }

    // =========================================================================
    // CONSULTA AJAX DE ACTIVIDADES PENDIENTES PARA LIQUIDACIÓN
    // =========================================================================
    public function pendientesAjax() {
        $this->verificarPermiso('ver_nomina');
        header('Content-Type: application/json; charset=utf-8');

        $cedula = trim((string)($_GET['cedula'] ?? ''));
        $desde  = trim((string)($_GET['desde'] ?? ''));
        $hasta  = trim((string)($_GET['hasta'] ?? ''));

        if ($cedula === '') {
            echo json_encode(['status' => 'error', 'message' => 'Cédula requerida']);
            exit;
        }

        $pendientes = $this->model->obtenerPendientesPorTrabajador($cedula, $desde, $hasta);
        $totalUsd   = array_reduce($pendientes, fn($c, $i) => $c + (float)$i->subtotal_usd, 0.0);

        echo json_encode([
            'status'      => 'ok',
            'actividades' => $pendientes,
            'total_usd'   => round($totalUsd, 2),
            'tasa_actual' => $this->obtenerTasaActual()
        ]);
        exit;
    }

    // =========================================================================
    // PROCESAR LIQUIDACIÓN DE PAGO (USD, BS O MIXTO)
    // =========================================================================
    public function procesarLiquidacion() {
        $this->verificarPermiso('gestionar_nomina');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?action=nomina");
            exit;
        }

        $idsActividades = array_map('intval', (array)($_POST['actividades_ids'] ?? []));

        $asignaciones = max(0, (float)($_POST['total_asignaciones_usd'] ?? 0));
        $bonos        = max(0, (float)($_POST['bonos_usd'] ?? 0));
        $deducciones  = max(0, (float)($_POST['deducciones_usd'] ?? 0));
        $netoUsd      = round(($asignaciones + $bonos) - $deducciones, 2);

        $tasa         = max(0.01, (float)($_POST['tasa_cambio'] ?? $this->obtenerTasaActual()));
        $pagadoUsd    = max(0, (float)($_POST['pagado_usd'] ?? 0));
        $pagadoBs     = max(0, (float)($_POST['pagado_bs'] ?? 0));

        if (empty($_POST['cedula_trabajador']) || $netoUsd <= 0) {
            $_SESSION['alerta'] = ['tipo' => 'error', 'titulo' => 'Monto inválido', 'mensaje' => 'El neto a pagar debe ser mayor a $0,00.'];
            header("Location: index.php?action=nomina");
            exit;
        }

        $datos = [
            'cedula_trabajador'      => trim((string)$_POST['cedula_trabajador']),
            'periodo_inicio'         => trim((string)($_POST['periodo_inicio'] ?? date('Y-m-01'))),
            'periodo_fin'            => trim((string)($_POST['periodo_fin'] ?? date('Y-m-d'))),
            'total_asignaciones_usd' => $asignaciones,
            'bonos_usd'              => $bonos,
            'deducciones_usd'        => $deducciones,
            'nota_deducciones'       => trim((string)($_POST['nota_deducciones'] ?? '')),
            'neto_pagar_usd'         => $netoUsd,
            'tasa_cambio'            => $tasa,
            'pagado_usd'             => $pagadoUsd,
            'metodo_usd'             => $pagadoUsd > 0 ? trim((string)($_POST['metodo_usd'] ?? 'efectivo_usd')) : null,
            'referencia_usd'         => $pagadoUsd > 0 ? trim((string)($_POST['referencia_usd'] ?? '')) : null,
            'pagado_bs'              => $pagadoBs,
            'metodo_bs'              => $pagadoBs > 0 ? trim((string)($_POST['metodo_bs'] ?? 'pago_movil')) : null,
            'banco_bs'               => $pagadoBs > 0 ? trim((string)($_POST['banco_bs'] ?? '')) : null,
            'referencia_bs'          => $pagadoBs > 0 ? trim((string)($_POST['referencia_bs'] ?? '')) : null,
            'observaciones'          => trim((string)($_POST['observaciones'] ?? '')),
            'procesado_por'          => $this->getCedulaSesion()
        ];

        $res = $this->model->procesarLiquidacion($datos, $idsActividades);

        if ($res['ok']) {
            $_SESSION['alerta'] = [
                'tipo'    => 'success',
                'titulo'  => '¡Liquidación Procesada!',
                'mensaje' => 'Recibo ' . $res['codigo_recibo'] . ' registrado por $ ' . number_format($netoUsd, 2, ',', '.')
            ];
        } else {
            $_SESSION['alerta'] = [
                'tipo'    => 'error',
                'titulo'  => 'Error al liquidar',
                'mensaje' => $res['error'] ?? 'Ocurrió un error inesperado.'
            ];
        }

        header("Location: index.php?action=nomina&tab=liquidaciones");
        exit;
    }

    // =========================================================================
    // COMPROBANTE / RECIBO DE PAGO IMPRIMIBLE
    // =========================================================================
    public function recibo() {
        $this->verificarPermiso('ver_nomina');
        $id = (int)($_GET['id'] ?? 0);

        if ($id <= 0) die("Recibo inválido.");

        $recibo = $this->model->obtenerDetalleRecibo($id);
        if (!$recibo) die("El recibo solicitado no existe.");

        require_once "views/nomina/recibo.php";
    }
}