<?php

declare(strict_types=1);

namespace App\Tests;

use App\Db;
use App\Shop;
use PHPUnit\Framework\TestCase;

final class ShopTest extends TestCase
{
    private const DOWN = 'Medicine details are not available right now.';

    private FakeClient $client;
    private Shop $shop;
    private \PDO $db;

    protected function setUp(): void
    {
        $this->client = new FakeClient();
        $this->db = Db::open(':memory:');
        $this->shop = new Shop($this->db, $this->client);
    }

    public function testTheListShowsYourTableAndEscapes(): void
    {
        $this->db->exec("UPDATE products SET label = '<script>x</script>' WHERE sku = '1001'");
        $page = $this->shop->handle('GET', '/');

        $this->assertSame(200, $page->status);
        $this->assertStringNotContainsString('<script>x', $page->body);
        $this->assertStringContainsString('&lt;script&gt;x', $page->body);
        $this->assertStringContainsString('prescription needed', $page->body);
        $this->assertStringContainsString('Out of stock', $page->body);
        $this->assertSame(0, $this->client->calls);
    }

    public function testAProductShowsLiveDetailsEscapedAndLeavesNullsOut(): void
    {
        $this->client->detail = [
            'product_name' => 'Napa <b>500</b>', 'strength' => null, 'product_image' => 'https://api.oushodh.dev/v1/images/abc.jpg',
            'prices' => ['currency' => 'BDT', 'unit' => ['amount' => 1.2, 'source' => 'dgda'], 'sizes' => [], 'strip' => null, 'packs' => []],
        ];
        $page = $this->shop->handle('GET', '/products/1001');

        $this->assertSame(200, $page->status);
        $this->assertStringContainsString('Napa &lt;b&gt;500&lt;/b&gt;', $page->body);
        $this->assertStringContainsString('Beximco Pharmaceuticals Ltd.', $page->body);
        $this->assertStringContainsString('Source: DGDA price list', $page->body);
        $this->assertStringContainsString('src="/images/abc.jpg"', $page->body);
        $this->assertStringNotContainsString('api.oushodh.dev', $page->body);
        $this->assertStringNotContainsString('Strength', $page->body);
    }

    public function testAProductPageOpensWhenTheApiIsDown(): void
    {
        $this->client->down = true;
        $page = $this->shop->handle('GET', '/products/1015');

        $this->assertSame(200, $page->status);
        $this->assertStringContainsString(self::DOWN, $page->body);
        $this->assertStringContainsString('Rivotril tablets', $page->body);
        $this->assertStringContainsString('A prescription is needed.', $page->body);
    }

    public function testTheAppWorksWithoutAKeyAndSaysWhatToDo(): void
    {
        $shop = new Shop($this->db, null);

        $this->assertStringContainsString('OUSHODH_API_KEY', $shop->handle('GET', '/')->body);
        $this->assertStringContainsString(self::DOWN, $shop->handle('GET', '/products/1001')->body);
        $search = $shop->handle('GET', '/search', ['q' => 'napa']);
        $this->assertSame(503, $search->status);
        $this->assertStringContainsString('Set OUSHODH_API_KEY in .env, then start again.', $search->body);
    }

    public function testAMergedMedicineGetsItsNewId(): void
    {
        $this->client->detail = ['uuid' => '01a1ba6f-f258-7524-8967-572db5b736fc'];
        $this->shop->handle('GET', '/products/1001');

        $this->assertSame('01a1ba6f-f258-7524-8967-572db5b736fc', $this->db->query("SELECT oushodh_uuid FROM products WHERE sku = '1001'")->fetchColumn());
    }

    public function testSearchGivesShortRows(): void
    {
        $this->client->found = [Fixtures::medicine()];

        $this->assertSame(
            '{"items":[{"uuid":"u-1","product_name":"Napa 500 mg Tablet","generic_name":"Paracetamol","manufacturer":"Beximco Pharmaceuticals Ltd."}]}',
            $this->shop->handle('GET', '/search', ['q' => ' napa '])->body,
        );
        $this->client->down = true;
        $this->assertSame(502, $this->shop->handle('GET', '/search', ['q' => 'napa'])->status);
    }

    public function testAShortSearchCallsNothing(): void
    {
        foreach (['na', '', ['napa'], str_repeat('a', 101)] as $q) {
            $this->assertSame(400, $this->shop->handle('GET', '/search', ['q' => $q])->status);
        }
        $this->assertSame(0, $this->client->calls);
    }

    public function testPicturesPassThroughThisApp(): void
    {
        $this->client->picture = (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkmHemHgAEcAIgf8k9XQAAAABJRU5ErkJggg==');
        $this->assertSame('image/png', $this->shop->handle('GET', '/images/abc.png')->headers['Content-Type']);

        $this->client->picture = '<html>';
        $this->assertSame(404, $this->shop->handle('GET', '/images/abc.png')->status);

        $this->client->calls = 0;
        foreach (['..', '%2e%2e%2fmeta', 'a%20b.jpg'] as $name) {
            $this->assertSame(404, $this->shop->handle('GET', "/images/$name")->status);
        }
        $this->assertSame(0, $this->client->calls);
    }

    public function testAddingAProductSavesTheIdAndYourOwnFields(): void
    {
        $form = ['oushodh_uuid' => '01a1ba6f-f482-76e9-9ee6-8d884e8d77a5', 'label' => 'Maxpro', 'sku' => 'M-1', 'price' => '7.50', 'stock' => '9', 'needs_prescription' => '1'];
        $answer = $this->shop->handle('POST', '/products', [], $form);

        $this->assertSame(303, $answer->status);
        $this->assertSame('/products/M-1', $answer->headers['Location']);
        $this->assertSame(
            ['sku' => 'M-1', 'label' => 'Maxpro', 'oushodh_uuid' => $form['oushodh_uuid'], 'price' => 7.5, 'stock' => 9, 'needs_prescription' => 1],
            $this->db->query("SELECT * FROM products WHERE sku = 'M-1'")->fetch(),
        );
        $this->assertStringContainsString('already have a product', $this->shop->handle('POST', '/products', [], $form)->body);
    }

    public function testABadFormIsShownAgainWithItsErrors(): void
    {
        $page = $this->shop->handle('POST', '/products', [], ['label' => '"><b>', 'sku' => 'a b', 'price' => '-1', 'stock' => ['x']]);

        $this->assertSame(422, $page->status);
        $this->assertStringContainsString('pick it from the list', $page->body);
        $this->assertStringContainsString('&quot;&gt;&lt;b&gt;', $page->body);
        $this->assertSame(4, (int) $this->db->query('SELECT COUNT(*) FROM products')->fetchColumn());
    }

    public function testAnUnknownPageIs404(): void
    {
        $this->assertSame(404, $this->shop->handle('GET', '/products/nope')->status);
        $this->assertSame(404, $this->shop->handle('POST', '/')->status);
    }
}
