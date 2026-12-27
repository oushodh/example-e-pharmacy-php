<div class="head">
    <h1>Products</h1>
    <a class="button" href="/add-product">Add a product</a>
</div>
<table class="card">
    <thead>
        <tr><th>Product</th><th class="num">Price</th><th class="num">Stock</th></tr>
    </thead>
    <tbody>
        <?php foreach ($products as $p): ?>
            <tr>
                <td>
                    <a href="/products/<?= $e(rawurlencode($p['sku'])) ?>"><?= $e($p['label']) ?></a>
                    <small>SKU <?= $e($p['sku']) ?><?= $p['needs_prescription'] ? ', prescription needed' : '' ?></small>
                </td>
                <td class="num"><?= $money($p['price']) ?></td>
                <td class="num"><?= $p['stock'] > 0 ? $e($p['stock']) : 'Out of stock' ?></td>
            </tr>
        <?php endforeach ?>
    </tbody>
</table>
