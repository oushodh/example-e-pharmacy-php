<?php

declare(strict_types=1);

use App\{Db, Env, Shop};

require __DIR__ . '/../vendor/autoload.php';

Env::load(__DIR__ . '/../.env');

$shop = new Shop(Db::open(getenv('SHOP_DB') ?: __DIR__ . '/../data/shop.sqlite'), Env::client());
[$status, $html] = $shop->handle($_SERVER['REQUEST_METHOD'], parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

http_response_code($status);
header('Content-Type: text/html; charset=utf-8');
echo $html;
