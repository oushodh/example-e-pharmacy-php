# Oushodh example: an online pharmacy catalogue (PHP)

A small plain-PHP app for an online pharmacy: your products, prices and stock, with the medicine's details read live
from the [Oushodh API](https://oushodh.dev/docs) through its PHP SDK.

## Start in 3 steps

You need PHP 8.2 or newer with `pdo_sqlite`, `mbstring` and `fileinfo`, and Composer.

1. Clone it and set it up. This installs the packages and makes `.env`.

   ```sh
   git clone https://github.com/oushodh/example-e-pharmacy-php.git
   cd example-e-pharmacy-php
   composer setup
   ```

2. Get a free key at https://app.oushodh.dev/keys and put it in `.env`:

   ```
   OUSHODH_API_KEY=your-key
   ```

3. Start it, then open http://localhost:8080.

   ```sh
   composer start
   ```

The first request creates a SQLite database with four products. With no key the app still starts, and its pages say
what to do.

## What you get

| Route | What it does |
|---|---|
| `GET /` | Your products, with your price, stock and prescription rule. No API call. |
| `GET /add-product` | The form. A search box picks the medicine. |
| `POST /products` | Saves the medicine's `uuid` with your SKU, name, price, stock and prescription rule. |
| `GET /products/{sku}` | Your fields, and the medicine's details read live. |
| `GET /search?q=` | At least 3 letters. At most 10 rows for the search box, as JSON. |
| `GET /images/{file}` | A medicine picture, passed through this app. |

There is no cart, no checkout and no login.

## How it works

- **The SDK.** The app calls the API with [`oushodh/oushodh-php`](https://oushodh.dev/docs/sdks). `src/Env.php` makes
  the client, and `src/Shop.php` uses it.
- **The key** stays on the server, in `OUSHODH_API_KEY`. The browser talks only to this app, for pictures too.
- **IDs, not answers.** The `products` table holds the `uuid` beside your own data. No name, price or text from an
  answer is saved or cached. When two records are merged, the answer carries the `uuid` to keep, and the app saves it.
- **Live details.** The product page reads the medicine each time it opens. A `null` is left out, never shown as 0.
  Prices from the API are MRPs with their source beside them.
- **`needs_prescription`** is your shop's own rule. The API has no such field.
- **Errors.** A page opens even when the API does not answer: it shows your own fields and "Medicine details are not
  available right now." The SDK tries a `5xx`, a network error and `rate_limited` up to two more times, and never
  repeats `quota_exceeded` or a daily limit. One try takes 8 seconds at most.
- **No long waits.** The SDK waits as long as `Retry-After` says, which can be a minute. A visitor should not wait that
  long, so `src/PageClient.php` turns a wait of more than 5 seconds into an error.
- PHP's error log gets the status, the error code and the `X-Request-Id`, never the key.
- A form sent from another site is refused (`src/Csrf.php`).

## Where to change things

| I want to… | File |
|---|---|
| change the timeout or the retries | `src/PageClient.php` |
| add a route | `src/Shop.php` |
| show another field of a medicine | `src/Medicine.php` |
| add a column or other first products | `src/Db.php` |
| change a page or the shop's name | `views/` |
| change the look | `public/app.css` |
| change the search box | `public/search.js` |

## Tests

```sh
composer test      # no key and no network
composer types     # type check, with PHPStan
```

## Put it online

1. Set these on the server, or in `.env`:

   | Variable | What it is |
   |---|---|
   | `OUSHODH_API_KEY` | Your key. A live site needs a production key, which needs a plan. |
   | `OUSHODH_BASE_URL` | Optional. Default `https://api.oushodh.dev`. |
   | `SHOP_DB` | Optional. Path of the SQLite file. Default `data/shop.sqlite`. |

2. Run `composer install --no-dev --optimize-autoloader`.
3. Point the web server at `public/`, and send every address that is not a file there to `public/index.php`. PHP must
   be able to write to the folder of the SQLite file. `composer start` is for your own computer only.
4. Put a login in front of `/add-product`, `/products` and `/search` first. Without one, anybody can add products and
   use up your requests.

## Limits

- [Limits and quota](https://oushodh.dev/docs/rate-limits): a free account has 300 requests a month, 10 a minute, and 30 searches a minute.
  Each search and each product page is one request.
- [What you may store](https://oushodh.dev/docs/what-you-may-store): IDs and your own records, not a copy of the answers.

## Links

- This example's page: https://oushodh.dev/docs/integration/e-pharmacy
- SDKs: https://oushodh.dev/docs/sdks
- Terms of use: https://oushodh.dev/terms-of-use

Not medical advice: the data describes medicines.

Licence: MIT.
