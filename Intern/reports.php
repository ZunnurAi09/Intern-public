<?php
session_start();
require 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php"); exit;
}

$user_id = $_SESSION['user_id'];
$message = "";

// 1. Handle Form Submission (Insert or Update)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $report_id = $_POST['report_id'] ?? null;
    $title = $_POST['report_title'];
    $content = $_POST['content'];
    
    // File Upload Logic
    $file_name = $_POST['existing_file'] ?? null;
    if (isset($_FILES['report_file']) && $_FILES['report_file']['error'] == 0) {
        $target_dir = "uploads/reports/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        
        $file_name = "report_" . time() . "_" . basename($_FILES["report_file"]["name"]);
        move_uploaded_file($_FILES["report_file"]["tmp_name"], $target_dir . $file_name);
    }

    if ($report_id) {
        // UPDATE existing report (only if still pending)
        $stmt = $pdo->prepare("UPDATE progress_reports SET report_title=?, content=?, file_path=? WHERE id=? AND user_id=? AND status='pending'");
        $stmt->execute([$title, $content, $file_name, $report_id, $user_id]);
        $message = "Report updated successfully!";
    } else {
        // INSERT new report
        $stmt = $pdo->prepare("INSERT INTO progress_reports (user_id, report_title, content, file_path) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $title, $content, $file_name]);
        $message = "New project report submitted!";
    }
}

// 2. Fetch All Reports for this Student
$stmt = $pdo->prepare("SELECT * FROM progress_reports WHERE user_id = ? ORDER BY submission_date DESC");
$stmt->execute([$user_id]);
$reports = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Project Reports | Student Portal</title>
    <style>
        :root { --purple: #6f42c1; --blue: #007bff; --yellow: #ffc107; --green: #28a745; --light: #f4f7f6; }
        body { font-family: 'Segoe UI', sans-serif; background: var(--light); margin: 0; padding: 40px; }
        .container { max-width: 1000px; margin: auto; }
        
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 30px; }
        
        h2 { color: var(--purple); margin-top: 0; border-bottom: 2px solid var(--light); padding-bottom: 10px; }
        label { font-weight: bold; display: block; margin-top: 15px; color: #444; }
        input, textarea { width: 100%; padding: 12px; margin-top: 5px; border: 1px solid #ddd; border-radius: 8px; box-sizing: border-box; }
        
        .btn-submit { background: var(--blue); color: white; border: none; padding: 12px 25px; border-radius: 8px; cursor: pointer; font-weight: bold; margin-top: 20px; }
        .btn-edit { background: var(--yellow); color: #333; padding: 5px 10px; border-radius: 4px; text-decoration: none; font-size: 0.8em; font-weight: bold; }
        
        .report-item { background: white; padding: 20px; border-radius: 10px; border-left: 5px solid #ddd; margin-bottom: 15px; display: flex; justify-content: space-between; align-items: center; }
        .report-item.reviewed { border-left-color: var(--green); }
        .report-item.pending { border-left-color: var(--yellow); }
        
        .status-badge { padding: 4px 10px; border-radius: 20px; font-size: 0.75em; font-weight: bold; text-transform: uppercase; }
        .badge-pending { background: #fff3cd; color: #856404; }
        .badge-reviewed { background: #d4edda; color: #155724; }

        .file-link { font-size: 0.85em; color: var(--blue); text-decoration: none; display: block; margin-top: 5px; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>📝 Project Reports</h1>
        <a href="student_dashboard.php" style="text-decoration:none; color:var(--blue); font-weight:bold;">← Dashboard</a>
    </div>

    <?php if($message) echo "<div style='background:var(--green); color:white; padding:15px; border-radius:8px; margin-bottom:20px;'>$message</div>"; ?>

    <div class="card">
        <h3 id="form-title">Submit New Project Report</h3>
        <form method="POST" enctype="multipart/form-data" id="report-form">
            <input type="hidden" name="report_id" id="report_id">
            <input type="hidden" name="existing_file" id="existing_file">
            
            <label>Project Title</label>
            <input type="text" name="report_title" id="report_title" placeholder="e.g., Monthly Progress - January" required>
            
            <label>Report Content / Summary</label>
            <textarea name="content" id="report_content" placeholder="Describe your achievements, challenges, and goals..." rows="6" required></textarea>
            
            <label>Attachment (PDF, DOCX, etc.)</label>
            <input type="file" name="report_file">
            
            <button type="submit" class="btn-submit" id="submit-btn">Upload Report</button>
            <button type="button" onclick="resetForm()" id="cancel-btn" style="display:none; background:#ccc; border:none; padding:12px; border-radius:8px; margin-left:10px;">Cancel Edit</button>
        </form>
    </div>

    <h2>Submission History</h2>
    <?php foreach ($reports as $r): ?>
        <div class="report-item <?php echo $r['status']; ?>">
            <div>
                <span class="status-badge badge-<?php echo $r['status']; ?>"><?php echo $r['status']; ?></span>
                <h4 style="margin: 10px 0 5px 0;"><?php echo htmlspecialchars($r['report_title']); ?></h4>
                <small style="color:#666;">Submitted: <?php echo date('d M Y', strtotime($r['submission_date'])); ?></small>
                <?php if($r['file_path']): ?>
                    <a href="uploads/reports/<?php echo $r['file_path']; ?>" target="_blank" class="file-link">📎 View Attachment</a>
                <?php endif; ?>
            </div>
            
            <div>
                <?php if($r['status'] === 'pending'): ?>
                    <button class="btn-edit" onclick='editReport(<?php echo json_encode($r); ?>)'>Edit / Update</button>
                <?php else: ?>
                    <span style="color:var(--green); font-size: 0.8em; font-weight: bold;">Finalized ✅</span>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script>
    function editReport(report) {
        document.getElementById('form-title').innerText = "Update Project Report";
        document.getElementById('submit-btn').innerText = "Save Changes";
        document.getElementById('cancel-btn').style.display = "inline-block";
        
        document.getElementById('report_id').value = report.id;
        document.getElementById('report_title').value = report.report_title;
        document.getElementById('report_content').value = report.content;
        document.getElementById('existing_file').value = report.file_path;
        
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function resetForm() {
        document.getElementById('form-title').innerText = "Submit New Project Report";
        document.getElementById('submit-btn').innerText = "Upload Report";
        document.getElementById('cancel-btn').style.display = "none";
        document.getElementById('report-form').reset();
        document.getElementById('report_id').value = "";
    }
</script>

</body>
</html>