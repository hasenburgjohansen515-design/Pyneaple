# Pyne

Shopping site: PHP + MySQL, hosted on InfinityFree (`pyneaple.com/htdocs`).

- `dir/` is the website. Every push to `main` uploads it to the live site.
- The database updates itself the first time a page loads after a push (`dir/database.php`). It only adds things.
- `tools/` is the product scraper and its output. It is never uploaded to the site.
- Logins live only on the server in `config.local.php`. Never commit that file.
- Photos uploaded on the live site go in `uploads/` on the server. Pushes don't touch them.

## Where things are
| File | What it does |
|---|---|
| `styles.css` | All colors, type and layout. Brand colors are in the first lines. |
| `app.js` | Cart panel, fly-to-cart, search suggestions, endless scroll, snow, Daily Drop |
| `store.php` | Products, cart, coupons, watchlists and Daily Drop logic |
| `parts.php` | Cart panel and Daily Drop panel |
| `api.php` | Background requests from `app.js` |
| `admin.php` | Orders, products, reviews, coupons and settings |

## Product details
Everything is in Admin > Products. Anything left blank stays hidden on the site.

- Options, one kind per line: `Color: Forest #1d5a50 | Cream #eef0ec`
- Specs, one per line: `Material: Steel`
- Size chart, first line is column names: `Size,Chest (in),Length (in)`
- Cost and supplier link are private. Only the admin page shows them.

`products.json` can also use: `brand`, `sku`, `subcategory`, `features`, `specs`, `in_the_box`, `images`, `ships_from`, `delivery_days_min`, `delivery_days_max`, `warranty`, `safety`.
