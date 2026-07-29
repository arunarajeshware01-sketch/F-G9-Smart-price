<?php
// FR1.2 - Login with email/password; session established server-side.
// Adds: account lockout after repeated failed attempts (brute-force protection),
// and CSRF protection.
require_once 'config.php';
require_once 'csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed"]);
    exit;
}

require_csrf();

$body = get_json_body();
$email = trim($body['email'] ?? '');
$password = $body['password'] ?? '';

if ($email === '' || $password === '') {
    http_response_code(400);
    echo json_encode(["error" => "Email and password are required"]);
    exit;
}

$MAX_ATTEMPTS = 5;
$LOCKOUT_MINUTES = 10;

$stmt = $conn->prepare("SELECT id, name, email, password, is_admin, email_verified, failed_login_attempts, lockout_until FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(401);
    echo json_encode(["error" => "Invalid email or password"]);
    exit;
}

$user = $result->fetch_assoc();

// Check lockout
if (!empty($user['lockout_until']) && strtotime($user['lockout_until']) > time()) {
    $waitMinutes = ceil((strtotime($user['lockout_until']) - time()) / 60);
    http_response_code(429);
    echo json_encode(["error" => "Too many failed attempts. Try again in about {$waitMinutes} minute(s)."]);
    exit;
}

if (!password_verify($password, $user['password'])) {
    $attempts = (int)$user['failed_login_attempts'] + 1;

    if ($attempts >= $MAX_ATTEMPTS) {
        $lockoutUntil = date('Y-m-d H:i:s', time() + $LOCKOUT_MINUTES * 60);
        $upd = $conn->prepare("UPDATE users SET failed_login_attempts = 0, lockout_until = ? WHERE id = ?");
        $upd->bind_param("si", $lockoutUntil, $user['id']);
        $upd->execute();
        $upd->close();

        http_response_code(429);
        echo json_encode(["error" => "Too many failed attempts. Account locked for {$LOCKOUT_MINUTES} minutes."]);
        exit;
    }

    $upd = $conn->prepare("UPDATE users SET failed_login_attempts = ? WHERE id = ?");
    $upd->bind_param("ii", $attempts, $user['id']);
    $upd->execute();
    $upd->close();

    $remaining = $MAX_ATTEMPTS - $attempts;
    http_response_code(401);
    echo json_encode(["error" => "Invalid email or password ({$remaining} attempt(s) left before temporary lockout)."]);
    exit;
}

// Successful login: reset attempt counter
$upd = $conn->prepare("UPDATE users SET failed_login_attempts = 0, lockout_until = NULL WHERE id = ?");
$upd->bind_param("i", $user['id']);
$upd->execute();
$upd->close();

// Enforce the single-admin policy: only PRICESMART_ADMIN_EMAIL is ever an admin.
// Self-provisions that account on login, and quietly corrects any other account
// that somehow ended up with is_admin = 1 (e.g. a manual DB edit from before this
// policy existed).
$shouldBeAdmin = (strcasecmp($user['email'], PRICESMART_ADMIN_EMAIL) === 0) ? 1 : 0;
if ((int)$user['is_admin'] !== $shouldBeAdmin) {
    $adminUpd = $conn->prepare("UPDATE users SET is_admin = ? WHERE id = ?");
    $adminUpd->bind_param("ii", $shouldBeAdmin, $user['id']);
    $adminUpd->execute();
    $adminUpd->close();
    $user['is_admin'] = $shouldBeAdmin;
}

$_SESSION['user_id'] = $user['id'];
$_SESSION['user_name'] = $user['name'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['is_admin'] = (int)$user['is_admin'];

echo json_encode([
    "message" => "Login successful",
    "user" => [
        "id" => $user['id'],
        "name" => $user['name'],
        "email" => $user['email'],
        "is_admin" => (bool)$user['is_admin'],
        "email_verified" => (bool)$user['email_verified']
    ]
]);

$stmt->close();
$conn->close();
