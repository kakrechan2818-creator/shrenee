<?php
// Start output buffering
ob_start();

// 1. Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect to index.php if user is already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// VISITOR COOKIE SET
if (!isset($_COOKIE['visited_before'])) {
    setcookie('visited_before', '1', time() + (365 * 24 * 60 * 60), "/");
}

// Database Connection
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "shrenee_db"; // Your database name

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$error_msg = "";

// Registration Processing Logic
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register'])) {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']); // Got phone number
    $password = $_POST['password'];

    if (empty($name) || empty($email) || empty($phone) || empty($password)) {
        $error_msg = "Please fill in all the details.";
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        // 10-digit exact phone number validation check
        $error_msg = "Please enter a valid 10-digit phone number.";
    } else {
        // Check if email is already registered
        $check_sql = "SELECT id FROM users WHERE email = ?";
        $stmt = $conn->prepare($check_sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error_msg = "This email address is already registered. Please login.";
            $stmt->close();
        } else {
            $stmt->close();

            // Secure password (Hashing)
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert new user with phone number
            $insert_sql = "INSERT INTO users (name, email, phone, password) VALUES (?, ?, ?, ?)";
            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param("ssss", $name, $email, $phone, $hashed_password);

            if ($insert_stmt->execute()) {
                $new_user_id = $insert_stmt->insert_id;

                // Auto Login Session Set
                $_SESSION['user_id']    = $new_user_id;
                $_SESSION['user_name']  = $name;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_phone'] = $phone;

                $insert_stmt->close();
                $conn->close();

                // Redirect directly to index.php
                header("Location: index.php");
                echo "<script>window.location.href='index.php';</script>";
                exit();
            } else {
                $error_msg = "An error occurred during registration. Please try again.";
            }
        }
    }
}
?>

<?php include 'header.php'; ?>

<style>
    /* Register Section Styling */
    .register-section {
        min-height: 85vh;
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 40px 20px;
        background: radial-gradient(circle, rgba(20,20,20,1) 0%, rgba(11,11,11,1) 100%);
    }

    .register-card {
        background: var(--bg-dark-card, #1c1c1c);
        border: 1px solid var(--border-gold, #d4af37);
        backdrop-filter: blur(15px);
        -webkit-backdrop-filter: blur(15px);
        padding: 40px;
        border-radius: 12px;
        width: 100%;
        max-width: 450px;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.7);
    }

    .register-card h2 {
        font-family: 'Cinzel', serif;
        font-size: 2rem;
        text-align: center;
        margin-bottom: 8px;
        background: var(--gold-gradient, linear-gradient(135deg, #bf953f, #fcf6ba, #b38728, #fbf5b7));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .register-card p.subtitle {
        text-align: center;
        color: var(--gold-light, #fcf6ba);
        font-size: 0.9rem;
        margin-bottom: 25px;
    }

    .input-group {
        margin-bottom: 20px;
        position: relative;
    }

    .input-group label {
        display: block;
        margin-bottom: 8px;
        color: var(--text-light, #e0e0e0);
        font-size: 0.88rem;
    }

    .input-group input {
        width: 100%;
        padding: 12px 15px;
        background: rgba(0, 0, 0, 0.6);
        border: 1px solid var(--border-gold, #d4af37);
        border-radius: 6px;
        color: #fff;
        font-size: 0.95rem;
        outline: none;
        transition: 0.3s;
    }

    .input-group input:focus {
        border-color: var(--gold-primary, #d4af37);
        box-shadow: 0 0 8px rgba(212, 175, 55, 0.4);
    }

    /* Password Eye Icon Wrapper */
    .password-wrapper {
        position: relative;
        display: flex;
        align-items: center;
    }

    .password-wrapper input {
        width: 100%;
        padding-right: 40px;
    }

    .toggle-password {
        position: absolute;
        right: 12px;
        color: var(--gold-primary, #d4af37);
        cursor: pointer;
        font-size: 1rem;
        transition: 0.3s;
    }

    .toggle-password:hover {
        color: var(--gold-light, #fcf6ba);
    }

    .btn-submit {
        width: 100%;
        padding: 12px;
        background: var(--gold-gradient, linear-gradient(135deg, #bf953f, #fcf6ba, #b38728));
        color: #000;
        font-weight: 600;
        font-size: 1rem;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        text-transform: uppercase;
        letter-spacing: 1px;
        transition: 0.3s;
        margin-top: 10px;
    }

    .btn-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(212, 175, 55, 0.5);
    }

    .alert-message {
        padding: 10px 15px;
        border-radius: 6px;
        font-size: 0.88rem;
        margin-bottom: 20px;
        text-align: center;
    }

    .alert-error {
        background: rgba(255, 85, 85, 0.15);
        color: #ff5555;
        border: 1px solid #ff5555;
    }

    .login-link {
        text-align: center;
        margin-top: 20px;
        font-size: 0.9rem;
        color: var(--text-light, #e0e0e0);
    }

    .login-link a {
        color: var(--gold-primary, #d4af37);
        text-decoration: none;
        font-weight: 600;
    }

    .login-link a:hover {
        text-decoration: underline;
    }
</style>

<div class="register-section">
    <div class="register-card">
        <h2>Create Account</h2>
        <p class="subtitle">Join ShreNee Hotel & Resort Luxury Experience</p>

        <!-- Error Message -->
        <?php if (!empty($error_msg)): ?>
            <div class="alert-message alert-error">
                <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error_msg); ?>
            </div>
        <?php endif; ?>

        <form action="register.php" method="POST">
            <div class="input-group">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" placeholder="Enter your full name" required value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>">
            </div>

            <div class="input-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" placeholder="Enter your email" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
            </div>

            <!-- Phone Number Input (Restricted to exactly 10 digits) -->
            <div class="input-group">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" placeholder="Enter 10-digit mobile number" pattern="[0-9]{10}" maxlength="10" title="Enter a valid 10-digit mobile number" required value="<?= isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : '' ?>">
            </div>

            <div class="input-group">
                <label for="password">Password</label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password" placeholder="Create a password" required>
                    <i class="fa-solid fa-eye toggle-password" onclick="togglePasswordVisibility('password', this)"></i>
                </div>
            </div>

            <button type="submit" name="register" class="btn-submit">
                <i class="fa-solid fa-user-plus"></i> Register Now
            </button>
        </form>

        <div class="login-link">
            Already have an account? <a href="login.php">Login Here</a>
        </div>
    </div>
</div>

<script>
    function togglePasswordVisibility(fieldId, iconElement) {
        const passwordInput = document.getElementById(fieldId);
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            iconElement.classList.remove('fa-eye');
            iconElement.classList.add('fa-eye-slash');
        } else {
            passwordInput.type = 'password';
            iconElement.classList.remove('fa-eye-slash');
            iconElement.classList.add('fa-eye');
        }
    }
</script>

</body>
</html>
<?php 
ob_end_flush(); 
?>
