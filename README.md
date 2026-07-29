<<<<<<< HEAD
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

> **Bug fix in this version:** the sample-price generator had Flipkart's random range set
> lower than Amazon's and Croma's on every single product, so Flipkart always won the
> "Lowest" badge — not realistic. Fixed so all three stores draw from the same range, so any
> of the three can end up cheapest per product (checked: ~13/18/17 split across
> Amazon/Flipkart/Croma in the current data, no built-in bias).
>
> **If you want this fix without losing your accounts:** run
> `database/fix_store_price_bias.sql` in phpMyAdmin's SQL tab (paste → Go). It updates
> today's prices **and** regenerates the 30-day price_history to match — verified to produce
> the exact same numbers as a fresh import, just without touching your `users`/`wishlist` data.
>
> **For a fully clean fix** (also picks up the 48-product catalogue and `notified` column
> from recent updates, if you're not already on those), do a fresh import instead:

> **New tables/columns in this version:** admin roles, email verification, password reset,
> login lockout, and product reviews. If you already have a working `pricesmart` database
> and just want these new columns/tables **without losing your accounts**, run
> `database/upgrade_v2_schema.sql` in phpMyAdmin's SQL tab instead of reimporting. It's safe
> to run even if a couple of columns already exist (see the comments in that file).
>
> After running it (or a fresh import), admin access is now **automatic and locked to one
> specific email** — see section 6c below for details. No manual `UPDATE users SET is_admin`
> needed anymore unless you're upgrading an account that predates this change.

1. Open **phpMyAdmin**: http://localhost/phpmyadmin
2. Click **Import** (top menu)
3. Choose the file `database/pricesmart.sql` from this project
4. Click **Go**

This creates the `pricesmart` database with 6 tables (`users`, `products`, `prices`,
`price_history`, `wishlist`, `reviews`) and seeds it with 48 sample products across 6
categories, their current prices from Amazon/Flipkart/Croma, and 30 days of price history per
product (used to draw the chart).

No demo user is pre-created — register your own account from the site (passwords are hashed
with bcrypt, per NFR4). Admin access is separate from regular registration — see section 6c.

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
| Admin (was "Future" in SRS §2.3) | `admin.html`, `assets/js/admin.js`, `api/admin_products.php` |

## 6b. Beyond the SRS — shortcomings addressed

A later review flagged several gaps versus a "real" e-commerce site. Here's what got fixed,
and what's still genuinely out of reach for a project using sample data:

**Fixed:**
- **Sort** (Price ↑/↓, Rating) and **price-range filter** on the home page results — was
  actually a live bug: `api/products.php` parsed `sort`/`min_price`/`max_price` from the
  request but never applied them. Now it does.
- **Search now matches specs too**, not just the product name.
- **Confirmation dialog** before removing a wishlist item (`assets/js/wishlist.js`).
- **Forgot / reset password** — `forgot-password.html` → emails a time-limited reset link →
  `reset-password.html`. Uses the same `api/mailer.php` as the price-drop emails.
- **Email verification** — registration sends a verification link (`verify-email.html`);
  login is *not* blocked for unverified accounts (a deliberate choice — losing access because
  a verification email didn't arrive would be worse for a demo project), but the account's
  `email_verified` flag is tracked and returned to the frontend if you want to gate features
  on it later.
- **Login rate-limiting** — 5 failed attempts locks the account for 10 minutes
  (`api/login.php`, `users.failed_login_attempts` / `lockout_until`).
- **CSRF protection** — every state-changing request (login, register, wishlist, alerts,
  reviews, admin actions) must include a per-session token (`api/csrf.php`,
  `api/csrf_token.php`, wired automatically by `apiPost()` in `assets/js/common.js`).
- **Product reviews** — star rating + comment per user per product, shown on the product
  page with a running average (`api/reviews.php`, reviews section in `assets/js/product.js`).
- **Compare view** — tick 2-4 products from the results grid (checkbox on each card) and a
  floating bar lets you jump to `compare.html` for a side-by-side specs/price table.
- **Basic admin panel** — `admin.html`, gated by an `is_admin` flag on the user's account
  (nothing is seeded as admin by default — see section 3's migration note for how to promote
  your own account). Lets you add/edit/delete products through a form instead of raw SQL.

**Still not possible without real API access** (unchanged from the earlier conversation):
- Live, real prices from Amazon/Flipkart/Croma — no free public API exists for this; the
  store buttons open a real search but can't show a real matching price.
- Guaranteed exact-product matching on those external searches.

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

## 6c. Admin access — locked to one specific account

Admin access is **not** a role anyone can grant themselves, and it's **not** based on who
registers first. It's hardcoded to one email address, defined in `api/config.php`:

```php
define('PRICESMART_ADMIN_EMAIL', 'harshadkapgate7@gmail.com');
```

**How it works:**
- If you register with that exact email, your account is automatically made admin.
- If you already have an account with that email, logging in automatically grants (or
  re-confirms) admin — no manual SQL needed.
- Every other account, no matter what, is treated as a regular user — even if its
  `is_admin` column somehow got set to 1 by hand, `require_admin()` in `api/config.php`
  double-checks the email on every request and refuses access if it doesn't match.
- Regular users never see an "Admin" link in the navbar — it's controlled by both the
  backend session (server-verified) and the `is_admin` flag returned at login, not just
  hidden with CSS.

**Two separate login entry points:**
- `login.html` — the normal login for everyone (browsing, wishlist, reviews, alerts).
- `admin-login.html` — a separate page, only reachable via an "Admin Login" button shown
  on the navbar **when no one is logged in**. It calls the same `login.php` endpoint, but
  if the account that logs in isn't the admin account, it's immediately logged back out
  and shown "This account does not have admin access" — it won't leave a non-admin user
  signed in through the admin form.

**To change who the admin is:** edit the `PRICESMART_ADMIN_EMAIL` constant in
`api/config.php` to a different email, then have that account log in once (or register)
to pick up admin status.

## 7. Project structure

```
pricesmart/
├── api/                       PHP REST endpoints (JSON in/out)
│   ├── config.php              DB connection + session bootstrap + CSRF token (shared)
│   ├── csrf.php                CSRF token verification helper
│   ├── csrf_token.php          returns the current session's CSRF token
│   ├── mail_config.php         SMTP credentials (fill in your own — see section 6a)
│   ├── mailer.php              minimal dependency-free SMTP mailer
│   ├── register.php            + sends welcome + verification email
│   ├── login.php               + rate-limiting (5 attempts → 10 min lockout)
│   ├── logout.php
│   ├── forgot_password.php     emails a time-limited password reset link
│   ├── reset_password.php      validates the reset token, sets new password
│   ├── verify_email.php        validates the emailed verification token
│   ├── categories.php          category list + counts (home page tiles)
│   ├── products.php            list/search(name+specs)/filter(price)/sort
│   ├── product_detail.php      single product + store price comparison
│   ├── price_history.php       30-day history for the chart
│   ├── wishlist.php            GET list / POST add / DELETE remove
│   ├── alert.php               set + evaluate a price-drop target, emails if already met
│   ├── send_price_alerts.php   scheduled re-check → "tracking update" emails
│   ├── reviews.php             GET reviews for a product / POST your own review
│   └── admin_products.php      admin-only: list/create/update/delete products
├── assets/
│   ├── css/style.css
│   ├── images/                 unused now (old SVG icons, kept in case you switch back)
│   └── js/
│       ├── common.js           shared API helpers, CSRF, navbar auth state, footer
│       ├── app.js              home page (categories, search, sort/filter, compare, recent)
│       ├── product.js          product detail (comparison, chart, wishlist, alert, reviews)
│       ├── auth.js             login/register forms
│       ├── wishlist.js         wishlist page
│       ├── admin.js            admin product management
│       └── compare.js          side-by-side product comparison page
├── database/
│   ├── pricesmart.sql              schema + seed data (fresh install)
│   ├── upgrade_v2_schema.sql        adds admin/verification/reset/reviews to an existing DB
│   ├── fix_store_price_bias.sql     fixes the Flipkart-always-cheapest bug (see section 3)
│   └── update_images.sql            image-only patch (legacy, see note in section 3)
├── index.html
├── product.html
├── login.html
├── register.html
├── wishlist.html
├── forgot-password.html
├── reset-password.html
├── verify-email.html
├── admin.html
├── admin-login.html
├── compare.html
├── deals.html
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
notifications and the Admin role, both also listed there as future scope, were added anyway
per later requests — see section 6a and 6b.)
=======
# group-9-Smart-price
>>>>>>> d7af46620e2564953121057b57ad88967eff58bf
