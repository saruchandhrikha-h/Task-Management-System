<?php
session_start();
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'] ?? 'user';

    if (empty($name) || empty($email) || empty($password)) {
        $error = "All fields are required!";
    } else {
        // Check if email exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            $error = "Email already mapped to an account.";
        } else {
            // Insert user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$name, $email, $hashed_password, $role])) {
                $success = "Registration successful! You can now login.";
            } else {
                $error = "Something went wrong. Please try again later.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Task Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="auth-wrapper">
        <div class="glass-panel auth-form">
            <h2 class="text-center logo mb-3">TaskMaster</h2>
            <h3 class="text-center mb-2">Create an Account</h3>
            
            <?php if ($error): ?>
                <div style="color: var(--danger); text-align: center; margin-bottom: 1rem;"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div style="color: var(--success); text-align: center; margin-bottom: 1rem;"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" name="name" id="name" class="form-control" required placeholder="John Doe">
                </div>
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" name="email" id="email" class="form-control" required placeholder="john@example.com">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" class="form-control" required placeholder="••••••••">
                </div>
                <!-- Simulating separate registration by allowing choice. In a real highly-secure system, admin role might require a separate key -->
                <div class="form-group">
                    <label for="role">Register As</label>
                    <select name="role" id="role" class="form-control">
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Register</button>
            </form>
            <div class="text-center mt-3" style="margin-top: 1.5rem">
                <p style="color: var(--text-muted);">Already have an account? <a href="index.php">Login here</a></p>
                <div style="margin-top: 10px;">
                    <button class="btn btn-sm btn-outline" id="theme-toggle">🌙 Dark Mode</button>
                </div>
            </div>
        </div>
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
