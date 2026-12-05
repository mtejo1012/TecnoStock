<div class="heading">
    <div>
        <p class="eyebrow">CATÁLOGO</p>
        <h1><?=h($titles[$page])?></h1>
        <p>Completa los datos. Los cambios de stock se registran como movimientos.</p>
    </div>
    <a href="?page=products" class="btn btn-outline-secondary">Volver</a>
</div>
<section class="panel">
    <form method="post" class="validate" novalidate>
        <?php token(); ?>
        <input type="hidden" name="action" value="save_product">
        <input type="hidden" name="id_producto" value="<?=formValue($p,'id_producto',0)?>">
        <input type="hidden" name="stock_original" value="<?=formValue($p,'stock_original',0)?>">
        <div class="row g-3">
            <div class="col-md-4">
                <label for="codigo" class="form-label">Código único *</label>
                <input id="codigo" class="form-control" name="codigo" maxlength="40" required value="<?=formValue($p,'codigo')?>">
            </div>
            <div class="col-md-8">
                <label for="nombre" class="form-label">Nombre *</label>
                <input id="nombre" class="form-control" name="nombre" maxlength="100" required value="<?=formValue($p,'nombre')?>">
            </div>
            <div class="col-md-6">
                <label for="id_categoria" class="form-label">Categoría *</label>
                <select id="id_categoria" class="form-select" name="id_categoria" required>
                    <option value="">Seleccionar...</option>
                    <?php foreach($cats as $c): ?>
                        <option value="<?=(int)$c['id_categoria']?>" <?=($p['id_categoria']??0)==$c['id_categoria']?'selected':''?>><?=h($c['nombre'])?></option>
                    <?php endforeach; ?>
                </select>
                <small>
                    <a href="?page=categories">Administrar categorías</a>
                </small>
            </div>
            <div class="col-md-6">
                <label for="precio" class="form-label">Precio (CLP) *</label>
                <input id="precio" name="precio" class="form-control" type="number" step="0.01" min="0" max="9999999999.99" required value="<?=formValue($p,'precio','0')?>">
            </div>
            <div class="col-md-6">
                <label for="stock_actual" class="form-label">Stock actual *</label>
                <input id="stock_actual" name="stock_actual" class="form-control" type="number" step="1" min="0" max="2147483647" required value="<?=formValue($p,'stock_actual',0)?>">
            </div>
            <div class="col-md-6">
                <label for="stock_minimo" class="form-label">Stock mínimo *</label>
                <input id="stock_minimo" name="stock_minimo" class="form-control" type="number" step="1" min="0" max="2147483647" required value="<?=formValue($p,'stock_minimo',0)?>">
            </div>
            <div class="col-12">
                <label for="descripcion" class="form-label">Descripción</label>
                <textarea id="descripcion" name="descripcion" class="form-control" maxlength="500" rows="3"><?=formValue($p,'descripcion')?></textarea>
            </div>
        </div>
        <p class="form-text mt-3">* Campos obligatorios. Los valores numéricos no pueden ser negativos.</p>
        <button class="btn btn-primary">Guardar producto</button>
        <a href="?page=products" class="btn btn-outline-secondary">Cancelar</a>
    </form>
</section>
