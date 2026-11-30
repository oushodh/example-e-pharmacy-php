<?php

declare(strict_types=1);

namespace App;

use PDO;

final class Db
{
    /** Opens the SQLite file (or ':memory:'), creates the table, and seeds a few products when it is new. */
    public static function open(string $path): PDO
    {
        $pdo = new PDO('sqlite:' . $path, options: [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        // label is the store's own listing title. needs_prescription is the store's own rule: the API has no such field.
        $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS products (
                sku TEXT PRIMARY KEY,
                label TEXT NOT NULL,
                oushodh_uuid TEXT,
                price REAL NOT NULL,
                stock INTEGER NOT NULL,
                needs_prescription INTEGER NOT NULL DEFAULT 0
            )
        SQL);

        if ($pdo->query('SELECT COUNT(*) FROM products')->fetchColumn() === 0) {
            $insert = $pdo->prepare('INSERT INTO products (sku, label, oushodh_uuid, price, stock, needs_prescription) VALUES (?, ?, ?, ?, ?, ?)');
            // The uuids are matched rows of the migration example.
            foreach ([
                ['1001', 'Napa tablets', '01a1ba6f-f4d6-7143-ac84-9376f520eef8', 1.20, 400, 0],
                ['1007', 'Seclo capsules', '01a1ba6f-f71d-74e9-9b5d-7078fe508a55', 7.00, 120, 0],
                ['1008', 'Ace tablets', '01a1ba6f-f258-7524-8967-572db5b736fc', 1.00, 0, 0],
                ['1015', 'Rivotril tablets', '01a1ba6f-f6df-742e-9902-157541188bf0', 10.00, 60, 1],
            ] as $row) {
                $insert->execute($row);
            }
        }

        return $pdo;
    }
}
