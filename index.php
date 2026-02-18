<?php
session_start();

$host = "localhost";
$user = "root";
$pass = "";
$dbname = "stochem_db";

$conn = mysqli_connect($host, $user, $pass, $dbname);
if (!$conn) { die("Connection failed: " . mysqli_connect_error()); }

// --- AUTOMATIC TABLE MAKER ---
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255),
    email VARCHAR(255) UNIQUE,
    account_type ENUM('Admin', 'Consumer') DEFAULT 'Admin',
    password VARCHAR(255)
)");

// --- REGISTRATION LOGIC ---
if (isset($_POST['register'])) {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $account_type = 'Admin'; 
    $raw_password = $_POST['password'];

    // --- PASSWORD VALIDATION ---
    if (!preg_match('/[_#@.!?]/', $raw_password)) {
        echo "<script>
            alert('Error: Password must contain at least one special character (_#@.!?)'); 
            window.location.href='index.php?show_register=true'; 
        </script>";
        exit();
    }

    // --- EMAIL CHECK ---
    $checkEmailSql = "SELECT email FROM users WHERE email = ?";
    $checkStmt = mysqli_prepare($conn, $checkEmailSql);
    mysqli_stmt_bind_param($checkStmt, "s", $email);
    mysqli_stmt_execute($checkStmt);
    mysqli_stmt_store_result($checkStmt);

    if (mysqli_stmt_num_rows($checkStmt) > 0) {
        echo "<script>
            alert('Error: The email $email is already in use.'); 
            window.location.href='index.php?show_register=true';
        </script>";
        mysqli_stmt_close($checkStmt);
        exit();
    } else {
        mysqli_stmt_close($checkStmt); 
        $password = password_hash($raw_password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (full_name, email, account_type, password) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ssss", $full_name, $email, $account_type, $password);
            if (mysqli_stmt_execute($stmt)) {
                echo "<script>alert('Admin Account Created! Please Login.'); window.location='index.php?show_login=true';</script>";
            } else {
                echo "<script>alert('Error: There was a problem creating the account.');</script>";
            }
            mysqli_stmt_close($stmt);
        }
    }
} 

