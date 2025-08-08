<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header("Location: " . (isAdmin() ? "admin/dashboard.php" : "user/dashboard.php"));
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone_number = trim($_POST['phone_number']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $start_date = trim($_POST['start_date']);
    $end_date = !empty($_POST['end_date']) ? trim($_POST['end_date']) : null;
    
    if (empty($full_name) || empty($email) || empty($phone_number) || empty($password) || empty($confirm_password) || empty($start_date)) {
        $error = "All fields except end date are required";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long";
    } else {
        $stmt = $conn->prepare("SELECT email FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            $error = "Email already exists";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("INSERT INTO users (full_name, email, phone_number, password, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", $full_name, $email, $phone_number, $hashed_password, $start_date, $end_date);
            
            if ($stmt->execute()) {
                $success = "Registration successful! You will be redirected to login page in 3 seconds.";
                header("refresh:3;url=login.php");
            } else {
                $error = "Registration failed. Please try again.";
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
    <title>Register - ICT Task Tracker</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --primary-dark: #3a56d4;
            --secondary-color: #3f37c9;
            --accent-color: #4895ef;
            --success-color: #4cc9f0;
            --warning-color: #f8961e;
            --danger-color: #f72585;
            --light-color: #f8f9fa;
            --dark-color: #212529;
            --white: #ffffff;
            --gray: #6c757d;
            --light-gray: #e9ecef;
            --dark-gray: #495057;
            --box-shadow: 0 15px 30px rgba(0, 0, 0, 0.12);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: var(--light-color);
            color: var(--dark-color);
            line-height: 1.6;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background-image: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            padding: 20px;
        }

        .auth-container {
            width: 100%;
            max-width: 1200px;
        }

        .auth-card {
            background-color: var(--white);
            border-radius: 16px;
            box-shadow: var(--box-shadow);
            overflow: hidden;
            display: flex;
            max-width: 1000px;
            margin: 0 auto;
            min-height: 600px;
            position: relative;
        }

        .auth-image {
            flex: 1;
            background: linear-gradient(rgba(67, 97, 238, 0.8), rgba(63, 55, 201, 0.8)), 
                        url('assets/images/register-bg.jpg') center/cover no-repeat;
            padding: 3rem;
            color: var(--white);
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .auth-image-content {
            max-width: 80%;
            margin: 0 auto;
        }

        .auth-image h2 {
            font-size: 2.2rem;
            margin-bottom: 1.5rem;
            font-weight: 600;
        }

        .auth-image p {
            font-size: 1rem;
            margin-bottom: 2rem;
            opacity: 0.9;
            line-height: 1.8;
        }

        .auth-features {
            list-style: none;
            margin-top: 2rem;
        }

        .auth-features li {
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
        }

        .auth-features i {
            margin-right: 10px;
            font-size: 1.2rem;
            color: var(--success-color);
        }

        .auth-form {
            flex: 1;
            padding: 3rem 2.5rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .auth-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .auth-header img {
            height: 70px;
            margin-bottom: 1.5rem;
        }

        .auth-header h2 {
            color: var(--primary-color);
            font-size: 2rem;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .auth-header p {
            color: var(--gray);
            font-size: 0.95rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--dark-color);
            font-size: 0.95rem;
        }

        .form-group input, 
        .form-group select {
            width: 100%;
            padding: 0.85rem 1rem;
            border: 1px solid var(--light-gray);
            border-radius: 8px;
            font-size: 0.95rem;
            transition: var(--transition);
            background-color: var(--light-color);
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
            background-color: var(--white);
        }

        .btn {
            display: inline-block;
            width: 100%;
            padding: 0.85rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            text-align: center;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: var(--white);
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(67, 97, 238, 0.4);
        }

        .auth-footer {
            margin-top: 1.5rem;
            text-align: center;
            color: var(--gray);
            font-size: 0.9rem;
        }

        .auth-footer a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
        }

        .auth-footer a:hover {
            text-decoration: underline;
            color: var(--primary-dark);
        }

        .alert {
            padding: 1rem;
            margin-bottom: 1.75rem;
            border-radius: 8px;
            font-size: 0.9rem;
            position: relative;
            padding-left: 3rem;
        }

        .alert-danger {
            background-color: rgba(247, 37, 133, 0.1);
            color: var(--danger-color);
            border-left: 4px solid var(--danger-color);
        }

        .alert-success {
            background-color: rgba(76, 201, 240, 0.1);
            color: var(--success-color);
            border-left: 4px solid var(--success-color);
        }

        .alert-danger:before {
            content: "\f06a";
            font-family: "Font Awesome 6 Free";
            font-weight: 900;
            position: absolute;
            left: 1rem;
            top: 1rem;
        }

        .alert-success:before {
            content: "\f058";
            font-family: "Font Awesome 6 Free";
            font-weight: 900;
            position: absolute;
            left: 1rem;
            top: 1rem;
        }

        .password-container {
            position: relative;
        }

        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--gray);
            transition: var(--transition);
        }

        .password-toggle:hover {
            color: var(--primary-color);
        }

        .password-strength {
            margin-top: 0.5rem;
            height: 4px;
            background-color: var(--light-gray);
            border-radius: 2px;
            overflow: hidden;
            position: relative;
        }

        .password-strength-bar {
            height: 100%;
            width: 0;
            background-color: var(--danger-color);
            transition: width 0.3s ease;
        }

        .password-hints {
            margin-top: 0.5rem;
            font-size: 0.8rem;
            color: var(--gray);
        }

        .password-hints ul {
            list-style: none;
            padding-left: 0;
        }

        .password-hints li {
            margin-bottom: 0.3rem;
            display: flex;
            align-items: center;
        }

        .password-hints i {
            margin-right: 5px;
            font-size: 0.7rem;
            color: var(--gray);
        }

        .password-hints .valid {
            color: var(--success-color);
        }

        .password-hints .valid i {
            color: var(--success-color);
        }

        .date-inputs {
            display: flex;
            gap: 1rem;
        }

        .date-inputs .form-group {
            flex: 1;
        }

        @media (max-width: 768px) {
            .auth-card {
                flex-direction: column;
                min-height: auto;
            }
            
            .auth-image {
                display: none;
            }
            
            .auth-form {
                padding: 2rem 1.5rem;
            }
            
            .date-inputs {
                flex-direction: column;
                gap: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-image">
                <div class="auth-image-content">
                    <h2>Join Our Platform</h2>
                    <p>Create an account to start managing your ICT tasks efficiently with our comprehensive tracking system.</p>
                    <ul class="auth-features">
                        <li><i class="fas fa-check-circle"></i> Comprehensive task management</li>
                        <li><i class="fas fa-check-circle"></i> Real-time collaboration</li>
                        <li><i class="fas fa-check-circle"></i> Secure data protection</li>
                        <li><i class="fas fa-check-circle"></i> 24/7 support available</li>
                    </ul>
                </div>
            </div>
            <div class="auth-form">
                <div class="auth-header">
                    <img src="assets/images/coat-of-arms.png" alt="Ministry Logo">
                    <h2>Create Account</h2>
                    <p>Join the ICT Task Tracker system</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php else: ?>
                    <form method="POST" action="register.php" id="registrationForm">
                        <div class="form-group">
                            <label for="full_name">Full Name</label>
                            <input type="text" id="full_name" name="full_name" required placeholder="Enter your full name">
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" required placeholder="Enter your email address">
                        </div>
                        
                        <div class="form-group">
                            <label for="phone_number">Phone Number</label>
                            <input type="tel" id="phone_number" name="phone_number" required placeholder="Enter your phone number">
                        </div>
                        
                        <div class="form-group password-container">
                            <label for="password">Password</label>
                            <input type="password" id="password" name="password" required placeholder="Create a password">
                            <i class="fas fa-eye password-toggle" id="togglePassword"></i>
                            <div class="password-strength">
                                <div class="password-strength-bar" id="passwordStrengthBar"></div>
                            </div>
                            <div class="password-hints">
                                <ul>
                                    <li id="lengthHint"><i class="fas fa-circle"></i> At least 8 characters</li>
                                    <li id="uppercaseHint"><i class="fas fa-circle"></i> Contains uppercase letter</li>
                                    <li id="numberHint"><i class="fas fa-circle"></i> Contains number</li>
                                    <li id="specialHint"><i class="fas fa-circle"></i> Contains special character</li>
                                </ul>
                            </div>
                        </div>
                        
                        <div class="form-group password-container">
                            <label for="confirm_password">Confirm Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required placeholder="Confirm your password">
                            <i class="fas fa-eye password-toggle" id="toggleConfirmPassword"></i>
                        </div>
                        
                        <div class="date-inputs">
                            <div class="form-group">
                                <label for="start_date">Start Date</label>
                                <input type="date" id="start_date" name="start_date" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="end_date">End Date (Optional)</label>
                                <input type="date" id="end_date" name="end_date">
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" id="registerBtn">Register</button>
                    </form>
                <?php endif; ?>
                
                <div class="auth-footer">
                    <p>Already have an account? <a href="login.php">Login here</a></p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Toggle password visibility
        const togglePassword = document.querySelector('#togglePassword');
        const password = document.querySelector('#password');
        const toggleConfirmPassword = document.querySelector('#toggleConfirmPassword');
        const confirmPassword = document.querySelector('#confirm_password');
        
        togglePassword.addEventListener('click', function() {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            this.classList.toggle('fa-eye-slash');
        });
        
        toggleConfirmPassword.addEventListener('click', function() {
            const type = confirmPassword.getAttribute('type') === 'password' ? 'text' : 'password';
            confirmPassword.setAttribute('type', type);
            this.classList.toggle('fa-eye-slash');
        });

        // Password strength indicator
        password.addEventListener('input', function() {
            const strengthBar = document.getElementById('passwordStrengthBar');
            const passwordValue = this.value;
            let strength = 0;
            
            // Check for length
            if (passwordValue.length >= 8) {
                strength += 25;
                document.getElementById('lengthHint').classList.add('valid');
            } else {
                document.getElementById('lengthHint').classList.remove('valid');
            }
            
            // Check for uppercase letters
            if (/[A-Z]/.test(passwordValue)) {
                strength += 25;
                document.getElementById('uppercaseHint').classList.add('valid');
            } else {
                document.getElementById('uppercaseHint').classList.remove('valid');
            }
            
            // Check for numbers
            if (/[0-9]/.test(passwordValue)) {
                strength += 25;
                document.getElementById('numberHint').classList.add('valid');
            } else {
                document.getElementById('numberHint').classList.remove('valid');
            }
            
            // Check for special characters
            if (/[^A-Za-z0-9]/.test(passwordValue)) {
                strength += 25;
                document.getElementById('specialHint').classList.add('valid');
            } else {
                document.getElementById('specialHint').classList.remove('valid');
            }
            
            // Update strength bar
            strengthBar.style.width = strength + '%';
            
            // Update color based on strength
            if (strength < 50) {
                strengthBar.style.backgroundColor = 'var(--danger-color)';
            } else if (strength < 75) {
                strengthBar.style.backgroundColor = 'var(--warning-color)';
            } else {
                strengthBar.style.backgroundColor = 'var(--success-color)';
            }
        });

        // Form validation
        document.getElementById('registrationForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
            
            if (password.length < 8) {
                e.preventDefault();
                alert('Password must be at least 8 characters long!');
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>