<?php
session_start();
include "config.php";

// Debug mode sementara
ini_set('display_errors', 1);
error_reporting(E_ALL);

$error = "";

// Redirect kalau dah login
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === "admin") {
        header("Location: dashboard/admin_dashboard.php");
        exit;
    } elseif ($_SESSION['role'] === "staff") {
        header("Location: dashboard/staff_dashboard.php");
        exit;
    }
}

// Login
if (isset($_POST['login'])) {

    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $role     = $_POST['role'];

    if ($role == "") {
        $error = "Please select a role.";
    } else {

        $username = mysqli_real_escape_string($conn, $username);

        $sql = mysqli_query($conn, 
            "SELECT * FROM users WHERE username='$username' AND role='$role'"
        );

        if ($sql && mysqli_num_rows($sql) == 1) {

            $user = mysqli_fetch_assoc($sql);

            if (password_verify($password, $user['password'])) {

                $_SESSION['user_id']  = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role']     = $user['role'];
                $_SESSION['department'] = $user['department']; // ← TAMBAH INI!

                if ($user['role'] == "staff") {
                    $_SESSION['staff_id'] = $user['id'];
                    header("Location: dashboard/staff_dashboard.php");
                    exit;
                } else {
                    $_SESSION['admin_id'] = $user['id'];
                    header("Location: dashboard/admin_dashboard.php");
                    exit;
                }

            } else {
                $error = "Incorrect password!";
            }

        } else {
            $error = "Account not found!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login - Hexara System</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: "Poppins", sans-serif;
    background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    margin: 0;
    padding: 20px;
}

.login-container {
    width: 100%;
    max-width: 480px;
}

.login-card {
    background: white;
    padding: 40px;
    border-radius: 20px;
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.25);
    position: relative;
    overflow: hidden;
}

.login-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 5px;
    background: linear-gradient(90deg, #4b6cb7, #182848);
}

.login-header {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    margin-bottom: 35px;
    text-align: center;
}

.login-header img {
    max-height: 100px;
    max-width: 250px;
    object-fit: contain;
    margin-bottom: 20px;
    transition: transform 0.3s ease;
}

.login-header img:hover {
    transform: scale(1.05);
}

.login-header h3 {
    margin: 0;
    font-weight: 700;
    font-size: 28px;
    color: #2c3e50;
    letter-spacing: -0.5px;
}

.login-header p {
    color: #7f8c8d;
    margin-top: 5px;
    font-size: 14px;
    font-weight: 400;
}

.form-label {
    font-weight: 600;
    color: #333;
    margin-bottom: 8px;
    font-size: 14px;
}

.form-control {
    padding: 14px 15px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    font-size: 15px;
    transition: all 0.3s;
    background-color: #fff;
}

.form-control:focus {
    border-color: #4b6cb7;
    box-shadow: 0 0 0 3px rgba(75, 108, 183, 0.1);
    background-color: #fff;
    outline: none;
}

.btn-primary {
    background: linear-gradient(to right, #4b6cb7, #182848);
    border: none;
    padding: 15px;
    font-weight: 600;
    border-radius: 10px;
    font-size: 16px;
    transition: all 0.3s;
    margin-top: 10px;
    color: white;
    width: 100%;
}

.btn-primary:hover {
    background: linear-gradient(to right, #3a5ca9, #111f38);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(75, 108, 183, 0.3);
}

.register-link {
    color: #4b6cb7;
    font-weight: 600;
    text-decoration: none;
    transition: color 0.3s;
}

.register-link:hover {
    color: #3a5ca9;
    text-decoration: underline;
}

#countdownAlert {
    display: none;
    margin-top: 20px;
    opacity: 0;
    transition: opacity 0.5s;
    border-radius: 10px;
    border: none;
    background: linear-gradient(135deg, #ff6b6b, #ee5a52);
    color: white;
    font-weight: 500;
}

.alert-danger {
    border-radius: 10px;
    border: none;
    background: linear-gradient(135deg, #ff6b6b, #ee5a52);
    color: white;
    font-weight: 500;
    padding: 12px;
    margin-bottom: 20px;
}

.login-footer {
    text-align: center;
    margin-top: 25px;
    padding-top: 20px;
    border-top: 1px solid #f0f0f0;
    color: #666;
    font-size: 13px;
    background: #f9f9f9;
    margin: 25px -40px -40px -40px;
    padding: 20px;
}

/* Responsive adjustments */
@media (max-width: 576px) {
    .login-card {
        padding: 30px 25px;
    }
    .login-header img {
        max-height: 80px;
        max-width: 200px;
    }
    .login-header h3 {
        font-size: 24px;
    }
    
    .login-footer {
        margin: 25px -25px -25px -25px;
        padding: 15px;
    }
}
</style>
</head>
<body>

<div class="login-container">
    <div class="login-card">
        <!-- Logo + Company Name -->
        <div class="login-header">
            <img src="images/logohexara.png" alt="Hexara Logo">
            <h3>Hexara System</h3>
            <p>Secure Login Portal</p>
        </div>

        <?php if ($error != ""): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" id="loginForm">

            <div class="mb-4">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" placeholder="Enter your username" required value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
            </div>

            <div class="mb-4">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
            </div>

            <div class="mb-4">
                <label class="form-label">Role</label>
                <select name="role" class="form-control" required>
                    <option value="" disabled selected>-- Select Role --</option>
                    <option value="staff" <?php echo (isset($_POST['role']) && $_POST['role'] == 'staff') ? 'selected' : ''; ?>>Staff</option>
                    <option value="admin" <?php echo (isset($_POST['role']) && $_POST['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                </select>
            </div>

            <button type="submit" name="login" class="btn btn-primary">Login</button>

            <p class="text-center mt-4">
                Don't have an account? <a href="register.php" class="register-link">Register here</a>
            </p>

            <div class="alert alert-danger text-center" id="countdownAlert">
                No input detected! Redirecting in <span id="countdown">10</span> seconds...
            </div>
        </form>
        
        <div class="login-footer">
            &copy; <?php echo date('Y'); ?> Hexara System. All rights reserved.
        </div>
    </div>
</div>

<script>
// Function untuk paparkan alert dengan fade in
function showAlert(message, countdownStart, redirectUrl) {
    const alertBox = document.getElementById('countdownAlert');
    const countdownEl = document.getElementById('countdown');
    alertBox.innerHTML = message + ' <span id="countdown">' + countdownStart + '</span> seconds...';
    alertBox.style.display = 'block';
    setTimeout(() => alertBox.style.opacity = 1, 100);

    let countdown = countdownStart;
    const interval = setInterval(function() {
        countdown--;
        countdownEl.innerText = countdown;
        if (countdown <= 0) {
            clearInterval(interval);
            alertBox.style.opacity = 0;
            setTimeout(() => window.location.href = redirectUrl, 500);
        }
    }, 1000);
}

// Timer pertama: 7s delay untuk kosong
setTimeout(function() {
    const username = document.querySelector('input[name="username"]').value;
    const password = document.querySelector('input[name="password"]').value;
    const role = document.querySelector('select[name="role"]').value;

    if(username === "" && password === "" && role === "") {
        showAlert("No input detected! Redirecting in", 10, "index.php");
    }
}, 7000);

// Timer kedua: 35s untuk user isi tapi tak tekan login
setTimeout(function() {
    const form = document.getElementById('loginForm');
    const username = form.username.value;
    const password = form.password.value;
    const role = form.role.value;

    // Kalau form belum submit, redirect automatik
    if(!form.dataset.submitted) {
        showAlert("You did not submit the form! Redirecting in", 10, "index.php");
    }
}, 35000);

// Tandakan form submitted
document.getElementById('loginForm').addEventListener('submit', function() {
    this.dataset.submitted = true;
});

// Add focus effects
document.querySelectorAll('.form-control').forEach(input => {
    input.addEventListener('focus', function() {
        this.parentElement.classList.add('focused');
    });
    input.addEventListener('blur', function() {
        this.parentElement.classList.remove('focused');
    });
});
</script>

</body>
</html>