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

Options in Admin use one line per kind: `Color: Forest #1d5a50 | Cream #eef0ec`
