<?php
// Verifies a user's email address using the token emailed at registration.
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed"]);
    exit;
}

$body = get_json_body();
$token = trim($body['token'] ?? '');

if ($token === '') {
    http_response_code(400);
    echo json_encode(["error" => "Missing verification token"]);
    exit;
}

$stmt = $conn->prepare("SELECT id, email_verified FROM users WHERE verification_token = ?");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid or already-used verification link."]);
    exit;
}

$user = $result->fetch_assoc();

if ((int)$user['email_verified'] === 1) {
    echo json_encode(["message" => "Your email is already verified."]);
    exit;
}

$upd = $conn->prepare("UPDATE users SET email_verified = 1, verification_token = NULL WHERE id = ?");
$upd->bind_param("i", $user['id']);

if ($upd->execute()) {
    echo json_encode(["message" => "Email verified successfully!"]);
} else {
    http_response_code(500);
    echo json_encode(["error" => "Could not verify email"]);
}

$upd->close();
$stmt->close();
$conn->close();
