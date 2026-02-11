<?php
session_start();
require 'db.php';

// Security: Logged in users only
if (!isset($_SESSION['role'])) {
    header("Location: login.php"); exit;
}

$stmt = $pdo->query("SELECT * FROM intern_offers ORDER BY deadline ASC");
$offers = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Available Internships</title>
    <style>
        :root { --purple: #6f42c1; --blue: #007bff; --yellow: #ffc107; --bg: #f8f9fa; }
        body { font-family: 'Segoe UI', sans-serif; background: var(--bg); margin: 0; padding: 40px; }
        .container { max-width: 900px; margin: auto; }
        
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .back-link { text-decoration: none; color: var(--blue); font-weight: bold; }
        
        .offer-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(400px, 1fr)); gap: 20px; }
        .offer-card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border-top: 5px solid var(--purple); position: relative; }
        
        .offer-card h3 { margin: 0 0 10px 0; color: #333; }
        .company-tag { display: inline-block; background: #eef2ff; color: var(--purple); padding: 4px 10px; border-radius: 5px; font-weight: bold; font-size: 0.85em; margin-bottom: 15px; }
        
        .description { color: #666; font-size: 0.95em; line-height: 1.6; margin-bottom: 20px; height: 80px; overflow-y: auto; }
        
        .footer-info { display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #eee; padding-top: 15px; font-size: 0.85em; }
        .deadline { color: #d9534f; font-weight: bold; }
        .apply-btn { background: var(--blue); color: white; padding: 8px 15px; border-radius: 5px; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>💼 Internship Openings</h1>
        <a href="student_dashboard.php" class="back-link">← Back to Dashboard</a>
    </div>

    <div class="offer-grid">
        <?php foreach ($offers as $offer): ?>
            <div class="offer-card">
                <span class="company-tag"><?php echo htmlspecialchars($offer['company_name']); ?></span>
                <h3><?php echo htmlspecialchars($offer['position']); ?></h3>
                
                <div class="description">
                    <?php echo nl2br(htmlspecialchars($offer['description'])); ?>
                </div>
                
                <div class="footer-info">
                    <span>Deadline: <span class="deadline"><?php echo date('d M Y', strtotime($offer['deadline'])); ?></span></span>
                    <a href="mailto:hr@<?php echo strtolower(str_replace(' ', '', $offer['company_name'])); ?>.com" class="apply-btn">Inquire Now</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

</body>
</html>