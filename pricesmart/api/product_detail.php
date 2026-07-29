<?php
// FR3.1 - Show prices for the same product from Amazon, Flipkart, Croma
// FR3.2 - Highlight the lowest price (client marks it green/badge using this data)
require_once 'config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(["error" => "Missing or invalid product id"]);
    exit;
}

$stmt = $conn->prepare("SELECT id, name, category, image_url, rating, specs FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(404);
    echo json_encode(["error" => "Product not found"]);
    exit;
}

$product = $result->fetch_assoc();
$stmt->close();

$priceStmt = $conn->prepare("SELECT store, price, original_price, date FROM prices WHERE product_id = ? ORDER BY price ASC");
$priceStmt->bind_param("i", $id);
$priceStmt->execute();
$priceRes = $priceStmt->get_result();

$prices = [];
$lowest = null;
while ($row = $priceRes->fetch_assoc()) {
    $price = (int)$row['price'];
    if ($lowest === null || $price < $lowest) {
        $lowest = $price;
    }
    $prices[] = [
        "store" => $row['store'],
        "price" => $price,
        "original_price" => (int)$row['original_price'],
        "date" => $row['date']
    ];
}
$priceStmt->close();

// Mark the lowest one (FR3.2)
foreach ($prices as &$p) {
    $p['is_lowest'] = ($p['price'] === $lowest);
}
unset($p);

// Is this product already on the logged-in user's wishlist?
$onWishlist = false;
$targetPrice = null;
if (isset($_SESSION['user_id'])) {
    $wStmt = $conn->prepare("SELECT target_price FROM wishlist WHERE user_id = ? AND product_id = ?");
    $wStmt->bind_param("ii", $_SESSION['user_id'], $id);
    $wStmt->execute();
    $wRes = $wStmt->get_result();
    if ($wRes->num_rows > 0) {
        $onWishlist = true;
        $targetPrice = $wRes->fetch_assoc()['target_price'];
    }
    $wStmt->close();
}

echo json_encode([
    "product" => [
        "id" => (int)$product['id'],
        "name" => $product['name'],
        "category" => $product['category'],
        "image_url" => $product['image_url'],
        "rating" => (float)$product['rating'],
        "specs" => $product['specs']
    ],
    "prices" => $prices,
    "lowest_price" => $lowest,
    "on_wishlist" => $onWishlist,
    "target_price" => $targetPrice
]);

$conn->close();
