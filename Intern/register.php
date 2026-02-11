<?php
require 'db.php';

$message = "";
$error = "";

// --- CONFIGURATION: Define your master keys here ---
$SVA_SVO_KEY = "REVIEW2026"; // Secret code for SVA and SVO
$COORD_KEY = "ADMIN999";    // Secret code for Coordinator

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];
    $access_code = $_POST['access_code'] ?? "";

    // 1. Basic Validation
    if ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } else {
        $can_register = true;

        // 2. Security Check: Validate Secret Access Codes for staff roles
        if (($role === 'sva' || $role === 'svo') && $access_code !== $SVA_SVO_KEY) {
            $error = "Invalid Access Code for Reviewer role.";
            $can_register = false;
        } elseif ($role === 'coordinator' && $access_code !== $COORD_KEY) {
            $error = "Invalid Access Code for Coordinator role.";
            $can_register = false;
        }

        if ($can_register) {
            // 3. Check if username exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            
            if ($stmt->fetch()) {
                $error = "Username already exists. Please pick another.";
            } else {
                // 4. Hash password and Insert
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
                
                if ($stmt->execute([$username, $hashed_password, $role])) {
                    $message = "Registration successful as " . strtoupper($role) . "! <a href='login.php'>Login here</a>";
                } else {
                    $error = "Something went wrong. Please try again.";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Registration | Internship Portal</title>
    <style>
        :root {
            --purple: #6f42c1;
            --blue: #007bff;
            --yellow: #ffc107;
            --green: #28a745;
            --bg: #f0f2f5;
        }

        body { font-family: 'Segoe UI', sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; background: var(--bg); margin: 0; }
        .reg-card { background: white; padding: 35px; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); width: 400px; }
        h2 { color: var(--purple); text-align: center; margin-top: 0; }
        
        label { display: block; margin-top: 15px; font-weight: bold; color: #444; font-size: 0.9em; }
        input, select { width: 100%; padding: 12px; margin-top: 5px; border: 1px solid #ddd; border-radius: 8px; box-sizing: border-box; }
        input:focus { border-color: var(--purple); outline: none; }
        
        button { width: 100%; padding: 14px; background: var(--green); color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; margin-top: 25px; transition: 0.3s; }
        button:hover { background: #218838; transform: translateY(-2px); }
        
        .error { color: #721c24; background: #f8d7da; padding: 10px; border-radius: 5px; font-size: 0.85em; margin-bottom: 15px; border: 1px solid #f5c6cb; }
        .success { color: #155724; background: #d4edda; padding: 10px; border-radius: 5px; font-size: 0.85em; margin-bottom: 15px; }
        
        .footer { text-align: center; font-size: 0.85em; margin-top: 20px; color: #666; }
        .footer a { color: var(--blue); text-decoration: none; font-weight: bold; }
        
        #codeField { background: #fff9e6; padding: 10px; border-radius: 8px; border-left: 4px solid var(--yellow); margin-top: 15px; }
    </style>
</head>
<body>

<div class="reg-card">
    <h2>Account Creation</h2>
    
    <?php if($error) echo "<div class='error'>$error</div>"; ?>
    <?php if($message) echo "<div class='success'>$message</div>"; ?>

    <form method="POST" autocomplete="off">
        <label>Username</label>
        <input type="text" name="username" required placeholder="Pick a username">
        
        <label>Password</label>
        <input type="password" name="password" required placeholder="Create a password">
        
        <label>Confirm Password</label>
        <input type="password" name="confirm_password" required placeholder="Repeat password">

        <label>I am registering as:</label>
        <select name="role" id="roleSelect" onchange="toggleCodeField()">
            <option value="student">Student (No code needed)</option>
            <option value="sva">Staff (SVA)</option>
            <option value="svo">Supervisor (SVO)</option>
            <option value="coordinator">Coordinator (Admin)</option>
        </select>

        <div id="codeField" style="display:none;">
            <label>Secret Access Code:</label>
            <input type="password" name="access_code" placeholder="Enter security key" autocomplete="new-password">
        </div>
        
        <button type="submit">Create Account</button>
    </form>
    
    <div class="footer">
        Already registered? <a href="login.php">Log in here</a>
    </div>
</div>

<script>
    function toggleCodeField() {
        const role = document.getElementById("roleSelect").value;
        const field = document.getElementById("codeField");
        // Show the field if the role is NOT student
        field.style.display = (role === 'student') ? "none" : "block";
    }
</script>

</body>
</html>