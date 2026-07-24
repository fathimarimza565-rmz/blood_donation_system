<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Blood Stock';

// Only blood bank staff may update stock levels
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole('blood_bank_staff');
    $stockId  = $_POST['stock_id'] ?? 0;
    $quantity = $_POST['quantity'] ?? null;
    if (is_numeric($quantity) && $quantity >= 0) {
        $stmt = $pdo->prepare("UPDATE blood_stock SET quantity = ? WHERE stock_id = ?");
        $stmt->execute([(int)$quantity, (int)$stockId]);
        setFlash('success', 'Stock updated successfully.');
    } else {
        setFlash('danger', 'Please enter a valid quantity.');
    }
    redirect('blood_stock.php');
}

$stock = $pdo->query("SELECT * FROM blood_stock ORDER BY blood_group")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<h4 class="mb-3"><i class="bi bi-droplet-fill text-danger"></i> Blood Stock Summary</h4>

<div class="row g-3">
  <?php foreach ($stock as $s): ?>
    <div class="col-6 col-md-3">
      <div class="card stat-card p-3 text-center">
        <div class="blood-badge"><?= h($s['blood_group']) ?></div>
        <?php if (isLoggedIn() && $_SESSION['role'] === 'blood_bank_staff'): ?>
          <form method="POST" class="d-flex gap-1 mt-2">
            <input type="hidden" name="stock_id" value="<?= (int)$s['stock_id'] ?>">
            <input type="number" name="quantity" value="<?= (int)$s['quantity'] ?>" min="0" class="form-control form-control-sm">
            <button class="btn btn-sm btn-danger"><i class="bi bi-check-lg"></i></button>
          </form>
        <?php else: ?>
          <strong><?= (int)$s['quantity'] ?> units</strong>
        <?php endif; ?>
        <span class="badge <?= $s['quantity'] < 10 ? 'bg-danger' : 'bg-success' ?> mt-2">
          <?= $s['quantity'] < 10 ? 'Low Stock' : 'Available' ?>
        </span>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
