<?php
/**
 * PriceSmart - lightweight CSRF protection.
 *
 * Because login uses a PHP session cookie, any state-changing endpoint (register,
 * login, wishlist add/remove, alerts) is otherwise vulnerable to a malicious site
 * tricking a logged-in user's browser into firing a request here on their behalf.
 *
 * Approach: a random token is generated once per session (config.php ensures it
 * exists), exposed to the frontend via api/csrf_token.php, and the frontend must
 * echo it back in an X-CSRF-Token header on every POST/DELETE call. A cross-site
 * page can't read that token (browsers block cross-origin reads of our response),
 * so it can't forge the header.
 */

function require_csrf() {
    $sentToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if ($sessionToken === '' || $sentToken === '' || !hash_equals($sessionToken, $sentToken)) {
        http_response_code(403);
        echo json_encode(["error" => "Invalid or missing CSRF token. Please refresh the page and try again."]);
        exit;
    }
}
