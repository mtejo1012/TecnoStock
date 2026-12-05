<div class="heading">
    <div>
        <p class="eyebrow">CATÁLOGO / RESUMEN</p>
        <h1>Inventario</h1>
        <p>Consulta y administra los productos de TecnoStock.</p>
    </div>
    <a class="btn btn-primary" href="?page=product">+ Nuevo producto</a>
</div>
<div class="row g-3 mb-4">
    <?php foreach(['n'=>'Productos activos','low'=>'Con stock bajo','units'=>'Unidades disponibles'] as $k=>$label): ?>
        <div class="col-12 col-sm-4">
            <div class="metric">
                <span><?=h($label)?></span>
                <strong class="<?=$k==='low'&&$totals[$k]>0?'warning-text':''?>"><?=h($totals[$k])?></strong>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<section class="panel">
    <form method="get" class="row g-2 align-items-end mb-4">
        <input type="hidden" name="page" value="products">
        <div class="col-md">
            <label for="q" class="form-label">Buscar por nombre, código o categoría</label>
            <input class="form-control" id="q" name="q" value="<?=h($search)?>" placeholder="Ej. USB, TEC-001, Audio">
        </div>
        <div class="col-md-3">
            <label for="status" class="form-label">Estado</label>
            <select class="form-select" name="status" id="status">
                <?php foreach(['active'=>'Activos','inactive'=>'Desactivados','all'=>'Todos'] as $v=>$l): ?>
                    <option value="<?=$v?>" <?=$status===$v?'selected':''?>><?=$l?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto">
            <button class="btn btn-primary">Buscar</button>
            <a class="btn btn-outline-secondary" href="?page=products">Limpiar</a>
        </div>
    </form>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Producto</th>
                    <th>Categoría</th>
                    <th class="text-end">Precio (CLP)</th>
                    <th>Stock / mín.</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($rows as $r): ?>
                    <tr>
                        <td class="code"><?=h($r['codigo'])?></td>
                        <td>
                            <strong><?=h($r['nombre'])?></strong>
                            <small class="desc"><?=h($r['descripcion'])?></small>
                        </td>
                        <td><?=h($r['categoria'])?></td>
                        <td class="text-end">$<?=number_format((float)$r['precio'],2,',','.')?>
                        </td>
                        <td>
                            <?=h($r['stock_actual'])?> / <?=h($r['stock_minimo'])?>
                        </td>
                        <td>
                            <?php if(!$r['estado']): ?>
                                <span class="badge text-bg-secondary">Desactivado</span>
                            <?php elseif(lowStock($r)): ?>
                                <span class="badge status-low">Stock bajo</span>
                            <?php else: ?>
                                <span class="badge status-ok">Disponible</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($r['estado']): ?>
                                <div class="d-flex flex-wrap gap-1">
                                    <a class="btn btn-sm btn-outline-primary" href="?page=product&id=<?=(int)$r['id_producto']?>">Editar</a>
                                    <form method="post" data-confirm="¿Desactivar este producto? Su historial se conservará.">
                                        <?php token(); ?>
                                        <input type="hidden" name="action" value="deactivate">
                                        <input type="hidden" name="id_producto" value="<?=(int)$r['id_producto']?>">
                                        <button class="btn btn-sm btn-outline-danger">Desactivar</button>
                                    </form>
                                </div>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                <tr>
                    <td colspan="7" class="empty">No hay productos que coincidan con la búsqueda.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</section>
