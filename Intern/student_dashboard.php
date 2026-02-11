<?php
session_start();
require 'db.php';

// Security Check: If not logged in as a student, kick them back to login
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch some quick stats for the dashboard
$log_count = $pdo->prepare("SELECT COUNT(*) FROM logbooks WHERE user_id = ?");
$log_count->execute([$user_id]);
$total_logs = $log_count->fetchColumn();

$report_count = $pdo->prepare("SELECT COUNT(*) FROM progress_reports WHERE user_id = ? AND status = 'reviewed'");
$report_count->execute([$user_id]);
$approved_reports = $report_count->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Portal | Internship Hub</title>
    <style>
        :root {
            --purple: #6f42c1;
            --blue: #007bff;
            --yellow: #ffc107;
            --green: #28a745;
            --dark: #2c3e50;
            --light: #f4f7f6;
        }

        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; display: flex; background-color: var(--light); }
        
        /* Sidebar Navigation */
        .sidebar { width: 260px; height: 100vh; background: var(--purple); color: white; position: fixed; box-shadow: 4px 0 10px rgba(0,0,0,0.1); }
        .sidebar h2 { text-align: center; padding: 30px 0; border-bottom: 1px solid rgba(255,255,255,0.1); margin: 0; font-size: 22px; letter-spacing: 1px; }
        .sidebar ul { list-style: none; padding: 20px 0; margin: 0; }
        .sidebar ul li { padding: 0; }
        .sidebar ul li a { 
            color: rgba(255,255,255,0.8); 
            text-decoration: none; 
            display: block; 
            padding: 15px 25px; 
            transition: 0.3s; 
            font-weight: 500;
        }
        .sidebar ul li a:hover { 
            background: rgba(255,255,255,0.1); 
            color: white; 
            padding-left: 35px;
        }
        .sidebar ul li a.active {
            background: rgba(0,0,0,0.2);
            border-left: 5px solid var(--yellow);
            color: white;
        }

        /* Main Content Area */
        .main-content { margin-left: 260px; padding: 40px; width: calc(100% - 260px); }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }
        .header h1 { margin: 0; color: var(--dark); font-size: 28px; }
        
        /* Quick Stats Grid */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 40px; }
        .stat-card { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); display: flex; flex-direction: column; align-items: center; text-align: center; }
        .stat-card h3 { margin: 0; color: #666; font-size: 14px; text-transform: uppercase; }
        .stat-card .number { font-size: 32px; font-weight: bold; margin: 10px 0; color: var(--purple); }

        /* Content Cards */
        .card { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); margin-bottom: 30px; }
        .card h3 { margin-top: 0; color: var(--purple); border-bottom: 2px solid var(--light); padding-bottom: 10px; }
        
        .btn-logout { background: var(--yellow); color: #333; padding: 10px 20px; text-decoration: none; border-radius: 8px; font-weight: bold; transition: 0.3s; }
        .btn-logout:hover { background: #e5ad06; }

        .quick-actions { list-style: none; padding: 0; display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .quick-actions li { background: #f8f9fa; padding: 15px; border-radius: 10px; border-left: 4px solid var(--blue); }
        .quick-actions li strong { color: var(--blue); display: block; margin-bottom: 5px; }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>STUDENT</h2>
        <ul>
            <li><a href="student_dashboard.php" class="active">🏠 Dashboard Home</a></li>
            <li><a href="resume.php">📄 My Resume / Profile</a></li>
            <li><a href="offers.php">💼 Intern Offers</a></li>
            <li><a href="reports.php">📝 Project Reports</a></li>
            <li><a href="logbook.php">📓 Daily Logbook</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="header">
            <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['role']); ?>!</h1>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>

        <div id="dashboard">
            <div class="card">
                <h3>📢 Current Status</h3>
                <p>Your internship portal is active. Ensure your <strong>Resume</strong> is updated so that Coordinators can see your skills, and remember to submit your <strong>Daily Logbook</strong> before every Friday.</p>
            </div>

            <div class="card">
                <h3>⚡ Quick Actions & Reminders</h3>
                <ul class="quick-actions">
                    <li>
                        <strong>Update Resume</strong>
                        Add your latest skills and course info to attract employers.
                    </li>
                    <li>
                        <strong>Check Offers</strong>
                        View new internship opportunities posted by the Coordinator.
                    </li>
                    <li>
                        <strong>Submit Report</strong>
                        Upload your monthly project progress for supervisor review.
                    </li>
                    <li>
                        <strong>Daily Logging</strong>
                        Log your hours today to stay compliant with course requirements.
                    </li>
                </ul>
            </div>
        </div>
    </div>

</body>
</html>