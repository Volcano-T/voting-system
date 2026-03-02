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

/**
 * Generate a sequential counter number
 * @param mysqli $conn Database connection
 * @param int $last_number Total number of counters available
 * @param array $ignore_numbers Array of counter numbers to ignore/exclude
 * @return int A valid counter number not in the ignore list
 */
function counter_no_generator($conn, $last_number, $ignore_numbers = []) {
    // Get all valid counter numbers
    $valid_numbers = [];
    for ($i = 1; $i <= $last_number; $i++) {
        if (!in_array($i, $ignore_numbers)) {
            $valid_numbers[] = $i;
        }
    }
    
    // If no valid numbers available, return 0
    if (empty($valid_numbers)) {
        return 0;
    }
    
    // Get the last used counter from database
    $stmt = $conn->prepare('SELECT counter_value FROM system_settings WHERE setting_key = ? LIMIT 1');
    if ($stmt) {
        $key = 'last_counter';
        $stmt->bind_param('s', $key);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $stmt->close();
        $lastCounter = $row ? (int)$row['counter_value'] : 0;
    } else {
        $lastCounter = 0;
    }
    
    // Find next valid counter
    $nextCounter = $lastCounter + 1;
    $attempts = 0;
    while (in_array($nextCounter, $ignore_numbers) && $attempts < count($valid_numbers)) {
        $nextCounter++;
        $attempts++;
    }
    
    // Wrap around if exceeds last_number
    if ($nextCounter > $last_number) {
        $nextCounter = 1;
        // Skip ignored numbers after wrapping
        while (in_array($nextCounter, $ignore_numbers) && $nextCounter <= $last_number) {
            $nextCounter++;
        }
    }
    
    // Update the last counter in database
    $updateStmt = $conn->prepare('INSERT INTO system_settings (setting_key, counter_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE counter_value = ?');
    if ($updateStmt) {
        $key = 'last_counter';
        $updateStmt->bind_param('sii', $key, $nextCounter, $nextCounter);
        $updateStmt->execute();
        $updateStmt->close();
    }
    
    return $nextCounter;
}

$error = '';
$voter = null;
$success = '';
$counter_no = 0;

if (empty($_GET['id'])) {
    $error = 'No voter specified.';
} else {
    $id = (int) $_GET['id'];
    
    // Handle print action BEFORE header output
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'print') {
        // Check if slip not already issued
        $checkStmt = $conn->prepare('SELECT slip_issued FROM voter WHERE id = ? LIMIT 1');
        if ($checkStmt) {
            $checkStmt->bind_param('i', $id);
            $checkStmt->execute();
            $checkRes = $checkStmt->get_result();
            $checkRow = $checkRes->fetch_assoc();
            $checkStmt->close();
            
            if ($checkRow && strtolower(trim($checkRow['slip_issued'] ?? 'no')) !== 'yes') {
                // Get current username
                $userStmt = $conn->prepare('SELECT username FROM users WHERE id = ? LIMIT 1');
                if ($userStmt) {
                    $userStmt->bind_param('i', $_SESSION['user_id']);
                    $userStmt->execute();
                    $userRes = $userStmt->get_result();
                    $userRow = $userRes->fetch_assoc();
                    $userStmt->close();
                    $username = $userRow ? $userRow['username'] : 'Unknown';
                    
                    // Generate counter number only when printing
                    $last_number = 10; // Adjust as needed
                    $ignore_numbers = [2, 4]; // Adjust as needed
                    $counterNo = counter_no_generator($conn, $last_number, $ignore_numbers);
                    
                    // Update slip_issued, slip_issued_by, slip_issue_time, counter_no
                    $currentTime = date('Y-m-d H:i:s');
                    $updateStmt = $conn->prepare('UPDATE voter SET slip_issued = ?, slip_issued_by = ?, slip_issue_time = ?, counter_no = ? WHERE id = ?');
                    if ($updateStmt) {
                        $updateStmt->bind_param('sssii', $yes, $username, $currentTime, $counterNo, $id);
                        $yes = 'yes';
                        $updateStmt->execute();
                        $updateStmt->close();
                        $success = 'Slip issued successfully!';
                    }
                }
            }
        }
    }
    
    $stmt = $conn->prepare('SELECT id, name, voter_no, phone, image_path, counter_no, slip_issued, slip_issued_by, slip_issue_time FROM voter WHERE id = ? LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        $voter = $res->fetch_assoc();
        $stmt->close();
        if (!$voter) {
            $error = 'Voter not found.';
        } else {
            // If slip already issued, show the stored counter
            if (strtolower(trim($voter['slip_issued'] ?? 'no')) === 'yes') {
                $counter_no = $voter['counter_no'] ?? 0;
            } else {
                // If voter already has a counter assigned (from a previous preview), use it
                if (!empty($voter['counter_no'])) {
                    $counter_no = $voter['counter_no'];
                } else {
                    // Assign counter atomically now (Option B: assign-on-preview)
                    $last_number = 10; // Adjust as needed
                    $ignore_numbers = [2, 4]; // Adjust as needed

                    // Begin transaction to safely allocate next counter
                    $conn->begin_transaction();
                    try {
                        // Ensure system_settings row exists
                        $ins = $conn->prepare('INSERT INTO system_settings (setting_key, counter_value) VALUES (?, 0) ON DUPLICATE KEY UPDATE counter_value = counter_value');
                        if ($ins) {
                            $k = 'last_counter';
                            $ins->bind_param('s', $k);
                            $ins->execute();
                            $ins->close();
                        }

                        // Lock and read last_counter
                        $sel = $conn->prepare('SELECT counter_value FROM system_settings WHERE setting_key = ? FOR UPDATE');
                        $k = 'last_counter';
                        $sel->bind_param('s', $k);
                        $sel->execute();
                        $r = $sel->get_result();
                        $row = $r->fetch_assoc();
                        $sel->close();
                        $lastCounter = $row ? (int)$row['counter_value'] : 0;

                        // Compute next counter skipping ignored and already-assigned numbers
                        $next = $lastCounter + 1;
                        $loops = 0;
                        while (true) {
                            if ($next > $last_number) {
                                $next = 1;
                            }
                            if (in_array($next, $ignore_numbers)) {
                                $next++;
                                $loops++;
                                if ($loops > $last_number) throw new Exception('No available counters');
                                continue;
                            }
                            // Ensure no voter already has this counter (just in case)
                            $chk = $conn->prepare('SELECT COUNT(*) AS cnt FROM voter WHERE counter_no = ? LIMIT 1');
                            $chk->bind_param('i', $next);
                            $chk->execute();
                            $cr = $chk->get_result()->fetch_assoc();
                            $chk->close();
                            if (!empty($cr) && (int)$cr['cnt'] > 0) {
                                $next++;
                                $loops++;
                                if ($loops > $last_number) throw new Exception('No available counters');
                                continue;
                            }
                            break;
                        }

                        // Update system_settings with new last_counter
                        $upd = $conn->prepare('UPDATE system_settings SET counter_value = ? WHERE setting_key = ?');
                        $upd->bind_param('is', $next, $k);
                        $upd->execute();
                        $upd->close();

                        // Assign counter to voter record
                        $assign = $conn->prepare('UPDATE voter SET counter_no = ? WHERE id = ?');
                        $assign->bind_param('ii', $next, $id);
                        $assign->execute();
                        $assign->close();

                        $conn->commit();
                        $counter_no = $next;
                    } catch (Exception $e) {
                        $conn->rollback();
                        $counter_no = 0;
                    }
                }
            }
        }
    } else {
        $error = 'Server error preparing query.';
    }
}

