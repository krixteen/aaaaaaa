<?php 
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'config.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction Logs - ENSLP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <style>
        :root { --sidebar-width: 260px; }
        body { background-color: #fcfcfc; font-family: 'Inter', sans-serif; color: #333; }
        .main-content { margin-left: var(--sidebar-width); padding: 40px; width: calc(100% - var(--sidebar-width)); }
        
        .btn-action { background-color: #1a1a1a; border: 1px solid #1a1a1a; color: #fff; font-size: 0.85rem; padding: 8px 15px; border-radius: 4px; transition: 0.3s; }
        .btn-action:hover { background-color: #444; color: white; }
        
        .content-card { background: white; border: 1px solid #eee; border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.02); }
        
        .table thead th { background: #fafafa; color: #888; font-size: 0.7rem; text-transform: uppercase; padding: 15px; letter-spacing: 0.5px; }
        .table td { vertical-align: middle; padding: 15px; font-size: 0.9rem; border-bottom: 1px solid #f8f8f8; }

        /* TAG STYLES */
        .log-tag { display: inline-block; padding: 2px 10px; border-radius: 3px; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; border: 1px solid #ddd; }
        
        /* Module Colors */
        .tag-out { background: #1a1a1a; color: #fff; border-color: #1a1a1a; } /* Inventory Out */
        .tag-in { background: #fff; color: #1a1a1a; border-color: #1a1a1a; }  /* Inventory In */
        .tag-hr { background: #e3f2fd; color: #0d47a1; border-color: #bbdefb; } /* Blue - HR */
        .tag-acc { background: #f1f8e9; color: #33691e; border-color: #dcedc8; } /* Green - Accounting */
        .tag-proj { background: #fff3e0; color: #e65100; border-color: #ffe0b2; } /* Orange - Projects */
        .tag-del { background: #f3e5f5; color: #4a148c; border-color: #e1bee7; } /* Purple - Delivery */

        .search-container { position: relative; width: 280px; }
        .search-container .bi-search { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #888; }
        .search-container input { padding-left: 35px; font-size: 0.85rem; border-radius: 4px; border: 1px solid #ddd; }

        @media (max-width: 768px) { .main-content { margin-left: 0; width: 100%; } }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold">Enterprise Activity Logs</h4>
            <p class="text-muted small mb-0">Unified audit trail for all system modules.</p>
        </div>
        <div class="d-flex gap-2">
            <div class="search-container">
                <i class="bi bi-search"></i>
                <input type="text" id="logSearch" class="form-control" placeholder="Search logs...">
            </div>
            <button class="btn btn-action" onclick="window.print()"><i class="bi bi-printer me-2"></i>Print Report</button>
        </div>
    </div>

    <div class="content-card">
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="logsTable">
                <thead>
                    <tr>
                        <th class="ps-4">Date/Time</th>
                        <th>User</th>
                        <th>Module/Action</th>
                        <th>Item/Details</th>
                        <th class="text-center">Qty/Value</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $query = "SELECT l.*, u.username 
                              FROM inventory_logs l 
                              LEFT JOIN users u ON l.user_id = u.id 
                              ORDER BY l.timestamp DESC";
                    $stmt = $conn->query($query);
                    
                    if($stmt->rowCount() > 0):
                        while($row = $stmt->fetch(PDO::FETCH_ASSOC)):
                            
                            // DYNAMIC TAG COLOR LOGIC
                            $action = $row['action_type'];
                            $tagClass = 'tag-in'; // Default

                            if (stripos($action, 'Out') !== false) $tagClass = 'tag-out';
                            if (stripos($action, 'HR') !== false || stripos($action, 'Payroll') !== false) $tagClass = 'tag-hr';
                            if (stripos($action, 'Acc') !== false || stripos($action, 'Expense') !== false) $tagClass = 'tag-acc';
                            if (stripos($action, 'Project') !== false || stripos($action, 'Workflow') !== false) $tagClass = 'tag-proj';
                            if (stripos($action, 'Delivery') !== false || stripos($action, 'Ship') !== false) $tagClass = 'tag-del';
                    ?>
                    <tr>
                        <td class="ps-4 text-muted small"><?= date('M d, Y | h:i A', strtotime($row['timestamp'])) ?></td>
                        <td class="fw-bold"><?= htmlspecialchars($row['username'] ?? 'System') ?></td>
                        <td><span class="log-tag <?= $tagClass ?>"><?= htmlspecialchars($action) ?></span></td>
                        <td><?= htmlspecialchars($row['item_name']) ?></td>
                        <td class="text-center fw-bold"><?= number_format($row['quantity']) ?></td>
                        <td class="text-muted italic small"><?= htmlspecialchars($row['remarks'] ?? '---') ?></td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="6" class="text-center py-5 text-muted">No system activities recorded yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    document.getElementById('logSearch').addEventListener('keyup', function() {
        const term = this.value.toLowerCase();
        document.querySelectorAll('#logsTable tbody tr').forEach(row => {
            row.style.display = row.innerText.toLowerCase().includes(term) ? "" : "none";
        });
    });
</script>

</body>
</html>