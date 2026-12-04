<?php
// Start Output Buffering and Session
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection Settings
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "shrenee_db"; // Database name

// Create database connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$success_msg = '';
$error_msg = '';
$form_submitted = false;

// Handle Form Submission via POST method
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $rating  = intval($_POST['rating'] ?? 5);
    $message = trim($_POST['message'] ?? '');

    // Validate inputs
    if (!empty($name) && !empty($email) && !empty($message)) {
        $stmt = $conn->prepare("INSERT INTO feedbacks (name, email, rating, message) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssis", $name, $email, $rating, $message);
        
        if ($stmt->execute()) {
            $success_msg = "Thank you! Your feedback has been successfully submitted.";
            $form_submitted = true;
        } else {
            $error_msg = "Something went wrong. Please try again later.";
        }
        $stmt->close();
    } else {
        $error_msg = "Please fill in all required fields.";
    }
}

$conn->close();

include 'header.php';
?>

<!-- Confetti JS Library for Celebration Animation -->
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

<style>
    :root {
        --bg-black: #0b0c10;
        --card-bg: rgba(20, 20, 20, 0.95);
        --gold: #d4af37;
        --gold-light: #fcf6ba;
        --border-gold: rgba(212, 175, 55, 0.4);
    }

    .feedback-hero {
        padding: 40px 5% 10px 5%;
        text-align: center;
    }

    .feedback-hero h1 {
        font-family: 'Cinzel', serif;
        font-size: 2.5rem;
        color: var(--gold);
        margin-bottom: 8px;
    }

    .feedback-hero p {
        color: #ccc;
        font-size: 0.95rem;
    }

    .feedback-container {
        max-width: 650px;
        margin: 30px auto 60px auto;
        padding: 0 20px;
    }

    .feedback-card {
        background: var(--card-bg);
        border: 1px solid var(--border-gold);
        border-radius: 12px;
        padding: 40px 30px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.8);
        color: #fff;
        animation: cardEntrance 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }

    @keyframes cardEntrance {
        0% { transform: scale(0.8); opacity: 0; }
        100% { transform: scale(1); opacity: 1; }
    }

    .success-icon-box {
        font-size: 4.5rem;
        color: #28a745;
        margin-bottom: 20px;
        text-align: center;
        animation: bounceIcon 1s infinite alternate;
    }

    @keyframes bounceIcon {
        0% { transform: translateY(0); }
        100% { transform: translateY(-8px); }
    }

    .success-title {
        font-family: 'Cinzel', serif;
        color: var(--gold);
        margin-bottom: 10px;
        font-size: 2rem;
        text-align: center;
    }

    .success-desc {
        color: #ccc;
        font-size: 0.95rem;
        margin-bottom: 25px;
        text-align: center;
    }

    .alert-msg {
        padding: 12px 20px;
        border-radius: 6px;
        margin-bottom: 20px;
        font-size: 0.95rem;
        text-align: center;
    }
    
    .alert-error {
        background: rgba(220, 53, 69, 0.2);
        border: 1px solid #dc3545;
        color: #ff6b6b;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        margin-bottom: 20px;
    }

    .form-group label {
        color: var(--gold-light);
        font-size: 0.85rem;
        margin-bottom: 8px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .form-group input, .form-group select, .form-group textarea {
        background: rgba(0,0,0,0.7);
        border: 1px solid var(--border-gold);
        color: #fff;
        padding: 12px;
        border-radius: 6px;
        font-size: 0.95rem;
        outline: none !important;
        transition: 0.3s;
    }

    .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
        border-color: var(--gold);
        box-shadow: 0 0 10px rgba(212, 175, 55, 0.4);
    }

    .btn-submit-feedback {
        width: 100%;
        background: linear-gradient(135deg, #BF953F, #FCF6BA, #B38728);
        color: #000;
        font-weight: 700;
        border: none;
        padding: 14px;
        border-radius: 6px;
        font-size: 1rem;
        text-transform: uppercase;
        cursor: pointer;
        transition: 0.3s;
        margin-top: 10px;
    }

    .btn-submit-feedback:hover {
        opacity: 0.9;
        transform: translateY(-2px);
        box-shadow: 0 0 20px rgba(212, 175, 55, 0.6);
    }

    .btn-action-group {
        display: flex;
        gap: 12px;
        justify-content: center;
        margin-top: 25px;
    }

    .btn-home, .btn-another {
        flex: 1;
        padding: 12px 15px;
        border-radius: 6px;
        font-weight: bold;
        text-decoration: none;
        font-size: 0.9rem;
        text-align: center;
        transition: 0.3s;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    .btn-home {
        background: transparent;
        color: var(--gold);
        border: 1px solid var(--gold);
    }

    .btn-home:hover {
        background: var(--gold);
        color: #000;
    }

    .btn-another {
        background: rgba(255, 255, 255, 0.1);
        color: #fff;
        border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .btn-another:hover {
        background: rgba(255, 255, 255, 0.2);
        border-color: #fff;
    }
</style>

<!-- Feedback Page Hero Section -->
<section class="feedback-hero">
    <h1>Share Your Experience</h1>
    <p>We value your thoughts and strive to make your stay at ShreNee Hotel & Resort even more extraordinary.</p>
</section>

<!-- Feedback Container -->
<div class="feedback-container">
    <div class="feedback-card">

        <?php if ($form_submitted): ?>
            <!-- Success Animation Screen Inside the Card -->
            <div class="success-icon-box">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <h2 class="success-title">Thank You!</h2>
            <p class="success-desc"><?= htmlspecialchars($success_msg) ?></p>

            <div class="btn-action-group">
                <a href="index.php" class="btn-home">
                    <i class="fa-solid fa-house"></i> Go to Home
                </a>
                <a href="feedback.php" class="btn-another">
                    <i class="fa-solid fa-rotate-right"></i> Send Another
                </a>
            </div>

            <script>
                // Trigger Confetti Animation on Successful Submission
                window.addEventListener('DOMContentLoaded', () => {
                    if (typeof confetti === 'function') {
                        confetti({
                            particleCount: 120,
                            spread: 70,
                            origin: { y: 0.6 }
                        });
                        
                        setTimeout(() => {
                            confetti({
                                particleCount: 80,
                                angle: 60,
                                spread: 55,
                                origin: { x: 0 }
                            });
                            confetti({
                                particleCount: 80,
                                angle: 120,
                                spread: 55,
                                origin: { x: 1 }
                            });
                        }, 300);
                    }
                });
            </script>

        <?php else: ?>
            <!-- Display Error Message if Any -->
            <?php if (!empty($error_msg)): ?>
                <div class="alert-msg alert-error">
                    <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error_msg) ?>
                </div>
            <?php endif; ?>

            <!-- Feedback Form -->
            <form action="feedback.php" method="POST">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="name" required placeholder="Enter your full name" value="<?= htmlspecialchars($_SESSION['name'] ?? $_SESSION['user_name'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" required placeholder="Enter your email address" value="<?= htmlspecialchars($_SESSION['user_email'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Rating</label>
                    <select name="rating" required>
                        <option value="5">⭐⭐⭐⭐⭐ 5 Star - Excellent</option>
                        <option value="4">⭐⭐⭐⭐ 4 Star - Very Good</option>
                        <option value="3">⭐⭐⭐ 3 Star - Good</option>
                        <option value="2">⭐⭐ 2 Star - Fair</option>
                        <option value="1">⭐ 1 Star - Poor</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Your Feedback / Comments</label>
                    <textarea name="message" rows="5" required placeholder="Tell us about your stay, rooms, food, or service experience..."></textarea>
                </div>

                <button type="submit" class="btn-submit-feedback">
                    <i class="fa-solid fa-paper-plane"></i> Submit Feedback
                </button>
            </form>
        <?php endif; ?>

    </div>
</div>

<?php 
include 'footer.php'; 
?>
