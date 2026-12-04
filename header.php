<?php
// Start Output Buffering to prevent 'Headers Already Sent' errors
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Current Page Name for Active Link Highlight
$current_page = basename($_SERVER['PHP_SELF']);

$header_user_pic = 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png'; // Default profile photo

$session_user_id = (int)($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);

if ($session_user_id > 0) {
    $db_host = "localhost";
    $db_user = "root";
    $db_pass = "";
    $db_name = "shrenee_db"; // Your database name

    // Check connection safely and create a new one if closed
    $needs_new_connection = true;
    
    if (isset($conn) && $conn instanceof mysqli) {
        try {
            if (!@$conn->connect_errno) {
                if (@$conn->ping()) {
                    $needs_new_connection = false;
                }
            }
        } catch (Throwable $e) {
            $needs_new_connection = true;
        }
    }

    if ($needs_new_connection) {
        $conn = @new mysqli($db_host, $db_user, $db_pass, $db_name);
    }
    
    try {
        if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
            $stmt_h = @$conn->prepare("SELECT profile_pic FROM users WHERE id = ?");
            if ($stmt_h) {
                $stmt_h->bind_param("i", $session_user_id);
                $stmt_h->execute();
                $res_h = $stmt_h->get_result();
                if ($res_h && $res_h->num_rows > 0) {
                    $h_row = $res_h->fetch_assoc();
                    
                    if (!empty($h_row['profile_pic'])) {
                        $header_user_pic = $h_row['profile_pic'];
                    }
                }
                $stmt_h->close();
            }
        }
    } catch (Exception $e) {
        // Keep error silent
    }
}
?>
<!DOCTYPE html>
<html lang="gu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SHRENEE HOTEL & RESORT | Premium Hotel & Resort</title>
    
    <!-- Google Fonts & FontAwesome Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;700&family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --bg-black: #0B0B0B;
            --bg-dark-card: rgba(20, 20, 20, 0.95);
            --gold-primary: #D4AF37;
            --gold-light: #F3E5AB;
            --gold-gradient: linear-gradient(135deg, #BF953F, #FCF6BA, #B38728, #FBF5B7, #AA771C);
            --text-light: #E0E0E0;
            --border-gold: rgba(212, 175, 55, 0.3);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: var(--bg-black);
            color: var(--text-light);
            overflow-x: hidden;
        }

        .top-bar {
            background: rgba(0, 0, 0, 0.95);
            border-bottom: 1px solid var(--border-gold);
            padding: 8px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.85rem;
            color: var(--gold-light);
        }

        .top-bar .contact-info a {
            color: var(--gold-light);
            text-decoration: none;
            margin-right: 15px;
            transition: 0.3s;
        }

        .navbar {
            position: sticky;
            top: 0;
            z-index: 1000;
            height: 66px;
            background: var(--bg-dark-card);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border-gold);
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 5%;
        }

        .logo {
            display: inline-flex;
            align-items: center;
            gap: 14px;
            flex: 0 0 auto;
            color: var(--gold-light);
            text-decoration: none;
            min-width: 0;
        }

        .logo-mark {
            width: 68px;
            height: 74px;
            display: block;
            flex: 0 0 auto;
            object-fit: contain;
        }

        .logo-type { display: flex; flex-direction: column; gap: 3px; }
        .logo-title {
            font-family: 'Cinzel', serif;
            font-size: clamp(1.2rem, 2vw, 1.7rem);
            font-weight: 700;
            letter-spacing: 2px;
            line-height: 1;
            background: var(--gold-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            white-space: nowrap;
        }
        .logo-tagline {
            color: #e5e9f1;
            font-size: .58rem;
            font-weight: 500;
            letter-spacing: .48em;
            line-height: 1.2;
            padding-left: 2px;
            white-space: nowrap;
        }

        .nav-links {
            display: flex;
            list-style: none;
            align-items: center;
            gap: 15px;
        }

        .nav-links li a {
            color: var(--text-light);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            padding: 6px 8px;
            transition: 0.3s;
            position: relative;
        }

        .nav-links li a:hover,
        .nav-links li a.active {
            color: var(--gold-primary);
        }

        .btn-reserve {
            background: var(--gold-gradient) !important;
            color: #000 !important;
            font-weight: 600 !important;
            padding: 8px 16px !important;
            border-radius: 4px;
            text-transform: uppercase;
            font-size: 0.8rem !important;
        }

        .user-menu {
            position: relative;
            display: flex;
            align-items: center;
        }

        .btn-account {
            background: transparent;
            border: 1px solid var(--gold-primary);
            padding: 3px 6px;
            border-radius: 30px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            outline: none;
            transition: 0.3s;
        }

        .btn-account:hover {
            background: rgba(212, 175, 55, 0.15);
            border-color: var(--gold-light);
        }

        .header-profile-img {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid var(--gold-primary);
        }

        .profile-dropdown {
            display: none;
            position: absolute;
            top: 50px;
            right: 0;
            background: #151515;
            border: 1px solid var(--border-gold);
            border-radius: 8px;
            width: 220px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.85);
            z-index: 1001;
        }

        .profile-dropdown.show {
            display: block;
        }

        .profile-dropdown a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 16px;
            color: var(--text-light);
            text-decoration: none;
            font-size: 0.88rem;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }

        .profile-dropdown a:hover {
            background: rgba(212, 175, 55, 0.15);
            color: var(--gold-primary);
        }

        .profile-dropdown a.logout-item {
            color: #ff5555;
            border-bottom: none;
        }

        .menu-toggle {
            display: none;
            font-size: 1.6rem;
            color: var(--gold-primary);
            cursor: pointer;
            background: transparent;
            border: none;
        }

        @media (max-width: 992px) {
            .top-bar { display: none; }
            .menu-toggle { display: block; }
            .logo { gap: 10px; }
            .logo-mark { width: 56px; height: 62px; }
            .logo-title { font-size: 1.3rem; }
            .logo-tagline { font-size: .48rem; letter-spacing: .4em; }

            .nav-links {
                position: fixed;
                top: 65px;
                right: -100%;
                width: 270px;
                height: calc(100vh - 65px);
                background: #121212;
                flex-direction: column;
                align-items: flex-start;
                padding: 30px 20px;
                border-left: 1px solid var(--border-gold);
                box-shadow: -10px 0 30px rgba(0,0,0,0.8);
                transition: 0.4s ease-in-out;
                z-index: 999;
                overflow-y: auto;
            }

            .nav-links.active { right: 0; }
            .nav-links li { width: 100%; margin-bottom: 10px; }
            .nav-links li a { display: block; width: 100%; padding: 10px; font-size: 1rem; }
            .btn-reserve { display: block; text-align: center; width: 100%; margin-top: 10px; }
            .user-menu { width: 100%; margin-top: 10px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 15px; }
            .profile-dropdown { top: 45px; right: auto; left: 0; width: 100%; }
        }
    </style>
