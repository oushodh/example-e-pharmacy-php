<?php

declare(strict_types=1);

namespace App;

use Oushodh\Client;
use Oushodh\Exception\OushodhException;
use PDO;

/** The routes. Without a key there is no client: the pages still open, and say what to do. */
final class Shop
{
    private const NO_KEY = 'Set OUSHODH_API_KEY in .env, then start again. Get a free key: https://app.oushodh.dev/keys';

    public function __construct(private PDO $db, private ?Client $client)
    {
    }

    /**
     * @param array<mixed> $query
     * @param array<mixed> $form
     */
    public function handle(string $method, string $path, array $query = [], array $form = []): Response
    {
        return match (true) {
            $method === 'GET' && $path === '/' => $this->index(),
            $method === 'GET' && $path === '/add-product' => $this->form(),
            $method === 'POST' && $path === '/products' => $this->add($form),
            $method === 'GET' && preg_match('#^/products/([^/]+)$#', $path, $m) === 1 => $this->product(rawurldecode($m[1])),
            $method === 'GET' && $path === '/search' => $this->search($query['q'] ?? null),
            $method === 'GET' && preg_match('#^/images/([^/]+)$#', $path, $m) === 1 => $this->image(rawurldecode($m[1])),
            default => $this->notFound(),
        };
    }

    private function index(): Response
    {
        return $this->page('products', 'Products', ['products' => $this->db->query('SELECT * FROM products ORDER BY sku')]);
    }

    /**
     * @param array<string, string> $old
     * @param array<string, string> $errors
     */
    private function form(array $old = [], array $errors = []): Response
    {
        return $this->page('add-product', 'Add a product', ['old' => $old, 'errors' => $errors], $errors ? 422 : 200);
    }

    /** @param array<mixed> $form */
    private function add(array $form): Response
    {
        $in = [];
        foreach (['oushodh_uuid', 'label', 'sku', 'price', 'stock'] as $name) {
            $in[$name] = is_string($form[$name] ?? null) ? trim($form[$name]) : '';
        }
        $in['needs_prescription'] = isset($form['needs_prescription']) ? '1' : '0';

        $errors = array_filter([
            'oushodh_uuid' => preg_match('/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/D', $in['oushodh_uuid']) ? '' : 'Search for the medicine and pick it from the list.',
            'label' => $in['label'] !== '' && mb_strlen($in['label']) <= 150 ? '' : 'Write a name of 1 to 150 letters.',
            'sku' => preg_match('/^[A-Za-z0-9_-]{1,50}$/D', $in['sku']) ? '' : 'Use 1 to 50 letters, numbers, - and _.',
            'price' => preg_match('/^\d{1,7}(\.\d{1,2})?$/D', $in['price']) ? '' : 'Write a price such as 12.50.',
            'stock' => preg_match('/^\d{1,7}$/D', $in['stock']) ? '' : 'Write a whole number.',
        ]);
        if (!isset($errors['sku']) && $this->find($in['sku'])) {
            $errors['sku'] = 'You already have a product with this SKU.';
        }
        if ($errors) {
            return $this->form($in, $errors);
        }

        $this->db->prepare('INSERT INTO products (oushodh_uuid, label, sku, price, stock, needs_prescription) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute(array_values($in));

        return new Response('', 303, ['Location' => '/products/' . $in['sku']]);
    }

    private function product(string $sku): Response
    {
        $product = $this->find($sku);
        if (!$product) {
            return $this->notFound();
        }

        // Details are read live, each time the page opens. They are not saved.
        $medicine = null;
        if ($product['oushodh_uuid'] !== null) {
            try {
                $answer = $this->client?->getMedicine($product['oushodh_uuid']);
                $medicine = $answer ? new Medicine($answer) : null;
            } catch (OushodhException $e) {
                error_log("Oushodh: no details for $sku: " . $e->getMessage());
            }
        }
        // Two records were merged: the answer carries the ID to keep.
        if ($medicine && $medicine->uuid !== $product['oushodh_uuid']) {
            $this->db->prepare('UPDATE products SET oushodh_uuid = ? WHERE sku = ?')->execute([$medicine->uuid, $sku]);
        }

        return $this->page('product', $product['label'], ['product' => $product, 'medicine' => $medicine]);
    }

    private function search(mixed $q): Response
    {
        $q = is_string($q) ? trim($q) : '';
        if (mb_strlen($q) < 3 || mb_strlen($q) > 100) {
            return Response::json(['error' => 'Type at least 3 letters.'], 400);
        }
        if (!$this->client) {
            return Response::json(['error' => self::NO_KEY], 503);
        }
        try {
            $items = $this->client->search($q, limit: 10)->items;
        } catch (OushodhException $e) {
            error_log('Oushodh: search failed: ' . $e->getMessage());

            return Response::json(['error' => 'Search is not available right now. Try again in a moment.'], 502);
        }

        return Response::json(['items' => array_map(fn($m) => (new Medicine($m))->row(), $items)]);
    }

    private function image(string $file): Response
    {
        if (!$this->client || !Medicine::isPictureName($file)) {
            return $this->notFound();
        }
        try {
            return Response::picture($this->client->getImage($file));
        } catch (OushodhException) {
            return $this->notFound();
        }
    }

    /** @return array<string, mixed>|false */
    private function find(string $sku): array|false
    {
        $stmt = $this->db->prepare('SELECT * FROM products WHERE sku = ?');
        $stmt->execute([$sku]);

        return $stmt->fetch();
    }

    private function notFound(): Response
    {
        return $this->page('not-found', 'Not found', [], 404);
    }

    /** @param array<string, mixed> $vars */
    private function page(string $view, string $title, array $vars = [], int $status = 200): Response
    {
        return new Response(View::page($view, $title, $this->client !== null, $vars), $status);
    }
}
