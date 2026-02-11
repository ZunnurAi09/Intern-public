<?php
session_start();
require 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'sva') {
    header("Location: login.php"); exit;
}

$sva_id = $_SESSION['user_id'];

// Fetch ALL students assigned to this SVA
$stmt = $pdo->prepare("SELECT id, username FROM users WHERE assigned_sva_id = ? AND role = 'student'");
$stmt->execute([$sva_id]);
$students = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Staff Dashboard (SVA)</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; margin: 0; background: #f4f7f6; display: flex; }
        .sidebar { width: 250px; height: 100vh; background: #6f42c1; color: white; position: fixed; border-right: 5px solid #007bff; }
        .main-content { margin-left: 250px; padding: 40px; width: 100%; }
        .student-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; }
        .student-card { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border-top: 5px solid #6f42c1; }
        .btn-view { background: #007bff; color: white; padding: 8px 12px; text-decoration: none; border-radius: 5px; display: inline-block; margin-top: 10px; font-size: 0.9em; }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2 style="text-align:center; padding:20px;">SVA Panel</h2>
        <ul style="list-style:none; padding:20px;">
            <li><a href="logout.php" style="color:#ffc107; text-decoration:none;">🚪 Logout</a></li>
        </ul>
    </div>

    <div class="main-content">
        <h1>Assigned Students List</h1>
        <?php if (count($students) > 0): ?>
            <div class="student-grid">
                <?php foreach ($students as $s): ?>
                    <div class="student-card">
                        <h3><?php echo htmlspecialchars($s['username']); ?></h3>
                        <p>Status: Active</p>
                        <a href="view_student.php?id=<?php echo $s['id']; ?>" class="btn-view">View Progress</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="background:white; padding:20px; border-radius:10px;">
                <p>No students are currently assigned to your roster.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>