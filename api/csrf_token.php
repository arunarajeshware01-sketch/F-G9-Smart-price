<?php
// Returns the current session's CSRF token so the frontend can attach it as an
// X-CSRF-Token header on state-changing requests (see api/csrf.php).
require_once 'config.php';

echo json_encode(["csrf_token" => $_SESSION['csrf_token']]);
$conn->close();
