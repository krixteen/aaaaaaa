<?php 
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'config.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// --- PHP LOGIC (Add, Update, Delete, Stock Out) ---
if (isset($_POST['add_item'])) {
    $name = $_POST['item_name'];
    $category = $_POST['category'];
    $quantity = $_POST['quantity'];
    $unit = $_POST['unit'];
    $stmt = $conn->prepare("INSERT INTO inventory (item_name, category, quantity, unit) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$name, $category, $quantity, $unit])) {
        $last_id = $conn->lastInsertId();
        if ($quantity > 0) {
            $log = $conn->prepare("INSERT INTO stock_transactions (item_id, user_id, type, quantity) VALUES (?, ?, 'IN', ?)");
            $log->execute([$last_id, $user_id, $quantity]);
        }
    }
    header("Location: inventory.php?status=added");
    exit();
}

if (isset($_POST['update_item'])) {
    $id = $_POST['id'];
    $name = $_POST['item_name'];
    $category = $_POST['category'];
    $new_qty = $_POST['quantity'];
    $unit = $_POST['unit'];
    $check = $conn->prepare("SELECT quantity FROM inventory WHERE id = ?");
    $check->execute([$id]);
    $old_qty = $check->fetchColumn();
    $stmt = $conn->prepare("UPDATE inventory SET item_name=?, category=?, quantity=?, unit=? WHERE id=?");
    if ($stmt->execute([$name, $category, $new_qty, $unit, $id])) {
        $diff = $new_qty - $old_qty;
        if ($diff != 0) {
            $type = ($diff > 0) ? 'IN' : 'OUT';
            $log_qty = abs($diff);
            $log = $conn->prepare("INSERT INTO stock_transactions (item_id, user_id, type, quantity) VALUES (?, ?, ?, ?)");
            $log->execute([$id, $user_id, $type, $log_qty]);
        }
    }
    header("Location: inventory.php?status=updated");
    exit();
}

if (isset($_GET['delete_id'])) {
    $stmt = $conn->prepare("DELETE FROM inventory WHERE id = ?");
    $stmt->execute([$_GET['delete_id']]);
    header("Location: inventory.php?status=deleted");
    exit();
}

