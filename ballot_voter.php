<?php
// Start session and check authentication BEFORE any includes
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Load database connection
require_once 'db.php';

$error = '';
$voter = null;
$success = '';

if (empty($_GET['id'])) {
    $error = 'No voter specified.';
} else {
    $id = (int) $_GET['id'];
    
    // Handle done action BEFORE header output
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'done') {
        // Check if ballot not already issued
        $checkStmt = $conn->prepare('SELECT ballot_issued FROM voter WHERE id = ? LIMIT 1');
        if ($checkStmt) {
            $checkStmt->bind_param('i', $id);
            $checkStmt->execute();
            $checkRes = $checkStmt->get_result();
            $checkRow = $checkRes->fetch_assoc();
            $checkStmt->close();
            
            if ($checkRow && strtolower(trim($checkRow['ballot_issued'] ?? 'no')) !== 'yes') {
                // Get current username
                $userStmt = $conn->prepare('SELECT username FROM users WHERE id = ? LIMIT 1');
                if ($userStmt) {
                    $userStmt->bind_param('i', $_SESSION['user_id']);
                    $userStmt->execute();
                    $userRes = $userStmt->get_result();
                    $userRow = $userRes->fetch_assoc();
                    $userStmt->close();
                    $username = $userRow ? $userRow['username'] : 'Unknown';
                    
                    // Update ballot_issued, ballot_issued_by, ballot_issue_time
                    $currentTime = date('Y-m-d h:i:s A');
                    $updateStmt = $conn->prepare('UPDATE voter SET ballot_issued = ?, ballot_issued_by = ?, ballot_issue_time = ? WHERE id = ?');
                    if ($updateStmt) {
                        $updateStmt->bind_param('sssi', $yes, $username, $currentTime, $id);
                        $yes = 'yes';
                        $updateStmt->execute();
                        $updateStmt->close();
                        $success = 'Ballot issued successfully!';
                        // Redirect back to ballot search page
                        header('Location: ballot.php');
                        exit;
                    }
                }
            } else {
                $error = 'Ballot already issued for this voter.';
            }
        }
    }
    
    $stmt = $conn->prepare('SELECT id, name, voter_no, phone, image_path, slip_issued, slip_issued_by, slip_issue_time, ballot_issued, ballot_issued_by, ballot_issue_time FROM voter WHERE id = ? LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        $voter = $res->fetch_assoc();
        $stmt->close();
        if (!$voter) {
            $error = 'Voter not found.';
        }
    } else {
        $error = 'Server error preparing query.';
    }
}

