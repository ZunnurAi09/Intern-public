<?php
session_start();
require 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'coordinator') {
    header("Location: login.php"); exit;
}

$message = "";

// 1. Handle Assignments
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_staff'])) {
    $stmt = $pdo->prepare("UPDATE users SET assigned_sva_id = ?, assigned_svo_id = ? WHERE id = ?");
    if ($stmt->execute([$_POST['sva_id'], $_POST['svo_id'], $_POST['student_id']])) {
        $message = "Assignments successfully updated!";
    }
}

// 2. Fetch Stats
$total_students = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$pending_reports = $pdo->query("SELECT COUNT(*) FROM progress_reports WHERE status = 'pending'")->fetchColumn();

// 3. Fetch Student Data
$sql = "
    SELECT s.id, s.username, s.last_login,
           r.full_name, r.faculty, r.course, r.current_sem, r.level_of_study, r.skills, r.file_path,
           sva.username AS sva_name, 
           svo.username AS svo_name 
    FROM users s
    LEFT JOIN resumes r ON s.id = r.user_id
    LEFT JOIN users sva ON s.assigned_sva_id = sva.id
    LEFT JOIN users svo ON s.assigned_svo_id = svo.id
    WHERE s.role = 'student'
";
$students = $pdo->query($sql)->fetchAll();
$sva_list = $pdo->query("SELECT id, username FROM users WHERE role = 'sva'")->fetchAll();
$svo_list = $pdo->query("SELECT id, username FROM users WHERE role = 'svo'")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Coordinator Dashboard</title>
    <style>
        :root { --purple: #6f42c1; --blue: #007bff; --yellow: #ffc107; --light: #f4f7f6; --red: #dc3545; --green: #28a745; }
        body { font-family: 'Segoe UI', sans-serif; margin: 0; display: flex; background: var(--light); }
        .sidebar { width: 250px; height: 100vh; background: var(--purple); color: white; position: fixed; }
        .sidebar h2 { text-align: center; padding: 25px 0; border-bottom: 1px solid rgba(255,255,255,0.1); margin:0; }
        .sidebar a { display: block; padding: 15px 25px; color: white; text-decoration: none; }
        .sidebar a:hover, .active { background: rgba(0,0,0,0.2); border-left: 5px solid var(--yellow); }
        .main-content { margin-left: 250px; padding: 40px; width: calc(100% - 250px); }
        .stats-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 12px; text-align: center; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
        .search-container { margin-bottom: 20px; }
        .search-input { width: 100%; padding: 12px; border: 2px solid var(--purple); border-radius: 10px; font-size: 15px; box-sizing: border-box; }
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 5px 20px rgba(0,0,0,0.05); }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; color: var(--purple); font-size: 0.8em; text-transform: uppercase; }
        .student-link { color: var(--blue); cursor: pointer; text-decoration: underline; font-weight: bold; }
        .badge { background: var(--purple); color: white; padding: 3px 8px; border-radius: 5px; font-size: 0.8em; }
        select { padding: 8px; border-radius: 6px; border: 1px solid #ddd; width: 100%; font-size: 0.85em; }
        .btn-save { background: var(--blue); color: white; border: none; padding: 10px; border-radius: 6px; cursor: pointer; font-weight: bold; width: 100%; }
        /* Modal */
        .modal { display: none; position: fixed; z-index: 999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); }
        .modal-content { background: white; margin: 5% auto; padding: 40px; width: 50%; border-radius: 20px; position: relative; }
        .info-row { display: flex; margin-bottom: 12px; border-bottom: 1px solid #f4f4f4; padding-bottom: 8px; }
        .info-label { width: 150px; font-weight: bold; color: var(--purple); }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>COORDINATOR</h2>
    <a href="coordinator_dashboard.php" class="active">👥 Assignments</a>
    <a href="post_offer.php">📢 Intern Offers</a>
    <a href="logout.php" style="color:var(--yellow);">Logout</a>
</div>

<div class="main-content">
    <h1>System Management</h1>
    <?php if($message) echo "<p style='color:var(--green); font-weight:bold;'>$message</p>"; ?>

    <div class="stats-grid">
        <div class="stat-card" style="border-top: 5px solid var(--blue);">
            <h3>Total Students</h3>
            <div style="font-size: 30px; font-weight: bold;"><?php echo $total_students; ?></div>
        </div>
        <div class="stat-card" style="border-top: 5px solid var(--yellow);">
            <h3>Pending Reviews</h3>
            <div style="font-size: 30px; font-weight: bold;"><?php echo $pending_reports; ?></div>
        </div>
    </div>

    <div class="search-container">
        <input type="text" id="studentSearch" class="search-input" placeholder="Search by name, faculty, or course..." onkeyup="filterStudents()">
    </div>

    <table>
        <thead>
            <tr>
                <th>Student / Level</th>
                <th>Faculty</th>
                <th>Course</th>
                <th>Sem</th>
                <th>Last Login</th>
                <th>SVA Assignment</th>
                <th>SVO Assignment</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($students as $s): ?>
            <tr class="student-row">
                <form method="POST">
                    <input type="hidden" name="student_id" value="<?php echo $s['id']; ?>">
                    <td class="search-name">
                        <span class="student-link" onclick='showDetails(<?php echo json_encode($s); ?>)'>
                            <?php echo htmlspecialchars($s['username']); ?>
                        </span><br>
                        <small><?php echo htmlspecialchars($s['level_of_study'] ?? 'N/A'); ?></small>
                    </td>
                    <td class="search-faculty"><small><?php echo htmlspecialchars($s['faculty'] ?? '-'); ?></small></td>
                    <td class="search-course"><small><?php echo htmlspecialchars($s['course'] ?? '-'); ?></small></td>
                    <td><span class="badge">S<?php echo htmlspecialchars($s['current_sem'] ?? '?'); ?></span></td>
                    
                    <td>
                        <small>
                        <?php echo $s['last_login'] ? date('d/m/y H:i', strtotime($s['last_login'])) : 'Never'; ?>
                        </small>
                    </td>

                    <td>
                        <select name="sva_id">
                            <option value="">Select SVA...</option>
                            <?php foreach ($sva_list as $sva): ?>
                                <option value="<?php echo $sva['id']; ?>" <?php if($s['sva_name'] == $sva['username']) echo 'selected'; ?>><?php echo $sva['username']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <select name="svo_id">
                            <option value="">Select SVO...</option>
                            <?php foreach ($svo_list as $svo): ?>
                                <option value="<?php echo $svo['id']; ?>" <?php if($s['svo_name'] == $svo['username']) echo 'selected'; ?>><?php echo $svo['username']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td><button type="submit" name="assign_staff" class="btn-save">Update</button></td>
                </form>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div id="studentModal" class="modal">
    <div class="modal-content">
        <span onclick="closeModal()" style="float:right; cursor:pointer; font-size:24px;">&times;</span>
        <h2 id="modalName" style="color:var(--purple);">Student Profile</h2>
        <div class="info-row"><div class="info-label">Last Activity:</div> <div id="modalDate"></div></div>
        <div class="info-row"><div class="info-label">Full Name:</div> <div id="modalFullName"></div></div>
        <div class="info-row"><div class="info-label">Faculty:</div> <div id="modalFaculty"></div></div>
        <div class="info-row"><div class="info-label">Course:</div> <div id="modalCourse"></div></div>
        <div style="margin-top:20px; padding:15px; background:#f9f9f9; border-radius:10px;">
            <strong>Skills & Summary:</strong>
            <p id="modalSkills"></p>
        </div>
        <a id="modalResumeLink" href="#" target="_blank" style="display:inline-block; margin-top:20px; background:var(--green); color:white; padding:10px 20px; text-decoration:none; border-radius:5px;">View Resume</a>
    </div>
</div>

<script>
    function filterStudents() {
        let input = document.getElementById('studentSearch').value.toLowerCase();
        let rows = document.querySelectorAll('.student-row');
        rows.forEach(row => {
            let text = row.innerText.toLowerCase();
            row.style.display = text.includes(input) ? "" : "none";
        });
    }

    // Helper for JS Date format: DD/MM/YY
    function formatJSDate(dateStr) {
        if(!dateStr) return "Never";
        let d = new Date(dateStr);
        return ("0" + d.getDate()).slice(-2) + "/" + ("0" + (d.getMonth() + 1)).slice(-2) + "/" + d.getFullYear().toString().slice(-2);
    }

    function showDetails(data) {
        document.getElementById('modalName').innerText = data.username;
        document.getElementById('modalDate').innerText = formatJSDate(data.last_login);
        document.getElementById('modalFullName').innerText = data.full_name || "N/A";
        document.getElementById('modalFaculty').innerText = data.faculty || "N/A";
        document.getElementById('modalCourse').innerText = data.course || "N/A";
        document.getElementById('modalSkills').innerText = data.skills || "No skills listed.";
        
        let link = document.getElementById('modalResumeLink');
        if(data.file_path) { link.href = "uploads/" + data.file_path; link.style.display = "block"; }
        else { link.style.display = "none"; }
        
        document.getElementById('studentModal').style.display = "block";
    }

    function closeModal() { document.getElementById('studentModal').style.display = "none"; }
</script>

</body>
</html>