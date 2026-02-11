<?php
session_start();
require 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php"); exit;
}

$user_id = $_SESSION['user_id'];
$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_entry'])) {
    $stmt = $pdo->prepare("INSERT INTO logbooks (user_id, entry_date, activity_description, hours_spent) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$user_id, $_POST['entry_date'], $_POST['activity_description'], $_POST['hours_spent']])) {
        $message = "Logbook entry saved successfully!";
    }
}

$logs = $pdo->prepare("SELECT * FROM logbooks WHERE user_id = ? ORDER BY entry_date DESC");
$logs->execute([$user_id]);
$logEntries = $logs->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Daily Logbook | Student</title>
    <style>
        :root { --purple: #6f42c1; --blue: #007bff; --green: #28a745; --light: #f4f7f6; }
        body { font-family: 'Segoe UI', sans-serif; background: var(--light); margin: 0; padding: 40px; }
        .container { max-width: 1100px; margin: auto; display: grid; grid-template-columns: 350px 1fr; gap: 30px; }
        
        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        h2 { color: var(--purple); margin-top: 0; border-bottom: 2px solid var(--light); padding-bottom: 10px; }
        
        label { display: block; margin-top: 15px; font-weight: bold; color: #555; }
        input, textarea { width: 100%; padding: 12px; margin-top: 5px; border: 1px solid #ddd; border-radius: 8px; box-sizing: border-box; }
        .btn-submit { background: var(--green); color: white; border: none; padding: 12px; width: 100%; border-radius: 8px; font-weight: bold; cursor: pointer; margin-top: 20px; transition: 0.3s; }
        .btn-submit:hover { background: #218838; }
        
        table { width: 100%; border-collapse: collapse; }
        th { background: #f8f9fa; color: var(--purple); padding: 15px; text-align: left; border-bottom: 2px solid #eee; }
        td { padding: 15px; border-bottom: 1px solid #eee; font-size: 0.95em; }
        .date-col { font-weight: bold; color: var(--blue); white-space: nowrap; }
        .hours-badge { background: #eef2ff; color: var(--blue); padding: 4px 8px; border-radius: 5px; font-weight: bold; font-size: 0.85em; }
        
        .msg { background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 15px; font-weight: bold; border: 1px solid #c3e6cb; }
        .back-btn { display: inline-block; margin-bottom: 20px; text-decoration: none; color: var(--blue); font-weight: bold; grid-column: span 2; }
    </style>
</head>
<body>

<div class="container">
    <a href="student_dashboard.php" class="back-btn">← Back to Dashboard</a>

    <div class="card">
        <h2>📓 New Entry</h2>
        <?php if($message) echo "<div class='msg'>$message</div>"; ?>
        <form method="POST">
            <label>Date</label>
            <input type="date" name="entry_date" required value="<?php echo date('Y-m-d'); ?>">
            
            <label>Hours Spent</label>
            <input type="number" name="hours_spent" min="1" max="24" required placeholder="e.g. 8">
            
            <label>Activity Description</label>
            <textarea name="activity_description" placeholder="Describe your tasks today..." required rows="6"></textarea>
            
            <button type="submit" name="add_entry" class="btn-submit">Save Log Entry</button>
        </form>
    </div>

    <div class="card">
        <h2>📝 Activity History</h2>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Activity Summary</th>
                    <th>Duration</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logEntries as $log): ?>
                <tr>
                    <td class="date-col"><?php echo date('d/m/y', strtotime($log['entry_date'])); ?></td>
                    <td style="color: #444;"><?php echo nl2br(htmlspecialchars($log['activity_description'])); ?></td>
                    <td><span class="hours-badge"><?php echo $log['hours_spent']; ?> hrs</span></td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($logEntries)): ?>
                    <tr><td colspan="3" style="text-align:center; padding: 40px; color: #999;">No logs recorded yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>