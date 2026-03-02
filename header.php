<?php
// Ensure session is started for user info
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Fetch username from database
require_once 'db.php';
$username = '';
$stmt = $conn->prepare('SELECT username FROM users WHERE id = ? LIMIT 1');
if ($stmt) {
    $stmt->bind_param('i', $_SESSION['user_id']);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    if ($row) {
        $username = $row['username'];
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voting System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <div class="header-inner">
            <div class="header-brand">
                <div class="logo-box">VS</div>
                <div class="site-title">Voting System</div>
            </div>

            <nav>
                <a href="index.php">Home</a>
                <a href="slip.php">Slip</a>
                <a href="ballot.php">Ballot</a>
            </nav>

            <div class="header-actions">
                <div class="user-info">
                    <span title="<?php echo htmlspecialchars($username); ?>">Welcome, <?php echo htmlspecialchars($username); ?></span>
                    <a class="btn" href="logout.php">Logout</a>
                </div>
                <button class="hamburger" id="hamburger" aria-label="Open menu" aria-expanded="false">
                    <span class="hamburger-line" aria-hidden="true"></span>
                </button>
            </div>
        </div>
    </header>

    <!-- Drawer (mobile) -->
    <div class="drawer" id="drawer" aria-hidden="true">
        <div class="header-brand">
            <div class="logo-box">VS</div>
            <div class="brand-title">Voting System</div>
        </div>
        <nav class="drawer-nav" role="navigation" aria-label="Mobile navigation">
            <a href="index.php">Home</a>
            <a href="slip.php">Slip</a>
            <a href="ballot.php">Ballot</a>
        </nav>
        <div class="drawer-user">Welcome, <?php echo htmlspecialchars($username); ?></div>
        <div class="drawer-logout"><a class="btn" href="logout.php">Logout</a></div>
    </div>
    <div class="drawer-overlay" id="drawerOverlay" tabindex="-1"></div>

    <script>
        (function(){
            var btn = document.getElementById('hamburger');
            var drawer = document.getElementById('drawer');
            var overlay = document.getElementById('drawerOverlay');
            var touchStartX = 0, touchCurrentX = 0, touching = false;
            function openClose(open){
                if(open){
                    drawer.classList.add('open');
                    overlay.classList.add('open');
                    btn.setAttribute('aria-expanded','true');
                    drawer.setAttribute('aria-hidden','false');
                } else {
                    drawer.classList.remove('open');
                    overlay.classList.remove('open');
                    btn.setAttribute('aria-expanded','false');
                    drawer.setAttribute('aria-hidden','true');
                }
            }
            btn.addEventListener('click', function(){
                openClose(!drawer.classList.contains('open'));
            });
            overlay.addEventListener('click', function(){ openClose(false); });
            document.addEventListener('keydown', function(e){ if(e.key === 'Escape') openClose(false); });

            /* Touch swipe support: open by swiping left from right edge, close by swiping right when open */
            document.addEventListener('touchstart', function(e){
                if(!e.touches || !e.touches.length) return;
                touchStartX = e.touches[0].clientX;
                touchCurrentX = touchStartX;
                touching = true;
            }, {passive:true});

            document.addEventListener('touchmove', function(e){
                if(!touching || !e.touches || !e.touches.length) return;
                touchCurrentX = e.touches[0].clientX;
            }, {passive:true});

            document.addEventListener('touchend', function(e){
                if(!touching) return;
                var dx = touchCurrentX - touchStartX;
                var screenWidth = window.innerWidth || document.documentElement.clientWidth;
                // If drawer is closed: open when swipe starts near right edge and user swipes left (dx < -40)
                if(!drawer.classList.contains('open')){
                    if(touchStartX > screenWidth - 40 && dx < -40){
                        openClose(true);
                    }
                } else {
                    // If drawer is open: close on a rightward swipe (dx > 40)
                    if(dx > 40){
                        openClose(false);
                    }
                }
                touching = false;
                touchStartX = touchCurrentX = 0;
            }, {passive:true});
        })();
    </script>
    <main>