</head>
<body>

    <div class="top-bar">
        <div class="contact-info">
            <a href="tel:+919876543210"><i class="fa-solid fa-phone"></i> +91 98765 43210</a>
            <a href="mailto:info@shreneelounge.com"><i class="fa-solid fa-envelope"></i> info@shreneelounge.com</a>
        </div>
        <div>
            <span><i class="fa-solid fa-location-dot"></i> 150ft ring road, Rajkot, Gujarat</span>
        </div>
    </div>

    <header class="navbar">
        <a href="index.php" class="logo" aria-label="ShreNee Hotel & Resort, Executive Lounge home">
            <img class="logo-mark" src="img/shrenee-monogram.png" alt="" aria-hidden="true">
            <span class="logo-type">
                <span class="logo-title">SHRENEE</span>
                <span class="logo-tagline">HOTEL & RESORT</span>
            </span>
        </a>

        <button class="menu-toggle" onclick="toggleMenu()" aria-label="Toggle Menu">
            <i class="fa-solid fa-bars" id="menuIcon"></i>
        </button>

        <ul class="nav-links" id="navLinks">
            <li><a href="index.php" class="<?= ($current_page == 'index.php') ? 'active' : '' ?>">Home</a></li>
            <li><a href="about.php" class="<?= ($current_page == 'about.php') ? 'active' : '' ?>">About</a></li>
            <li><a href="rooms.php" class="<?= ($current_page == 'rooms.php') ? 'active' : '' ?>">Rooms</a></li>
            <li><a href="food.php" class="<?= ($current_page == 'food.php') ? 'active' : '' ?>">Food</a></li>
            <li><a href="gallery.php" class="<?= ($current_page == 'gallery.php') ? 'active' : '' ?>">Gallery</a></li>
            <li><a href="feedback.php" class="<?= ($current_page == 'feedback.php') ? 'active' : '' ?>">Feedback</a></li>
            <li><a href="contact.php" class="<?= ($current_page == 'contact.php') ? 'active' : '' ?>">Contact</a></li>
            <li><a href="reserve.php" class="btn-reserve">Reserve Now</a></li>

            <?php if (isset($_SESSION['user_id'])): ?>
                <li class="user-menu">
                    <button type="button" class="btn-account" id="profileBtn" onclick="toggleProfileDropdown(event)" title="Profile Menu">
                        <img src="<?= htmlspecialchars($header_user_pic) ?>" alt="Profile" class="header-profile-img">
                        <i class="fa-solid fa-chevron-down" style="font-size: 0.7rem; color: var(--gold-primary);"></i>
                    </button>
                    
                    <div class="profile-dropdown" id="profileDropdown">
                        <a href="profile.php"><i class="fa-solid fa-gauge"></i> Dashboard</a>
                        <a href="my_booking.php"><i class="fa-solid fa-hotel"></i> My Bookings</a>
                        <a href="food_orders.php"><i class="fa-solid fa-utensils"></i> My Food Orders</a>
                        <a href="edit_profile.php"><i class="fa-solid fa-user-pen"></i> Edit Profile</a>
                        <a href="change_password.php"><i class="fa-solid fa-key"></i> Change Password</a>
                        <a href="logout.php" class="logout-item"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
                    </div>
                </li>
            <?php else: ?>
                <li><a href="login.php" class="<?= ($current_page == 'login.php' || $current_page == 'register.php') ? 'active' : '' ?>"><i class="fa-solid fa-right-to-bracket"></i> Login</a></li>
            <?php endif; ?>
        </ul>
    </header>

    <script>
        // Toggle mobile navigation menu
        function toggleMenu() {
            const navLinks = document.getElementById('navLinks');
            const menuIcon = document.getElementById('menuIcon');
            
            navLinks.classList.toggle('active');
            
            if (navLinks.classList.contains('active')) {
                menuIcon.classList.remove('fa-bars');
                menuIcon.classList.add('fa-xmark');
            } else {
                menuIcon.classList.remove('fa-xmark');
                menuIcon.classList.add('fa-bars');
            }
        }

        // Toggle user account profile dropdown
        function toggleProfileDropdown(event) {
            event.stopPropagation();
            const dropdown = document.getElementById('profileDropdown');
            if (dropdown) {
                dropdown.classList.toggle('show');
            }
        }

        // Close dropdowns when clicking outside
        window.addEventListener('click', function(event) {
            const dropdown = document.getElementById('profileDropdown');
            const profileBtn = document.getElementById('profileBtn');
            const navLinks = document.getElementById('navLinks');
            const menuToggle = document.querySelector('.menu-toggle');
            const menuIcon = document.getElementById('menuIcon');
            
            if (dropdown && dropdown.classList.contains('show')) {
                if (!dropdown.contains(event.target) && (!profileBtn || !profileBtn.contains(event.target))) {
                    dropdown.classList.remove('show');
                }
            }

            if (navLinks && navLinks.classList.contains('active')) {
                if (!navLinks.contains(event.target) && !menuToggle.contains(event.target)) {
                    navLinks.classList.remove('active');
                    menuIcon.classList.remove('fa-xmark');
                    menuIcon.classList.add('fa-bars');
                }
            }
        });
    </script>
</body>
</html>