if (isset($_POST['process_out'])) {
    $item_id = $_POST['item_id'];
    $out_qty = $_POST['out_quantity'];
    $check = $conn->prepare("SELECT quantity FROM inventory WHERE id = ?");
    $check->execute([$item_id]);
    $current_stock = $check->fetchColumn();
    if ($current_stock >= $out_qty) {
        $update = $conn->prepare("UPDATE inventory SET quantity = quantity - ? WHERE id = ?");
        $update->execute([$out_qty, $item_id]);
        $log = $conn->prepare("INSERT INTO stock_transactions (item_id, user_id, type, quantity) VALUES (?, ?, 'OUT', ?)");
        $log->execute([$item_id, $user_id, $out_qty]);
        header("Location: inventory.php?status=issued");
    } else {
        header("Location: inventory.php?status=error_stock");
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory - ENSLP IMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; font-family: 'Inter', sans-serif; }
        .main-content { margin-left: 260px; padding: 40px; width: calc(100% - 260px); }
        
        /* Ginaya sa Supplier Design */
        .module-container { 
            background: white; 
            border-radius: 12px; 
            border: 1px solid rgba(0,0,0,0.05); 
            box-shadow: 0 4px 20px rgba(0,0,0,0.05); 
            overflow: hidden; 
        }
        
        .table thead th { 
            background: #fcfcfc; 
            color: #6c757d; 
            font-size: 0.75rem; 
            text-transform: uppercase; 
            padding: 15px 20px; 
            border-bottom: 1px solid #eee; 
            font-weight: 600;
        }
        
        .table tbody td { 
            padding: 18px 20px; 
            border-bottom: 1px solid #f8f8f8; 
            font-size: 0.9rem; 
            vertical-align: middle; 
        }

        .search-container { position: relative; width: 300px; }
        .search-icon { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #6c757d; }
        .search-input { 
            padding-left: 38px !important; 
            border-radius: 8px !important; 
            border: 1px solid #ddd; 
            height: 42px;
        }

        .action-btn { 
            width: 34px; 
            height: 34px; 
            display: inline-flex; 
            align-items: center; 
            justify-content: center; 
            border-radius: 8px; 
            border: 1px solid #eee; 
            background: white; 
            transition: 0.2s; 
            color: #666;
            margin-left: 4px;
        }
        .action-btn:hover { background: #f8f9fa; color: #000; border-color: #ddd; }
        
        .btn-industrial { 
            background: #1a1a1a; 
            color: white; 
            border-radius: 8px; 
            padding: 10px 20px; 
            font-weight: 600; 
            border: none;
            transition: 0.2s;
        }
        .btn-industrial:hover { background: #333; color: white; }

        .badge-category {
            background: #f0f2f5;
            color: #475467;
            font-weight: 500;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.8rem;
        }

        @media (max-width: 992px) { .main-content { margin-left: 0; width: 100%; padding: 20px; } }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-0 text-dark">Inventory Assets</h3>
            <p class="text-muted small mb-0">Manage your raw materials and supply levels.</p>
        </div>
        <div class="d-flex gap-3">
            <div class="search-container">
                <i class="bi bi-search search-icon"></i>
                <input type="text" id="inventorySearch" class="form-control search-input" placeholder="Search inventory...">
            </div>
            <button class="btn btn-industrial" data-bs-toggle="modal" data-bs-target="#addItemModal">
                <i class="bi bi-plus-lg me-1"></i> Add Item
            </button>
        </div>
    </div>

    <div class="module-container">
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="inventoryTable">
                <thead>
                    <tr>
                        <th style="width: 35%;">Item Name & ID</th>
                        <th style="width: 20%;">Category</th>
                        <th style="width: 20%; text-align: center;">Available Stock</th>
                        <th style="width: 25%; text-align: right;">Management</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $items = $conn->query("SELECT * FROM inventory ORDER BY item_name ASC");
                    foreach ($items as $row): ?>
                    <tr>
                        <td>
                            <div class="fw-bold text-dark text-uppercase"><?= htmlspecialchars($row['item_name']) ?></div>
                            <div class="text-muted" style="font-size: 0.75rem;">SKU: #<?= str_pad($row['id'], 5, '0', STR_PAD_LEFT) ?></div>
                        </td>
                        <td><span class="badge-category"><?= htmlspecialchars($row['category'] ?: 'Uncategorized') ?></span></td>
                        <td class="text-center">
                            <span class="fw-bold <?= $row['quantity'] <= 5 ? 'text-danger' : 'text-dark' ?>">
                                <?= number_format($row['quantity']) ?>
                            </span> 
                            <span class="text-muted small"><?= htmlspecialchars($row['unit']) ?></span>
                        </td>
                        <td class="text-end">
                            <button class="action-btn" title="Stock Out" onclick="openStockOut('<?= $row['id'] ?>', '<?= addslashes($row['item_name']) ?>')"><i class="bi bi-box-arrow-right"></i></button>
                            <button class="action-btn" title="Edit" onclick="editItem('<?= $row['id'] ?>', '<?= addslashes($row['item_name']) ?>', '<?= addslashes($row['category']) ?>', '<?= $row['quantity'] ?>', '<?= addslashes($row['unit']) ?>')"><i class="bi bi-pencil"></i></button>
                            <button class="action-btn text-danger" title="Delete" onclick="deleteItem(<?= $row['id'] ?>, '<?= addslashes($row['item_name']) ?>')"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="addItemModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow">
            <div class="modal-header border-bottom-0 pt-4 px-4">
                <h5 class="fw-bold">New Inventory Item</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4">
                <div class="mb-3">
                    <label class="form-label small text-muted fw-bold">ITEM NAME</label>
                    <input type="text" name="item_name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small text-muted fw-bold">CATEGORY</label>
                    <input type="text" name="category" class="form-control">
                </div>
                <div class="row">
                    <div class="col-6">
                        <label class="form-label small text-muted fw-bold">INITIAL QTY</label>
                        <input type="number" name="quantity" class="form-control" value="0">
                    </div>
                    <div class="col-6">
                        <label class="form-label small text-muted fw-bold">UNIT</label>
                        <input type="text" name="unit" class="form-control" placeholder="pcs, kg, etc.">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top-0 pb-4 px-4">
                <button type="submit" name="add_item" class="btn btn-industrial w-100">Save Item</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="editItemModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow">
            <div class="modal-header border-bottom-0 pt-4 px-4">
                <h5 class="fw-bold">Update Item Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4">
                <input type="hidden" name="id" id="edit_id">
                <div class="mb-3">
                    <label class="form-label small text-muted fw-bold">ITEM NAME</label>
                    <input type="text" name="item_name" id="edit_name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small text-muted fw-bold">CATEGORY</label>
                    <input type="text" name="category" id="edit_category" class="form-control">
                </div>
                <div class="row">
                    <div class="col-6">
                        <label class="form-label small text-muted fw-bold">QUANTITY</label>
                        <input type="number" name="quantity" id="edit_quantity" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="form-label small text-muted fw-bold">UNIT</label>
                        <input type="text" name="unit" id="edit_unit" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top-0 pb-4 px-4">
                <button type="submit" name="update_item" class="btn btn-industrial w-100">Update Changes</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="stockOutModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <form method="POST" class="modal-content border-0 shadow">
            <div class="modal-header border-bottom-0 pt-4 px-4">
                <h5 class="fw-bold mb-0">Release Stock</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 pt-0">
                <p class="text-muted small mb-3" id="out_item_name"></p>
                <input type="hidden" name="item_id" id="out_item_id">
                <div class="mb-3">
                    <label class="form-label small text-muted fw-bold">QTY TO ISSUE</label>
                    <input type="number" name="out_quantity" class="form-control" required min="1">
                </div>
            </div>
            <div class="modal-footer border-top-0 pb-4 px-4">
                <button type="submit" name="process_out" class="btn btn-danger w-100">Confirm Outbound</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// --- SEARCH LOGIC ---
document.getElementById('inventorySearch').addEventListener('keyup', function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll('#inventoryTable tbody tr');
    rows.forEach(row => {
        let text = row.textContent.toLowerCase();
        row.style.display = text.includes(filter) ? "" : "none";
    });
});

// --- SWEET ALERTS & MODAL LOGIC ---
const urlParams = new URLSearchParams(window.location.search);
const status = urlParams.get('status');
const Toast = Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3000 });

if(status === 'added') Toast.fire({ icon: 'success', title: 'Item added successfully' });
if(status === 'updated') Toast.fire({ icon: 'success', title: 'Inventory updated' });
if(status === 'deleted') Toast.fire({ icon: 'info', title: 'Item deleted' });
if(status === 'issued') Toast.fire({ icon: 'success', title: 'Stock issued successfully' });
if(status === 'error_stock') Toast.fire({ icon: 'error', title: 'Insufficient stock!' });

function openStockOut(id, name) {
    document.getElementById('out_item_id').value = id;
    document.getElementById('out_item_name').innerText = "Item: " + name;
    new bootstrap.Modal(document.getElementById('stockOutModal')).show();
}
function editItem(id, name, cat, qty, unit) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_category').value = cat;
    document.getElementById('edit_quantity').value = qty;
    document.getElementById('edit_unit').value = unit;
    new bootstrap.Modal(document.getElementById('editItemModal')).show();
}
function deleteItem(id, name) {
    Swal.fire({ 
        title: 'Are you sure?', 
        text: "Remove " + name + " from inventory?", 
        icon: 'warning', 
        showCancelButton: true, 
        confirmButtonColor: '#1a1a1a', 
        confirmButtonText: 'Yes, delete it' 
    }).then((result) => { 
        if (result.isConfirmed) window.location.href = 'inventory.php?delete_id=' + id; 
    });
}
</script>
</body>
</html>