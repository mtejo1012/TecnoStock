<div class="heading">
    <div>
        <p class="eyebrow">ORGANIZACIÓN</p>
        <h1><?=h($titles[$page])?></h1>
    </div>
    <a href="?page=categories" class="btn btn-outline-secondary">Volver</a>
</div>
<section class="panel">
    <form method="post" class="validate" novalidate>
        <?php token(); ?>
        <input type="hidden" name="action" value="save_category">
        <input type="hidden" name="id_categoria" value="<?=formValue($p,'id_categoria',0)?>">
        <label class="form-label" for="nombre">Nombre *</label>
        <input class="form-control mb-3" id="nombre" name="nombre" required maxlength="80" value="<?=formValue($p,'nombre')?>">
        <label class="form-label" for="descripcion">Descripción</label>
        <textarea class="form-control mb-3" name="descripcion" id="descripcion" maxlength="255" rows="3"><?=formValue($p,'descripcion')?></textarea>
        <button class="btn btn-primary">Guardar categoría</button>
    </form>
</section>
