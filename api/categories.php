<?php
// Returns each distinct category with its product count and a representative
// image (first product's icon) — powers the home page's category tile grid.
require_once 'config.php';

$sql = "SELECT category, COUNT(*) AS product_count, MIN(id) AS sample_id
        FROM products
        GROUP BY category
        ORDER BY category ASC";

$result = $conn->query($sql);

$categories = [];
while ($row = $result->fetch_assoc()) {
    $imgStmt = $conn->prepare("SELECT image_url FROM products WHERE id = ?");
    $imgStmt->bind_param("i", $row['sample_id']);
    $imgStmt->execute();
    $img = $imgStmt->get_result()->fetch_assoc()['image_url'];
    $imgStmt->close();

    $categories[] = [
        "name" => $row['category'],
        "count" => (int)$row['product_count'],
        "image_url" => $img
    ];
}

echo json_encode(["categories" => $categories]);
$conn->close();
