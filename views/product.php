<a class="back" href="/">All products</a>
<h1><?= $e($product['label']) ?></h1>

<section class="card pad">
    <h2>Your shop</h2>
    <dl>
        <div><dt>SKU</dt><dd><?= $e($product['sku']) ?></dd></div>
        <div><dt>Price</dt><dd><?= $money($product['price']) ?></dd></div>
        <div><dt>Stock</dt><dd><?= $product['stock'] > 0 ? $e($product['stock']) : 'Out of stock' ?></dd></div>
        <?php if ($product['needs_prescription']): ?>
            <div><dt>Prescription</dt><dd>A prescription is needed.</dd></div>
        <?php endif ?>
    </dl>
</section>

<section class="card pad">
    <?php if ($medicine): ?>
        <h2><?= $e($medicine->name) ?></h2>
        <?php if ($picture = $medicine->picture()): ?>
            <img class="picture" src="/images/<?= $e($picture) ?>" alt="<?= $e($medicine->name) ?>" width="220" height="220">
        <?php endif ?>
        <dl>
            <?php foreach ($medicine->facts() as $name => $value): ?>
                <div><dt><?= $e($name) ?></dt><dd><?= $e($value) ?></dd></div>
            <?php endforeach ?>
        </dl>
        <?php if ($prices = $medicine->prices()): ?>
            <h3>MRP</h3>
            <dl>
                <?php foreach ($prices as $price): ?>
                    <div><dt><?= $e($price['label']) ?></dt><dd><?= $money($price['amount']) ?> <small>Source: <?= $e($price['source']) ?></small></dd></div>
                <?php endforeach ?>
            </dl>
        <?php endif ?>
    <?php else: ?>
        <h2>Medicine details</h2>
        <p>Medicine details are not available right now.</p>
    <?php endif ?>
</section>
