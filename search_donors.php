<?php
require_once __DIR__ . '/includes/functions.php';
requireRole('blood_bank_staff');
$pageTitle = 'Search Donors';

$bloodGroup = $_GET['blood_group'] ?? '';
$availableOnly = isset($_GET['available_only']);
$results = [];

if ($bloodGroup !== '') {
    $sql = "SELECT d.*, u.name, u.email FROM donors d JOIN users u ON u.user_id = d.user_id WHERE d.blood_group = ?";
    $params = [$bloodGroup];
    if ($availableOnly) {
        $sql .= " AND d.is_available = 1";
    }
    $sql .= " ORDER BY d.last_donation_date ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll();
}

require_once __DIR__ . '/includes/header.php';
?>

<h4 class="mb-3"><i class="bi bi-search text-danger"></i> Search Donors by Blood Group</h4>

<div class="card p-3 mb-4">
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-md-4">
      <label class="form-label">Blood Group</label>
      <select name="blood_group" class="form-select" required>
        <option value="">-- Select --</option>
        <?php foreach (bloodGroups() as $bg): ?>
          <option value="<?= h($bg) ?>" <?= $bloodGroup === $bg ? 'selected' : '' ?>><?= h($bg) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <div class="form-check mt-4">
        <input type="checkbox" name="available_only" id="ao" class="form-check-input" <?= $availableOnly ? 'checked' : '' ?>>
        <label for="ao" class="form-check-label">Available donors only</label>
      </div>
    </div>
    <div class="col-md-4">
      <button type="submit" class="btn btn-danger w-100"><i class="bi bi-search"></i> Search</button>
    </div>
  </form>
</div>

<?php if ($bloodGroup !== ''): ?>
  <div class="card p-3">
    <h6>Results for <span class="badge bg-danger"><?= h($bloodGroup) ?></span> — <?= count($results) ?> donor(s) found</h6>
    <?php if (empty($results)): ?>
      <p class="text-muted mb-0">No matching donors found.</p>
    <?php else: ?>
      <table class="table table-hover">
        <thead><tr><th>Name</th><th>Phone</th><th>Age</th><th>Gender</th><th>Address</th><th>Last Donation</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($results as $d): ?>
          <tr>
            <td><?= h($d['name']) ?></td>
            <td><?= h($d['phone']) ?></td>
            <td><?= (int)$d['age'] ?></td>
            <td><?= h($d['gender']) ?></td>
            <td><?= h($d['address']) ?></td>
            <td><?= h($d['last_donation_date']) ?: 'Never' ?></td>
            <td><span class="badge <?= $d['is_available'] ? 'bg-success' : 'bg-secondary' ?>"><?= $d['is_available'] ? 'Available' : 'Unavailable' ?></span></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
