<?php
session_start();
require 'db.php';

// 1. SECURITY: Allow only SVA, SVO, and Coordinator
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['sva', 'svo', 'coordinator'])) {
    header("Location: login.php"); exit;
}

$student_id = $_GET['id'] ?? null;
$current_user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

if (!$student_id) {
    die("Error: No student ID provided.");
}

// 2. ASSIGNMENT SECURITY: Prevent SVA/SVO from "ID guessing" in the URL
if ($role === 'svo') {
    $check = $pdo->prepare("SELECT id FROM users WHERE id = ? AND assigned_svo_id = ?");
    $check->execute([$student_id, $current_user_id]);
    if (!$check->fetch()) { die("Access Denied: You are not assigned to this student."); }
} elseif ($role === 'sva') {
    $check = $pdo->prepare("SELECT id FROM users WHERE id = ? AND assigned_sva_id = ?");
    $check->execute([$student_id, $current_user_id]);
    if (!$check->fetch()) { die("Access Denied: This student is not in your roster."); }
}
// Note: 'coordinator' bypasses these checks and can see everyone.

// 3. FETCH STAFF NAME: Get the name of the logged-in staff for the "Reviewed By" signature
$staff_stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
$staff_stmt->execute([$current_user_id]);
$current_staff = $staff_stmt->fetch();
$staff_name = $current_staff['username'];

// 4. ACTION LOGIC: Handle the "Approve" button click
$message = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['approve_report'])) {
    $report_id = $_POST['report_id'];
    $update = $pdo->prepare("UPDATE progress_reports SET status = 'reviewed', reviewed_by = ? WHERE id = ?");
    if ($update->execute([$staff_name, $report_id])) {
        $message = "Report successfully reviewed by $staff_name!";
    }
}

// 5. DATA FETCHING: Get Student Info, Logbooks, and Reports
$studentStmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
$studentStmt->execute([$student_id]);
$studentInfo = $studentStmt->fetch();

$logs = $pdo->prepare("SELECT * FROM logbooks WHERE user_id = ? ORDER BY entry_date DESC");
$logs->execute([$student_id]);
$studentLogs = $logs->fetchAll();

$reports = $pdo->prepare("SELECT * FROM progress_reports WHERE user_id = ? ORDER BY submission_date DESC");
$reports->execute([$student_id]);
$studentReports = $reports->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Review: <?php echo htmlspecialchars($studentInfo['username']); ?></title>
    <style>
        :root {
            --purple: #6f42c1;
            --blue: #007bff;
            --yellow: #ffc107;
            --green: #28a745;
            --light: #f8f9fa;
        }

        body { font-family: 'Segoe UI', sans-serif; background-color: var(--light); margin: 0; padding: 40px; }
        .container { max-width: 1000px; margin: auto; }
        
        .header-box { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; border-bottom: 3px solid var(--purple); padding-bottom: 10px; }
        .btn-back { text-decoration: none; color: var(--blue); font-weight: bold; }
        
        .section-card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 30px; }
        h2 { color: var(--purple); margin-top: 0; }

        /* Report Styling */
        .report-item { border-left: 5px solid #ddd; padding: 15px; margin-bottom: 15px; background: #fff; position: relative; }
        .report-item.reviewed { border-left-color: var(--green); }
        .report-item.pending { border-left-color: var(--yellow); }

        .status-badge { display: inline-block; padding: 4px 10px; border-radius: 4px; font-size: 0.8em; font-weight: bold; }
        .bg-yellow { background: var(--yellow); color: #333; }
        .bg-green { background: var(--green); color: white; }

        /* Table Styling */
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { text-align: left; background: #eee; padding: 12px; }
        td { padding: 12px; border-bottom: 1px solid #eee; }

        .btn-approve { background: var(--blue); color: white; border: none; padding: 8px 16px; border-radius: 5px; cursor: pointer; font-weight: bold; }
        .btn-approve:hover { background: #0056b3; }
        .reviewer-info { display: block; font-size: 0.85em; color: #666; font-style: italic; margin-top: 5px; }
        .msg { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: bold; }
    </style>
</head>
<body>

<div class="container">
    <div class="header-box">
        <a href="javascript:history.back()" class="btn-back">← Back to Dashboard</a>
        <h1>Reviewing: <span style="color: var(--purple);"><?php echo htmlspecialchars($studentInfo['username']); ?></span></h1>
    </div>

    <?php if($message) echo "<div class='msg'>$message</div>"; ?>

    <div class="section-card">
        <h2>📝 Progress Reports</h2>
        <?php if (count($studentReports) > 0): ?>
            <?php foreach ($studentReports as $r): ?>
                <div class="report-item <?php echo $r['status']; ?>">
                    <div style="display: flex; justify-content: space-between;">
                        <strong><?php echo htmlspecialchars($r['report_title']); ?></strong>
                        <span class="status-badge <?php echo ($r['status'] == 'pending') ? 'bg-yellow' : 'bg-green'; ?>">
                            <?php echo strtoupper($r['status']); ?>
                        </span>
                    </div>
                    <p><?php echo nl2br(htmlspecialchars($r['content'])); ?></p>
                    
                    <div style="display: flex; justify-content: space-between; align-items: flex-end;">
                        <small>Submitted: <?php echo date('d M Y', strtotime($r['submission_date'])); ?></small>
                        
                        <?php if ($r['status'] == 'pending'): ?>
                            <form method="POST">
                                <input type="hidden" name="report_id" value="<?php echo $r['id']; ?>">
                                <button type="submit" name="approve_report" class="btn-approve">Mark as Reviewed</button>
                            </form>
                        <?php else: ?>
                            <span class="reviewer-info">Reviewed by: <?php echo htmlspecialchars($r['reviewed_by']); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No reports submitted by this student yet.</p>
        <?php endif; ?>
    </div>

    <div class="section-card">
        <h2>📓 Daily Logbook</h2>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Activity Description</th>
                    <th>Hours</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($studentLogs) > 0): ?>
                    <?php foreach ($studentLogs as $log): ?>
                        <tr>
                            <td style="white-space:nowrap;"><?php echo date('d M Y', strtotime($log['entry_date'])); ?></td>
                            <td><?php echo htmlspecialchars($log['activity_description']); ?></td>
                            <td><strong><?php echo $log['hours_spent']; ?> hrs</strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="3">No logbook entries found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>