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
// Handle search form submission BEFORE header output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $voter_no = trim($_POST['voter_no'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if ($voter_no === '' && $phone === '') {
                $error = 'Enter membership/voter number or phone number to search.';
        } else {
                if ($voter_no !== '') {
                        $stmt = $conn->prepare('SELECT id FROM voter WHERE voter_no = ? LIMIT 1');
                        if ($stmt) {
                                $stmt->bind_param('s', $voter_no);
                        }
                } else {
                        $stmt = $conn->prepare('SELECT id FROM voter WHERE phone = ? LIMIT 1');
                        if ($stmt) {
                                $stmt->bind_param('s', $phone);
                        }
                }

                if (!empty($stmt)) {
                        $stmt->execute();
                        $res = $stmt->get_result();
                        $row = $res->fetch_assoc();
                        $stmt->close();

                        if ($row) {
                                // Redirect to slip page with id
                                header('Location: slip_voter.php?id=' . urlencode($row['id']));
                                exit;
                        } else {
                                $error = 'Voter not found.';
                        }
                } else {
                        $error = 'Server error preparing search query.';
                }
        }
}

// Stats: total voters and total slips issued
$total_voters = 0;
$total_issued = 0;
$issued_percentage = 0.0;
$stmtStats = $conn->prepare("SELECT COUNT(*) AS cnt FROM voter");
if ($stmtStats) {
        $stmtStats->execute();
        $resStats = $stmtStats->get_result();
        $rowStats = $resStats->fetch_assoc();
        $total_voters = (int) ($rowStats['cnt'] ?? 0);
        $stmtStats->close();
}
$stmtIssued = $conn->prepare("SELECT COUNT(*) AS cnt FROM voter WHERE LOWER(TRIM(IFNULL(slip_issued,''))) = 'yes'");
if ($stmtIssued) {
        $stmtIssued->execute();
        $resIssued = $stmtIssued->get_result();
        $rowIssued = $resIssued->fetch_assoc();
        $total_issued = (int) ($rowIssued['cnt'] ?? 0);
        $stmtIssued->close();
}
if ($total_voters > 0) {
        $issued_percentage = ($total_issued / $total_voters) * 100.0;
}

// NOW include header (output HTML)
require_once 'header.php';

?>

<h1 class="page-title">Search Voter & Issue Slip</h1>
<p class="lead">Search by membership/voter number or phone to issue slip</p>

<div class="grid">
        <div class="card left">
                <?php if ($error): ?>
                        <p class="error"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>

                <form method="post" action="">
                        <label>
                                <span>Membership / Voter Number</span>
                                <input type="text" name="voter_no" value="<?php echo htmlspecialchars($_POST['voter_no'] ?? ''); ?>" placeholder="Enter voter number">
                        </label>
                        <label>
                                <span>Phone Number</span>
                                <input type="text" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" placeholder="Enter phone number">
                        </label>
                        <button type="submit" class="btn">🔍 Search Voter</button>
                </form>
        </div>

        <div class="card right">
                <div class="stat">
                        <div class="stat-label">Slips Issued</div>
                        <div class="value value-accent-primary"><?php echo number_format($total_issued); ?></div>
                </div>
                <div class="stat">
                        <div class="stat-label">Percentage</div>
                        <div class="value value-accent-primary"><strong><?php echo number_format($issued_percentage, 1); ?>%</strong></div>
                </div>
        </div>
</div>

<?php
// Include footer
require_once 'footer.php';
?>