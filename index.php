<?php
// Include header (which also starts session and checks authentication)
require_once 'header.php';

// Compute statistics
$total_voters = 0;
$total_slips_issued = 0;
$slips_percentage = 0.0;
$total_ballots_issued = 0;
$ballots_percentage = 0.0;

// Total voters
$stmtVoters = $conn->prepare("SELECT COUNT(*) AS cnt FROM voter");
if ($stmtVoters) {
    $stmtVoters->execute();
    $resVoters = $stmtVoters->get_result();
    $rowVoters = $resVoters->fetch_assoc();
    $total_voters = (int) ($rowVoters['cnt'] ?? 0);
    $stmtVoters->close();
}

// Total slips issued
$stmtSlips = $conn->prepare("SELECT COUNT(*) AS cnt FROM voter WHERE LOWER(TRIM(IFNULL(slip_issued,''))) = 'yes'");
if ($stmtSlips) {
    $stmtSlips->execute();
    $resSlips = $stmtSlips->get_result();
    $rowSlips = $resSlips->fetch_assoc();
    $total_slips_issued = (int) ($rowSlips['cnt'] ?? 0);
    $stmtSlips->close();
}
if ($total_voters > 0) {
    $slips_percentage = ($total_slips_issued / $total_voters) * 100.0;
}

// Total ballots issued
$stmtBallots = $conn->prepare("SELECT COUNT(*) AS cnt FROM voter WHERE LOWER(TRIM(IFNULL(ballot_issued,''))) = 'yes'");
if ($stmtBallots) {
    $stmtBallots->execute();
    $resBallots = $stmtBallots->get_result();
    $rowBallots = $resBallots->fetch_assoc();
    $total_ballots_issued = (int) ($rowBallots['cnt'] ?? 0);
    $stmtBallots->close();
}
if ($total_voters > 0) {
    $ballots_percentage = ($total_ballots_issued / $total_voters) * 100.0;
}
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
    

        <h1 class="page-title">Welcome to the Voting System</h1>
        <p class="lead">You are logged in and ready to manage the voting process.</p>

        <div class="gov-stats">
    <div class="gov-stat" tabindex="0">
        <div class="gov-label">Total Registered Voters</div>
        <div class="gov-value"><?php echo number_format($total_voters); ?></div>
    </div>

    <div class="gov-stat" tabindex="0">
        <div class="gov-label">Voting Slips Issued</div>
        <div class="gov-value"><?php echo number_format($total_slips_issued); ?></div>
        <div class="gov-desc">
            <h1>(<?php echo number_format($slips_percentage, 2); ?>%)</h1>
        </div>
    </div>

    <div class="gov-stat" tabindex="0">
        <div class="gov-label">Ballots Issued</div>
        <div class="gov-value"><?php echo number_format($total_ballots_issued); ?></div>
        <div class="gov-desc">
            <h1>(<?php echo number_format($ballots_percentage, 2); ?>%)</h1>
        </div>
    </div>
</div>



        </body>
</html>

<?php
// Include footer
require_once 'footer.php';
?>

