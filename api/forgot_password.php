<?php
// Password reset - step 1: request a reset link by email.
// Always returns a generic success message whether or not the email exists, so this
// endpoint can't be used to check which emails are registered.
require_once 'config.php';
require_once 'mailer.php';
require_once 'csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed"]);
    exit;
}

require_csrf();

$body = get_json_body();
$email = trim($body['email'] ?? '');

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(["error" => "A valid email address is required"]);
    exit;
}

$stmt = $conn->prepare("SELECT id, name FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', time() + 60 * 60); // 1 hour

    $upd = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE id = ?");
    $upd->bind_param("ssi", $token, $expires, $user['id']);
    $upd->execute();
    $upd->close();

    $resetLink = "http://localhost/pricesmart/reset-password.html?token={$token}";
    $safeName = htmlspecialchars($user['name']);

    send_email(
        $email,
        $user['name'],
        "Reset your PriceSmart password",
        "<div style=\"font-family:Arial,sans-serif;max-width:480px;margin:0 auto;\">
            <h2 style=\"color:#2563eb;\">Password reset requested</h2>
            <p>Hi {$safeName}, click the link below to set a new password. This link expires in 1 hour.</p>
            <p><a href=\"{$resetLink}\" style=\"color:#2563eb;\">Reset my password</a></p>
            <p style=\"color:#64748b;font-size:0.85rem;\">If you didn't request this, you can safely ignore this email.</p>
          </div>"
    );
}

// Same response regardless of whether the email was found (avoids leaking which emails exist).
echo json_encode(["message" => "If an account exists for that email, a reset link has been sent."]);
$stmt->close();
$conn->close();
