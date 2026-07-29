<?php
/**
 * PriceSmart - Scheduled price-tracking check ("tracking updates" email).
 *
 * This is the piece that makes price-drop alerts actually track prices over time,
 * rather than only checking once when the alert is first set (that immediate check
 * still happens in alert.php). Run this on a schedule and it will:
 *
 *   1. Look at every wishlist row with a target_price set and notified = 0
 *   2. Compare it to the current lowest price across Amazon/Flipkart/Croma
 *   3. Email the user and mark notified = 1 if the price has dropped to/below target
 *
 * HOW TO SCHEDULE IT (pick one):
 *
 *   Windows (XAMPP):
 *     Task Scheduler -> Create Basic Task -> Trigger: Daily (or hourly) ->
 *     Action: Start a program ->
 *       Program: C:\xampp\php\php.exe
 *       Arguments: "C:\xampp\htdocs\pricesmart\api\send_price_alerts.php"
 *
 *   macOS/Linux (XAMPP/LAMPP):
 *     crontab -e, then add e.g. hourly:
 *       0 * * * * /opt/lampp/bin/php /opt/lampp/htdocs/pricesmart/api/send_price_alerts.php
 *
 *   Manual/browser trigger (fine for demoing in a viva):
 *     http://localhost/pricesmart/api/send_price_alerts.php?key=YOUR_CRON_SECRET
 *     (secret is set in mail_config.php -> cron_secret)
 */

require_once 'config.php';
require_once 'mailer.php';

$isCli = (php_sapi_name() === 'cli');

if (!$isCli) {
    $mailConfig = require __DIR__ . '/mail_config.php';
    $key = $_GET['key'] ?? '';
    if ($key !== $mailConfig['cron_secret']) {
        http_response_code(403);
        echo json_encode(["error" => "Forbidden. Pass ?key=<cron_secret from mail_config.php>, or run this script from the command line."]);
        exit;
    }
}

$sql = "
    SELECT w.id AS wishlist_id, w.user_id, w.product_id, w.target_price,
           u.name AS user_name, u.email AS user_email,
           p.name AS product_name
    FROM wishlist w
    JOIN users u ON u.id = w.user_id
    JOIN products p ON p.id = w.product_id
    WHERE w.target_price IS NOT NULL AND w.notified = 0
";

$result = $conn->query($sql);
$checked = 0;
$emailed = 0;

while ($row = $result->fetch_assoc()) {
    $checked++;

    $priceStmt = $conn->prepare("SELECT MIN(price) AS lowest FROM prices WHERE product_id = ?");
    $priceStmt->bind_param("i", $row['product_id']);
    $priceStmt->execute();
    $lowest = (int)$priceStmt->get_result()->fetch_assoc()['lowest'];
    $priceStmt->close();

    if ($lowest <= $row['target_price']) {
        $safeProduct = htmlspecialchars($row['product_name']);
        $sent = send_email(
            $row['user_email'],
            $row['user_name'],
            "Price drop: {$row['product_name']} is now ₹{$lowest}",
            "<div style=\"font-family:Arial,sans-serif;max-width:480px;margin:0 auto;\">
                <h2 style=\"color:#16a34a;\">Price drop alert 🔔</h2>
                <p><b>{$safeProduct}</b> just hit <b>₹{$lowest}</b>, at or below your target of ₹{$row['target_price']}.</p>
                <p style=\"color:#64748b;font-size:0.85rem;\">Log in to PriceSmart to view the comparison and buy from the lowest-priced store. This is an automated tracking update from a B.Tech mini-project — sample data only.</p>
              </div>"
        );

        if ($sent) {
            $emailed++;
            $markStmt = $conn->prepare("UPDATE wishlist SET notified = 1 WHERE id = ?");
            $markStmt->bind_param("i", $row['wishlist_id']);
            $markStmt->execute();
            $markStmt->close();
        }
    }
}

$summary = "Checked {$checked} tracked item(s), sent {$emailed} price-drop email(s).";

if ($isCli) {
    echo $summary . PHP_EOL;
} else {
    echo json_encode(["message" => $summary, "checked" => $checked, "emailed" => $emailed]);
}

$conn->close();
