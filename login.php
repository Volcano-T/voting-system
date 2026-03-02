<?php
session_start();

// If already logged in, go to index
if (isset($_SESSION['user_id'])) {
	header('Location: index.php');
	exit;
}

// Include DB connection (assumes this file sets $conn)
// adjust the path if your DB file is named differently
require_once 'db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$username = trim($_POST['username'] ?? '');
	$password = $_POST['password'] ?? '';

	if ($username === '' || $password === '') {
		$error = 'Please enter username and password.';
	} else {
		// Prepare and execute query (mysqli example)
		// Note: this compares plaintext passwords stored in DB.
		$stmt = $conn->prepare('SELECT id, password FROM users WHERE username = ? LIMIT 1');
		if ($stmt) {
			$stmt->bind_param('s', $username);
			$stmt->execute();
			$res = $stmt->get_result();
			$row = $res->fetch_assoc();
			$stmt->close();

			if ($row && $password === $row['password']) {
				session_regenerate_id(true);
				$_SESSION['user_id'] = $row['id'];
				header('Location: index.php');
				exit;
			} else {
				$error = 'Invalid username or password.';
			}
		} else {
			$error = 'Server error (unable to prepare query).';
		}
	}
}
?>
<!doctype html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Voting System - Login</title>
	<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="style.css">
</head>
<body class="login-page">
	<div class="login-container">
		<div class="login-header">
			<div class="logo">🗳️</div>
			<h1>Voting System</h1>
			<p>Secure Slip & Ballot Management</p>
		</div>
        
		<div class="login-body">
			<form method="post" action="">
				<?php if ($error): ?>
					<div class="error-message">
						✗ <?php echo htmlspecialchars($error); ?>
					</div>
				<?php endif; ?>
                
				<div class="form-group">
					<label for="username">Username</label>
					<input type="text" id="username" name="username" required autofocus>
				</div>
                
				<div class="form-group">
					<label for="password">Password</label>
					<input type="password" id="password" name="password" required>
				</div>
                
				<button type="submit" class="btn btn-primary full">Sign In</button>
			</form>
		</div>
        
		<div class="login-footer">
			<p>© 2024 Voting System. All rights reserved.</p>
		</div>
	</div>
</body>
</html>

