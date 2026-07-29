<?php
// FR1.1 - Register with Name, Email, and Password
// Also: ONLY harshadkapgate7@gmail.com (PRICESMART_ADMIN_EMAIL in config.php) is ever
// granted admin access — checked here on registration and again on every login, so it
// can't drift even if someone edits the database by hand. Every new account also gets
// an email-verification token (soft verification — login still works without it; see
// api/mail_config.php to actually send the email).
require_once 'config.php';
require_once 'csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed"]);
    exit;
}

require_csrf();

$body = get_json_body();
$name = trim($body['name'] ?? '');
$email = trim($body['email'] ?? '');
$password = $body['password'] ?? '';

if ($name === '' || $email === '' || $password === '') {
    http_response_code(400);
    echo json_encode(["error" => "Name, email and password are all required"]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid email address"]);
    exit;
}

if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(["error" => "Password must be at least 6 characters"]);
    exit;
}

// Check for existing email
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    http_response_code(409);
    echo json_encode(["error" => "An account with this email already exists"]);
    exit;
}
$stmt->close();

// Only PRICESMART_ADMIN_EMAIL is ever granted admin — not "whoever registers first".
$isAdminInt = (strcasecmp($email, PRICESMART_ADMIN_EMAIL) === 0) ? 1 : 0;

$hashed = password_hash($password, PASSWORD_BCRYPT); // NFR4 - password hashing
$verificationToken = bin2hex(random_bytes(24));

$stmt = $conn->prepare("INSERT INTO users (name, email, password, is_admin, verification_token) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssis", $name, $email, $hashed, $isAdminInt, $verificationToken);

if ($stmt->execute()) {
    $userId = $stmt->insert_id;
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_name'] = $name;
    $_SESSION['user_email'] = $email;
    $_SESSION['is_admin'] = $isAdminInt;

    require_once 'mailer.php';
    $safeName = htmlspecialchars($name);
    $verifyLink = "http://localhost/pricesmart/verify-email.html?token={$verificationToken}";

    send_email(
        $email,
        $name,
        "Welcome to PriceSmart, {$name}!",
        "<div style=\"font-family:Arial,sans-serif;max-width:480px;margin:0 auto;\">
            <h2 style=\"color:#2563eb;\">Welcome to PriceSmart, {$safeName} 👋</h2>
            <p>Your account (<b>{$email}</b>) is ready. You can now:</p>
            <ul>
                <li>Compare prices across Amazon, Flipkart and Croma</li>
                <li>Save products to your wishlist</li>
                <li>Set a target price and get emailed the moment it drops</li>
            </ul>
            <p><a href=\"{$verifyLink}\" style=\"color:#2563eb;\">Click here to verify your email address</a> (optional, but recommended).</p>
            <p style=\"color:#64748b;font-size:0.85rem;\">This is an automated message from a B.Tech mini-project (PriceSmart) — sample data only.</p>
          </div>"
    );

    echo json_encode([
        "message" => "Registration successful",
        "user" => [
            "id" => $userId,
            "name" => $name,
            "email" => $email,
            "is_admin" => (bool)$isAdminInt,
            "email_verified" => false
        ]
    ]);
} else {
    http_response_code(500);
    echo json_encode(["error" => "Could not create account"]);
}
$stmt->close();
$conn->close();
