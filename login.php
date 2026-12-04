<?php
// Application logic.
ob_start();

// Application logic.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Application logic.
$redirect = $_GET['redirect'] ?? $_POST['redirect'] ?? 'index.php';
// Only allow redirects back to a local PHP page to avoid open redirects.
if (!is_string($redirect) || !preg_match('/^[a-zA-Z0-9_\-]+\.php(?:\?[a-zA-Z0-9_=&%+\-]*)?$/', $redirect)) {
    $redirect = 'index.php';
}

if (isset($_SESSION['user_id'])) {
    header("Location: " . $redirect);
    exit();
}

// -------------------------------------------------------------
// Application logic.
// -------------------------------------------------------------
if (!isset($_COOKIE['visited_before'])) {
    // Application logic.
    setcookie('visited_before', '1', time() + (365 * 24 * 60 * 60), "/");
    
    // Application logic.
    header("Location: register.php");
    exit();
}
// -------------------------------------------------------------

// Application logic.
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "shrenee_db"; // Application logic.

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$error_msg = "";

// Login Processing Logic
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
                $error_msg = "Please enter your email and password.";
    } else {
        $sql = "SELECT id, name, email, password FROM users WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Verify Password
            if (password_verify($password, $user['password'])) {
                // Session Variables Set
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];

                // Application logic.
                $stmt->close();
                $conn->close();

                // Return to the page the user requested before signing in.
                header("Location: " . $redirect);
                echo "<script>window.location.href=" . json_encode($redirect) . ";</script>";
                exit();
            } else {
                    $error_msg = "Incorrect password.";
            }
        } else {
                    $error_msg = "This email address is not registered.";
        }
        $stmt->close();
    }
}
?>

<?php include 'header.php'; ?>

<style>
    /* Login Section Styling */
    .login-section {
        min-height: 85vh;
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 40px 20px;
        background: radial-gradient(circle, rgba(20,20,20,1) 0%, rgba(11,11,11,1) 100%);
    }

    .login-card {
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

    .login-card h2 {
        font-family: 'Cinzel', serif;
        font-size: 2rem;
        text-align: center;
        margin-bottom: 8px;
        background: var(--gold-gradient, linear-gradient(135deg, #bf953f, #fcf6ba, #b38728, #fbf5b7));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .login-card p.subtitle {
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

    .register-link {
        text-align: center;
        margin-top: 20px;
        font-size: 0.9rem;
        color: var(--text-light, #e0e0e0);
    }

    .register-link a {
        color: var(--gold-primary, #d4af37);
        text-decoration: none;
        font-weight: 600;
    }

    .register-link a:hover {
        text-decoration: underline;
    }
</style>

<div class="login-section">
    <div class="login-card">
        <h2>Welcome Back</h2>
        <p class="subtitle">Access ShreNee Hotel & Resort Luxury Services</p>

        <!-- Error Message -->
        <?php if (!empty($error_msg)): ?>
            <div class="alert-message alert-error">
                <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error_msg); ?>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="input-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" placeholder="Enter your email" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
            </div>

            <div class="input-group">
                <label for="password">Password</label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                    <i class="fa-solid fa-eye toggle-password" onclick="togglePasswordVisibility('password', this)"></i>
                </div>
            </div>

            <button type="submit" name="login" class="btn-submit">
                <i class="fa-solid fa-right-to-bracket"></i> Login Now
            </button>
        </form>

        <div class="register-link">
            Don't have an account? <a href="register.php">Register Here</a>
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
// Application logic.
ob_end_flush(); 
?>
