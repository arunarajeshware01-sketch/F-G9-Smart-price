<?php
// Password reset - step 2: validate the token from the emailed link and set a new password.
require_once 'config.php';
require_once 'csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed"]);
    exit;
}

require_csrf();

$body = get_json_body();
$token = trim($body['token'] ?? '');
$newPassword = $body['password'] ?? '';

if ($token === '' || $newPassword === '') {
    http_response_code(400);
    echo json_encode(["error" => "Token and new password are required"]);
    exit;
}

if (strlen($newPassword) < 6) {
    http_response_code(400);
    echo json_encode(["error" => "Password must be at least 6 characters"]);
    exit;
}

$stmt = $conn->prepare("SELECT id, reset_token_expires FROM users WHERE reset_token = ?");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(400);
    echo json_encode(["error" => "This reset link is invalid. Please request a new one."]);
    exit;
}

$user = $result->fetch_assoc();

if (strtotime($user['reset_token_expires']) < time()) {
    http_response_code(400);
    echo json_encode(["error" => "This reset link has expired. Please request a new one."]);
    exit;
}

$hashed = password_hash($newPassword, PASSWORD_BCRYPT);
$upd = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expires = NULL, failed_login_attempts = 0, lockout_until = NULL WHERE id = ?");
$upd->bind_param("si", $hashed, $user['id']);

if ($upd->execute()) {
    echo json_encode(["message" => "Password updated. You can now log in with your new password."]);
} else {
    http_response_code(500);
    echo json_encode(["error" => "Could not update password"]);
}

$upd->close();
$stmt->close();
$conn->close();
