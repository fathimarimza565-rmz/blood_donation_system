<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Login';
$error = null;

if (isLoggedIn()) {
    redirect($_SESSION['role'] === 'donor' ? 'donor_dashboard.php' : 'staff_dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        if ($user['status'] !== 'active') {
            $error = 'Your account has been deactivated. Contact the blood bank administrator.';
        } else {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['role']    = $user['role'];

            if ($user['role'] === 'donor') {
                $d = $pdo->prepare("SELECT donor_id FROM donors WHERE user_id = ?");
                $d->execute([$user['user_id']]);
                $donor = $d->fetch();
                $_SESSION['donor_id'] = $donor['donor_id'] ?? null;
            }

            setFlash('success', 'Welcome back, ' . $user['name'] . '!');
            redirect($user['role'] === 'donor' ? 'donor_dashboard.php' : 'staff_dashboard.php');
        }
    } else {
        $error = 'Invalid email or password.';
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-md-5">
    <div class="card p-4 shadow-sm">
      <h3 class="mb-3 text-center"><i class="bi bi-droplet-fill text-danger"></i> Login</h3>
      <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
      <form method="POST">
        <div class="mb-3">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" required autofocus>
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-danger w-100">Login</button>
      </form>
      <p class="text-center mt-3 mb-0">No account yet? <a href="register.php">Register here</a></p>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
