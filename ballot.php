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

    if ($voter_no === '') {
        $error = 'Enter voter number to search.';
    } else {
        $stmt = $conn->prepare('SELECT id FROM voter WHERE voter_no = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('s', $voter_no);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res->fetch_assoc();
            $stmt->close();

            if ($row) {
                // Redirect to ballot voter page
                header('Location: ballot_voter.php?id=' . urlencode($row['id']));
                exit;
            } else {
                $error = 'Voter not found.';
            }
        } else {
            $error = 'Server error preparing search query.';
        }
    }
}

// Stats: total voters and total ballots issued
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
$stmtIssued = $conn->prepare("SELECT COUNT(*) AS cnt FROM voter WHERE LOWER(TRIM(IFNULL(ballot_issued,''))) = 'yes'");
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
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voting System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <h1 class="page-title">Issue Ballot</h1>
    <p class="lead">Search voter by number to issue ballot</p>

    <div class="grid">
        <div class="card left">
            <?php if ($error): ?>
                <p class="error"><?php echo htmlspecialchars($error); ?></p>
            <?php endif; ?>

            <form method="post" action="">
                <label>
                    <span>Voter Number</span>
                    <input type="text" name="voter_no" value="<?php echo htmlspecialchars($_POST['voter_no'] ?? ''); ?>" placeholder="Enter voter number">
                </label>
                <button type="submit" class="btn btn-danger">🔍 Search Voter</button>
            </form>
        </div>

        <div class="card right">
            <div class="stat">
                <div class="stat-label">Ballots Issued</div>
                <div class="value value-accent-danger"><?php echo number_format($total_issued); ?></div>

            </div>
            <div class="stat">
                <div class="stat-label">Percentage</div>
                <div class="value value-accent-danger"><strong><?php echo number_format($issued_percentage, 1); ?>%</strong></div>
            </div>
        </div>
    </div>
</body>

</html>
<?php
// Include footer
require_once 'footer.php';
?>