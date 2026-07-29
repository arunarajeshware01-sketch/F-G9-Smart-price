<?php
// FR1.3 - Logout functionality
require_once 'config.php';

$_SESSION = [];
session_destroy();

echo json_encode(["message" => "Logged out"]);
