<?php 
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'config.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// 1. DATA QUERIES
$history = $conn->query("SELECT * FROM production_jobs WHERE status IN ('COMPLETED', 'FAIL', 'Delivery') ORDER BY date_completed DESC");
$stock_logs = $conn->query("SELECT st.*, i.item_name, i.unit, u.username FROM stock_transactions st JOIN inventory i ON st.item_id = i.id JOIN users u ON st.user_id = u.id ORDER BY st.created_at DESC");

// 2. STATS CALCULATIONS
$stats = $conn->query("SELECT COUNT(*) as total, SUM(CASE WHEN status IN ('COMPLETED', 'Delivery') THEN 1 ELSE 0 END) as success, SUM(CASE WHEN status = 'FAIL' THEN 1 ELSE 0 END) as failed FROM production_jobs WHERE status IN ('COMPLETED', 'FAIL', 'Delivery')")->fetch();
$total = $stats['total'] ?: 0;
$success = $stats['success'] ?: 0;
$failed = $stats['failed'] ?: 0;
$rate = ($total > 0) ? round(($success / $total) * 100, 1) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IMS - History Logs</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root { --sidebar-width: 260px; }
        body { background-color: #fcfcfc; font-family: 'Inter', sans-serif; color: #333; }
        
        .main-content { margin-left: var(--sidebar-width); padding: 40px; width: calc(100% - var(--sidebar-width)); }
        .main-content h4 { color: #333; font-weight: 600; letter-spacing: -0.5px; }

        /* SEARCH BAR STYLE */
        .search-wrapper { position: relative; max-width: 300px; margin-bottom: 20px; }
        .search-icon { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #aaa; font-size: 0.9rem; }
        .search-input { 
            width: 100%; padding: 8px 12px 8px 35px; border: 1px solid #eee; 
            border-radius: 6px; font-size: 0.85rem; transition: all 0.2s; 
        }
        .search-input:focus { outline: none; border-color: #ccc; background: #fff; }

        /* TABS STYLE */
        .main-content .nav-tabs { border-bottom: 1px solid #eee; margin-bottom: 25px; gap: 10px; }
        .main-content .nav-link { 
            color: #888 !important; border: none !important; font-weight: 500; 
            font-size: 0.9rem; padding: 8px 20px !important; background: transparent !important;
            border-radius: 4px !important; transition: all 0.2s ease;
        }
        .main-content .nav-link:hover { background-color: #f0f0f0 !important; color: #333 !important; }
        .main-content .nav-link.active { color: #000 !important; background-color: #e9e9e9 !important; font-weight: 600; }

        /* CONTENT CARD */
        .content-card { background: white; border: 1px solid #eee; border-radius: 4px; overflow: hidden; }
        .stat-grid { display: flex; border-bottom: 1px solid #eee; }
        .stat-item { flex: 1; padding: 20px; text-align: center; border-right: 1px solid #eee; }
        .stat-item:last-child { border-right: none; }
        .stat-val { font-size: 1.2rem; font-weight: 700; color: #222; display: block; }
        .stat-lbl { font-size: 0.65rem; color: #999; text-transform: uppercase; }

        /* TABLE STYLES */
        .table thead th { background: #fafafa; color: #888; font-size: 0.7rem; text-transform: uppercase; padding: 15px; border-bottom: 1px solid #eee; }
        .table td { vertical-align: middle; padding: 15px; font-size: 0.9rem; }

        @media (max-width: 768px) { .main-content { margin-left: 0; width: 100%; } }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="mb-4 d-flex justify-content-between align-items-end">
        <div>
            <h4>Production</h4>
            <p class="text-muted small mb-0">System activity and inventory movement records.</p>
        </div>
        
        <div class="search-wrapper">
            <i class="bi bi-search search-icon"></i>
            <input type="text" id="logSearch" class="search-input" placeholder="Search logs...">
        </div>
    </div>

    <ul class="nav nav-tabs" id="historyTabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#productionTab" type="button">Production History</button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#stockTab" type="button">Stock Movement</button>
        </li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="productionTab">
            <div class="content-card">
                <div class="stat-grid">
                    <div class="stat-item"><span class="stat-lbl">Total Jobs</span><span class="stat-val"><?= $total ?></span></div>
                    <div class="stat-item"><span class="stat-lbl">Success</span><span class="stat-val text-success"><?= $success ?></span></div>
                    <div class="stat-item"><span class="stat-lbl">Failed</span><span class="stat-val text-danger"><?= $failed ?></span></div>
                    <div class="stat-item"><span class="stat-lbl">Yield</span><span class="stat-val"><?= $rate ?>%</span></div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="productionTable">
                        <thead>
                            <tr>
                                <th class="ps-4">ID</th>
                                <th>Product Name</th>
                                <th class="text-center">Status</th>
                                <th>Date Finished</th>
                                <th class="pe-4">Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($history as $row): $isFail = ($row['status'] == 'FAIL'); ?>
                            <tr>
                                <td class="ps-4 text-muted">#<?= $row['id'] ?></td>
                                <td class="fw-bold"><?= htmlspecialchars($row['product_name']) ?></td>
                                <td class="text-center">
                                    <span class="fw-bold <?= $isFail ? 'text-danger' : 'text-success' ?>" style="font-size: 0.75rem;">
                                        ● <?= $row['status'] ?>
                                    </span>
                                </td>
                                <td><?= $row['date_completed'] ? date('M d, Y', strtotime($row['date_completed'])) : '---' ?></td>
                                <td class="pe-4 text-muted small italic"><?= htmlspecialchars($row['fail_reason'] ?: 'Completed successfully') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="stockTab">
            <div class="content-card">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="stockTable">
                        <thead>
                            <tr>
                                <th class="ps-4">Timestamp</th>
                                <th>Item Name</th>
                                <th>Type</th>
                                <th>Quantity</th>
                                <th class="pe-4">User</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($stock_logs as $s_row): ?>
                            <tr>
                                <td class="ps-4 text-muted small"><?= date('M d, h:i A', strtotime($s_row['created_at'])) ?></td>
                                <td class="fw-bold"><?= htmlspecialchars($s_row['item_name']) ?></td>
                                <td>
                                    <span class="fw-bold <?= $s_row['type'] == 'OUT' ? 'text-danger' : 'text-success' ?>" style="font-size: 0.75rem;">
                                        <?= $s_row['type'] ?>
                                    </span>
                                </td>
                                <td class="fw-bold">
                                    <?= ($s_row['type'] == 'OUT' ? '-' : '+') . $s_row['quantity'] ?> 
                                    <span class="fw-normal text-muted small"><?= $s_row['unit'] ?></span>
                                </td>
                                <td class="pe-4 small text-muted"><?= htmlspecialchars($s_row['username']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Real-time Search Logic
    document.getElementById('logSearch').addEventListener('keyup', function() {
        let filter = this.value.toLowerCase();
        let rows = document.querySelectorAll('.tab-pane table tbody tr');

        rows.forEach(row => {
            let text = row.textContent.toLowerCase();
            row.style.display = text.includes(filter) ? "" : "none";
        });
    });
</script>

</body>
</html>