// NOW include header (output HTML)
require_once 'header.php';
?>

        <div style="margin-bottom: 32px;">
            <h1 style="font-family: 'Poppins', sans-serif; font-size: 28px; font-weight: 600; color: #1e3c72; margin: 0 0 8px 0;">Voter Slip</h1>
            <p style="color: #7f8c8d; font-size: 14px; margin: 0;">Issue voting slip to eligible voters</p>
        </div>

        <?php if ($error): ?>
            <div style="background: #fadbd8; border: 1px solid #e74c3c; border-radius: 8px; padding: 16px; margin-bottom: 20px; color: #c0392b; font-weight: 500;">
                ✗ <?php echo htmlspecialchars($error); ?>
            </div>
            <p><a href="slip.php" style="color: #27ae60; text-decoration: none; font-weight: 500; display: inline-flex; align-items: center; gap: 6px;">← Back to search</a></p>
        <?php else: ?>
            <?php if ($success): ?>
                <div style="background: #d5f4e6; border: 1px solid #27ae60; border-radius: 8px; padding: 16px; margin-bottom: 20px; color: #229954; font-weight: 500;">
                    ✓ <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <section>
                <div style="background: white; border-radius: 12px; box-shadow: 0 8px 24px rgba(0,0,0,0.08); overflow: hidden; border-top: 4px solid #27ae60;">
                    <div style="padding: 28px;">
                        <h2 style="font-family: 'Poppins', sans-serif; font-size: 18px; font-weight: 600; color: #1e3c72; margin: 0 0 20px 0;">Voter Details</h2>
                        <div id="printable">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                                <div>
                                    <label style="display: block; font-size: 12px; font-weight: 600; color: #7f8c8d; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Full Name</label>
                                    <p style="font-size: 16px; font-weight: 500; color: #1e3c72; margin: 0;"><?php echo htmlspecialchars($voter['name']); ?></p>
                                </div>
                                <div>
                                    <label style="display: block; font-size: 12px; font-weight: 600; color: #7f8c8d; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Voter No</label>
                                    <p style="font-size: 16px; font-weight: 500; color: #1e3c72; margin: 0;"><?php echo htmlspecialchars($voter['voter_no']); ?></p>
                                </div>
                                <div>
                                    <label style="display: block; font-size: 12px; font-weight: 600; color: #7f8c8d; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Phone</label>
                                    <p style="font-size: 16px; font-weight: 500; color: #1e3c72; margin: 0;"><?php echo htmlspecialchars($voter['phone']); ?></p>
                                </div>
                                <div>
                                    <label style="display: block; font-size: 12px; font-weight: 600; color: #27ae60; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Counter No</label>
                                    <p style="font-size: 18px; font-weight: 700; color: #27ae60; margin: 0;"><?php echo htmlspecialchars($counter_no); ?></p>
                                </div>
                            </div>
                            
                            <div style="border-top: 1px solid #ecf0f1; padding-top: 20px;">
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                                    <div>
                                        <label style="display: block; font-size: 12px; font-weight: 600; color: #7f8c8d; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Slip Status</label>
                                        <p style="font-size: 16px; font-weight: 500; color: <?php echo (strtolower(trim($voter['slip_issued'] ?? 'no')) === 'yes' ? '#27ae60' : '#e74c3c'); ?>; margin: 0; text-transform: capitalize;"><?php echo htmlspecialchars($voter['slip_issued']); ?></p>
                                    </div>
                                    <div>
                                        <label style="display: block; font-size: 12px; font-weight: 600; color: #7f8c8d; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Issued By</label>
                                        <p style="font-size: 14px; color: #34495e; margin: 0;"><?php echo htmlspecialchars($voter['slip_issued_by'] ?: '-'); ?></p>
                                    </div>
                                    <div>
                                        <label style="display: block; font-size: 12px; font-weight: 600; color: #7f8c8d; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px;">Issue Time</label>
                                        <p style="font-size: 14px; color: #34495e; margin: 0;"><?php echo htmlspecialchars($voter['slip_issue_time'] ?: '-'); ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if (!empty($voter['image_path'])): ?>
                                <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #ecf0f1;">
                                    <label style="display: block; font-size: 12px; font-weight: 600; color: #7f8c8d; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 12px;">Voter Photo</label>
                                    <img src="<?php echo htmlspecialchars($voter['image_path']); ?>" alt="Voter photo" style="max-width: 180px; height: auto; border-radius: 8px; border: 2px solid #ecf0f1; padding: 4px;">
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php
                    $issued = strtolower(trim($voter['slip_issued'] ?? 'no')) === 'yes';
                    ?>
                    
                    <div style="padding: 0 28px 28px 28px;">
                        <?php if ($issued): ?>
                            <div style="background: linear-gradient(135deg, #d5f4e6, #e8f5e9); border: 1px solid #27ae60; border-radius: 8px; padding: 16px; margin-bottom: 20px;">
                                <p style="color: #229954; font-weight: 600; margin: 0 0 8px 0;">✓ Slip Already Issued</p>
                                <p style="color: #1e7e34; font-size: 13px; margin: 0;">Issued at: <strong><?php echo htmlspecialchars($voter['slip_issue_time']); ?></strong> by <strong><?php echo htmlspecialchars($voter['slip_issued_by']); ?></strong></p>
                            </div>
                            <p><a href="slip.php" style="color: #27ae60; text-decoration: none; font-weight: 500; display: inline-flex; align-items: center; gap: 6px; padding: 8px 12px; border-radius: 6px; transition: all 0.3s ease;" onmouseover="this.style.background='rgba(39, 174, 96, 0.1)';" onmouseout="this.style.background='transparent';">← Back to search</a></p>
                        <?php else: ?>
                            <form method="post" id="printForm">
                                <input type="hidden" name="action" value="print">
                                <div style="display: flex; gap: 12px; align-items: center;">
                                    <button type="submit" style="background: linear-gradient(135deg, #27ae60, #229954); color: white; border: none; padding: 12px 28px; border-radius: 8px; font-family: 'Poppins', sans-serif; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; box-shadow: 0 4px 12px rgba(39, 174, 96, 0.3);" onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 16px rgba(39, 174, 96, 0.4)';" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 12px rgba(39, 174, 96, 0.3)';">🖨 Print Slip</button>
                                    <a href="slip.php" style="color: #7f8c8d; text-decoration: none; font-weight: 500; padding: 8px 12px; border-radius: 6px; transition: all 0.3s ease;" onmouseover="this.style.background='#ecf0f1';" onmouseout="this.style.background='transparent';">← Back to search</a>
                                </div>
                            </form>
                <?php endif; ?>
                
                <style>
                    .btn-green {
                        display: inline-block;
                        padding: 8px 12px;
                        color: #fff;
                        text-decoration: none;
                        border-radius: 4px;
                        border: none;
                        cursor: pointer;
                        font-size: 14px;
                        background: #28a745;
                    }
                    
                    @media print {
                        body * { visibility: hidden; }
                        #printable, #printable * { visibility: visible; }
                        #printable { position: absolute; left: 0; top: 0; }
                        form, a { display: none; }
                    }
                </style>
                
                <script>
                    const form = document.getElementById('printForm');
                    if (form) {
                        form.addEventListener('submit', function(e) {
                            e.preventDefault();
                            window.print();
                            // Submit form after print dialog closes
                            setTimeout(() => {
                                this.submit();
                            }, 500);
                        });
                    }
                </script>
            </section>
        <?php endif; ?>

<?php
require_once 'footer.php';
?>
