# PriceSmart — Setup Guide (XAMPP)

A working implementation of the PriceSmart SRS: **HTML/CSS/JavaScript frontend + PHP REST API
backend + MySQL database**, running entirely inside XAMPP (Apache + MySQL/MariaDB + PHP).

> **Note on stack:** the SRS names Flask/SQLite, but since you're deploying with XAMPP (which
> runs Apache + PHP + MySQL, not Python), this build uses **PHP + MySQL** instead — same
> architecture and feature set, just XAMPP-native so it runs with zero extra installs. The
> frontend also uses plain HTML/CSS/JS instead of React so it can be served directly by Apache
> with no build step.

## 1. Folder placement

Copy the whole `pricesmart` folder into your XAMPP `htdocs` directory, so you end up with:

```
C:\xampp\htdocs\pricesmart\      (Windows)
/opt/lampp/htdocs/pricesmart/    (Linux)
/Applications/XAMPP/htdocs/pricesmart/  (macOS)
```

## 2. Start Apache & MySQL

Open the **XAMPP Control Panel** and click **Start** next to both **Apache** and **MySQL**.

## 3. Import the database

> **Important:** this version grew the catalogue to 48 products (8 per category), added a
> `notified` column to the `wishlist` table (used for price-tracking emails), and switched
> product images from local icons to real photos (hotlinked from Unsplash — needs internet in
> the browser). If you already imported the previous version and just want the new real
> photos without a full reset, run `database/update_images.sql` instead (phpMyAdmin → SQL tab
> → paste → Go) — otherwise, for the new products/schema, do a fresh import:

1. Open **phpMyAdmin**: http://localhost/phpmyadmin
2. Click **Import** (top menu)
3. Choose the file `database/pricesmart.sql` from this project
4. Click **Go**

This creates the `pricesmart` database with 5 tables (`users`, `products`, `prices`,
`price_history`, `wishlist`) and seeds it with 48 sample products across 6 categories,
their current prices from Amazon/Flipkart/Croma, and 30 days of price history per product
(used to draw the chart).

No demo user is pre-created — register your own account from the site (passwords are hashed
with bcrypt, per NFR4).

## 4. Open the site

Visit:

```
http://localhost/pricesmart/index.html
```

That's it — the frontend calls the PHP API in `api/` (relative path `api/...`), which talks to
MySQL. No `npm install`, no build step, no separate server process.

## 5. Design notes

This pass moved the site away from a generic template look, and changed the browsing model:

- **Category-first homepage**: the home page no longer lists products by default — it shows
  only category tiles (Mobiles, Laptops, Headphones, Smartwatch, Tablets, Speakers). Products
  only appear once the user searches or taps a category (`api/categories.php` powers the
  tiles; `assets/js/app.js` gates the results panel behind a search action).
- **No reviews/feedback section** — removed per request; nothing on the site asks for or
  displays user feedback.
- **Recently viewed strip**: a small feature unique to this build — viewing a product saves
  it to `localStorage`, and the homepage shows a horizontal "Recently viewed" row once you
  have at least one. Pure client-side, no schema changes needed.
- **Typography**: Sora (display/headings) + Inter (body) via Google Fonts CDN — requires
  internet on first load; falls back to system fonts otherwise.
