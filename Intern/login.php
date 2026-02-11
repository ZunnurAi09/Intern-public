<?php
session_start();
require 'db.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$_POST['username']]);
    $user = $stmt->fetch();

    if ($user && password_verify($_POST['password'], $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['username'] = $user['username'];
        
        // Update last login timestamp
        $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
        
        header("Location: " . $user['role'] . "_dashboard.php");
        exit;
    } else {
        $error = "Invalid username or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>UiTM Internship Portal | Login</title>
    <style>
        :root { 
            --purple: #6f42c1; 
            --light-bg: #f4f7f6; 
            --white: #ffffff; 
            --text: #333333;
        }

        body { 
            background: var(--light-bg); 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            height: 100vh; 
            margin: 0; 
        }

        .login-card { 
            background: var(--white); 
            padding: 50px 40px; 
            border-radius: 20px; 
            box-shadow: 0 15px 35px rgba(0,0,0,0.1); 
            text-align: center; 
            width: 100%; 
            max-width: 400px; 
        }

        /* Logo Placement & Styling */
        .logo-container {
            margin-bottom: 30px;
        }

        .login-logo {
            width: 140px; /* Adjust size as needed */
            height: auto;
            /* Filter helps transparent logos pop on white backgrounds */
            filter: drop-shadow(0 4px 8px rgba(0,0,0,0.1));
        }

        h2 { 
            color: var(--purple); 
            margin-bottom: 10px; 
            font-size: 1.6em;
            letter-spacing: 1px;
        }

        p.subtitle {
            color: #777;
            margin-bottom: 30px;
            font-size: 0.9em;
        }

        .input-group {
            text-align: left;
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-size: 0.85em;
            font-weight: bold;
            color: #555;
            margin-bottom: 5px;
            margin-left: 5px;
        }

        input { 
            width: 100%; 
            padding: 14px; 
            border: 1px solid #ddd; 
            border-radius: 10px; 
            box-sizing: border-box; 
            font-size: 1em;
            transition: 0.3s;
        }

        input:focus {
            border-color: var(--purple);
            outline: none;
            box-shadow: 0 0 8px rgba(111, 66, 193, 0.2);
        }

        button { 
            background: var(--purple); 
            color: var(--white); 
            border: none; 
            padding: 14px; 
            width: 100%; 
            border-radius: 10px; 
            cursor: pointer; 
            font-weight: bold; 
            font-size: 1em;
            margin-top: 10px;
            transition: 0.3s;
        }

        button:hover {
            background: #5a32a3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .error-msg {
            color: #dc3545;
            background: #f8d7da;
            padding: 10px;
            border-radius: 8px;
            font-size: 0.85em;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }

        .footer-links {
            margin-top: 25px;
            font-size: 0.85em;
            color: #888;
        }

        .footer-links a {
            color: var(--purple);
            text-decoration: none;
            font-weight: bold;
        }
    </style>
</head>
<body>

    <div class="login-card">
        <div class="logo-container">
            <img src="uitm_logo.png" alt="UiTM Logo" class="login-logo">
        </div>

        <h2>Welcome Back</h2>
        <p class="subtitle">Internship Management System</p>

        <?php if($error): ?>
            <div class="error-msg"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="input-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="Enter your username" required>
            </div>
            
            <div class="input-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Enter your password" required>
            </div>

            <button type="submit">Sign In</button>
        </form>

        <div class="footer-links">
            Don't have an account? <a href="register.php">Register here</a>
        </div>
    </div>

</body>
</html>