<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// User Stats
$totalTasks = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ?");
$totalTasks->execute([$user_id]);
$totalTasks = $totalTasks->fetchColumn();

$completedTasks = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND status = 'Completed'");
$completedTasks->execute([$user_id]);
$completedTasks = $completedTasks->fetchColumn();

$pendingTasks = $totalTasks - $completedTasks;
$progressPercent = ($totalTasks > 0) ? round(($completedTasks / $totalTasks) * 100) : 0;

// Fetch upcoming tasks
$stmt = $pdo->prepare("
    SELECT id, title, deadline, status 
    FROM tasks 
    WHERE assigned_to = ? 
    ORDER BY deadline ASC 
    LIMIT 5
");
$stmt->execute([$user_id]);
$upcomingTasks = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - TaskMaster</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .progress-bar { width: <?= $progressPercent ?>%; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div>
                <div class="logo">TaskMaster</div>
                <ul class="nav-links">
                    <li><a href="dashboard_user.php" class="active">Dashboard</a></li>
                    <li><a href="view_tasks.php">My Tasks</a></li>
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

        <main class="main-content">
            <header class="top-bar">
                <h2>Welcome Back, <?= htmlspecialchars(explode(' ', trim($_SESSION['name']))[0]) ?></h2>
                <div class="header-actions">
                    <span class="badge badge-info">Role: User</span>
                </div>
            </header>
            
            <div class="grid grid-cols-2 mb-3">
                <div class="glass-panel stat-card text-center">
                    <h4 style="color: var(--text-muted); text-transform: uppercase;">Tasks Completed</h4>
                    <div class="stat-value" style="font-size: 3rem;"><?= $completedTasks ?> / <?= $totalTasks ?></div>
                    <div class="progress-container mt-2">
                        <div class="progress-bar"></div>
                    </div>
                </div>
                <div class="glass-panel stat-card text-center">
                    <h4 style="color: var(--text-muted); text-transform: uppercase;">Pending Actions</h4>
                    <div class="stat-value" style="font-size: 3rem; color: var(--warning);"><?= $pendingTasks ?></div>
                </div>
            </div>

            <!-- Dashboard specific content like immediate next tasks -->
            <div class="glass-panel">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <h3>Upcoming Deadlines</h3>
                    <a href="view_tasks.php" class="btn btn-sm btn-outline">View All</a>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Deadline</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($upcomingTasks as $task): ?>
                            <tr>
                                <td><?= htmlspecialchars($task['title']) ?></td>
                                <td><?= date('d M, Y - h:i A', strtotime($task['deadline'])) ?></td>
                                <td>
                                    <?php
                                        $badgeClass = 'badge-info';
                                        if ($task['status'] == 'Completed') $badgeClass = 'badge-success';
                                        if ($task['status'] == 'Not Started') $badgeClass = 'badge-warning';
                                    ?>
                                    <span class="badge <?= $badgeClass ?>"><?= $task['status'] ?></span>
                                </td>
                                <td>
                                    <a href="submit_task.php?task_id=<?= $task['id'] ?>" class="btn btn-sm btn-outline">View / Submit</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (count($upcomingTasks) === 0): ?>
                            <tr>
                                <td colspan="4" class="text-center" style="padding: 2rem;">No upcoming tasks! 🎉</td>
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
