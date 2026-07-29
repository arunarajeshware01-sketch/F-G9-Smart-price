<?php
// FR4.1 - Store 30-day price history for each product
// FR4.2 - Provide data for a line graph showing High / Low / Average
require_once 'config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(["error" => "Missing or invalid product id"]);
    exit;
}

$stmt = $conn->prepare("SELECT price, date FROM price_history WHERE product_id = ? ORDER BY date ASC");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

$history = [];
$prices = [];
while ($row = $result->fetch_assoc()) {
    $history[] = ["date" => $row['date'], "price" => (int)$row['price']];
    $prices[] = (int)$row['price'];
}
$stmt->close();

if (count($prices) === 0) {
    echo json_encode(["history" => [], "high" => null, "low" => null, "average" => null]);
    exit;
}

$high = max($prices);
$low = min($prices);
$average = round(array_sum($prices) / count($prices));

echo json_encode([
    "history" => $history,
    "high" => $high,
    "low" => $low,
    "average" => $average
]);

$conn->close();
