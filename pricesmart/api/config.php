<?php
/**
 * PriceSmart - Shared DB connection + session bootstrap
 * Included at the top of every api/*.php file.
 */

// Allow the frontend (served from the same XAMPP htdocs) to call these endpoints
// with cookies (needed for PHP session-based login). Skipped when run from the CLI
// (e.g. by a scheduled task), where there is no HTTP response to send headers on.
if (php_sapi_name() !== 'cli') {
    header("Access-Control-Allow-Origin: http://localhost");
    header("Access-Control-Allow-Credentials: true");
    header("Access-Control-Allow-Headers: Content-Type");
    header("Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS");
    header("Content-Type: application/json");

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit;
    }

    session_start();
}

// ---- Database credentials (default XAMPP values) ----
$DB_HOST = "localhost";
$DB_NAME = "pricesmart";
$DB_USER = "root";
$DB_PASS = "";

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Database connection failed. Did you import database/pricesmart.sql in phpMyAdmin? (" . $conn->connect_error . ")"]);
    exit;
}
$conn->set_charset("utf8mb4");

/** Helper: read JSON body of a POST/DELETE request */
function get_json_body() {
    $data = json_decode(file_get_contents("php://input"), true);
    return is_array($data) ? $data : [];
}

/** Helper: require the user to be logged in (checks PHP session) */
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(["error" => "Not logged in"]);
        exit;
    }
    return $_SESSION['user_id'];
}
