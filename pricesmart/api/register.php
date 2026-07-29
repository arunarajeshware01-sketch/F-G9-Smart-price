<?php
// FR1.1 - Register with Name, Email, and Password
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed"]);
    exit;
}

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

$hashed = password_hash($password, PASSWORD_BCRYPT); // NFR4 - password hashing

$stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $name, $email, $hashed);

if ($stmt->execute()) {
    $userId = $stmt->insert_id;
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_name'] = $name;

    require_once 'mailer.php';
    $safeName = htmlspecialchars($name);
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
            <p style=\"color:#64748b;font-size:0.85rem;\">This is an automated message from a B.Tech mini-project (PriceSmart) — sample data only.</p>
          </div>"
    );

    echo json_encode([
        "message" => "Registration successful",
        "user" => ["id" => $userId, "name" => $name, "email" => $email]
    ]);
} else {
    http_response_code(500);
    echo json_encode(["error" => "Could not create account"]);
}
$stmt->close();
$conn->close();
