<?php
require_once __DIR__ . '/includes/functions.php';
requireRole('donor');
$pageTitle = 'My Profile';

$donorId = $_SESSION['donor_id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $blood_group = $_POST['blood_group'] ?? '';
    $age         = $_POST['age'] ?? '';
    $gender      = $_POST['gender'] ?? '';
    $phone       = trim($_POST['phone'] ?? '');
    $address     = trim($_POST['address'] ?? '');
    $is_available = isset($_POST['is_available']) ? 1 : 0;

    if (!in_array($blood_group, bloodGroups(), true)) $errors[] = 'Invalid blood group.';
    if (!is_numeric($age) || $age < 18 || $age > 65) $errors[] = 'Age must be between 18 and 65.';
    if ($phone === '') $errors[] = 'Phone number is required.';

    if (empty($errors)) {
        $stmt = $pdo->prepare("UPDATE donors SET blood_group=?, age=?, gender=?, phone=?, address=?, is_available=? WHERE donor_id=?");
        $stmt->execute([$blood_group, $age, $gender, $phone, $address, $is_available, $donorId]);
        setFlash('success', 'Profile updated successfully.');
        redirect('profile.php');
    }
}

$stmt = $pdo->prepare("SELECT d.*, u.name, u.email FROM donors d JOIN users u ON u.user_id = d.user_id WHERE d.donor_id = ?");
$stmt->execute([$donorId]);
$donor = $stmt->fetch();

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-md-7">
    <div class="card p-4 shadow-sm">
      <h4 class="mb-3"><i class="bi bi-person-circle text-danger"></i> My Profile</h4>

      <?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= h($e) ?></div><?php endforeach; ?>

      <div class="mb-3 text-muted">
        <strong>Name:</strong> <?= h($donor['name']) ?> &nbsp; | &nbsp;
        <strong>Email:</strong> <?= h($donor['email']) ?>
      </div>

      <form method="POST">
        <div class="row">
          <div class="col-md-4 mb-3">
            <label class="form-label">Blood Group</label>
            <select name="blood_group" class="form-select">
              <?php foreach (bloodGroups() as $bg): ?>
                <option value="<?= h($bg) ?>" <?= $donor['blood_group'] === $bg ? 'selected' : '' ?>><?= h($bg) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4 mb-3">
            <label class="form-label">Age</label>
            <input type="number" name="age" class="form-control" value="<?= h($donor['age']) ?>" min="18" max="65">
          </div>
          <div class="col-md-4 mb-3">
            <label class="form-label">Gender</label>
            <select name="gender" class="form-select">
              <?php foreach (['Male','Female','Other'] as $g): ?>
                <option value="<?= $g ?>" <?= $donor['gender'] === $g ? 'selected' : '' ?>><?= $g ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control" value="<?= h($donor['phone']) ?>">
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label">Address</label>
            <input type="text" name="address" class="form-control" value="<?= h($donor['address']) ?>">
          </div>
        </div>
        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" name="is_available" id="avail" <?= $donor['is_available'] ? 'checked' : '' ?>>
          <label class="form-check-label" for="avail">Available for donation requests</label>
        </div>
        <button type="submit" class="btn btn-danger">Save Changes</button>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