// --- LOGIN LOGIC---
if (isset($_POST['login'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $login_pass = $_POST['password'];

    $sql = "SELECT * FROM users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($result)) {
        if (password_verify($login_pass, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['full_name'] = $row['full_name'];
            $_SESSION['role'] = $row['account_type'];
            header("Location: Account(admin).php");
            exit();
        } else {
            echo "<script>alert('Incorrect Password!');</script>";
        }
    } else {
        echo "<script>alert('Email is not registered!');</script>";
    }
} 

// --- FORGOT PASSWORD LOGIC ---
if (isset($_POST['reset_password'])) {
    $email = mysqli_real_escape_string($conn, $_POST['reset_email']);
    $new_pass = password_hash($_POST['new_password'], PASSWORD_DEFAULT);

    $check = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email'");
    if (mysqli_num_rows($check) > 0) {
        $update = mysqli_query($conn, "UPDATE users SET password = '$new_pass' WHERE email = '$email'");
        if ($update) {
            echo "<script>alert('Password Reset Successful! You can now login.'); window.location='index.php?show_login=true';</script>";
        }
    } else {
        echo "<script>alert('Error: Email address not found.');</script>";
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>STOCHEM - Login & Register</title>
    <link rel="icon" type="image/x-icon" href="assets/favicon.ico" />
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/css?family=Varela+Round|Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i" rel="stylesheet" />
    <link href="css/stylesss.css" rel="stylesheet" />
    <style>
    .video-background {
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw; /* Gagamit ng Viewport Width */
    height: 100vh; /* Gagamit ng Viewport Height */
    z-index: -1;
    overflow: hidden;
}

#bg-video {
    width: 100%;
    height: 100%;
    position: absolute;
    top: 0;
    left: 0;
    /* Papantayin nito ang video sa screen nang walang cropping */
    object-fit: fill; 
}
video {
    /* Magdagdag ng kaunting opacity o filter para lumambot ang transition */
    opacity: 0.9;
    filter: brightness(0.8);
}
    </style>
</head>
<body class="masthead">
    <div class="video-background">
    <video autoplay muted loop playsinline id="bg-video">
        <source src="assets/iStochem_vid.mp4" type="video/mp4">
    </video>
</div>
</div>
</div>
    <div class="container px-4 px-lg-5 d-flex h-100 align-items-center justify-content-center">
        <div class="text-center">
            <h1 class="mx-auto my-0 text-uppercase">STOCHEM</h1>
            <h2 class="text-white-50 mx-auto mt-2 mb-5">Innovative online inventory management for chemistry laboratories.</h2>
            <a class="btn btn-primary" href="#" data-bs-toggle="modal" data-bs-target="#loginModal">Get Started</a>
        </div>
    </div>

    <div class="modal fade" id="loginModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content text-dark shadow-lg">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold">Login to STOCHEM</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <form method="POST">
                        <div class="mb-3 text-start">
                            <label class="form-label fw-bold">Email Address</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="mb-3 text-start">
                            <label class="form-label fw-bold">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        
                        <button type="submit" name="login" class="btn btn-primary w-100 mb-2">Login</button>
<div class="text-center mb-3">
    <a href="#" class="small text-muted" data-bs-toggle="modal" data-bs-target="#forgotModal" data-bs-dismiss="modal">Forgot Password?</a>
</div>
                    </form>
                    <div class="text-center">
                        <p class="small mb-0">Don't have an account?</p>
                        <a href="#" class="text-primary fw-bold" data-bs-toggle="modal" data-bs-target="#registerModal" data-bs-dismiss="modal">Create New Account</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="registerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content text-dark shadow-lg">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title w-100 text-center fw-bold">Join STOCHEM</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <form method="POST">
                        <div class="mb-3 text-start">
                            <label class="form-label fw-bold">Full Name</label>
                            <input type="text" name="full_name" class="form-control" placeholder="Juan Dela Cruz" required>
                        </div>
                        <!--<div class="mb-3 text-start">
                            <label class="form-label fw-bold">Account Type</label>
                            <select name="account_type" class="form-select">
                                <option value="Consumer">Consumer</option>
                                <option value="Admin">Admin</option>
                            </select>
                        </div>-->
                        <div class="mb-3 text-start">
                            <label class="form-label fw-bold">Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="mb-3 text-start">
                            <label class="form-label fw-bold">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="mb-3 form-check text-start">
    <input type="checkbox" class="form-check-input" id="agreementCheckbox" required disabled>
    <label class="form-check-label small" for="agreementCheckbox">
        I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#agreementModal">User Agreement</a>
    </label>
</div>
                        <button type="submit" name="register" id="registerBtn" class="btn btn-success w-100">Create Account</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="agreementModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg border-0">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold">User Agreement</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 text-start">
                <p>
                    By using the STOCHEM system, you agree to abide by the laboratory safety guidelines and inventory management policies. 
                    This website is designed for the exclusive use of monitoring chemistry laboratory equipment and supplies. 
                    Any unauthorized access, tampering of data, or misuse of the platform is strictly prohibited. 
                    Users are responsible for maintaining the confidentiality of their login credentials and for all activities 
                    conducted under their account. We reserve the right to suspend accounts that violate these terms to ensure 
                    the integrity and safety of the laboratory records.
                </p>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#registerModal">Back</button>
                <button type="button" class="btn btn-primary px-4" onclick="acceptAgreement()">I Accept</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="forgotModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-dark shadow-lg">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold">Reset Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 text-start">
                <form method="POST">
                    <p class="small text-muted">Enter your registered email and your new desired password.</p>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Email Address</label>
                        <input type="email" name="reset_email" class="form-control" placeholder="example@email.com" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">New Password</label>
                        <input type="password" name="new_password" class="form-control" placeholder="Enter new password" required>
                    </div>
                    <button type="submit" name="reset_password" class="btn btn-warning w-100 fw-bold">Update Password</button>
                </form>
            </div>
            <div class="modal-footer justify-content-center">
                <a href="#" class="small text-primary fw-bold" data-bs-toggle="modal" data-bs-target="#loginModal" data-bs-dismiss="modal">Back to Login</a>
            </div>
        </div>
    </div>
</div>
<script>
function acceptAgreement() {
    // 1. Kunin ang mga elements
    const checkbox = document.getElementById('agreementCheckbox');
    const registerBtn = document.getElementById('registerBtn');
    const agreementModalEl = document.getElementById('agreementModal');
    const registerModalEl = document.getElementById('registerModal');

    // 2. I-check ang checkbox (pansamantalang i-enable para ma-check)
    checkbox.disabled = false;
    checkbox.checked = true;

    // 3. Isara ang Agreement Modal gamit ang Bootstrap Instance
    const agreementModal = bootstrap.Modal.getInstance(agreementModalEl);
    agreementModal.hide();

    // 4. Hintayin matapos ang pag-hide bago ipakita ang Register Modal
    agreementModalEl.addEventListener('hidden.bs.modal', function () {
        const registerModal = new bootstrap.Modal(registerModalEl);
        registerModal.show();
    }, { once: true }); // { once: true } para hindi mag-loop ang event listener
}
</script>

    <script>
window.addEventListener('DOMContentLoaded', event => {
    const urlParams = new URLSearchParams(window.location.search);
    
    // Para sa Registration Error
    if (urlParams.get('show_register') === 'true') {
        const registerModalEl = document.getElementById('registerModal');
        if (registerModalEl) {
            const registerModal = new bootstrap.Modal(registerModalEl);
            registerModal.show();
        }
    }

    // Para sa Login (Existing Logic)
    if (urlParams.get('show_login') === 'true') {
        const loginModalEl = document.getElementById('loginModal');
        if (loginModalEl) {
            const loginModal = new bootstrap.Modal(loginModalEl);
            loginModal.show();
        }
    }
});
</script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>