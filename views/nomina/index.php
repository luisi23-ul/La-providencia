<?php
$menu = 'nomina';
$tituloPagina = 'Nómina y Comisiones';
$panelMaster = true;

include __DIR__ . '/../admin/_abrir.php';

$tabActiva = $_GET['tab'] ?? 'actividades';
$totalPendienteGlobal = 0;
foreach ($actividades as $act) {
    if ($act->estado === 'pendiente') {
        $totalPendienteGlobal += (float)$act->subtotal_usd;
    }
}
$totalPagadoPeriodo = 0;
foreach ($liquidaciones as $liq) {
    $totalPagadoPeriodo += (float)$liq->neto_pagar_usd;
}
?>

<style>
  .nom-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 18px; border-bottom: 1px solid #e2ddd5; padding-bottom: 10px; }
  .nom-tab { padding: 8px 16px; border-radius: 8px; border: 1px solid #dcd6cc; background: #fff; color: #333; font-weight: 600; cursor: pointer; font-size: 13.5px; transition: .15s; }
  .nom-tab.activo { background: #5a3e28; color: #fff; border-color: #5a3e28; }
  .nom-panel { display: none; }
  .nom-panel.activo { display: block; }
  .nom-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
  .nom-grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
  .nom-grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; }
  @media (max-width: 900px) { .nom-grid-2, .nom-grid-3, .nom-grid-4 { grid-template-columns: 1fr; } }
  .campo { display: flex; flex-direction: column; gap: 4px; margin-bottom: 12px; }
  .campo label { font-size: 12.5px; font-weight: 600; color: #444; }
  .campo input, .campo select { padding: 8px 10px; border: 1px solid #d5cfc6; border-radius: 6px; font-size: 13.5px; background: #fff; }
  .campo input[readonly] { background: #f4f1ea; font-weight: 700; }
  .badge-est { padding: 3px 9px; border-radius: 12px; font-size: 11.5px; font-weight: 700; display: inline-block; }
  .badge-pend { background: #fff3cd; color: #856404; }
  .badge-pag { background: #d4edda; color: #155724; }
  .badge-anu { background: #f8d7da; color: #721c24; }
  .resumen-box { background: #faf8f5; border: 1px solid #e5dfd5; border-radius: 8px; padding: 14px; }
  .modal-fondo { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 999; align-items: center; justify-content: center; padding: 15px; }
  .modal-fondo.abierto { display: flex; }
  .modal-caja { background: #fff; border-radius: 12px; max-width: 680px; width: 100%; padding: 22px; box-shadow: 0 10px 30px rgba(0,0,0,.2); }
</style>

<section class="contenido">
  <header class="cab">
    <div class="cab-txt">
      <small>Panel Master · Gestión de Personal</small>
      <h2>Control de Nómina y Comisiones</h2>
    </div>
    <div class="cab-acc" style="display:flex; gap:10px; align-items:center;">
      <div style="background:#fff; border:1px solid #e2ddd5; padding:6px 14px; border-radius:8px; text-align:right;">
        <small style="display:block; font-size:11px; color:#666;">TASA REFERENCIAL</small>
        <strong style="color:#1b6e32; font-size:15px;">Bs <?= number_format($tasaActual, 2, ',', '.') ?></strong>
      </div>
      <button type="button" class="btn btn-ir-admin" onclick="abrirModalActividad()" style="background:#5a3e28; color:#fff; border:none; cursor:pointer;">
        <svg class="i"><use href="#i-dolar"/></svg> + Cargar Labor / Servicio
      </button>
    </div>
  </header>

  <!-- Indicadores KPI -->
  <section class="mini-kpis" aria-label="Indicadores de Nómina">
    <div class="mk-ambar">
      <span class="mk-ic"><svg class="i"><use href="#i-historial"/></svg></span>
      <span>Por liquidar (período)</span>
      <b><?= $usd($totalPendienteGlobal) ?></b>
      <small><?= $bs($totalPendienteGlobal) ?></small>
    </div>
    <div>
      <span class="mk-ic"><svg class="i"><use href="#i-check"/></svg></span>
      <span>Pagado en nómina</span>
      <b><?= $usd($totalPagadoPeriodo) ?></b>
      <small><?= count($liquidaciones) ?> recibos emitidos</small>
    </div>
    <div class="mk-claro">
      <span class="mk-ic"><svg class="i"><use href="#i-usuarios"/></svg></span>
      <span>Personal activo</span>
      <b><?= count($trabajadores) ?></b>
      <small><?= count($conceptos) ?> tarifas configuradas</small>
    </div>
    <div class="mk-oscuro">
      <span class="mk-ic"><svg class="i"><use href="#i-dolar"/></svg></span>
      <span>Tasa del sistema</span>
      <b>Bs <?= number_format($tasaActual, 2, ',', '.') ?></b>
      <small>Base para pagos en Bs</small>
    </div>
  </section>

  <!-- Barra de Filtros -->
  <section class="caja" style="margin-bottom: 18px;">
    <form method="GET" action="index.php" class="nom-grid-4" style="align-items: end; padding: 14px;">
      <input type="hidden" name="action" value="nomina">
      <input type="hidden" name="tab" id="inputTabActual" value="<?= $e($tabActiva) ?>">
      <div class="campo" style="margin:0;">
        <label>Desde</label>
        <input type="date" name="desde" value="<?= $e($desde) ?>">
      </div>
      <div class="campo" style="margin:0;">
        <label>Hasta</label>
        <input type="date" name="hasta" value="<?= $e($hasta) ?>">
      </div>
      <div class="campo" style="margin:0;">
        <label>Trabajador</label>
        <select name="trabajador">
          <option value="">-- Todos los trabajadores --</option>
          <?php foreach ($trabajadores as $tr): ?>
            <option value="<?= $e($tr->cedula) ?>" <?= $cedulaFiltro === $tr->cedula ? 'selected' : '' ?>>
              <?= $e($tr->nombre_completo) ?> (<?= $e($tr->cedula) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="display:flex; gap:8px;">
        <button type="submit" class="btn" style="background:#2c2520; color:#fff; width:100%; justify-content:center;">Filtrar</button>
        <a href="index.php?action=nomina" class="btn" style="background:#eee; color:#333;">Limpiar</a>
      </div>
    </form>
  </section>

  <!-- Pestañas -->
  <div class="nom-tabs">
    <button type="button" class="nom-tab <?= $tabActiva === 'actividades' ? 'activo' : '' ?>" onclick="cambiarTab('actividades', this)">1. Labores y Servicios Realizados</button>
    <button type="button" class="nom-tab <?= $tabActiva === 'liquidar' ? 'activo' : '' ?>" onclick="cambiarTab('liquidar', this)">2. Liquidar / Pagar Trabajador</button>
    <button type="button" class="nom-tab <?= $tabActiva === 'liquidaciones' ? 'activo' : '' ?>" onclick="cambiarTab('liquidaciones', this)">3. Historial de Pagos (Recibos)</button>
    <button type="button" class="nom-tab <?= $tabActiva === 'conceptos' ? 'activo' : '' ?>" onclick="cambiarTab('conceptos', this)">4. Tarifas y Porcentajes</button>
  </div>

  <!-- ===================================================================== -->
  <!-- TAB 1: LABORES REALIZADAS                                             -->
  <!-- ===================================================================== -->
  <div id="panel-actividades" class="nom-panel <?= $tabActiva === 'actividades' ? 'activo' : '' ?>">
    <section class="caja">
      <div class="tabla-wrap" style="overflow-x:auto;">
        <table class="tabla" style="width:100%; border-collapse:collapse;">
          <thead>
            <tr>
              <th>Fecha</th>
              <th>Trabajador</th>
              <th>Concepto / Labor Realizada</th>
              <th style="text-align:center;">Cant.</th>
              <th style="text-align:right;">Cálculo</th>
              <th style="text-align:right;">Subtotal $</th>
              <th style="text-align:right;">Ref. Bs</th>
              <th style="text-align:center;">Estado</th>
              <th style="text-align:center;">Acción</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($actividades)): ?>
              <tr><td colspan="9" style="text-align:center; padding:25px; color:#777;">No hay actividades registradas en este rango de fechas.</td></tr>
            <?php else: ?>
              <?php foreach ($actividades as $a): ?>
                <tr>
                  <td><?= date('d/m/Y', strtotime($a->fecha_labor)) ?></td>
                  <td><strong><?= $e($a->trabajador_nombre) ?></strong></td>
                  <td>
                    <span style="font-size:11px; background:#efeae2; padding:2px 7px; border-radius:4px; font-weight:600;"><?= $e($a->concepto_nombre) ?></span>
                    <div style="font-size:12.5px; color:#555; margin-top:3px;"><?= $e($a->descripcion_labor) ?></div>
                  </td>
                  <td style="text-align:center;"><?= number_format($a->cantidad, 2, ',', '.') ?></td>
                  <td style="text-align:right; font-size:12.5px;">
                    <?php if ($a->porcentaje_aplicado > 0): ?>
                      <strong style="color:#0d6efd;"><?= number_format($a->porcentaje_aplicado, 2, ',', '.') ?>%</strong> sobre $<?= number_format($a->monto_base_referencia, 2, ',', '.') ?>
                    <?php else: ?>
                      $<?= number_format($a->tarifa_unitaria_usd, 2, ',', '.') ?> c/u
                    <?php endif; ?>
                  </td>
                  <td style="text-align:right; font-weight:700;">$ <?= number_format($a->subtotal_usd, 2, ',', '.') ?></td>
                  <td style="text-align:right; color:#666; font-size:12.5px;">Bs <?= number_format($a->subtotal_usd * $tasaActual, 2, ',', '.') ?></td>
                  <td style="text-align:center;">
                    <?php if ($a->estado === 'pendiente'): ?>
                      <span class="badge-est badge-pend">Pendiente</span>
                    <?php elseif ($a->estado === 'liquidado'): ?>
                      <span class="badge-est badge-pag">Pagado</span>
                    <?php else: ?>
                      <span class="badge-est badge-anu">Anulado</span>
                    <?php endif; ?>
                  </td>
                  <td style="text-align:center;">
                    <?php if ($a->estado === 'pendiente'): ?>
                      <a href="index.php?action=nomina_anular_actividad&id=<?= (int)$a->id_actividad ?>" onclick="return confirm('¿Anular este registro pendiente?')" style="color:#c0392b; font-weight:600; font-size:12.5px;">Anular</a>
                    <?php else: ?>
                      -
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>

  <!-- ===================================================================== -->
  <!-- TAB 2: LIQUIDAR Y PAGAR                                               -->
  <!-- ===================================================================== -->
  <div id="panel-liquidar" class="nom-panel <?= $tabActiva === 'liquidar' ? 'activo' : '' ?>">
    <form method="POST" action="index.php?action=nomina_procesar_liquidacion" class="caja" style="padding:18px;">
      <h3 style="margin-top:0; margin-bottom:14px;">Generar Liquidación y Pago</h3>

      <div class="resumen-box nom-grid-4" style="align-items:end; margin-bottom:18px;">
        <div class="campo" style="margin:0;">
          <label>1. Seleccionar Trabajador *</label>
          <select name="cedula_trabajador" id="liq_trabajador" required>
            <option value="">-- Elige un trabajador --</option>
            <?php foreach ($trabajadores as $tr): ?>
              <option value="<?= $e($tr->cedula) ?>"><?= $e($tr->nombre_completo) ?> (<?= $e($tr->codigo_rol) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="campo" style="margin:0;">
          <label>Período Desde</label>
          <input type="date" name="periodo_inicio" id="liq_desde" value="<?= $e($desde) ?>">
        </div>
        <div class="campo" style="margin:0;">
          <label>Período Hasta</label>
          <input type="date" name="periodo_fin" id="liq_hasta" value="<?= $e($hasta) ?>">
        </div>
        <div>
          <button type="button" id="btnCargarPendientes" class="btn" style="background:#5a3e28; color:#fff; width:100%; justify-content:center;">Buscar Pendientes</button>
        </div>
      </div>

      <!-- Labores pendientes cargadas por AJAX -->
      <div id="contenedorPendientes" style="display:none; margin-bottom:18px;">
        <h4 style="margin:0 0 8px;">2. Labores pendientes por incluir en este pago:</h4>
        <div style="border:1px solid #e2ddd5; border-radius:8px; overflow:hidden;">
          <table class="tabla" style="width:100%;">
            <thead>
              <tr>
                <th style="width:40px; text-align:center;"><input type="checkbox" id="checkAllAct" checked></th>
                <th>Fecha</th>
                <th>Concepto / Descripción</th>
                <th style="text-align:right;">Subtotal $</th>
              </tr>
            </thead>
            <tbody id="tablaPendientesBody"></tbody>
          </table>
        </div>
      </div>

      <div class="nom-grid-2">
        <!-- Columna Izquierda: Totales -->
        <div class="resumen-box">
          <h4 style="margin:0 0 12px; border-bottom:1px solid #dcd6cc; padding-bottom:6px;">3. Cálculo del Neto a Pagar (USD)</h4>
          <div class="campo">
            <label>Total Labores Seleccionadas ($):</label>
            <input type="number" step="0.01" name="total_asignaciones_usd" id="liq_asignaciones" value="0.00" readonly>
          </div>
          <div class="nom-grid-2">
            <div class="campo">
              <label>+ Bonos / Adicionales ($):</label>
              <input type="number" step="0.01" min="0" name="bonos_usd" id="liq_bonos" value="0.00">
            </div>
            <div class="campo">
              <label>- Adelantos / Deducciones ($):</label>
              <input type="number" step="0.01" min="0" name="deducciones_usd" id="liq_deducciones" value="0.00">
            </div>
          </div>
          <div class="campo">
            <label>Nota de bono o deducción (opcional):</label>
            <input type="text" name="nota_deducciones" placeholder="Ej. Bono puntualidad / Adelanto efectivo">
          </div>
          <div style="background:#5a3e28; color:#fff; padding:12px 15px; border-radius:8px; display:flex; justify-content:space-between; align-items:center;">
            <strong>NETO TOTAL A PAGAR:</strong>
            <div style="text-align:right;">
              <div id="lblNetoUsd" style="font-size:20px; font-weight:700;">$ 0,00</div>
              <small id="lblNetoBs">Bs 0,00</small>
            </div>
          </div>
        </div>

        <!-- Columna Derecha: Forma de Pago -->
        <div class="resumen-box" style="background:#fff;">
          <h4 style="margin:0 0 12px; border-bottom:1px solid #dcd6cc; padding-bottom:6px;">4. Modalidad y Tasa de Cancelación</h4>
          <div class="nom-grid-2">
            <div class="campo">
              <label>Tasa de Cambio (Bs/$) *</label>
              <input type="number" step="0.0001" min="0.01" name="tasa_cambio" id="liq_tasa" value="<?= $tasaActual ?>" required>
            </div>
            <div class="campo">
              <label>¿Cómo deseas cancelar?</label>
              <select id="liq_modalidad">
                <option value="USD">100% en Dólares ($)</option>
                <option value="BS">100% en Bolívares (Bs)</option>
                <option value="MIXTO">Pago Mixto ($ + Bs)</option>
              </select>
            </div>
          </div>

          <div id="bloquePagoUsd" class="resumen-box" style="margin-bottom:10px; padding:10px;">
            <div class="nom-grid-3">
              <div class="campo" style="margin:0;">
                <label>Monto en $</label>
                <input type="number" step="0.01" min="0" name="pagado_usd" id="liq_pagado_usd" value="0.00">
              </div>
              <div class="campo" style="margin:0;">
                <label>Método $</label>
                <select name="metodo_usd">
                  <option value="efectivo_usd">Efectivo $</option>
                  <option value="zelle">Zelle</option>
                  <option value="binance">Binance / USDT</option>
                </select>
              </div>
              <div class="campo" style="margin:0;">
                <label>Referencia $</label>
                <input type="text" name="referencia_usd" placeholder="Opcional">
              </div>
            </div>
          </div>

          <div id="bloquePagoBs" class="resumen-box" style="display:none; margin-bottom:10px; padding:10px;">
            <div class="nom-grid-3">
              <div class="campo" style="margin:0;">
                <label>Monto en Bs</label>
                <input type="number" step="0.01" min="0" name="pagado_bs" id="liq_pagado_bs" value="0.00">
              </div>
              <div class="campo" style="margin:0;">
                <label>Método Bs</label>
                <select name="metodo_bs">
                  <option value="pago_movil">Pago Móvil</option>
                  <option value="transferencia">Transferencia</option>
                  <option value="efectivo_bs">Efectivo Bs</option>
                </select>
              </div>
              <div class="campo" style="margin:0;">
                <label>Ref. / Banco</label>
                <input type="text" name="referencia_bs" placeholder="N° Referencia">
              </div>
            </div>
          </div>

          <div class="campo">
            <label>Observaciones del recibo</label>
            <input type="text" name="observaciones" placeholder="Ej. Cancelación de semana...">
          </div>

          <button type="submit" class="btn" style="background:#1b6e32; color:#fff; width:100%; justify-content:center; padding:11px; font-weight:700;">
            Procesar Pago y Emitir Recibo
          </button>
        </div>
      </div>
    </form>
  </div>

  <!-- ===================================================================== -->
  <!-- TAB 3: HISTORIAL DE LIQUIDACIONES                                     -->
  <!-- ===================================================================== -->
  <div id="panel-liquidaciones" class="nom-panel <?= $tabActiva === 'liquidaciones' ? 'activo' : '' ?>">
    <section class="caja">
      <div class="tabla-wrap" style="overflow-x:auto;">
        <table class="tabla" style="width:100%;">
          <thead>
            <tr>
              <th>Recibo</th>
              <th>Fecha Pago</th>
              <th>Trabajador</th>
              <th>Período</th>
              <th style="text-align:right;">Neto $</th>
              <th style="text-align:right;">Tasa</th>
              <th>Detalle Cancelado</th>
              <th style="text-align:center;">Comprobante</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($liquidaciones)): ?>
              <tr><td colspan="8" style="text-align:center; padding:25px; color:#777;">No se han emitido pagos de nómina en este período.</td></tr>
            <?php else: ?>
              <?php foreach ($liquidaciones as $l): ?>
                <tr>
                  <td><strong><?= $e($l->codigo_recibo) ?></strong></td>
                  <td><?= date('d/m/Y H:i', strtotime($l->fecha_pago)) ?></td>
                  <td><?= $e($l->trabajador_nombre) ?></td>
                  <td style="font-size:12.5px;"><?= date('d/m', strtotime($l->periodo_inicio)) ?> al <?= date('d/m/Y', strtotime($l->periodo_fin)) ?></td>
                  <td style="text-align:right; font-weight:700;">$ <?= number_format($l->neto_pagar_usd, 2, ',', '.') ?></td>
                  <td style="text-align:right; font-size:12.5px;">Bs <?= number_format($l->tasa_cambio, 2, ',', '.') ?></td>
                  <td style="font-size:12px;">
                    <?php if ($l->pagado_usd > 0): ?>
                      <span class="badge-est badge-pag">$ <?= number_format($l->pagado_usd, 2, ',', '.') ?> (<?= $e($l->metodo_usd) ?>)</span>
                    <?php endif; ?>
                    <?php if ($l->pagado_bs > 0): ?>
                      <span class="badge-est badge-pend">Bs <?= number_format($l->pagado_bs, 2, ',', '.') ?> (<?= $e($l->metodo_bs) ?>)</span>
                    <?php endif; ?>
                  </td>
                  <td style="text-align:center;">
                    <a href="index.php?action=nomina_recibo&id=<?= (int)$l->id_liquidacion ?>" target="_blank" class="btn" style="padding:5px 10px; font-size:12px; background:#2c2520; color:#fff;">Imprimir Recibo</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>

  <!-- ===================================================================== -->
  <!-- TAB 4: CONCEPTOS, TARIFAS FIJAS Y PORCENTAJES                         -->
  <!-- ===================================================================== -->
  <div id="panel-conceptos" class="nom-panel <?= $tabActiva === 'conceptos' ? 'activo' : '' ?>">
    <div class="nom-grid-2">
      <form method="POST" action="index.php?action=nomina_guardar_concepto" class="caja" style="padding:18px;">
        <h3 style="margin-top:0;">Nuevo Concepto / Tarifa</h3>
        <div class="campo">
          <label>Nombre del Servicio o Labor *</label>
          <input type="text" name="nombre" placeholder="Ej. Comisión por venta / Confección" required>
        </div>
        <div class="campo">
          <label>Tipo de Cálculo *</label>
          <select name="tipo_calculo">
            <option value="monto_fijo">Monto Fijo por Unidad/Servicio ($)</option>
            <option value="porcentaje">Porcentaje sobre Monto Base (%)</option>
          </select>
        </div>
        <div class="campo">
          <label>Valor ($ o %) *</label>
          <input type="number" step="0.01" min="0.01" name="valor_defecto" placeholder="0.00" required>
        </div>
        <button type="submit" class="btn" style="background:#5a3e28; color:#fff; width:100%; justify-content:center;">Guardar Concepto</button>
      </form>

      <section class="caja">
        <div class="tabla-wrap">
          <table class="tabla" style="width:100%;">
            <thead>
              <tr>
                <th>Concepto / Servicio</th>
                <th>Modalidad</th>
                <th style="text-align:right;">Tarifa / %</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($conceptos)): ?>
                <tr><td colspan="3" style="text-align:center; padding:20px; color:#777;">Aún no has creado tarifas predefinidas.</td></tr>
              <?php else: ?>
                <?php foreach ($conceptos as $c): ?>
                  <tr>
                    <td><strong><?= $e($c->nombre) ?></strong></td>
                    <td><?= $c->tipo_calculo === 'porcentaje' ? 'Porcentaje (%)' : 'Monto Fijo ($)' ?></td>
                    <td style="text-align:right; font-weight:700;">
                      <?= $c->tipo_calculo === 'porcentaje' ? number_format($c->valor_defecto, 2, ',', '.') . ' %' : '$ ' . number_format($c->valor_defecto, 2, ',', '.') ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </div>
</section>

<!-- ======================================================================= -->
<!-- MODAL: REGISTRAR NUEVA ACTIVIDAD / LABOR / COMISIÓN                     -->
<!-- ======================================================================= -->
<div class="modal-fondo" id="modalActividad">
  <div class="modal-caja">
    <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #eee; padding-bottom:10px; margin-bottom:15px;">
      <h3 style="margin:0;">Cargar Actividad o Comisión a Trabajador</h3>
      <button type="button" onclick="cerrarModalActividad()" style="background:none; border:none; font-size:20px; cursor:pointer;">&times;</button>
    </div>

    <form method="POST" action="index.php?action=nomina_registrar_actividad">
      <div class="nom-grid-2">
        <div class="campo">
          <label>Trabajador *</label>
          <select name="cedula_trabajador" required>
            <option value="">-- Seleccionar trabajador --</option>
            <?php foreach ($trabajadores as $tr): ?>
              <option value="<?= $e($tr->cedula) ?>"><?= $e($tr->nombre_completo) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="campo">
          <label>Fecha de la Labor *</label>
          <input type="date" name="fecha_labor" value="<?= date('Y-m-d') ?>" required>
        </div>
      </div>

      <div class="nom-grid-2">
        <div class="campo">
          <label>Concepto Predefinido (Opcional)</label>
          <select name="id_concepto" id="act_concepto">
            <option value="" data-tipo="monto_fijo" data-valor="0">-- Personalizado / Manual --</option>
            <?php foreach ($conceptos as $c): ?>
              <option value="<?= (int)$c->id_concepto ?>" data-tipo="<?= $e($c->tipo_calculo) ?>" data-valor="<?= (float)$c->valor_defecto ?>">
                <?= $e($c->nombre) ?> (<?= $c->tipo_calculo === 'porcentaje' ? $c->valor_defecto . '%' : '$' . $c->valor_defecto ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="campo">
          <label>Descripción de lo realizado *</label>
          <input type="text" name="descripcion_labor" id="act_descripcion" placeholder="Ej. Venta orden #115 / Servicio técnico" required>
        </div>
      </div>

      <div class="nom-grid-4">
        <div class="campo">
          <label>Cantidad</label>
          <input type="number" step="0.01" min="0.01" name="cantidad" id="act_cantidad" value="1">
        </div>
        <div class="campo">
          <label>Tarifa Fija ($)</label>
          <input type="number" step="0.01" min="0" name="tarifa_unitaria_usd" id="act_tarifa" value="0.00">
        </div>
        <div class="campo">
          <label>Monto Base ($)</label>
          <input type="number" step="0.01" min="0" name="monto_referencia_usd" id="act_base" value="0.00" placeholder="Si aplica %">
        </div>
        <div class="campo">
          <label>Porcentaje (%)</label>
          <input type="number" step="0.01" min="0" max="100" name="porcentaje_aplicado" id="act_porcentaje" value="0.00">
        </div>
      </div>

      <div class="resumen-box" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
        <strong>TOTAL A ABONAR POR ESTA LABOR:</strong>
        <div style="text-align:right;">
          <div id="act_preview_usd" style="font-size:19px; font-weight:700; color:#5a3e28;">$ 0,00</div>
          <small id="act_preview_bs" style="color:#666;">Bs 0,00</small>
        </div>
      </div>

      <div style="display:flex; justify-content:flex-end; gap:10px;">
        <button type="button" class="btn" style="background:#eee; color:#333;" onclick="cerrarModalActividad()">Cancelar</button>
        <button type="submit" class="btn" style="background:#5a3e28; color:#fff;">Guardar Registro</button>
      </div>
    </form>
  </div>
</div>

<script>
const TASA_ACTUAL = <?= (float)$tasaActual ?>;

function cambiarTab(nombre, btn) {
  document.querySelectorAll('.nom-panel').forEach(p => p.classList.remove('activo'));
  document.querySelectorAll('.nom-tab').forEach(b => b.classList.remove('activo'));
  document.getElementById('panel-' + nombre).classList.add('activo');
  btn.classList.add('activo');
  document.getElementById('inputTabActual').value = nombre;
}

function abrirModalActividad() { document.getElementById('modalActividad').classList.add('abierto'); }
function cerrarModalActividad() { document.getElementById('modalActividad').classList.remove('abierto'); }

function calcularPreviewActividad() {
  const cant   = parseFloat(document.getElementById('act_cantidad').value) || 0;
  const tarifa = parseFloat(document.getElementById('act_tarifa').value) || 0;
  const base   = parseFloat(document.getElementById('act_base').value) || 0;
  const porc   = parseFloat(document.getElementById('act_porcentaje').value) || 0;
  const sub    = (porc > 0 && base > 0) ? (base * (porc / 100)) * cant : (tarifa * cant);

  document.getElementById('act_preview_usd').textContent = '$ ' + sub.toFixed(2).replace('.', ',');
  document.getElementById('act_preview_bs').textContent  = 'Bs ' + (sub * TASA_ACTUAL).toFixed(2).replace('.', ',');
}

document.getElementById('act_concepto').addEventListener('change', function() {
  const opt   = this.options[this.selectedIndex];
  const tipo  = opt.dataset.tipo;
  const valor = parseFloat(opt.dataset.valor) || 0;
  if (this.value !== '') document.getElementById('act_descripcion').value = opt.text.split('(')[0].trim();
  if (tipo === 'porcentaje') {
    document.getElementById('act_porcentaje').value = valor;
    document.getElementById('act_tarifa').value = 0;
  } else {
    document.getElementById('act_tarifa').value = valor;
    document.getElementById('act_porcentaje').value = 0;
    document.getElementById('act_base').value = 0;
  }
  calcularPreviewActividad();
});

['act_cantidad', 'act_tarifa', 'act_base', 'act_porcentaje'].forEach(id => {
  document.getElementById(id).addEventListener('input', calcularPreviewActividad);
});

function cargarPendientesTrabajador() {
  const cedula = document.getElementById('liq_trabajador').value;
  const desde  = document.getElementById('liq_desde').value;
  const hasta  = document.getElementById('liq_hasta').value;
  if (!cedula) return;

  fetch(`index.php?action=nomina_pendientes_ajax&cedula=${encodeURIComponent(cedula)}&desde=${desde}&hasta=${hasta}`)
    .then(r => r.json())
    .then(res => {
      const tbody = document.getElementById('tablaPendientesBody');
      tbody.innerHTML = '';
      document.getElementById('contenedorPendientes').style.display = 'block';

      if (!res.actividades || res.actividades.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; padding:12px; color:#666;">No tiene labores pendientes en estas fechas (puedes liquidar un bono directo).</td></tr>';
      } else {
        res.actividades.forEach(a => {
          tbody.innerHTML += `
            <tr>
              <td style="text-align:center;"><input type="checkbox" class="chk-act" name="actividades_ids[]" value="${a.id_actividad}" data-monto="${a.subtotal_usd}" checked></td>
              <td>${a.fecha_labor}</td>
              <td><strong>${a.concepto_nombre}:</strong> ${a.descripcion_labor}</td>
              <td style="text-align:right; font-weight:700;">$ ${parseFloat(a.subtotal_usd).toFixed(2)}</td>
            </tr>`;
        });
      }
      document.querySelectorAll('.chk-act').forEach(c => c.addEventListener('change', recalcularLiquidacion));
      recalcularLiquidacion();
    });
}

document.getElementById('liq_trabajador').addEventListener('change', cargarPendientesTrabajador);
document.getElementById('btnCargarPendientes').addEventListener('click', cargarPendientesTrabajador);
document.getElementById('checkAllAct').addEventListener('change', function() {
  document.querySelectorAll('.chk-act').forEach(c => c.checked = this.checked);
  recalcularLiquidacion();
});

function recalcularLiquidacion() {
  let sumAct = 0;
  document.querySelectorAll('.chk-act:checked').forEach(c => sumAct += parseFloat(c.dataset.monto) || 0);
  document.getElementById('liq_asignaciones').value = sumAct.toFixed(2);

  const bonos = parseFloat(document.getElementById('liq_bonos').value) || 0;
  const deduc = parseFloat(document.getElementById('liq_deducciones').value) || 0;
  const tasa  = parseFloat(document.getElementById('liq_tasa').value) || 1;
  const neto  = Math.max(0, (sumAct + bonos) - deduc);

  document.getElementById('lblNetoUsd').textContent = '$ ' + neto.toFixed(2).replace('.', ',');
  document.getElementById('lblNetoBs').textContent  = 'Bs ' + (neto * tasa).toFixed(2).replace('.', ',');

  const mod   = document.getElementById('liq_modalidad').value;
  const bUsd  = document.getElementById('bloquePagoUsd');
  const bBs   = document.getElementById('bloquePagoBs');
  const inUsd = document.getElementById('liq_pagado_usd');
  const inBs  = document.getElementById('liq_pagado_bs');

  if (mod === 'USD') {
    bUsd.style.display = 'block'; bBs.style.display = 'none';
    inUsd.value = neto.toFixed(2); inBs.value = '0.00';
  } else if (mod === 'BS') {
    bUsd.style.display = 'none'; bBs.style.display = 'block';
    inUsd.value = '0.00'; inBs.value = (neto * tasa).toFixed(2);
  } else {
    bUsd.style.display = 'block'; bBs.style.display = 'block';
    const pUsd = Math.min(neto, parseFloat(inUsd.value) || 0);
    inBs.value = ((neto - pUsd) * tasa).toFixed(2);
  }
}

['liq_bonos', 'liq_deducciones', 'liq_tasa', 'liq_modalidad', 'liq_pagado_usd'].forEach(id => {
  document.getElementById(id).addEventListener('input', recalcularLiquidacion);
  document.getElementById(id).addEventListener('change', recalcularLiquidacion);
});
</script>

<?php include __DIR__ . '/../admin/_cerrar.php'; ?>