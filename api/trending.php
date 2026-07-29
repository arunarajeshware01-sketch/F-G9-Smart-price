<?php
// Homepage "Price Trends" feature.
// Scans price_history (last 30 days) for EVERY product and works out which ones
// dropped and which ones rose, using the oldest vs newest recorded price. Returns
// two sorted lists (biggest drop first / biggest rise first) plus each product's
// day-by-day price series so the frontend can draw a small trend graph (sparkline).
require_once 'config.php';

$productsResult = $conn->query("SELECT id, name, category, image_url FROM products ORDER BY id ASC");

$trending = [];

while ($product = $productsResult->fetch_assoc()) {
    $stmt = $conn->prepare("SELECT price, date FROM price_history WHERE product_id = ? ORDER BY date ASC");
    $stmt->bind_param("i", $product['id']);
    $stmt->execute();
    $res = $stmt->get_result();

    $history = [];
    while ($row = $res->fetch_assoc()) {
        $history[] = ["date" => $row['date'], "price" => (int)$row['price']];
    }
    $stmt->close();

    if (count($history) < 2) {
        continue; // not enough data points to compute a trend
    }

    $oldest = $history[0]['price'];
    $newest = $history[count($history) - 1]['price'];

    if ($oldest <= 0 || $oldest === $newest) {
        continue; // flat / no usable change over the window
    }

    $changePercent = round((($newest - $oldest) / $oldest) * 100, 1);

    $trending[] = [
        "id" => (int)$product['id'],
        "name" => $product['name'],
        "category" => $product['category'],
        "image_url" => $product['image_url'],
        "start_price" => $oldest,
        "current_price" => $newest,
        "change_percent" => $changePercent,
        "direction" => $changePercent < 0 ? "drop" : "rise",
        "history" => array_map(fn($h) => $h['price'], $history)
    ];
}

$drops = array_values(array_filter($trending, fn($t) => $t['direction'] === 'drop'));
usort($drops, fn($a, $b) => $a['change_percent'] <=> $b['change_percent']); // most negative (biggest drop) first

$rises = array_values(array_filter($trending, fn($t) => $t['direction'] === 'rise'));
usort($rises, fn($a, $b) => $b['change_percent'] <=> $a['change_percent']); // most positive (biggest rise) first

echo json_encode([
    "drops" => $drops,
    "rises" => $rises
]);

$conn->close();
