# Pyne

Shopping site: PHP + MySQL, hosted on InfinityFree (`pyneaple.com/htdocs`).

- `dir/` is the website. Every push to `main` uploads it to the live site.
- `tools/` is the product scraper and its output. It is never uploaded to the site.
- `schema.sql` sets up the database. Run it in phpMyAdmin; it is safe to run again.

Logins live only on the server in `config.local.php` (copy `dir/config.sample.php`). Never commit that file.

To run the scraper: `cd tools/scraper`, set `GROQ_API_KEY`, run `python scraper.py`, then import `tools/list/products.json` at `/admin.php`.
