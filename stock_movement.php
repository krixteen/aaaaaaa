<?php 
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'config.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// TRANSACTION LOGIC
if (isset($_POST['log_transaction'])) {
    $item_id = $_POST['item_id'];
    $type = $_POST['type']; // 'In' or 'Out'
    $qty = (int)$_POST['quantity'];
    $reason = trim($_POST['reason']);
    $user_id = $_SESSION['user_id'];

    // 1. KUNIN MUNA ANG PANGALAN NG ITEM (Para sa inventory_logs table)
    $stmt_name = $conn->prepare("SELECT item_name FROM inventory WHERE id = ?");
    $stmt_name->execute([$item_id]);
    $item = $stmt_name->fetch();
    $item_name = $item ? $item['item_name'] : 'Unknown Item';

    // 2. RECORD SA stock_transactions (Yung listahan sa baba ng page na ito)
    $stmt = $conn->prepare("INSERT INTO stock_transactions (item_id, user_id, type, quantity, reason) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$item_id, $user_id, $type, $qty, $reason]);

    // 3. RECORD SA inventory_logs (Para magkalaman ang logs.php mo)
    $action_type = ($type == 'In') ? 'Stock In' : 'Stock Out';
    $log_stmt = $conn->prepare("INSERT INTO inventory_logs (user_id, action_type, item_name, quantity, remarks) VALUES (?, ?, ?, ?, ?)");
    $log_stmt->execute([$user_id, $action_type, $item_name, $qty, $reason]);

    // 4. UPDATE ANG INVENTORY MASTER QUANTITY
    if ($type == 'In') {
        $update_sql = "UPDATE inventory SET quantity = quantity + ? WHERE id = ?";
    } else {
        $update_sql = "UPDATE inventory SET quantity = quantity - ? WHERE id = ?";
    }
    
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->execute([$qty, $item_id]);

    header("Location: stock_movement.php?status=success");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Stock Movement - ENSLP IMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Inter', sans-serif; }
        .main-content { margin-left: 260px; padding: 30px; width: calc(100% - 260px); }
        .trans-card { border-radius: 15px; border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .badge-in { background: #d1e7dd; color: #0f5132; }
        .badge-out { background: #f8d7da; color: #842029; }
        .table thead { background-color: #f8f9fa; border-bottom: 2px solid #dee2e6; }
        @media (max-width: 768px) { .main-content { margin-left: 0; width: 100%; } }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">Stock Transactions</h3>
            <p class="text-muted">History of all items coming in and out.</p>
        </div>
        <button class="btn btn-dark rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#transModal">
            <i class="bi bi-arrow-left-right me-2"></i> New Transaction
        </button>
    </div>

    <?php if(isset($_GET['status']) && $_GET['status'] == 'success'): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> Transaction recorded successfully! Stocks have been updated.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="card trans-card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4 py-3">Date & Time</th>
                        <th class="py-3">Item Name</th>
                        <th class="py-3">Type</th>
                        <th class="text-center py-3">Quantity</th>
                        <th class="py-3">Reason / Notes</th>
                        <th class="pe-4 py-3">Processed By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $query = "SELECT st.*, i.item_name, u.username 
                              FROM stock_transactions st 
                              JOIN inventory i ON st.item_id = i.id 
                              JOIN users u ON st.user_id = u.id 
                              ORDER BY st.created_at DESC";
                    $logs = $conn->query($query);
                    if($logs->rowCount() > 0):
                        foreach ($logs as $log):
                    ?>
                    <tr>
                        <td class="ps-4 small"><?= date('M d, Y | h:i A', strtotime($log['created_at'])) ?></td>
                        <td class="fw-bold"><?= htmlspecialchars($log['item_name']) ?></td>
                        <td>
                            <span class="badge rounded-pill <?= $log['type'] == 'In' ? 'badge-in' : 'badge-out' ?> px-3">
                                <i class="bi <?= $log['type'] == 'In' ? 'bi-box-arrow-in-down' : 'bi-box-arrow-up' ?> me-1"></i>
                                <?= $log['type'] == 'In' ? 'STOCK IN' : 'STOCK OUT' ?>
                            </span>
                        </td>
                        <td class="text-center fw-bold"><?= number_format($log['quantity']) ?></td>
                        <td class="text-muted small"><?= htmlspecialchars($log['reason'] ?: 'No notes provided') ?></td>
                        <td class="pe-4"><i class="bi bi-person-circle me-1 text-primary"></i> <?= htmlspecialchars($log['username']) ?></td>
                    </tr>
                    <?php 
                        endforeach; 
                    else:
                    ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">No transactions recorded yet.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="transModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white border-0">
                <h5 class="fw-bold mb-0">Log Transaction</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="small fw-bold mb-1">Select Item</label>
                    <select name="item_id" class="form-select bg-light border-0" required>
                        <option value="" disabled selected>Choose an item...</option>
                        <?php
                        $items = $conn->query("SELECT id, item_name, quantity FROM inventory ORDER BY item_name ASC");
                        foreach($items as $i) {
                            echo "<option value='{$i['id']}'>{$i['item_name']} (Current: {$i['quantity']})</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="row mb-3">
                    <div class="col-6">
                        <label class="small fw-bold mb-1">Type</label>
                        <select name="type" class="form-select bg-light border-0">
                            <option value="In">Stock In (Add)</option>
                            <option value="Out">Stock Out (Subtract)</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="small fw-bold mb-1">Quantity</label>
                        <input type="number" name="quantity" class="form-control bg-light border-0" min="1" required>
                    </div>
                </div>
                <div class="mb-0">
                    <label class="small fw-bold mb-1">Reason / Reference</label>
                    <textarea name="reason" class="form-control bg-light border-0" rows="3" placeholder="e.g. Supplier delivery, Production use, etc."></textarea>
                </div>
            </div>
            <div class="modal-footer border-0 p-4 pt-0">
                <button type="submit" name="log_transaction" class="btn btn-primary w-100 py-2 fw-bold rounded-pill">
                    Submit Transaction
                </button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>