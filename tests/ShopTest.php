<?php

declare(strict_types=1);

namespace App\Tests;

use App\Db;
use App\Shop;
use PHPUnit\Framework\TestCase;

final class ShopTest extends TestCase
{
    private FakeClient $client;
    private Shop $shop;
    private \PDO $db;

    protected function setUp(): void
    {
        $this->client = new FakeClient();
        $this->db = Db::open(':memory:');
        $this->shop = new Shop($this->db, $this->client);
    }

    public function testIndexListsYourTableAndEscapes(): void
    {
        $this->db->exec("UPDATE products SET label = '<script>x</script>' WHERE sku = '1001'");
        [$status, $html] = $this->shop->handle('GET', '/');

        $this->assertSame(200, $status);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('prescription needed', $html);
        $this->assertStringContainsString('out of stock', $html);
    }

    public function testProductShowsLiveDetailsAndLeavesNullsOut(): void
    {
        $this->client->detail = [
            'product_name' => 'Napa <b>500</b>', 'size' => null, 'unit' => 'Tablet', 'strength' => null,
            'prices' => ['currency' => 'BDT', 'unit' => ['amount' => 1.2, 'source' => 'dgda'], 'sizes' => [],
                'strip' => ['amount' => 12, 'units' => 10, 'source' => 'dgda'], 'packs' => []],
        ];
        [$status, $html] = $this->shop->handle('GET', '/products/1001');

        $this->assertSame(200, $status);
        $this->assertStringContainsString('Napa &lt;b&gt;500&lt;/b&gt;', $html);
        $this->assertStringContainsString('Per unit: Tk 1.2 (source: dgda)', $html);
        $this->assertStringContainsString('Per strip: Tk 12 (source: dgda)', $html);
        $this->assertStringContainsString('Maker: Beximco Pharmaceuticals Ltd.', $html);
        $this->assertStringContainsString('Pack: Tablet', $html);
        $this->assertStringNotContainsString('Strength', $html); // null: left out, not 0
        $this->assertStringContainsString('Price: Tk 1.2', $html);
    }

    public function testApiErrorShowsYourOwnFields(): void
    {
        $this->client->down = true;
        [$status, $html] = $this->shop->handle('GET', '/products/1015');

        $this->assertSame(200, $status);
        $this->assertStringContainsString('Medicine details are unavailable right now.', $html);
        $this->assertStringContainsString('Rivotril tablets', $html);
        $this->assertStringContainsString('A prescription is needed.', $html);
    }

    public function testUnknownSkuIs404(): void
    {
        $this->assertSame(404, $this->shop->handle('GET', '/products/nope')[0]);
    }
}