// NOW include header (output HTML)
require_once 'header.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voting System</title>
	<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>

        <h1 class="page-title">Issue Ballot</h1>

        <?php if ($error): ?>
            <div class="error-message">
                ✗ <?php echo htmlspecialchars($error); ?>
            </div>
            <p><a href="ballot.php" class="btn">← Back to search</a></p>
        <?php else: ?>
            <?php if ($success): ?>
                <div class="error-message">
                    ✓ <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <section>
                <div style="margin-bottom: 32px;">
                    <h1 class="page-title">Ballot Issuance</h1>
                    <p class="lead">Complete ballot issuance process for eligible voters</p>
                </div>
                
                <!-- Voter Details Card -->
                <div class="card" style="border-top: 4px solid var(--accent-primary-color); margin-bottom: 20px;">
                    <h2 style="font-size: 18px; font-weight: 600; color: var(--main-text-color); margin: 0 0 20px 0;">👤 Voter Details</h2>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                        <div>
                            <label class="stat-label">Full Name</label>
                            <p style="font-size: 16px; font-weight: 500; color: var(--main-text-color); margin: 0;"><?php echo htmlspecialchars($voter['name']); ?></p>
                        </div>
                        <div>
                            <label class="stat-label">Voter No</label>
                            <p style="font-size: 16px; font-weight: 500; color: var(--main-text-color); margin: 0;"><?php echo htmlspecialchars($voter['voter_no']); ?></p>
                        </div>
                        <div>
                            <label class="stat-label">Phone</label>
                            <p style="font-size: 16px; font-weight: 500; color: var(--main-text-color); margin: 0;"><?php echo htmlspecialchars($voter['phone']); ?></p>
                        </div>
                    </div>
                    
                    <?php if (!empty($voter['image_path'])): ?>
                        <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #ecf0f1;">
                            <label class="stat-label">Voter Photo</label>
                            <img src="<?php echo htmlspecialchars($voter['image_path']); ?>" alt="Voter photo" style="max-width: 180px; height: auto; border-radius: 8px; border: 2px solid #ecf0f1; padding: 4px;">
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Slip Status Card -->
                <div class="card" style="border-top: 4px solid var(--accent-success-color); margin-bottom: 20px;">
                    <h3 style="font-size: 16px; font-weight: 600; color: var(--main-text-color); margin: 0 0 16px 0;">📋 Slip Status</h3>
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px;">
                        <div>
                            <label class="stat-label">Status</label>
                            <p style="font-size: 16px; font-weight: 600; color: <?php echo (strtolower(trim($voter['slip_issued'] ?? 'no')) === 'yes' ? 'var(--accent-success-color)' : 'var(--accent-danger-color)'); ?>; margin: 0; text-transform: capitalize;"><?php echo htmlspecialchars($voter['slip_issued']); ?></p>
                        </div>
                        <div>
                            <label class="stat-label">Issued By</label>
                            <p style="font-size: 14px; color: var(--main-text-color); margin: 0;"><?php echo htmlspecialchars($voter['slip_issued_by'] ?: '-'); ?></p>
                        </div>
                        <div>
                            <label class="stat-label">Issued At</label>
                            <p style="font-size: 13px; color: var(--main-text-color); margin: 0;"><?php echo htmlspecialchars($voter['slip_issue_time'] ?: '-'); ?></p>
                        </div>
                    </div>
                </div>
                
                <!-- Ballot Status Card -->
                <div class="card" style="border-top: 4px solid var(--accent-danger-color); margin-bottom: 20px;">
                    <h3 style="font-size: 16px; font-weight: 600; color: var(--main-text-color); margin: 0 0 16px 0;">🗳️ Ballot Status</h3>
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px;">
                        <div>
                            <label class="stat-label">Status</label>
                            <p style="font-size: 16px; font-weight: 600; color: <?php echo (strtolower(trim($voter['ballot_issued'] ?? 'no')) === 'yes' ? 'var(--accent-success-color)' : 'var(--accent-danger-color)'); ?>; margin: 0; text-transform: capitalize;"><?php echo htmlspecialchars($voter['ballot_issued']); ?></p>
                        </div>
                        <div>
                            <label class="stat-label">Issued By</label>
                            <p style="font-size: 14px; color: var(--main-text-color); margin: 0;"><?php echo htmlspecialchars($voter['ballot_issued_by'] ?: '-'); ?></p>
                        </div>
                        <div>
                            <label class="stat-label">Issued At</label>
                            <p style="font-size: 13px; color: var(--main-text-color); margin: 0;"><?php echo htmlspecialchars($voter['ballot_issue_time'] ?: '-'); ?></p>
                        </div>
                    </div>
                </div>
                
                <?php
                $issued = strtolower(trim($voter['ballot_issued'] ?? 'no')) === 'yes';
                ?>
                
                <!-- Action Section -->
                <div style="padding: 20px; background: #f8f9fa; border-radius: 12px;">
                    <?php if ($issued): ?>
                        <div class="error-message">
                            <p style="color: var(--accent-danger-color); font-weight: 600; margin: 0 0 8px 0;">✓ Ballot Already Issued</p>
                            <p style="color: var(--accent-danger-color); font-size: 13px; margin: 0;">Issued at: <strong><?php echo htmlspecialchars($voter['ballot_issue_time']); ?></strong> by <strong><?php echo htmlspecialchars($voter['ballot_issued_by']); ?></strong></p>
                        </div>
                        <p><a href="ballot.php" class="btn btn-danger">← Back to search</a></p>
                    <?php else: ?>
                        <form method="post">
                            <input type="hidden" name="action" value="done">
                            <div style="display: flex; gap: 12px; align-items: center;">
                                <button type="submit" class="btn btn-danger">✓ Mark Ballot as Done</button>
                                <a href="ballot.php" class="btn">← Back to search</a>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

<?php
require_once 'footer.php';
?>
