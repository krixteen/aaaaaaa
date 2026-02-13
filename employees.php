<?php 
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'config.php'; 

// --- SAVE LOGIC ---
if (isset($_POST['add_employee'])) {
    $name = $_POST['full_name'];
    $pos = $_POST['position'];
    $con = $_POST['contact_no'];

    $stmt = $conn->prepare("INSERT INTO employees (full_name, position, contact_no) VALUES (?, ?, ?)");
    $stmt->execute([$name, $pos, $con]);
    header("Location: employees.php");
    exit();
}

// --- DELETE LOGIC ---
if (isset($_GET['delete'])) {
    $stmt = $conn->prepare("DELETE FROM employees WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header("Location: employees.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employees | ENSLP IMS</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <style>
        body { background: #f8f9fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .main-content { margin-left: 260px; padding: 30px; min-height: 100vh; }
        .table-container { background: white; border-radius: 10px; border: 1px solid #e9ecef; }
        .btn-add { background-color: #000; color: #fff; border: none; font-size: 0.85rem; padding: 8px 15px; }
        .btn-add:hover { background-color: #333; color: #fff; }
        th { font-size: 0.75rem; text-transform: uppercase; color: #6c757d; letter-spacing: 0.5px; padding: 15px !important; }
        td { padding: 12px 15px !important; font-size: 0.9rem; }
        
        /* Sidebar Fix para hindi "nagagalaw" */
        @media (max-width: 992px) { .main-content { margin-left: 0; } }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0">Staff Management</h4>
            <small class="text-muted">List of all active personnel in the system</small>
        </div>
        <button class="btn btn-add shadow-sm" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="bi bi-person-plus-fill me-1"></i> Add New Staff
        </button>
    </div>

    <div class="table-container shadow-sm">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th><i class="bi bi-person me-2"></i>Full Name</th>
                    <th><i class="bi bi-briefcase me-2"></i>Position</th>
                    <th><i class="bi bi-telephone me-2"></i>Contact</th>
                    <th class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $get = $conn->query("SELECT * FROM employees ORDER BY full_name ASC");
                if($get->rowCount() > 0):
                    while($row = $get->fetch()): ?>
                    <tr>
                        <td class="fw-semibold"><?= htmlspecialchars($row['full_name']) ?></td>
                        <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($row['position']) ?></span></td>
                        <td class="text-muted"><?= htmlspecialchars($row['contact_no']) ?></td>
                        <td class="text-center">
                            <a href="?delete=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger border-0" onclick="return confirm('Remove this staff?')">
                                <i class="bi bi-trash3"></i>
                            </a>
                        </td>
                    </tr>
                <?php endwhile; else: ?>
                    <tr>
                        <td colspan="4" class="text-center py-4 text-muted small">No staff records found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <form method="POST" class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h6 class="fw-bold">New Staff</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="x-small fw-bold text-muted" style="font-size: 10px;">NAME</label>
                    <input type="text" name="full_name" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="x-small fw-bold text-muted" style="font-size: 10px;">POSITION</label>
                    <select name="position" class="form-select form-select-sm">
                        <option>Technician</option>
                        <option>Production</option>
                        <option>Accounting</option>
                        <option>Admin</option>
                    </select>
                </div>
                <div class="mb-1">
                    <label class="x-small fw-bold text-muted" style="font-size: 10px;">CONTACT</label>
                    <input type="text" name="contact_no" class="form-control form-control-sm">
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="submit" name="add_employee" class="btn btn-dark btn-sm w-100 py-2">Save Record</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>