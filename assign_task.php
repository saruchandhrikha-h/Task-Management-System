<?php
session_start();
require_once 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$success = '';
$error = '';

// Fetch all users to populate the dropdown
$stmt = $pdo->query("SELECT id, name FROM users WHERE role = 'user' ORDER BY name ASC");
$users = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $deadline = $_POST['deadline'];
    $assigned_to = $_POST['assigned_to'];

    if (empty($title) || empty($description) || empty($deadline) || empty($assigned_to)) {
        $error = "All fields are required.";
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO tasks (title, description, deadline, assigned_to) VALUES (?, ?, ?, ?)");
            
            if ($assigned_to === 'all') {
                foreach ($users as $u) {
                    $stmt->execute([$title, $description, $deadline, $u['id']]);
                }
                $success = "Task successfully assigned to all users!";
            } else {
                $stmt->execute([$title, $description, $deadline, $assigned_to]);
                $success = "Task successfully assigned!";
            }
            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Failed to assign task: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Task - Admin - TaskMaster</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div>
                <div class="logo">TaskMaster</div>
                <ul class="nav-links">
                    <li><a href="dashboard_admin.php">Dashboard</a></li>
                    <li><a href="assign_task.php" class="active">Assign Task</a></li>
                    <li><a href="manage_tasks.php">Manage Tasks</a></li>
                </ul>
            </div>
            <div style="margin-top: auto;">
                <p style="text-align: center; margin-bottom: 1rem; color: var(--text-muted);">Hi, Admin</p>
                <div class="text-center mb-2">
                    <button class="btn btn-sm btn-outline" id="theme-toggle">🌙 Dark Mode</button>
                </div>
                <a href="logout.php" class="btn btn-primary btn-block text-center mt-2">Logout</a>
            </div>
        </aside>

        <main class="main-content">
            <header class="top-bar">
                <h2>Assign New Task</h2>
            </header>
            
            <div class="glass-panel" style="max-width: 600px; margin: 0 auto;">
                <?php if ($success): ?>
                    <div style="color: var(--success); margin-bottom: 1rem; text-align: center;"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div style="color: var(--danger); margin-bottom: 1rem; text-align: center;"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form action="" method="POST">
                    <div class="form-group">
                        <label for="title">Task Title</label>
                        <input type="text" name="title" id="title" class="form-control" required placeholder="Design Frontend">
                    </div>
                    <div class="form-group">
                        <label for="description">Task Description</label>
                        <textarea name="description" id="description" class="form-control" rows="4" required placeholder="Write the details here..."></textarea>
                    </div>
                    <div class="form-group">
                        <label for="deadline">Deadline</label>
                        <input type="datetime-local" name="deadline" id="deadline" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="assigned_to">Assign To User</label>
                        <select name="assigned_to" id="assigned_to" class="form-control" required>
                            <option value="">-- Select a User --</option>
                            <option value="all">All Users</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?= $user['id'] ?>"><?= htmlspecialchars($user['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Assign Task</button>
                </form>
            </div>
        </main>
    </div>
    <script src="script.js"></script>
    <?php if ($success): ?>
        <script>showToast("<?= htmlspecialchars($success) ?>");</script>
    <?php endif; ?>
    <?php if ($error): ?>
        <script>showToast("<?= htmlspecialchars($error) ?>", "error");</script>
    <?php endif; ?>
</body>
</html>
