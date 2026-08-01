<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Check available stats for header
$totalTasks = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ?");
$totalTasks->execute([$user_id]);
$totalTasks = $totalTasks->fetchColumn();

// Fetch tasks
$stmt = $pdo->prepare("
    SELECT id, title, description, deadline, status 
    FROM tasks 
    WHERE assigned_to = ? 
    ORDER BY FIELD(status, 'Not Started', 'In Progress', 'Completed'), deadline ASC
");
$stmt->execute([$user_id]);
$tasks = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Tasks - User - TaskMaster</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .task-card {
            border-left: 4px solid var(--info);
            margin-bottom: 1.5rem;
            transition: transform 0.2s ease;
        }
        .task-card:hover { transform: translateY(-3px); }
        .task-card.Completed { border-left-color: var(--success); opacity: 0.8; }
        .task-card.Not-Started { border-left-color: var(--warning); }
        .task-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 0.5rem; flex-wrap: wrap; }
        .task-title { font-size: 1.25rem; font-weight: 600; color: var(--text-color); }
        .task-meta { font-size: 0.85rem; color: var(--text-muted); display: block; margin-top: 5px;}
        .task-details { margin-top: 1rem; color: var(--text-color); line-height: 1.5; font-size: 0.95rem; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div>
                <div class="logo">TaskMaster</div>
                <ul class="nav-links">
                    <li><a href="dashboard_user.php">Dashboard</a></li>
                    <li><a href="view_tasks.php" class="active">My Tasks</a></li>
                </ul>
            </div>
            <div style="margin-top: auto;">
                <p style="text-align: center; margin-bottom: 1rem; color: var(--text-muted);">Hi, <?= htmlspecialchars(explode(' ', trim($_SESSION['name']))[0]) ?></p>
                <div class="text-center mb-2">
                    <button class="btn btn-sm btn-outline" id="theme-toggle">🌙 Dark Mode</button>
                </div>
                <a href="logout.php" class="btn btn-primary btn-block text-center mt-2">Logout</a>
            </div>
        </aside>

        <main class="main-content">
            <header class="top-bar">
                <h2>My Assigned Tasks</h2>
            </header>

            <div class="grid" style="grid-template-columns: 1fr; max-width: 900px;">
                <?php if (count($tasks) === 0): ?>
                    <div class="glass-panel text-center" style="padding: 3rem;">
                        <h3 style="color: var(--text-muted);">You have no tasks assigned to you right now. 🥳</h3>
                    </div>
                <?php endif; ?>

                <?php foreach ($tasks as $task): ?>
                    <?php 
                        $statusClass = str_replace(' ', '-', $task['status']); 
                        $badgeClass = 'badge-info';
                        if ($task['status'] == 'Completed') $badgeClass = 'badge-success';
                        if ($task['status'] == 'Not Started') $badgeClass = 'badge-warning';
                    ?>
                    <div class="glass-panel task-card <?= $statusClass ?>">
                        <div class="task-header">
                            <div>
                                <div class="task-title"><?= htmlspecialchars($task['title']) ?></div>
                                <span class="task-meta">Due: <?= date('d M, Y', strtotime($task['deadline'])) ?></span>
                            </div>
                            <span class="badge <?= $badgeClass ?>"><?= $task['status'] ?></span>
                        </div>
                        <div class="task-details">
                            <?= nl2br(htmlspecialchars($task['description'])) ?>
                        </div>
                        <div style="margin-top: 1.5rem; text-align: right;">
                            <a href="submit_task.php?task_id=<?= $task['id'] ?>" class="btn btn-primary btn-sm">Manage Status / Submit Work</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
    <script src="script.js"></script>
</body>
</html>
