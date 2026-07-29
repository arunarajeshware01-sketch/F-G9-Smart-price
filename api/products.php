<?php
// FR2.1 - Search bar for product name
// FR2.2 - Filter by category
// FR2.3 - Product cards: image, title, lowest price, store, discount, rating
// Also supports: searching product specs (not just name), min/max price filtering,
// and sorting (price_asc, price_desc, rating_desc, name).
require_once 'config.php';

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$category = isset($_GET['category']) ? trim($_GET['category']) : 'All';
$minPrice = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? (int)$_GET['min_price'] : null;
$maxPrice = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (int)$_GET['max_price'] : null;
$sortBy = isset($_GET['sort']) ? trim($_GET['sort']) : 'name';

$sql = "SELECT id, name, category, image_url, rating, specs FROM products WHERE 1=1";
$params = [];
$types = "";

if ($q !== '') {
    $sql .= " AND (name LIKE ? OR specs LIKE ?)";
    $params[] = "%" . $q . "%";
    $params[] = "%" . $q . "%";
    $types .= "ss";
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

    // 30-day trend: compare the oldest vs newest price_history entry so the listing can show
    // "price dropped X% in 30 days" / "price rose X% in 30 days" without opening the product.
    $histStmt = $conn->prepare("SELECT price FROM price_history WHERE product_id = ? ORDER BY date ASC");
    $histStmt->bind_param("i", $productId);
    $histStmt->execute();
    $histRes = $histStmt->get_result();
    $historyPrices = [];
    while ($h = $histRes->fetch_assoc()) {
        $historyPrices[] = (int)$h['price'];
    }
    $histStmt->close();

    $trendPercent = 0;
    $trendDirection = "flat";
    if (count($historyPrices) >= 2) {
        $oldest = $historyPrices[0];
        $newest = $historyPrices[count($historyPrices) - 1];
        if ($oldest > 0) {
            $trendPercent = round((($newest - $oldest) / $oldest) * 100, 1);
            if ($trendPercent < 0) $trendDirection = "down";
            elseif ($trendPercent > 0) $trendDirection = "up";
        }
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
        "discount_percent" => $discount,
        "trend_percent" => $trendPercent,
        "trend_direction" => $trendDirection,
        "history" => $historyPrices
    ];
}

// Price-range filter (applied here, not in SQL, since lowest_price is computed above
// from the prices table rather than being a column on products).
if ($minPrice !== null || $maxPrice !== null) {
    $products = array_values(array_filter($products, function ($p) use ($minPrice, $maxPrice) {
        if ($p['lowest_price'] === null) return false;
        if ($minPrice !== null && $p['lowest_price'] < $minPrice) return false;
        if ($maxPrice !== null && $p['lowest_price'] > $maxPrice) return false;
        return true;
    }));
}

// Sorting (also applied here for the same reason — lowest_price/rating comparisons
// need the computed array, not a raw SQL column).
switch ($sortBy) {
    case 'price_asc':
        usort($products, function ($a, $b) {
            $av = $a['lowest_price'] !== null ? $a['lowest_price'] : PHP_INT_MAX;
            $bv = $b['lowest_price'] !== null ? $b['lowest_price'] : PHP_INT_MAX;
            return $av <=> $bv;
        });
        break;
    case 'price_desc':
        usort($products, function ($a, $b) {
            $av = $a['lowest_price'] !== null ? $a['lowest_price'] : -1;
            $bv = $b['lowest_price'] !== null ? $b['lowest_price'] : -1;
            return $bv <=> $av;
        });
        break;
    case 'rating_desc':
        usort($products, function ($a, $b) {
            return $b['rating'] <=> $a['rating'];
        });
        break;
    // 'name' (default): already sorted by the SQL ORDER BY name ASC above.
}

echo json_encode(["products" => $products]);

$stmt->close();
$conn->close();
