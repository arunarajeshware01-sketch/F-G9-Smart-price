<?php
// Product reviews - GET lists all reviews for a product, POST submits/updates the
// logged-in user's own review for that product (one review per user per product).
require_once 'config.php';
require_once 'csrf.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $productId = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
    if ($productId <= 0) {
        http_response_code(400);
        echo json_encode(["error" => "product_id is required"]);
        exit;
    }

    $stmt = $conn->prepare("
        SELECT r.id, r.rating, r.comment, r.created_at, u.name AS user_name
        FROM reviews r
        JOIN users u ON u.id = r.user_id
        WHERE r.product_id = ?
        ORDER BY r.created_at DESC
    ");
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $result = $stmt->get_result();

    $reviews = [];
    $sum = 0;
    while ($row = $result->fetch_assoc()) {
        $reviews[] = [
            "id" => (int)$row['id'],
            "rating" => (int)$row['rating'],
            "comment" => $row['comment'],
            "user_name" => $row['user_name'],
            "created_at" => $row['created_at']
        ];
        $sum += (int)$row['rating'];
    }
    $stmt->close();

    $average = count($reviews) > 0 ? round($sum / count($reviews), 1) : null;

    // Does the current logged-in user already have a review here? (so the frontend
    // can show "edit your review" instead of a duplicate submit form)
    $myReview = null;
    if (isset($_SESSION['user_id'])) {
        $mineStmt = $conn->prepare("SELECT id, rating, comment FROM reviews WHERE product_id = ? AND user_id = ?");
        $mineStmt->bind_param("ii", $productId, $_SESSION['user_id']);
        $mineStmt->execute();
        $mineRes = $mineStmt->get_result();
        if ($mineRes->num_rows > 0) {
            $mine = $mineRes->fetch_assoc();
            $myReview = ["rating" => (int)$mine['rating'], "comment" => $mine['comment']];
        }
        $mineStmt->close();
    }

    echo json_encode([
        "reviews" => $reviews,
        "count" => count($reviews),
        "average" => $average,
        "my_review" => $myReview
    ]);
    exit;
}

if ($method === 'POST') {
    require_csrf();
    $userId = require_login();
    $body = get_json_body();
    $productId = isset($body['product_id']) ? (int)$body['product_id'] : 0;
    $rating = isset($body['rating']) ? (int)$body['rating'] : 0;
    $comment = trim($body['comment'] ?? '');

    if ($productId <= 0 || $rating < 1 || $rating > 5) {
        http_response_code(400);
        echo json_encode(["error" => "product_id and a rating from 1-5 are required"]);
        exit;
    }

    if (strlen($comment) > 1000) {
        http_response_code(400);
        echo json_encode(["error" => "Comment is too long (max 1000 characters)"]);
        exit;
    }

    $stmt = $conn->prepare("
        INSERT INTO reviews (product_id, user_id, rating, comment)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment)
    ");
    $stmt->bind_param("iiis", $productId, $userId, $rating, $comment);

    if ($stmt->execute()) {
        echo json_encode(["message" => "Review saved"]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Could not save review"]);
    }
    $stmt->close();
    exit;
}

http_response_code(405);
echo json_encode(["error" => "Method not allowed"]);
