<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recibo de Nómina <?= htmlspecialchars($recibo->codigo_recibo) ?></title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; color: #222; background: #f4f1ea; margin: 0; padding: 20px; }
        .hoja { max-width: 780px; margin: 0 auto; background: #fff; padding: 35px 40px; box-shadow: 0 2px 10px rgba(0,0,0,.08); }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #222; padding-bottom: 15px; margin-bottom: 20px; }
        .empresa h2 { margin: 0; font-size: 20px; }
        .empresa p { margin: 3px 0 0; font-size: 12px; color: #666; }
        .meta { text-align: right; font-size: 12px; }
        .meta strong { font-size: 16px; color: #111; display: block; }
        .caja-info { display: flex; justify-content: space-between; background: #faf8f5; border: 1px solid #e5dfd5; padding: 12px 15px; margin-bottom: 20px; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 13px; }
        th { background: #eee9e0; text-align: left; padding: 8px; border-bottom: 1px solid #ccc; font-size: 11px; text-transform: uppercase; }
        td { padding: 8px; border-bottom: 1px solid #eee; }
        .num { text-align: right; }
        .resumen { width: 320px; margin-left: auto; font-size: 13px; }
        .resumen td { padding: 5px 8px; border: none; }
        .total-row { border-top: 2px solid #222 !important; font-weight: bold; font-size: 15px; }
        .pago-box { border: 1px solid #ccc; padding: 12px; background: #f9f9f9; font-size: 12px; margin-top: 15px; }
        .firmas { display: flex; justify-content: space-around; margin-top: 65px; text-align: center; font-size: 12px; }
        .linea-firma { width: 220px; border-top: 1px solid #333; padding-top: 6px; }
        .no-print { text-align: center; margin-bottom: 15px; }
        @media print { .no-print { display: none; } body { background: #fff; padding: 0; } .hoja { box-shadow: none; } }
    </style>
</head>
<body>

<div class="no-print">
    <button onclick="window.print()" style="padding: 8px 20px; background: #111; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">
        Imprimir / Guardar PDF
    </button>
</div>

<div class="hoja">
    <div class="header">
        <div class="empresa">
            <h2>La Providencia</h2>
            <p>Comprobante de Pago de Nómina y Comisiones</p>
        </div>
        <div class="meta">
            <span>RECIBO N.°</span>
            <strong><?= htmlspecialchars($recibo->codigo_recibo) ?></strong>
            <div>Fecha: <?= date('d/m/Y h:i a', strtotime($recibo->fecha_pago)) ?></div>
        </div>
    </div>

    <div class="caja-info">
        <div>
            <strong>Trabajador:</strong> <?= htmlspecialchars($recibo->trabajador_nombre) ?><br>
            <strong>Cédula:</strong> <?= htmlspecialchars($recibo->cedula_trabajador) ?> · <strong>Cargo:</strong> <?= htmlspecialchars(ucfirst($recibo->trabajador_cargo ?? 'Personal')) ?>
        </div>
        <div style="text-align: right;">
            <strong>Período Liquidado:</strong><br>
            Del <?= date('d/m/Y', strtotime($recibo->periodo_inicio)) ?> al <?= date('d/m/Y', strtotime($recibo->periodo_fin)) ?><br>
            <strong>Tasa Aplicada:</strong> Bs <?= number_format($recibo->tasa_cambio, 2, ',', '.') ?> / $
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Concepto / Labor Realizada</th>
                <th class="num">Cant.</th>
                <th class="num">Tarifa / %</th>
                <th class="num">Monto $</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($recibo->actividades)): ?>
                <tr><td colspan="5" style="text-align:center; color:#666;">Liquidación directa por concepto de bono / asignación general.</td></tr>
            <?php else: ?>
                <?php foreach ($recibo->actividades as $act): ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($act->fecha_labor)) ?></td>
                        <td><strong><?= htmlspecialchars($act->concepto_nombre) ?>:</strong> <?= htmlspecialchars($act->descripcion_labor) ?></td>
                        <td class="num"><?= number_format($act->cantidad, 2, ',', '.') ?></td>
                        <td class="num">
                            <?= $act->porcentaje_aplicado > 0 
                                ? number_format($act->porcentaje_aplicado, 2, ',', '.') . '% de $' . number_format($act->monto_base_referencia, 2, ',', '.')
                                : '$ ' . number_format($act->tarifa_unitaria_usd, 2, ',', '.') ?>
                        </td>
                        <td class="num">$ <?= number_format($act->subtotal_usd, 2, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <table class="resumen">
        <tr>
            <td>Subtotal Labores ($):</td>
            <td class="num">$ <?= number_format($recibo->total_asignaciones_usd, 2, ',', '.') ?></td>
        </tr>
        <?php if ($recibo->bonos_usd > 0): ?>
        <tr>
            <td>+ Bonos / Adicionales ($):</td>
            <td class="num">$ <?= number_format($recibo->bonos_usd, 2, ',', '.') ?></td>
        </tr>
        <?php endif; ?>
        <?php if ($recibo->deducciones_usd > 0): ?>
        <tr>
            <td>- Deducciones / Adelantos ($):</td>
            <td class="num">-$ <?= number_format($recibo->deducciones_usd, 2, ',', '.') ?></td>
        </tr>
        <?php endif; ?>
        <tr class="total-row">
            <td>NETO A PAGAR ($):</td>
            <td class="num">$ <?= number_format($recibo->total_neto_usd, 2, ',', '.') ?></td>
        </tr>
        <tr>
            <td style="color:#555;">Equivalente en Bolívares:</td>
            <td class="num" style="color:#555;">Bs <?= number_format($recibo->neto_pagar_bs, 2, ',', '.') ?></td>
        </tr>
    </table>

    <div class="pago-box">
        <strong>DESGLOSE DE CANCELACIÓN:</strong><br>
        <?php if ($recibo->pagado_usd > 0): ?>
            • Pagado en Divisas: <strong>$ <?= number_format($recibo->pagado_usd, 2, ',', '.') ?></strong> vía <?= htmlspecialchars(strtoupper($recibo->metodo_usd)) ?>
            <?= !empty($recibo->referencia_usd) ? ' (Ref: ' . htmlspecialchars($recibo->referencia_usd) . ')' : '' ?><br>
        <?php endif; ?>
        <?php if ($recibo->pagado_bs > 0): ?>
            • Pagado en Bolívares: <strong>Bs <?= number_format($recibo->pagado_bs, 2, ',', '.') ?></strong> vía <?= htmlspecialchars(strtoupper($recibo->metodo_bs)) ?>
            <?= !empty($recibo->referencia_bs) ? ' (Ref: ' . htmlspecialchars($recibo->referencia_bs) . ')' : '' ?><br>
        <?php endif; ?>
        <?php if (!empty($recibo->observaciones)): ?>
            <div style="margin-top:5px;"><em>Nota: <?= htmlspecialchars($recibo->observaciones) ?></em></div>
        <?php endif; ?>
    </div>

    <div class="firmas">
        <div class="linea-firma">
            <strong>Elaborado por:</strong><br>
            <?= htmlspecialchars($recibo->pagado_por_nombre ?? 'Administración') ?>
        </div>
        <div class="linea-firma">
            <strong>Recibí Conforme:</strong><br>
            <?= htmlspecialchars($recibo->trabajador_nombre) ?><br>
            C.I. <?= htmlspecialchars($recibo->cedula_trabajador) ?>
        </div>
    </div>
</div>

</body>
</html>