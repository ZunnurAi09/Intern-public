<?php
session_start();
require 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'svo') {
    header("Location: login.php"); exit;
}

$svo_id = $_SESSION['user_id'];

// Fetch the ONE student assigned to this SVO
$stmt = $pdo->prepare("SELECT id, username FROM users WHERE assigned_svo_id = ? AND role = 'student' LIMIT 1");
$stmt->execute([$svo_id]);
$assigned_student = $stmt->fetch();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Supervisor Dashboard (SVO)</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; margin: 0; background: #f4f7f6; display: flex; }
        .sidebar { width: 250px; height: 100vh; background: #2c3e50; color: white; position: fixed; border-right: 5px solid #28a745; }
        .main-content { margin-left: 250px; padding: 40px; width: 100%; }
        .card { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); text-align: center; }
        .btn-review { background: #28a745; color: white; padding: 12px 25px; text-decoration: none; border-radius: 8px; display: inline-block; margin-top: 20px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2 style="text-align:center; padding:20px;">SVO Panel</h2>
        <ul style="list-style:none; padding:20px;">
            <li><a href="logout.php" style="color:#ffc107; text-decoration:none;">🚪 Logout</a></li>
        </ul>
    </div>

    <div class="main-content">
        <h1>My Assigned Student</h1>
        <div class="card">
            <?php if ($assigned_student): ?>
                <h2 style="color: #2c3e50;"><?php echo htmlspecialchars($assigned_student['username']); ?></h2>
                <p>You are assigned to supervise this student's internship progress.</p>
                <a href="view_student.php?id=<?php echo $assigned_student['id']; ?>" class="btn-review">Review Student Work</a>
            <?php else: ?>
                <p style="color: #e67e22;">No student has been assigned to you yet.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>