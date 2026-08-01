<?php
session_start();
require_once 'config.php';

// Check if user is logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// Fetch stats
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$totalTasks = $pdo->query("SELECT COUNT(*) FROM tasks")->fetchColumn();
$completedTasks = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'Completed'")->fetchColumn();
$pendingTasks = $totalTasks - $completedTasks;

// Fetch tasks for the table
$stmt = $pdo->query("
    SELECT t.id, t.title, t.deadline, t.status, u.name as assignee 
    FROM tasks t 
    JOIN users u ON t.assigned_to = u.id 
    ORDER BY t.created_at DESC 
    LIMIT 10
");
$recentTasks = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - TaskMaster</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div>
                <div class="logo">TaskMaster</div>
                <ul class="nav-links">
                    <li><a href="dashboard_admin.php" class="active">Dashboard</a></li>
                    <li><a href="assign_task.php">Assign Task</a></li>
                    <li><a href="manage_tasks.php">Manage Tasks</a></li>
                </ul>
            </div>
            <div style="margin-top: auto;">
                <p style="text-align: center; margin-bottom: 1rem; color: var(--text-muted);">Hi, <?= htmlspecialchars($_SESSION['name']) ?></p>
                <div class="text-center mb-2">
                    <button class="btn btn-sm btn-outline" id="theme-toggle">🌙 Dark Mode</button>
                </div>
                <a href="logout.php" class="btn btn-primary btn-block text-center mt-2">Logout</a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="top-bar">
                <h2>Admin Dashboard</h2>
            </header>

            <!-- Stats Grid -->
            <div class="grid grid-cols-3 mb-3">
                <div class="glass-panel stat-card text-center">
                    <h4 style="color: var(--text-muted); text-transform: uppercase; font-size: 0.85rem;">Total Users</h4>
                    <div class="stat-value"><?= $totalUsers ?></div>
                </div>
                <div class="glass-panel stat-card text-center">
                    <h4 style="color: var(--text-muted); text-transform: uppercase; font-size: 0.85rem;">Total Tasks</h4>
                    <div class="stat-value"><?= $totalTasks ?></div>
                </div>
                <div class="glass-panel stat-card text-center">
                    <h4 style="color: var(--text-muted); text-transform: uppercase; font-size: 0.85rem;">Completion</h4>
                    <div class="stat-value">
                        <?php 
                        if ($totalTasks > 0) {
                            echo round(($completedTasks / $totalTasks) * 100) . '%';
                        } else {
                            echo '0%';
                        }
                        ?>
                    </div>
                </div>
            </div>

            <!-- Recent Tasks Table -->
            <div class="glass-panel">
                <h3>Recent Tasks overview</h3>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Assignee</th>
                                <th>Deadline</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentTasks as $task): ?>
                            <tr>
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
                                <td>
                                    <a href="manage_tasks.php?id=<?= $task['id'] ?>" class="btn btn-sm btn-outline">Edit / Delete</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (count($recentTasks) === 0): ?>
                            <tr>
                                <td colspan="5" class="text-center" style="padding: 2rem;">No tasks found. Try assigning one.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    <script src="script.js"></script>
</body>
</html>
