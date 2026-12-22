<?php

declare(strict_types=1);

namespace App;

use Oushodh\Client;
use Oushodh\Exception\OushodhException;
use Oushodh\Model\MedicineDetail;
use PDO;

/** The two pages. Each route returns [status, html]. */
final class Shop
{
    public function __construct(private PDO $db, private Client $client)
    {
    }

    /** @return array{0: int, 1: string} */
    public function handle(string $method, string $path): array
    {
        if ($method === 'GET' && $path === '/') {
            return [200, $this->index()];
        }
        if ($method === 'GET' && preg_match('#^/products/([^/]+)$#', $path, $m)) {
            return $this->product(rawurldecode($m[1]));
        }

        return [404, self::page('Not found', '<p>No such page.</p>')];
    }

    private function index(): string
    {
        $rows = '';
        foreach ($this->db->query('SELECT * FROM products ORDER BY sku') as $p) {
            $rows .= '<li><a href="/products/' . rawurlencode($p['sku']) . '">' . self::e($p['label']) . '</a> '
                . self::money($p['price']) . ', ' . ($p['stock'] > 0 ? 'in stock' : 'out of stock')
                . ($p['needs_prescription'] ? ', prescription needed' : '') . '</li>';
        }

        return self::page('Products', "<h1>Products</h1><ul>$rows</ul>");
    }

    /** @return array{0: int, 1: string} */
    private function product(string $sku): array
    {
        $stmt = $this->db->prepare('SELECT * FROM products WHERE sku = ?');
        $stmt->execute([$sku]);
        $p = $stmt->fetch();
        if ($p === false) {
            return [404, self::page('Not found', '<p>No such product.</p>')];
        }

        // Details are read live, each time the page opens. They are not saved.
        $detail = null;
        if ($p['oushodh_uuid'] !== null) {
            try {
                $detail = $this->client->getMedicine($p['oushodh_uuid']);
            } catch (OushodhException $e) {
                error_log("details for $sku not available: " . $e->getMessage());
            }
        }

        $body = '<p><a href="/">All products</a></p><h1>' . self::e($p['label']) . '</h1>'
            . ($detail ? self::details($detail) : '<p>Medicine details are unavailable right now.</p>')
            . '<h2>This store</h2><ul><li>Price: ' . self::money($p['price']) . '</li><li>'
            . ($p['stock'] > 0 ? 'In stock: ' . (int) $p['stock'] : 'Out of stock') . '</li>'
            . ($p['needs_prescription'] ? '<li>A prescription is needed.</li>' : '') . '</ul>';

        return [200, self::page($p['label'], $body)];
    }

    /** A null field is left out, never shown as 0. */
    private static function details(MedicineDetail $d): string
    {
        $img = $d->productImage !== null && preg_match('#^https?://#', $d->productImage)
            ? '<img src="' . self::e($d->productImage) . '" alt="' . self::e($d->productName) . '" width="160">' : '';
        $facts = [
            'Generic' => $d->genericName, 'Strength' => $d->strength, 'Form' => $d->dosageForm,
            'Maker' => $d->manufacturer?->name, 'Pack' => trim(($d->size ?? '') . ' ' . ($d->unit ?? '')) ?: null,
        ];
        $list = '';
        foreach ($facts as $label => $value) {
            if ($value !== null) {
                $list .= "<li>$label: " . self::e($value) . '</li>';
            }
        }

        $mrp = '';
        $p = $d->prices;
        if ($p->unit) {
            $mrp .= '<li>Per unit: ' . self::money($p->unit->amount) . self::src($p->unit->source) . '</li>';
        }
        if ($p->strip) {
            $mrp .= '<li>Per strip: ' . self::money($p->strip->amount) . self::src($p->strip->source) . '</li>';
        }
        foreach ($p->sizes as $s) {
            $mrp .= '<li>' . self::e($s->size ?? 'Size') . ': ' . self::money($s->amount) . self::src($s->source) . '</li>';
        }
        foreach ($p->packs as $k) {
            $mrp .= '<li>' . self::e($k->label) . ': ' . self::money($k->amount) . self::src($k->source) . '</li>';
        }

        return $img . '<h2>' . self::e($d->productName) . '</h2><ul>' . $list . '</ul>'
            . ($mrp !== '' ? '<h3>MRP</h3><ul>' . $mrp . '</ul>' : '');
    }

    private static function money(float $amount): string
    {
        return 'Tk ' . self::e(rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.'));
    }

    private static function src(string $source): string
    {
        return ' (source: ' . self::e($source) . ')';
    }

    private static function e(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function page(string $title, string $body): string
    {
        return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'
            . self::e($title) . '</title></head><body>' . $body . '</body></html>';
    }
}
