<?php
session_start();
require 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php"); exit;
}

$user_id = $_SESSION['user_id'];
$message = "";

// 1. Fetch current profile data
$stmt = $pdo->prepare("SELECT * FROM resumes WHERE user_id = ?");
$stmt->execute([$user_id]);
$resume = $stmt->fetch();

// 2. Handle Form Update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = $_POST['full_name'];
    $faculty = $_POST['faculty'];
    $course = $_POST['course'];
    $current_sem = $_POST['current_sem'];
    $level_of_study = $_POST['level_of_study'];
    $skills = $_POST['skills'];
    
    // File Upload logic
    $file_name = $resume['file_path'] ?? ''; 
    if (isset($_FILES['resume_file']) && $_FILES['resume_file']['error'] == 0) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $file_name = time() . "_" . basename($_FILES["resume_file"]["name"]);
        move_uploaded_file($_FILES["resume_file"]["tmp_name"], $target_dir . $file_name);
    }

    if ($resume) {
        $sql = "UPDATE resumes SET full_name=?, faculty=?, course=?, current_sem=?, level_of_study=?, skills=?, file_path=? WHERE user_id=?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$full_name, $faculty, $course, $current_sem, $level_of_study, $skills, $file_name, $user_id]);
    } else {
        $sql = "INSERT INTO resumes (user_id, full_name, faculty, course, current_sem, level_of_study, skills, file_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id, $full_name, $faculty, $course, $current_sem, $level_of_study, $skills, $file_name]);
    }
    $message = "Profile successfully updated!";
    header("Refresh:1"); // Refresh to show updated data
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile | Student Portal</title>
    <style>
        :root { --purple: #6f42c1; --blue: #007bff; --light: #f4f7f6; --green: #28a745; }
        body { font-family: 'Segoe UI', sans-serif; background: var(--light); margin: 0; padding: 40px; }
        .card { max-width: 800px; margin: auto; background: white; padding: 35px; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); }
        h2 { color: var(--purple); border-bottom: 2px solid var(--purple); padding-bottom: 10px; margin-top: 0; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .full { grid-column: span 2; }
        label { font-weight: bold; display: block; margin-top: 10px; color: #444; font-size: 0.9em; }
        input, select, textarea { width: 100%; padding: 12px; margin-top: 5px; border: 1px solid #ddd; border-radius: 8px; box-sizing: border-box; font-size: 14px; }
        input:focus { border-color: var(--purple); outline: none; }
        .btn-save { background: var(--blue); color: white; border: none; padding: 15px; width: 100%; border-radius: 8px; font-weight: bold; cursor: pointer; margin-top: 25px; transition: 0.3s; }
        .btn-save:hover { background: #0056b3; transform: translateY(-2px); }
        .status-msg { background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-weight: bold; }
    </style>
</head>
<body>
<div class="card">
    <h2>📄 Academic Profile & Resume</h2>
    <?php if($message) echo "<div class='status-msg'>$message</div>"; ?>
    
    <form method="POST" enctype="multipart/form-data">
        <div class="form-grid">
            <div class="full">
                <label>Full Name</label>
                <input type="text" name="full_name" value="<?php echo htmlspecialchars($resume['full_name'] ?? ''); ?>" required placeholder="Enter your full name as per IC/Passport">
            </div>
            
            <div>
                <label>Level of Study</label>
                <select name="level_of_study">
                    <option value="Diploma" <?php if(($resume['level_of_study'] ?? '') == 'Diploma') echo 'selected'; ?>>Diploma</option>
                    <option value="Degree" <?php if(($resume['level_of_study'] ?? '') == 'Degree') echo 'selected'; ?>>Bachelor's Degree</option>
                    <option value="Master" <?php if(($resume['level_of_study'] ?? '') == 'Master') echo 'selected'; ?>>Master's Degree</option>
                    <option value="PhD" <?php if(($resume['level_of_study'] ?? '') == 'PhD') echo 'selected'; ?>>Doctor of Philosophy (PhD)</option>
                </select>
            </div>

            <div>
                <label>Current Semester</label>
                <input type="number" name="current_sem" value="<?php echo htmlspecialchars($resume['current_sem'] ?? ''); ?>" required min="1" max="12">
            </div>

            <div>
                <label>Faculty</label>
                <input type="text" name="faculty" value="<?php echo htmlspecialchars($resume['faculty'] ?? ''); ?>" placeholder="e.g. Computing & Informatics">
            </div>

            <div>
                <label>Course Name / Code</label>
                <input type="text" name="course" value="<?php echo htmlspecialchars($resume['course'] ?? ''); ?>" placeholder="e.g. Software Engineering">
            </div>

            <div class="full">
                <label>Skills & Professional Summary</label>
                <textarea name="skills" rows="4" placeholder="List your technical skills (e.g. PHP, Java, Python) and a brief intro..."><?php echo htmlspecialchars($resume['skills'] ?? ''); ?></textarea>
            </div>

            <div class="full">
                <label>Attach Resume (PDF Format Only)</label>
                <div style="padding: 15px; border: 2px dashed #ddd; border-radius: 8px; text-align: center; background: #fafafa;">
                    <input type="file" name="resume_file" accept=".pdf">
                    <?php if(!empty($resume['file_path'])): ?>
                        <p style="margin-top:10px; font-size: 0.85em;">
                            ✅ Current File: <a href="uploads/<?php echo $resume['file_path']; ?>" target="_blank" style="color: var(--blue); font-weight: bold;">View Resume</a>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <button type="submit" class="btn-save">Save All Changes</button>
    </form>
    <p style="text-align:center; margin-top: 20px;"><a href="student_dashboard.php" style="color: var(--blue); text-decoration: none; font-weight: bold;">← Return to Dashboard</a></p>
</div>
</body>
</html>