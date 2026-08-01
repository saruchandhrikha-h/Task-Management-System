<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$success = '';
$error = '';

// Handle Delete Request
if (isset($_GET['delete_id'])) {
    $del_id = $_GET['delete_id'];
    $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ?");
    if ($stmt->execute([$del_id])) {
        $success = "Task deleted successfully.";
    } else {
        $error = "Failed to delete task.";
    }
}

// Fetch all tasks for management
$stmt = $pdo->query("
    SELECT t.id, t.title, t.deadline, t.status, u.name as assignee 
    FROM tasks t 
    JOIN users u ON t.assigned_to = u.id 
    ORDER BY t.created_at DESC
");
$allTasks = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Tasks - Admin - TaskMaster</title>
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
                    <li><a href="assign_task.php">Assign Task</a></li>
                    <li><a href="manage_tasks.php" class="active">Manage Tasks</a></li>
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
                <h2>Manage All Tasks</h2>
            </header>
            
            <div class="glass-panel">
                <?php if ($success): ?>
                    <div style="color: var(--success); margin-bottom: 1rem; text-align: center; background: rgba(16, 185, 129, 0.1); padding: 0.5rem; border-radius: 4px;"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div style="color: var(--danger); margin-bottom: 1rem; text-align: center; background: rgba(239, 68, 68, 0.1); padding: 0.5rem; border-radius: 4px;"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Assignee</th>
                                <th>Deadline</th>
                                <th>Status</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allTasks as $task): ?>
                            <tr>
                                <td>#<?= htmlspecialchars($task['id']) ?></td>
                                <td><?= htmlspecialchars($task['title']) ?></td>
                                <td><?= htmlspecialchars($task['assignee']) ?></td>
                                <td><?= date('d M, Y', strtotime($task['deadline'])) ?></td>
                                <td>
                                    <?php
                                        $badgeClass = 'badge-info';
                                        if ($task['status'] == 'Completed') $badgeClass = 'badge-success';
                                        if ($task['status'] == 'Not Started') $badgeClass = 'badge-warning';
                                    ?>
                                    <span class="badge <?= $badgeClass ?>"><?= $task['status'] ?></span>
                                </td>
                                <td class="text-center">
                                    <a href="manage_tasks.php?delete_id=<?= $task['id'] ?>" onclick="return confirm('Are you sure you want to delete this task?');" class="btn btn-sm" style="color: white; background: var(--danger);">Delete</a>
                                    <!-- In a full app, we would add an Edit modal here. For now, delete serves the primary management action. -->
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (count($allTasks) === 0): ?>
                            <tr>
                                <td colspan="6" class="text-center" style="padding: 2rem;">No tasks found.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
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
