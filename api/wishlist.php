<?php
// FR5.1 - Add or remove a product from the wishlist; persist and show item count
require_once 'config.php';
require_once 'csrf.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // List current user's wishlist (also usable just to get the item count)
    $userId = require_login();

    $stmt = $conn->prepare("
        SELECT w.id AS wishlist_id, w.target_price, p.id AS product_id, p.name, p.category, p.image_url, p.rating
        FROM wishlist w
        JOIN products p ON p.id = w.product_id
        WHERE w.user_id = ?
        ORDER BY w.created_at DESC
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    $items = [];
    while ($row = $result->fetch_assoc()) {
        // attach current lowest price for each wishlist item
        $priceStmt = $conn->prepare("SELECT MIN(price) AS lowest FROM prices WHERE product_id = ?");
        $priceStmt->bind_param("i", $row['product_id']);
        $priceStmt->execute();
        $lowest = $priceStmt->get_result()->fetch_assoc()['lowest'];
        $priceStmt->close();

        $items[] = [
            "wishlist_id" => (int)$row['wishlist_id'],
            "product_id" => (int)$row['product_id'],
            "name" => $row['name'],
            "category" => $row['category'],
            "image_url" => $row['image_url'],
            "rating" => (float)$row['rating'],
            "target_price" => $row['target_price'] !== null ? (int)$row['target_price'] : null,
            "current_lowest_price" => (int)$lowest,
            "alert_triggered" => ($row['target_price'] !== null && $lowest <= $row['target_price'])
        ];
    }
    $stmt->close();

    echo json_encode(["items" => $items, "count" => count($items)]);
    exit;
}

if ($method === 'POST') {
    // Add to wishlist
    require_csrf();
    $userId = require_login();
    $body = get_json_body();
    $productId = isset($body['product_id']) ? (int)$body['product_id'] : 0;
    $targetPrice = isset($body['target_price']) && $body['target_price'] !== '' ? (int)$body['target_price'] : null;

    if ($productId <= 0) {
        http_response_code(400);
        echo json_encode(["error" => "product_id is required"]);
        exit;
    }

    $stmt = $conn->prepare("
        INSERT INTO wishlist (user_id, product_id, target_price, notified)
        VALUES (?, ?, ?, 0)
        ON DUPLICATE KEY UPDATE target_price = VALUES(target_price), notified = 0
    ");
    $stmt->bind_param("iii", $userId, $productId, $targetPrice);

    if ($stmt->execute()) {
        echo json_encode(["message" => "Added to wishlist"]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Could not add to wishlist"]);
    }
    $stmt->close();
    exit;
}

if ($method === 'DELETE') {
    // Remove from wishlist
    require_csrf();
    $userId = require_login();
    $body = get_json_body();
    $productId = isset($body['product_id']) ? (int)$body['product_id'] : 0;

    if ($productId <= 0) {
        http_response_code(400);
        echo json_encode(["error" => "product_id is required"]);
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $userId, $productId);

    if ($stmt->execute()) {
        echo json_encode(["message" => "Removed from wishlist"]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Could not remove from wishlist"]);
    }
    $stmt->close();
    exit;
}

http_response_code(405);
echo json_encode(["error" => "Method not allowed"]);
