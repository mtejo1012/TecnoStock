<div class="heading">
    <div>
        <p class="eyebrow">EXISTENCIAS</p>
        <h1>Registrar movimiento</h1>
        <p>Las entradas suman y las salidas restan unidades automáticamente.</p>
    </div>
    <a href="?page=history" class="btn btn-outline-secondary">Ver historial</a>
</div>
<section class="panel">
    <form method="post" class="validate" id="movement-form" novalidate>
        <?php token(); ?>
        <input type="hidden" name="action" value="movement">
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label" for="id_producto">Producto *</label>
                <select id="id_producto" name="id_producto" class="form-select" required>
                    <option value="">Seleccionar producto...</option>
                    <?php foreach($active as $r): ?>
                        <option data-stock="<?=(int)$r['stock_actual']?>" value="<?=(int)$r['id_producto']?>" <?=($old['id_producto']??0)==$r['id_producto']?'selected':''?>><?=h($r['codigo'].' — '.$r['nombre'])?></option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text" id="available" aria-live="polite">Selecciona un producto para consultar su stock.</div>
            </div>
            <div class="col-md-6">
                <label for="tipo" class="form-label">Tipo *</label>
                <select id="tipo" name="tipo" class="form-select" required>
                    <option value="entrada">Entrada (+)</option>
                    <option value="salida" <?=($old['tipo']??'')==='salida'?'selected':''?>>Salida (−)</option>
                </select>
            </div>
            <div class="col-md-6">
                <label for="cantidad" class="form-label">Cantidad *</label>
                <input id="cantidad" name="cantidad" class="form-control" type="number" min="1" max="2147483647" step="1" required value="<?=formValue($old,'cantidad',1)?>">
            </div>
            <div class="col-12">
                <label for="observacion" class="form-label">Observación</label>
                <textarea name="observacion" id="observacion" maxlength="255" class="form-control" rows="3"><?=formValue($old,'observacion')?></textarea>
            </div>
        </div>
        <div id="movement-preview" class="form-text mt-3" aria-live="polite">
        </div>
        <button class="btn btn-primary mt-3" <?=!$active?'disabled':''?>>Registrar movimiento</button>
    </form>
</section>
