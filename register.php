<?php 
session_start();
include "config.php"; 

if (isset($_SESSION['username'])) {
    header("Location: index.php");
    exit;
}

// Inisialisasi variabel error
$error = "";

if (isset($_POST['register'])) {

    // Untuk custom department (jika ada input text)
    if (isset($_POST['department_other']) && !empty($_POST['department_other'])) {
        $department = mysqli_real_escape_string($conn, trim($_POST['department_other']));
    } else {
        $department = mysqli_real_escape_string($conn, trim($_POST['department']));
    }

    $full_name  = mysqli_real_escape_string($conn, trim($_POST['full_name']));
    $username   = mysqli_real_escape_string($conn, trim($_POST['username']));
    $email      = mysqli_real_escape_string($conn, trim($_POST['email']));
    $phone      = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $password   = $_POST['password'];
    $confirm    = $_POST['confirm'];
    $role       = mysqli_real_escape_string($conn, $_POST['role']);

    // Validasi password
    if ($password !== $confirm) {
        $error = "Passwords do not match!";
    } else {
        // Cek username sudah ada atau belum
        $check = mysqli_query($conn, "SELECT * FROM users WHERE username='$username'");
        
        if (mysqli_num_rows($check) > 0) {
            $error = "Username already exists!";
        } else {
            // Hash password
            $hash = password_hash($password, PASSWORD_DEFAULT);

            // Insert ke database
            $query = "INSERT INTO users (full_name, username, email, phone, department, password, role) 
                      VALUES ('$full_name', '$username', '$email', '$phone', '$department', '$hash', '$role')";

            if (mysqli_query($conn, $query)) {
                header("Location: login.php?registered=1");
                exit;
            } else {
                $error = "Database error: " . mysqli_error($conn);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Hexara System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .container {
            width: 100%;
            max-width: 500px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(to right, #4b6cb7, #182848);
            padding: 30px;
            text-align: center;
        }

        .logo-container {
            display: flex;
            justify-content: center;
            margin-bottom: 15px;
        }

        .logo {
            max-height: 80px;
            max-width: 250px;
            object-fit: contain;
        }

        .header h1 {
            color: white;
            font-size: 24px;
            font-weight: 600;
        }

        .form-container {
            padding: 35px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 14px;
        }

        input, select {
            width: 100%;
            padding: 14px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s;
            background: white;
        }

        input:focus, select:focus {
            outline: none;
            border-color: #4b6cb7;
            box-shadow: 0 0 0 3px rgba(75, 108, 183, 0.1);
        }

        .btn-submit {
            width: 100%;
            padding: 16px;
            background: linear-gradient(to right, #4b6cb7, #182848);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
        }

        .btn-submit:hover {
            background: linear-gradient(to right, #3a5ca9, #111f38);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(75, 108, 183, 0.3);
        }

        .login-link {
            text-align: center;
            margin-top: 25px;
            color: #666;
            font-size: 14px;
        }

        .login-link a {
            color: #4b6cb7;
            text-decoration: none;
            font-weight: 600;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        .error-message {
            background: #fee;
            color: #c33;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            border-left: 4px solid #c33;
        }

        .copyright {
            text-align: center;
            padding: 20px;
            color: #777;
            font-size: 13px;
            border-top: 1px solid #eee;
            background: #f9f9f9;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo-container">
                <img src="images/logohexara.png" alt="Hexara Logo" class="logo">
            </div>
            <h1>Create New Account</h1>
        </div>

        <div class="form-container">
            <?php if ($error != ""): ?>
                <div class="error-message"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="post" action="">
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" required value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="text" id="phone" name="phone" required value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="department">Department</label>
                    <select id="department" name="department" required>
                        <option value="" disabled selected>-- Select Department --</option>
                        <option value="IT" <?php echo (isset($_POST['department']) && $_POST['department'] == 'IT') ? 'selected' : ''; ?>>IT Department</option>
                        <option value="HR" <?php echo (isset($_POST['department']) && $_POST['department'] == 'HR') ? 'selected' : ''; ?>>Human Resources</option>
                        <option value="Finance" <?php echo (isset($_POST['department']) && $_POST['department'] == 'Finance') ? 'selected' : ''; ?>>Finance</option>
                        <option value="Marketing" <?php echo (isset($_POST['department']) && $_POST['department'] == 'Marketing') ? 'selected' : ''; ?>>Marketing</option>
                        <option value="Sales" <?php echo (isset($_POST['department']) && $_POST['department'] == 'Sales') ? 'selected' : ''; ?>>Sales</option>
                        <option value="Operations" <?php echo (isset($_POST['department']) && $_POST['department'] == 'Operations') ? 'selected' : ''; ?>>Operations</option>
                        <option value="Support" <?php echo (isset($_POST['department']) && $_POST['department'] == 'Support') ? 'selected' : ''; ?>>Customer Support</option>
                        <option value="other" <?php echo (isset($_POST['department']) && $_POST['department'] == 'other') ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <div class="form-group">
                    <label for="confirm">Confirm Password</label>
                    <input type="password" id="confirm" name="confirm" required>
                </div>

                <div class="form-group">
                    <label for="role">Role</label>
                    <select id="role" name="role" required>
                        <option value="" disabled selected>-- Select Role --</option>
                        <option value="staff" <?php echo (isset($_POST['role']) && $_POST['role'] == 'staff') ? 'selected' : ''; ?>>Staff</option>
                        <option value="admin" <?php echo (isset($_POST['role']) && $_POST['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                    </select>
                </div>

                <button type="submit" name="register" class="btn-submit">Register Account</button>

                <div class="login-link">
                    Already have an account? <a href="login.php">Login here</a>
                </div>
            </form>
        </div>

        <div class="copyright">
            © <?php echo date('Y'); ?> Hexara System. All rights reserved.
        </div>
    </div>

    <script>
        // JavaScript untuk dropdown department
        document.getElementById('department').addEventListener('change', function() {
            if (this.value === 'other') {
                // Check if input already exists
                const existingInput = document.querySelector('.department-other-input');
                if (!existingInput) {
                    const otherInput = document.createElement('input');
                    otherInput.type = 'text';
                    otherInput.name = 'department_other';
                    otherInput.placeholder = 'Please specify department';
                    otherInput.className = 'department-other-input';
                    otherInput.style.marginTop = '10px';
                    otherInput.style.width = '100%';
                    otherInput.style.padding = '12px';
                    otherInput.style.border = '2px solid #e0e0e0';
                    otherInput.style.borderRadius = '8px';
                    
                    // Insert after select
                    this.parentNode.appendChild(otherInput);
                    
                    // Focus on the input
                    setTimeout(() => {
                        otherInput.focus();
                    }, 100);
                }
            } else {
                const otherInput = document.querySelector('.department-other-input');
                if (otherInput) {
                    otherInput.remove();
                }
            }
        });

        // Check if "other" was selected on page load (if form was submitted with error)
        document.addEventListener('DOMContentLoaded', function() {
            const departmentSelect = document.getElementById('department');
            if (departmentSelect.value === 'other') {
                // Trigger change event to show input field
                departmentSelect.dispatchEvent(new Event('change'));
                
                // Pre-fill with previous value if exists
                <?php if (isset($_POST['department_other']) && !empty($_POST['department_other'])): ?>
                    setTimeout(() => {
                        const otherInput = document.querySelector('.department-other-input');
                        if (otherInput) {
                            otherInput.value = "<?php echo htmlspecialchars($_POST['department_other']); ?>";
                        }
                    }, 100);
                <?php endif; ?>
            }
        });
    </script>
</body>
</html>