- **Color system**: extended the SRS palette (white / blue #2563eb / green #16a34a) with a
  navy (#0f172a) footer/brand panel and an amber accent for discount flags.
- **Product images: real photos, not icons.** Each product now uses a real, verified stock
  photograph (via Unsplash, freely licensed, each one confirmed by directly fetching its
  Unsplash page rather than guessed) instead of the earlier drawn icons. This requires
  internet access in the browser to load (see the note in section 3). The old SVG icons are
  still in `assets/images/` if you want to switch back — just edit the `image_url` column.
  - **Variety within a category:** each category rotates between 2-3 different verified real
    photos across its 8 products (13 unique photos total across 48 products), so adjacent
    products in the same category no longer look identical.
  - **Remaining limitation:** this is still real photos matched at the category level (e.g.
    "a real headphone photo"), not a unique photo confirmed for each of the 48 exact models —
    reliably sourcing 48 individually-verified, correctly-labeled, non-broken product photos
    (especially for less mainstream budget brands) isn't something I can guarantee without
    risking the wrong/broken images from earlier attempts. If you have exact image URLs for
    specific products, send them over and I'll wire those in individually.
- **Auth pages**: split-screen layout (brand panel + form) instead of a plain centered box.
- **Product cards & detail page**: floating discount flag, colored store-pills (Amazon/
  Flipkart/Croma) in the comparison table, sticky product image panel, skeleton loading
  placeholders instead of a plain "Loading..." string.

## 6. What's implemented (mapped to the SRS)

| SRS Requirement | Where |
|---|---|
| FR1.1–1.3 Register/Login/Logout | `api/register.php`, `api/login.php`, `api/logout.php`, `login.html`, `register.html` |
| FR2.1–2.3 Search, category filter, product cards | `index.html`, `assets/js/app.js`, `api/products.php`, `api/categories.php` |
| FR3.1–3.3 Price comparison + lowest-price badge | `product.html`, `api/product_detail.php` |
| FR4.1–4.2 30-day price history line graph | `api/price_history.php`, Chart.js in `assets/js/product.js` |
| FR5.1 Wishlist add/remove + item count | `wishlist.html`, `assets/js/wishlist.js`, `api/wishlist.php` |
| FR6.1 Price-drop alert (demo) + email | `product.html`, `api/alert.php`, `api/send_price_alerts.php`, `api/mailer.php` |
| NFR4 Password hashing | `password_hash()` / `password_verify()` in `api/register.php` / `login.php` |
| Colour palette (#ffffff / #2563eb / #16a34a) | `assets/css/style.css` |
| Responsive grid (4 cols → 1 col) | `.product-grid` in `assets/css/style.css` |

## 6a. Email notifications (registration + price tracking)

Beyond the SRS's minimum ("show a notification"), this build actually **emails** the user:

1. **Welcome email** — sent right after registration (`api/register.php` → `api/mailer.php`).
2. **Immediate price-drop email** — sent the moment a target price you just set is already met
   (`api/alert.php`).
3. **Ongoing tracking updates** — a scheduled script, `api/send_price_alerts.php`, re-checks
   every wishlist item with a target price against the current lowest price and emails you if
   it has since dropped. This is what makes it "tracking" rather than a one-time check.

**Setup (takes ~3 minutes):**

1. Open a Gmail account you're happy to send from, turn on **2-Step Verification**
   (https://myaccount.google.com/security), then generate an **App Password** for "Mail"
   (https://myaccount.google.com/apppasswords) — a 16-character code.
2. Open `api/mail_config.php` and fill in:
   - `"enabled" => true`
   - `"username"` — your Gmail address
   - `"app_password"` — the 16-character App Password (not your normal Gmail password)
   - `"from_email"` — usually the same Gmail address
3. That's it — registration and price alerts will now send real emails. If you skip this
   step, emails are silently skipped (logged to PHP's error log) and nothing else breaks —
   registration, login, wishlist and alerts all still work without email configured.

**Turning on the "tracking updates" schedule** (optional — without this, alerts still fire
immediately when first set, they just won't get rechecked later automatically):

- **Windows:** Task Scheduler → Create Basic Task → Trigger: e.g. every hour → Action:
  Start a program → Program: `C:\xampp\php\php.exe` → Arguments:
  `"C:\xampp\htdocs\pricesmart\api\send_price_alerts.php"`
- **macOS/Linux (XAMPP/LAMPP):** `crontab -e`, then add:
  `0 * * * * /opt/lampp/bin/php /opt/lampp/htdocs/pricesmart/api/send_price_alerts.php`
- **Manual trigger for a demo/viva:** visit
  `http://localhost/pricesmart/api/send_price_alerts.php?key=YOUR_CRON_SECRET` in a browser
  (set `cron_secret` in `mail_config.php` first — the endpoint refuses requests without it).

## 7. Project structure

```
pricesmart/
├── api/                       PHP REST endpoints (JSON in/out)
│   ├── config.php             DB connection + session bootstrap (shared)
│   ├── mail_config.php        SMTP credentials (fill in your own — see section 6a)
│   ├── mailer.php             minimal dependency-free SMTP mailer
│   ├── register.php           + sends welcome email
│   ├── login.php
│   ├── logout.php
│   ├── categories.php         category list + counts (home page tiles)
│   ├── products.php           list/search/filter
│   ├── product_detail.php     single product + store price comparison
│   ├── price_history.php      30-day history for the chart
│   ├── wishlist.php           GET list / POST add / DELETE remove
│   ├── alert.php              set + evaluate a price-drop target, emails if already met
│   └── send_price_alerts.php  scheduled re-check → "tracking update" emails
├── assets/
│   ├── css/style.css
│   ├── images/                unused now (old SVG icons, kept in case you switch back)
│   └── js/
│       ├── common.js          shared API helpers, navbar auth state, footer
│       ├── app.js             home page (categories, search-driven results, recently viewed)
│       ├── product.js         product detail page (comparison, chart, wishlist, alert)
│       ├── auth.js             login/register forms
│       └── wishlist.js        wishlist page
├── database/
│   ├── pricesmart.sql         schema + seed data (import this first)
│   └── update_images.sql      image-only patch (see note in section 3)
├── index.html
├── product.html
├── login.html
├── register.html
├── wishlist.html
└── README.md
```

## 8. How auth works

Login/logout use a **PHP session** (cookie-based) as the source of truth on the server —
every API call that needs a logged-in user (wishlist, alerts) checks `$_SESSION['user_id']`.
The frontend also mirrors the logged-in user's name into `localStorage` purely so the navbar
can show "Hi, Name" without an extra API call on every page load — the actual security check
always happens server-side.

## 9. Troubleshooting

- **"Database connection failed"** → make sure MySQL is running in XAMPP and that you imported
  `database/pricesmart.sql`.
- **Blank product grid / category tiles** → open the browser console (F12); if you see a
  CORS/session error, make sure you're accessing the site via `http://localhost/pricesmart/...`
  (not `file://`).
- **Product images not loading** → they're now hotlinked from Unsplash (real photos), so the
  machine running the browser needs internet access. If that's not available, swap the
  `image_url` values back to the local SVGs in `assets/images/` (still included).
- **No welcome/price-drop emails arriving** → check `api/mail_config.php` has
  `"enabled" => true` and a real Gmail App Password (not your normal password). PHP logs the
  reason to its error log (XAMPP: `xampp/php/logs/php_error_log` or your Apache error log) —
  look for lines starting with "PriceSmart mail:".
- **Gmail rejects the login** → double-check 2-Step Verification is on and you generated the
  App Password from https://myaccount.google.com/apppasswords (a normal Gmail password will
  not work over SMTP).

## 10. Out of scope (per SRS §1.2 / §7.1)

Real-time scraping, browser extension, payment gateway, AI recommendations, and dark mode are
intentionally not implemented — they're listed as future scope in the SRS. (Email
notifications, also listed there as future scope, were added anyway per a later request —
see section 6a.)
