<?php
$field = function (string $name, string $label, string $hint, string $attributes) use ($e, $old, $errors): void { ?>
    <div class="field">
        <label for="<?= $name ?>"><?= $e($label) ?></label>
        <input id="<?= $name ?>" name="<?= $name ?>" value="<?= $e($old[$name] ?? '') ?>" required aria-describedby="<?= $name ?>-note"<?= isset($errors[$name]) ? ' aria-invalid="true"' : '' ?> <?= $attributes ?>>
        <p class="hint<?= isset($errors[$name]) ? ' bad' : '' ?>" id="<?= $name ?>-note"><?= $e($errors[$name] ?? $hint) ?></p>
    </div>
<?php };
$picked = ($old['oushodh_uuid'] ?? '') !== '' && !isset($errors['oushodh_uuid']);
?>
<h1>Add a product</h1>
<form class="card pad" method="post" action="/products">
    <div class="field combo" data-search="/search">
        <label for="medicine">Medicine</label>
        <input id="medicine" type="text" role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="medicine-list" aria-describedby="medicine-status" autocomplete="off" spellcheck="false" maxlength="100">
        <input type="hidden" name="oushodh_uuid" value="<?= $picked ? $e($old['oushodh_uuid']) : '' ?>">
        <ul id="medicine-list" role="listbox" aria-label="Medicines" hidden></ul>
        <p class="hint<?= isset($errors['oushodh_uuid']) ? ' bad' : '' ?>" id="medicine-status" role="status"><?= $e($errors['oushodh_uuid'] ?? ($picked ? 'Your medicine is still picked. Search again to change it.' : 'Type at least 3 letters of a brand, a generic name or a manufacturer.')) ?></p>
        <noscript><p class="hint bad">The search needs JavaScript.</p></noscript>
    </div>
    <?php $field('label', 'Your name for it', 'Shown in your list and on the product page.', 'maxlength="150"') ?>
    <?php $field('sku', 'SKU', 'Letters, numbers, - and _.', 'maxlength="50" pattern="[A-Za-z0-9_\-]+"') ?>
    <div class="pair">
        <?php $field('price', 'Your price (Tk)', 'For example 12.50.', 'type="number" min="0" max="9999999" step="0.01" inputmode="decimal"') ?>
        <?php $field('stock', 'Stock', 'How many you have.', 'type="number" min="0" max="9999999" step="1" inputmode="numeric"') ?>
    </div>
    <label class="check"><input type="checkbox" name="needs_prescription" value="1"<?= ($old['needs_prescription'] ?? '0') === '1' ? ' checked' : '' ?>> A prescription is needed</label>
    <button class="button" type="submit">Save the product</button>
</form>
