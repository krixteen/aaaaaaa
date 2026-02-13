<?php 
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'config.php'; 

// --- ACCESS CONTROL (Case-insensitive check para safe) ---
$user_role = isset($_SESSION['role']) ? strtolower(trim($_SESSION['role'])) : '';
if (!isset($_SESSION['user_id']) || $user_role !== 'admin') {
    header("Location: index.php");
    exit();
}

// --- DELETE LOGIC ---
if (isset($_GET['delete_user'])) {
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND id != ?");
    $stmt->execute([$_GET['delete_user'], $_SESSION['user_id']]);
    header("Location: users.php?status=deleted");
    exit();
}

// --- ADD LOGIC ---
if (isset($_POST['add_user'])) {
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role']; 

    $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
    $stmt->execute([$username, $password, $role]);
    header("Location: users.php?status=added");
    exit();
}

// --- UPDATE LOGIC ---
if (isset($_POST['update_user'])) {
    $id = $_POST['user_id'];
    $username = trim($_POST['username']);
    $role = $_POST['role'];

    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET username = ?, password = ?, role = ? WHERE id = ?");
        $stmt->execute([$username, $password, $role, $id]);
    } else {
        $stmt = $conn->prepare("UPDATE users SET username = ?, role = ? WHERE id = ?");
        $stmt->execute([$username, $role, $id]);
    }
    header("Location: users.php?status=updated");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - ENSLP IMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <style>
        /* FIXED: Siguraduhin na ang box-sizing ay border-box para hindi gumalaw ang size */
        * { box-sizing: border-box; }

        body {
            background-color: #f8f9fa;
            margin: 0;
            padding: 0;
        }

        .main-content { 
            margin-left: 260px !important; /* Dapat match ito sa width ng sidebar */
            padding: 30px !important; 
            min-height: 100vh;
            transition: none !important; /* Pigilan ang pag-talon ng transition */
        }

        .module-card { 
            background: white; 
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            overflow: hidden;
        }

        .btn-action { 
            background-color: #1a1a1a !important; 
            border: 1px solid #1a1a1a !important; 
            color: #fff !important; 
            font-size: 0.85rem !important;
            padding: 8px 20px !important; 
            border-radius: 6px !important; 
        }

        .role-badge {
            display: inline-block;
            min-width: 80px;
            text-align: center;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
            border: 1px solid #ddd;
        }

        @media (max-width: 992px) {
            .main-content { margin-left: 0 !important; }
        }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-1">User Management</h3>
                <p class="text-muted small mb-0">Manage system access levels</p>
            </div>
            <button class="btn btn-action" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="bi bi-person-plus"></i> Add User
            </button>
        </div>

        <div class="module-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Username</th>
                            <th>Role</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $users = $conn->query("SELECT * FROM users ORDER BY id DESC");
                        while($row = $users->fetch(PDO::FETCH_ASSOC)):
                        ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-semibold"><?= htmlspecialchars($row['username']) ?></div>
                                <small class="text-muted">ID: #<?= $row['id'] ?></small>
                            </td>
                            <td>
                                <span class="role-badge"><?= htmlspecialchars($row['role']) ?></span>
                            </td>
                            <td class="text-end pe-4">
                                <button class="btn btn-sm btn-outline-dark border-0" 
                                        onclick="openEditModal('<?= $row['id'] ?>', '<?= htmlspecialchars($row['username']) ?>', '<?= $row['role'] ?>')">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <?php if($row['id'] != $_SESSION['user_id']): ?>
                                    <button onclick="confirmDelete(<?= $row['id'] ?>, '<?= htmlspecialchars($row['username']) ?>')" class="btn btn-sm btn-outline-danger border-0">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header border-0 bg-light">
                        <h5 class="fw-bold mb-0">New User</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">USERNAME</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">PASSWORD</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="mb-0">
                            <label class="form-label small fw-bold">ROLE</label>
                            <select name="role" class="form-select" required>
                                <option value="Admin">Admin</option>
                                <option value="Production">Production</option>
                                <option value="Staff">Staff</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" name="add_user" class="btn btn-action w-100">Create Account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editUserModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="user_id" id="edit_user_id">
                    <div class="modal-header border-0 bg-light">
                        <h5 class="fw-bold mb-0">Edit User</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">USERNAME</label>
                            <input type="text" name="username" id="edit_username" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">NEW PASSWORD (Optional)</label>
                            <input type="password" name="password" class="form-control">
                        </div>
                        <div class="mb-0">
                            <label class="form-label small fw-bold">ROLE</label>
                            <select name="role" id="edit_role" class="form-select" required>
                                <option value="Admin">Admin</option>
                                <option value="Production">Production</option>
                                <option value="Staff">Staff</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" name="update_user" class="btn btn-action w-100">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        const urlParams = new URLSearchParams(window.location.search);
        if(urlParams.get('status')) {
            Swal.fire({ icon: 'success', title: 'Success!', showConfirmButton: false, timer: 1000 });
        }

        function openEditModal(id, username, role) {
            document.getElementById('edit_user_id').value = id;
            document.getElementById('edit_username').value = username;
            document.getElementById('edit_role').value = role;
            new bootstrap.Modal(document.getElementById('editUserModal')).show();
        }

        function confirmDelete(id, name) {
            Swal.fire({
                title: 'Delete User?',
                text: `Remove ${name}?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it'
            }).then((result) => { if (result.isConfirmed) window.location.href = `users.php?delete_user=${id}`; })
        }
    </script>
</body>
</html>