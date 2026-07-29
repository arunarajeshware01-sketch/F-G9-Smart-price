<?php
// FR2.1 - Search bar for product name
// FR2.2 - Filter by category
// FR2.3 - Product cards: image, title, lowest price, store, discount, rating
require_once 'config.php';

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$category = isset($_GET['category']) ? trim($_GET['category']) : 'All';

$sql = "SELECT id, name, category, image_url, rating, specs FROM products WHERE 1=1";
$params = [];
$types = "";

if ($q !== '') {
    $sql .= " AND name LIKE ?";
    $params[] = "%" . $q . "%";
    $types .= "s";
}

if ($category !== '' && $category !== 'All') {
    $sql .= " AND category = ?";
    $params[] = $category;
    $types .= "s";
}

$sql .= " ORDER BY name ASC";

$stmt = $conn->prepare($sql);
if ($types !== "") {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$products = [];
while ($row = $result->fetch_assoc()) {
    $productId = $row['id'];

    // Get all store prices for this product to compute lowest price + discount (FR3.1-3.3)
    $priceStmt = $conn->prepare("SELECT store, price, original_price FROM prices WHERE product_id = ?");
    $priceStmt->bind_param("i", $productId);
    $priceStmt->execute();
    $priceRes = $priceStmt->get_result();

    $lowest = null;
    $lowestStore = null;
    $originalPrice = null;
    while ($p = $priceRes->fetch_assoc()) {
        if ($lowest === null || $p['price'] < $lowest) {
            $lowest = (int)$p['price'];
            $lowestStore = $p['store'];
        }
        $originalPrice = (int)$p['original_price'];
    }
    $priceStmt->close();

    $discount = 0;
    if ($originalPrice && $originalPrice > 0 && $lowest !== null) {
        $discount = round((($originalPrice - $lowest) / $originalPrice) * 100);
    }

    $products[] = [
        "id" => (int)$row['id'],
        "name" => $row['name'],
        "category" => $row['category'],
        "image_url" => $row['image_url'],
        "rating" => (float)$row['rating'],
        "lowest_price" => $lowest,
        "lowest_store" => $lowestStore,
        "original_price" => $originalPrice,
        "discount_percent" => $discount
    ];
}

echo json_encode(["products" => $products]);

$stmt->close();
$conn->close();
