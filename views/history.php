<div class="heading">
    <div>
        <p class="eyebrow">TRAZABILIDAD</p>
        <h1>Historial de movimientos</h1>
        <p>Registro de fecha, producto, cantidad y responsable.</p>
    </div>
    <a class="btn btn-primary" href="?page=movement">+ Nuevo movimiento</a>
</div>
<section class="panel">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Fecha y hora</th>
                    <th>Producto</th>
                    <th>Tipo</th>
                    <th>Cantidad</th>
                    <th>Responsable</th>
                    <th>Observación</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($rows as $r): ?>
                    <tr>
                        <td><?=h($r['fecha_hora'])?></td>
                        <td>
                            <strong><?=h($r['codigo'])?></strong>
                            <small class="desc"><?=h($r['producto'])?></small>
                        </td>
                        <td>
                            <span class="badge <?=$r['tipo']==='entrada'?'status-ok':'status-low'?>"><?=h(ucfirst($r['tipo']))?></span>
                        </td>
                        <td><?=($r['tipo']==='entrada'?'+':'−').h($r['cantidad'])?></td>
                        <td><?=h($r['usuario'])?></td>
                        <td><?=h($r['observacion'])?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                <tr>
                    <td colspan="6" class="empty">No hay movimientos registrados.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</section>
