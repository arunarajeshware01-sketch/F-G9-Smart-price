<?php
// FR6.1 - Enter a target price; if current price <= target, show a notification
// Also emails the user (best-effort) the moment their target is met, and re-arms
// (resets the 'notified' flag) whenever a new/updated target price is set.
require_once 'config.php';
require_once 'mailer.php';
require_once 'csrf.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    require_csrf();
    $userId = require_login();
    $body = get_json_body();
    $productId = isset($body['product_id']) ? (int)$body['product_id'] : 0;
    $targetPrice = isset($body['target_price']) ? (int)$body['target_price'] : 0;

    if ($productId <= 0 || $targetPrice <= 0) {
        http_response_code(400);
        echo json_encode(["error" => "product_id and a positive target_price are required"]);
        exit;
    }

    // Setting/updating a target price re-arms the alert (notified = 0) so a fresh
    // target always gets its own notification instead of silently reusing an old one.
    $stmt = $conn->prepare("
        INSERT INTO wishlist (user_id, product_id, target_price, notified)
        VALUES (?, ?, ?, 0)
        ON DUPLICATE KEY UPDATE target_price = VALUES(target_price), notified = 0
    ");
    $stmt->bind_param("iii", $userId, $productId, $targetPrice);
    $stmt->execute();
    $stmt->close();

    $priceStmt = $conn->prepare("SELECT MIN(price) AS lowest FROM prices WHERE product_id = ?");
    $priceStmt->bind_param("i", $productId);
    $priceStmt->execute();
    $lowest = (int)$priceStmt->get_result()->fetch_assoc()['lowest'];
    $priceStmt->close();

    $triggered = $lowest <= $targetPrice;

    if ($triggered) {
        // Fetch product + user details to send an immediate price-drop email
        $prodStmt = $conn->prepare("SELECT name FROM products WHERE id = ?");
        $prodStmt->bind_param("i", $productId);
        $prodStmt->execute();
        $productName = $prodStmt->get_result()->fetch_assoc()['name'] ?? 'your product';
        $prodStmt->close();

        $userStmt = $conn->prepare("SELECT name, email FROM users WHERE id = ?");
        $userStmt->bind_param("i", $userId);
        $userStmt->execute();
        $user = $userStmt->get_result()->fetch_assoc();
        $userStmt->close();

        if ($user) {
            $safeProduct = htmlspecialchars($productName);
            send_email(
                $user['email'],
                $user['name'],
                "Price drop: {$productName} is now ₹{$lowest}",
                "<div style=\"font-family:Arial,sans-serif;max-width:480px;margin:0 auto;\">
                    <h2 style=\"color:#16a34a;\">Price drop alert 🔔</h2>
                    <p><b>{$safeProduct}</b> just hit <b>₹{$lowest}</b>, at or below your target of ₹{$targetPrice}.</p>
                    <p style=\"color:#64748b;font-size:0.85rem;\">Log in to PriceSmart to view the comparison and buy from the lowest-priced store. This is an automated message from a B.Tech mini-project — sample data only.</p>
                  </div>"
            );

            // Mark as notified so a scheduled re-check (send_price_alerts.php) won't email again
            // until the target price is changed.
            $markStmt = $conn->prepare("UPDATE wishlist SET notified = 1 WHERE user_id = ? AND product_id = ?");
            $markStmt->bind_param("ii", $userId, $productId);
            $markStmt->execute();
            $markStmt->close();
        }
    }

    echo json_encode([
        "message" => "Price alert saved",
        "target_price" => $targetPrice,
        "current_lowest_price" => $lowest,
        "triggered" => $triggered,
        "notification" => $triggered
            ? "Price drop! Current lowest price ₹{$lowest} is at or below your target of ₹{$targetPrice}. A confirmation email has been sent (if email is configured)."
            : "We'll keep watching. Current lowest price is ₹{$lowest}."
    ]);
    exit;
}

http_response_code(405);
echo json_encode(["error" => "Method not allowed"]);
