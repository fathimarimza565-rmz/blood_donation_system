<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Register';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $role     = $_POST['role'] ?? 'donor';

    if ($name === '' || $email === '' || $password === '') {
        $errors[] = 'Please fill in all required fields.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }
    if (!in_array($role, ['donor', 'blood_bank_staff', 'hospital_staff'], true)) {
        $errors[] = 'Invalid account type selected.';
    }

    // Extra fields only required for donors
    if ($role === 'donor') {
        $blood_group = $_POST['blood_group'] ?? '';
        $age         = $_POST['age'] ?? '';
        $gender      = $_POST['gender'] ?? '';
        $phone       = trim($_POST['phone'] ?? '');
        $address     = trim($_POST['address'] ?? '');
        if (!in_array($blood_group, bloodGroups(), true)) $errors[] = 'Please select a valid blood group.';
        if (!is_numeric($age) || $age < 18 || $age > 65) $errors[] = 'Donor age must be between 18 and 65.';
        if ($phone === '') $errors[] = 'Phone number is required for donors.';
    }

    if (empty($errors)) {
        try {
            $check = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
            $check->execute([$email]);
            if ($check->fetch()) {
                $errors[] = 'An account with that email already exists.';
            } else {
                $pdo->beginTransaction();

                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?,?,?,?)");
                $stmt->execute([$name, $email, $hash, $role]);
                $userId = $pdo->lastInsertId();

                if ($role === 'donor') {
                    $stmt = $pdo->prepare("INSERT INTO donors (user_id, blood_group, age, gender, phone, address) VALUES (?,?,?,?,?,?)");
                    $stmt->execute([$userId, $blood_group, $age, $gender, $phone, $address]);
                }

                $pdo->commit();
                setFlash('success', 'Registration successful! You can now log in.');
                redirect('login.php');
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Registration failed: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-md-7">
    <div class="card p-4 shadow-sm">
      <h3 class="mb-3"><i class="bi bi-person-plus text-danger"></i> Create an Account</h3>

      <?php foreach ($errors as $e): ?>
        <div class="alert alert-danger"><?= h($e) ?></div>
      <?php endforeach; ?>

      <form method="POST" novalidate>
        <div class="mb-3">
          <label class="form-label">Account Type</label>
          <select name="role" id="role" class="form-select" onchange="document.getElementById('donorFields').classList.toggle('d-none', this.value!=='donor')">
            <option value="donor" <?= ($_POST['role'] ?? '') === 'donor' ? 'selected' : '' ?>>Donor</option>
            <option value="blood_bank_staff" <?= ($_POST['role'] ?? '') === 'blood_bank_staff' ? 'selected' : '' ?>>Blood Bank Staff</option>
            <option value="hospital_staff" <?= ($_POST['role'] ?? '') === 'hospital_staff' ? 'selected' : '' ?>>Hospital Staff</option>
          </select>
        </div>

        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" name="name" class="form-control" value="<?= h($_POST['name'] ?? '') ?>" required>
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= h($_POST['email'] ?? '') ?>" required>
          </div>
        </div>

        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label">Confirm Password</label>
            <input type="password" name="confirm_password" class="form-control" required>
          </div>
        </div>

        <div id="donorFields" class="<?= (($_POST['role'] ?? 'donor') !== 'donor') ? 'd-none' : '' ?>">
          <hr>
          <h6 class="text-muted">Donor Details</h6>
          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="form-label">Blood Group</label>
              <select name="blood_group" class="form-select">
                <?php foreach (bloodGroups() as $bg): ?>
                  <option value="<?= h($bg) ?>"><?= h($bg) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label">Age</label>
              <input type="number" name="age" class="form-control" min="18" max="65" value="<?= h($_POST['age'] ?? '') ?>">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label">Gender</label>
              <select name="gender" class="form-select">
                <option value="Male">Male</option>
                <option value="Female">Female</option>
                <option value="Other">Other</option>
              </select>
            </div>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Phone</label>
              <input type="text" name="phone" class="form-control" value="<?= h($_POST['phone'] ?? '') ?>">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Address</label>
              <input type="text" name="address" class="form-control" value="<?= h($_POST['address'] ?? '') ?>">
            </div>
          </div>
        </div>

        <button type="submit" class="btn btn-danger w-100">Register</button>
      </form>
      <p class="text-center mt-3 mb-0">Already have an account? <a href="login.php">Login here</a></p>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
