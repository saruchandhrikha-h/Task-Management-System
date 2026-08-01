<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$task_id = $_GET['task_id'] ?? null;

if (!$task_id) {
    header("Location: view_tasks.php");
    exit();
}

// Fetch specific task to ensure it belongs to the user
$stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ? AND assigned_to = ?");
$stmt->execute([$task_id, $user_id]);
$task = $stmt->fetch();

if (!$task) {
    echo "Task not found or access denied.";
    exit();
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_status = $_POST['status'];
    $file_path = null;
    $upload_ok = true;

    // Handle Optional File Upload
    if (isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        $allowed_extensions = ['pdf', 'docx', 'jpg', 'png', 'mp4'];
        $file_name = $_FILES['submission_file']['name'];
        $file_size = $_FILES['submission_file']['size'];
        $file_tmp = $_FILES['submission_file']['tmp_name'];
        
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed_extensions)) {
            $error = "Invalid file type. Allowed: PDF, DOCX, JPG, PNG, MP4.";
            $upload_ok = false;
        } else {
            $upload_dir = 'uploads/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $new_file_name = uniqid('task_' . $task_id . '_') . '.' . $ext;
            $file_path = $upload_dir . $new_file_name;

            if (!move_uploaded_file($file_tmp, $file_path)) {
                $error = "Failed to upload file. Check permissions.";
                $upload_ok = false;
            }
        }
    }

    if ($upload_ok) {
        $pdo->beginTransaction();
        try {
            // Update the task status
            $upd = $pdo->prepare("UPDATE tasks SET status = ? WHERE id = ?");
            $upd->execute([$new_status, $task_id]);

            // If file uploaded, record submission
            if ($file_path) {
                $sub = $pdo->prepare("INSERT INTO submissions (task_id, user_id, file_path) VALUES (?, ?, ?)");
                $sub->execute([$task_id, $user_id, $file_path]);
            }

            $pdo->commit();
            $success = "Task updated successfully!";
            // Update local task array to reflect form changes immediately
            $task['status'] = $new_status;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Fetch previous submissions for display
$subStmt = $pdo->prepare("SELECT * FROM submissions WHERE task_id = ? AND user_id = ? ORDER BY submission_date DESC");
$subStmt->execute([$task_id, $user_id]);
$submissions = $subStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Task - User - TaskMaster</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .submission-history {
            margin-top: 2rem;
            border-top: 1px solid var(--glass-border);
            padding-top: 1rem;
        }
        .file-link {
            display: inline-flex; align-items: center; justify-content: space-between;
            padding: 0.5rem 1rem;
            background: rgba(102, 126, 234, 0.1);
            border-radius: 8px; margin-bottom: 0.5rem;
            width: 100%; text-decoration: none; color: var(--text-color);
        }
        .file-link:hover { background: rgba(102, 126, 234, 0.2); }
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
                <h2>Manage Task</h2>
                <a href="view_tasks.php" class="btn btn-outline">&larr; Back to Tasks</a>
            </header>

            <div class="grid grid-cols-2">
                <!-- Task Details Panel -->
                <div class="glass-panel">
                    <h3 style="color: var(--primary-gradient);"> <?= htmlspecialchars($task['title']) ?> </h3>
                    <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 1rem;">
                        <strong>Deadline:</strong> <?= date('d M, Y h:i A', strtotime($task['deadline'])) ?>
                        <br>
                        <strong>Current Status:</strong> <span class="badge badge-info"><?= $task['status'] ?></span>
                    </p>
                    <div style="line-height: 1.6;">
                        <strong>Description:</strong><br>
                        <?= nl2br(htmlspecialchars($task['description'])) ?>
                    </div>

                    <?php if(count($submissions) > 0): ?>
                    <div class="submission-history">
                        <h4>Previous Submissions</h4>
                        <div style="margin-top: 0.5rem;">
                            <?php foreach($submissions as $sub): ?>
                                <a href="<?= htmlspecialchars($sub['file_path']) ?>" target="_blank" class="file-link">
                                    <span>📄 <?= basename(htmlspecialchars($sub['file_path'])) ?></span>
                                    <span style="font-size: 0.8rem; color: var(--text-muted);"><?= date('M d, Y', strtotime($sub['submission_date'])) ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Submission Form Panel -->
                <div class="glass-panel">
                    <?php if ($success): ?>
                        <div style="color: var(--success); margin-bottom: 1rem; text-align: center; background: rgba(16, 185, 129, 0.1); padding: 0.5rem; border-radius: 4px;"><?= htmlspecialchars($success) ?></div>
                    <?php endif; ?>
                    <?php if ($error): ?>
                        <div style="color: var(--danger); margin-bottom: 1rem; text-align: center; background: rgba(239, 68, 68, 0.1); padding: 0.5rem; border-radius: 4px;"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <h3>Update Status & Upload</h3>
                    <form action="" method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="status">Task Status</label>
                            <select name="status" id="status" class="form-control" required>
                                <option value="Not Started" <?= $task['status'] == 'Not Started' ? 'selected' : '' ?>>Not Started</option>
                                <option value="In Progress" <?= $task['status'] == 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                                <option value="Completed" <?= $task['status'] == 'Completed' ? 'selected' : '' ?>>Completed</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="submission_file">Upload Work (Optional)</label>
                            <input type="file" name="submission_file" id="submission_file" class="form-control" accept=".pdf,.docx,.jpg,.png,.mp4">
                            <small style="color: var(--text-muted); font-size: 0.8rem; display: block; margin-top: 5px;">Allowed: PDF, DOCX, JPG, PNG, MP4</small>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Save Update</button>
                    </form>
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
