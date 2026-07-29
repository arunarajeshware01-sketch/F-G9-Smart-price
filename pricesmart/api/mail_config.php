<?php
/**
 * PriceSmart - Outgoing email (SMTP) configuration
 *
 * PriceSmart sends two kinds of emails:
 *   1. A welcome email right after registration (FR1.1 follow-up)
 *   2. A price-drop notification when a wishlist item hits its target price (FR6.1)
 *
 * XAMPP's PHP does NOT have a working mail server out of the box, so this project
 * talks to a real SMTP server directly (no external library needed). The easiest
 * option for a student project is a free Gmail account:
 *
 *   1. Turn on 2-Step Verification on that Gmail account:
 *      https://myaccount.google.com/security
 *   2. Create an "App Password" for Mail:
 *      https://myaccount.google.com/apppasswords
 *   3. Paste the generated 16-character app password below (NOT your normal Gmail password).
 *
 * If you leave these as placeholders, registration and alerts still work — emails are
 * just skipped and the reason is logged (see mailer.php), so nothing else breaks.
 */

return [
    "enabled"    => false,               // set true once you've filled in real credentials below
    "smtp_host"  => "smtp.gmail.com",
    "smtp_port"  => 587,                 // 587 = STARTTLS (recommended). 465 = implicit TLS.
    "encryption" => "tls",               // "tls" for port 587, "ssl" for port 465
    "username"   => "your_email@gmail.com",
    "app_password" => "xxxx xxxx xxxx xxxx", // Gmail App Password, spaces are fine
    "from_email" => "your_email@gmail.com",
    "from_name"  => "PriceSmart",

    // Only used by send_price_alerts.php (the scheduled tracking-update check) when it's
    // triggered over HTTP instead of the command line. Change this to a random string of
    // your own before exposing the endpoint to a scheduler that hits it as a URL.
    "cron_secret" => "change-me-to-a-random-string",
];
