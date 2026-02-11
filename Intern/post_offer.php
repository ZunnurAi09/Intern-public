<?php
session_start();
require 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'coordinator') {
    header("Location: login.php"); exit;
}

$message = "";

// --- LOGIC: Create or Update Internship ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_offer'])) {
    $company  = $_POST['company'];
    $position = $_POST['position'];
    $desc     = $_POST['description'];
    $deadline = $_POST['deadline']; // Stored as YYYY-MM-DD for the database
    $offer_id = $_POST['offer_id'] ?? null;

    if ($offer_id) {
        $stmt = $pdo->prepare("UPDATE intern_offers SET company_name=?, position=?, description=?, deadline=? WHERE id=?");
        $stmt->execute([$company, $position, $desc, $deadline, $offer_id]);
        $message = "Offer updated successfully!";
    } else {
        $stmt = $pdo->prepare("INSERT INTO intern_offers (company_name, position, description, deadline) VALUES (?, ?, ?, ?)");
        $stmt->execute([$company, $position, $desc, $deadline]);
        $message = "New internship published!";
    }
}

// --- LOGIC: Delete Internship ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_offer'])) {
    $stmt = $pdo->prepare("DELETE FROM intern_offers WHERE id = ?");
    $stmt->execute([$_POST['delete_id']]);
    $message = "Offer removed.";
}

$offers = $pdo->query("SELECT * FROM intern_offers ORDER BY deadline ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Manage Offers | Coordinator</title>
    <style>
        :root { --purple: #6f42c1; --blue: #007bff; --green: #28a745; --red: #dc3545; --light: #f4f7f6; --yellow: #ffc107; }
        body { font-family: 'Segoe UI', sans-serif; margin: 0; display: flex; background: var(--light); }
        .sidebar { width: 250px; height: 100vh; background: var(--purple); color: white; position: fixed; }
        .sidebar h2 { text-align: center; padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar a { display: block; padding: 15px 20px; color: white; text-decoration: none; }
        .active { background: rgba(0,0,0,0.2); border-left: 4px solid var(--yellow); }
        .main-content { margin-left: 250px; padding: 40px; width: calc(100% - 250px); }
        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); margin-bottom: 30px; }
        input, textarea { width: 100%; padding: 12px; margin: 8px 0; border: 1px solid #ddd; border-radius: 8px; box-sizing: border-box; }
        .btn-save { background: var(--green); color: white; border: none; padding: 12px; border-radius: 8px; cursor: pointer; font-weight: bold; width: 100%; }
        .offer-item { background: white; padding: 15px; border-radius: 10px; margin-bottom: 10px; border-left: 5px solid var(--purple); display: flex; justify-content: space-between; align-items: center; }
        .btn-edit { background: var(--blue); color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 0.8em; margin-right: 5px; }
        .btn-delete { background: var(--red); color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 0.8em; }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>COORD HUB</h2>
    <a href="coordinator_dashboard.php">👥 Assignments</a>
    <a href="post_offer.php" class="active">📢 Post Internships</a>
    <a href="logout.php" style="color:var(--yellow);">Logout</a>
</div>

<div class="main-content">
    <h1>Internship Management</h1>
    <?php if($message) echo "<div style='color:var(--green); font-weight:bold; margin-bottom:15px;'>$message</div>"; ?>

    <div class="card">
        <h3 id="form-title">📢 Create New Posting</h3>
        <form method="POST" id="offer-form">
            <input type="hidden" name="offer_id" id="offer_id">
            <input type="text" name="company" id="company" placeholder="Company Name" required>
            <input type="text" name="position" id="position" placeholder="Job Position" required>
            <textarea name="description" id="description" placeholder="Description..." rows="4" required></textarea>
            <label style="font-weight: bold;">Deadline (Select from Picker):</label>
            <input type="date" name="deadline" id="deadline" required>
            <button type="submit" name="save_offer" class="btn-save" id="submit-btn">Publish Opportunity</button>
            <button type="button" onclick="resetForm()" id="cancel-btn" style="display:none; width:100%; margin-top:10px; padding:10px; border-radius:8px; border:1px solid #ccc; cursor:pointer;">Cancel Edit</button>
        </form>
    </div>

    <h3>Active Listings</h3>
    <div id="offersList">
        <?php foreach ($offers as $o): ?>
            <div class="offer-item">
                <div>
                    <strong><?php echo htmlspecialchars($o['position']); ?></strong> at <?php echo htmlspecialchars($o['company_name']); ?>
                    <br><small style="color:var(--red); font-weight:bold;">
                        Expires: <?php echo date('d/m/y', strtotime($o['deadline'])); ?>
                    </small>
                </div>
                <div style="display:flex;">
                    <button class="btn-edit" onclick='editOffer(<?php echo json_encode($o); ?>)'>Edit</button>
                    <form method="POST" onsubmit="return confirm('Delete?');">
                        <input type="hidden" name="delete_id" value="<?php echo $o['id']; ?>">
                        <button type="submit" name="delete_offer" class="btn-delete">Delete</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
    function editOffer(data) {
        document.getElementById('form-title').innerText = "Edit Posting";
        document.getElementById('offer_id').value = data.id;
        document.getElementById('company').value = data.company_name;
        document.getElementById('position').value = data.position;
        document.getElementById('description').value = data.description;
        document.getElementById('deadline').value = data.deadline;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
    function resetForm() {
        document.getElementById('offer-form').reset();
        document.getElementById('offer_id').value = "";
    }
</script>
</body>
</html>