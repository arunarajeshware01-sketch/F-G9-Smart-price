<?php
// Admin-only product management: create, update, delete. Everything goes through
// POST with an "action" field to keep this simple to call from fetch() without
// needing PUT/DELETE body-parsing quirks.
require_once 'config.php';
require_once 'csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed"]);
    exit;
}

require_csrf();
require_admin();

$body = get_json_body();
$action = $body['action'] ?? '';

if ($action === 'list') {
    $result = $conn->query("SELECT id, name, category, image_url, rating, specs FROM products ORDER BY category, name");
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $priceStmt = $conn->prepare("SELECT store, price, original_price FROM prices WHERE product_id = ?");
        $priceStmt->bind_param("i", $row['id']);
        $priceStmt->execute();
        $prices = [];
        $priceRes = $priceStmt->get_result();
        while ($p = $priceRes->fetch_assoc()) {
            $prices[$p['store']] = ["price" => (int)$p['price'], "original_price" => (int)$p['original_price']];
        }
        $priceStmt->close();

        $products[] = [
            "id" => (int)$row['id'],
            "name" => $row['name'],
            "category" => $row['category'],
            "image_url" => $row['image_url'],
            "rating" => (float)$row['rating'],
            "specs" => $row['specs'],
            "prices" => $prices
        ];
    }
    echo json_encode(["products" => $products]);
    exit;
}

if ($action === 'create') {
    $name = trim($body['name'] ?? '');
    $category = trim($body['category'] ?? '');
    $imageUrl = trim($body['image_url'] ?? '');
    $rating = isset($body['rating']) ? (float)$body['rating'] : 0;
    $specs = trim($body['specs'] ?? '');
    $amazon = isset($body['amazon']) ? (int)$body['amazon'] : 0;
    $flipkart = isset($body['flipkart']) ? (int)$body['flipkart'] : 0;
    $croma = isset($body['croma']) ? (int)$body['croma'] : 0;
    $originalPrice = isset($body['original_price']) ? (int)$body['original_price'] : 0;

    if ($name === '' || $category === '' || $amazon <= 0 || $flipkart <= 0 || $croma <= 0) {
        http_response_code(400);
        echo json_encode(["error" => "Name, category, and all three store prices are required"]);
        exit;
    }

    if ($originalPrice <= 0) {
        $originalPrice = max($amazon, $flipkart, $croma);
    }
    if ($imageUrl === '') {
        $imageUrl = "assets/images/iphone-15.svg"; // safe generic fallback icon
    }

    $stmt = $conn->prepare("INSERT INTO products (name, category, image_url, rating, specs) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssds", $name, $category, $imageUrl, $rating, $specs);
    if (!$stmt->execute()) {
        http_response_code(500);
        echo json_encode(["error" => "Could not create product"]);
        exit;
    }
    $productId = $stmt->insert_id;
    $stmt->close();

    $today = date('Y-m-d');
    $priceStmt = $conn->prepare("INSERT INTO prices (product_id, store, price, original_price, date) VALUES (?, ?, ?, ?, ?)");
    foreach ([["Amazon", $amazon], ["Flipkart", $flipkart], ["Croma", $croma]] as $sp) {
        [$store, $price] = $sp;
        $priceStmt->bind_param("isis", $productId, $store, $price, $originalPrice, $today);
        $priceStmt->execute();
    }
    $priceStmt->close();

    // Seed a single price_history point (today) so the chart has at least one data point.
    $avg = round(($amazon + $flipkart + $croma) / 3);
    $histStmt = $conn->prepare("INSERT INTO price_history (product_id, price, date) VALUES (?, ?, ?)");
    $histStmt->bind_param("iis", $productId, $avg, $today);
    $histStmt->execute();
    $histStmt->close();

    echo json_encode(["message" => "Product created", "product_id" => $productId]);
    exit;
}

if ($action === 'update') {
    $productId = isset($body['product_id']) ? (int)$body['product_id'] : 0;
    if ($productId <= 0) {
        http_response_code(400);
        echo json_encode(["error" => "product_id is required"]);
        exit;
    }

    $name = trim($body['name'] ?? '');
    $category = trim($body['category'] ?? '');
    $imageUrl = trim($body['image_url'] ?? '');
    $rating = isset($body['rating']) ? (float)$body['rating'] : 0;
    $specs = trim($body['specs'] ?? '');

    $stmt = $conn->prepare("UPDATE products SET name = ?, category = ?, image_url = ?, rating = ?, specs = ? WHERE id = ?");
    $stmt->bind_param("sssdsi", $name, $category, $imageUrl, $rating, $specs, $productId);
    $stmt->execute();
    $stmt->close();

    // Optional store price updates
    $today = date('Y-m-d');
    foreach (["amazon" => "Amazon", "flipkart" => "Flipkart", "croma" => "Croma"] as $key => $store) {
        if (isset($body[$key]) && (int)$body[$key] > 0) {
            $price = (int)$body[$key];
            $origPrice = isset($body['original_price']) && (int)$body['original_price'] > 0 ? (int)$body['original_price'] : null;

            if ($origPrice !== null) {
                $upd = $conn->prepare("UPDATE prices SET price = ?, original_price = ? WHERE product_id = ? AND store = ?");
                $upd->bind_param("iiis", $price, $origPrice, $productId, $store);
            } else {
                $upd = $conn->prepare("UPDATE prices SET price = ? WHERE product_id = ? AND store = ?");
                $upd->bind_param("iis", $price, $productId, $store);
            }
            $upd->execute();
            $upd->close();
        }
    }

    echo json_encode(["message" => "Product updated"]);
    exit;
}

if ($action === 'delete') {
    $productId = isset($body['product_id']) ? (int)$body['product_id'] : 0;
    if ($productId <= 0) {
        http_response_code(400);
        echo json_encode(["error" => "product_id is required"]);
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $productId);
    if ($stmt->execute()) {
        echo json_encode(["message" => "Product deleted"]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Could not delete product"]);
    }
    $stmt->close();
    exit;
}

http_response_code(400);
echo json_encode(["error" => "Unknown action"]);
