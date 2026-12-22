# Oushodh example: e-pharmacy product catalogue (PHP)

This example is a small server that renders HTML for an online pharmacy. Your own table holds your SKU, the Oushodh
medicine `uuid`, your price, your stock and whether a prescription is needed. A product page reads the medicine's
details from Oushodh each time it opens, and shows them next to your price and stock.

It is an example, not production software. It has no cart, no login and no checkout.

## Rules it shows

- The key stays on the server: read from `OUSHODH_API_KEY`. The browser gets HTML from this server and never talks to
  the API.
- Store IDs, not API answers: `products` holds the `uuid` beside your own data. No name, generic, strength, MRP or
  picture from an answer is saved. `label` is your own listing title.
- Read details live: `GET /products/:sku` calls Get a medicine by `uuid` when the page opens.
- `needs_prescription` is the store's own rule. The API has no such field.
- A null field is left out. It is never shown as 0.
- Errors: when the API fails, the page shows your own fields and says that medicine details are unavailable, and the
  error is logged. The SDK retries `429 rate_limited` itself, and waits for `Retry-After`. A used-up daily or monthly
  limit is not retried.
- All output is escaped.
- Not medical advice: the data describes medicines.

## Setup

PHP 8.2 or newer, Composer, and the `pdo_sqlite` extension.

```sh
composer install
cp .env.example .env     # then put your key after OUSHODH_API_KEY=
```

Use a test key from the member portal (https://app.oushodh.dev) while you try it. A new account starts on the free
tier: one test key and 300 requests a month, enough to try this example. Sign up at https://app.oushodh.dev/sign-up.

| Variable | What it does |
|---|---|
| `OUSHODH_API_KEY` | Your API key. Required. Keep it on the server. |
| `OUSHODH_BASE_URL` | Optional. Default `https://api.oushodh.dev`. |
| `SHOP_DB` | Optional. Path of the SQLite file. Default `data/shop.sqlite`. |

The database is created on the first request with four products (the `uuid` values are matched rows of the migration
example). One of them, `1015`, needs a prescription.

## Run

```sh
php -S localhost:8080 public/index.php
```

Open http://localhost:8080.

| Route | What it does |
|---|---|
| `GET /` | Lists the products in your table, with your price, stock and prescription rule. No API call. |
| `GET /products/:sku` | The medicine's name, generic, strength, form, maker, pack, MRPs with their source and picture, read live, plus your price and stock. |

Tests run with no network and no key:

```sh
composer test
```

## Files

- `public/index.php`: the router for the built-in server.
- `src/Shop.php`: the two pages.
- `src/Db.php`: the table and the seed products.
- `src/Env.php`: reads `.env` and makes the client.

## Links

- Integration guide: https://oushodh.dev/docs/integration
- This example's page: https://oushodh.dev/docs/integration/e-pharmacy
- Terms of use: https://oushodh.dev/terms-of-use

Licence: MIT.
