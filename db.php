<?php
// Database connection for the frontend
// Supports both environment variables (Coolify/Docker) and fallback values

$db_host = getenv('DB_HOST') ?: '156.67.219.142';
$db_name = getenv('DB_NAME') ?: 'voting';
$db_user = getenv('DB_USER') ?: 'voting';
$db_pass = getenv('DB_PASS') ?: 'Voting@12345';
$db_port = getenv('DB_PORT') ?: '3306';

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name, (int)$db_port);
if ($conn->connect_errno) {
	error_log('Database connection failed: ' . $conn->connect_error);
	error_log('Connection attempt: ' . $db_host . ':' . $db_port);
	// For production, avoid echoing DB errors. Adjust behavior as needed.
	die('Database connection error.');
}

$conn->set_charset('utf8mb4');

?>

