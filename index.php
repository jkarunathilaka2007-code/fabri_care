<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    echo '<div class="alert alert-danger">Please log in to view your orders.</div>';
    exit;
}

$user_id = $_SESSION['user_id'];

// SQL Query: Orders සහ Items විස්තර Join කරලා ගන්නවා
$sql = "SELECT o.*, 
        GROUP_CONCAT(CONCAT('<div class=\"d-flex justify-content-between border-bottom py-1\"><span class=\"text-dark\">', i.item_name, '</span> <span class=\"badge bg-warning text-dark\">x', od.quantity, '</span></div>') SEPARATOR ' ') as item_details_html,
        GROUP_CONCAT(CONCAT(i.item_name, ' (', od.quantity, ')') SEPARATOR ', ') as item_summary
        FROM orders o
        JOIN order_details od ON o.id = od.order_id
        JOIN items i ON od.item_id = i.id
        WHERE o.user_id = ?
        GROUP BY o.id
        ORDER BY o.id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<style>
    .gold-card {
        border-radius: 20px;
        border: none;
        border-left: 6px solid #ffc107;
        background: #ffffff;
        transition: all 0.3s ease;
    }
    .gold-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important;
    }
    .status-badge {
        padding: 6px 15px;
        border-radius: 50px;
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 1px;
    }
    .btn-view {
        background: #ffc107;
        color: #000;
        border: none;
        font-weight: 700;
        transition: 0.3s;
    }
    .btn-view:hover {
        background: #000;
        color: #ffc107;
    }
    .order-id-box {
        background: #fff9e6;
        color: #856404;
        padding: 10px;
        border-radius: 15px;
        border: 1px solid #ffeeba;
        min-width: 80px;
        text-align: center;
    }
</style>

<div class="container py-4 animate__animated animate__fadeIn">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-0 text-dark">My <span class="text-warning">Orders</span></h3>
            <p class="text-muted small">Track and manage your laundry requests</p>
        </div>
        <button class="btn btn-dark rounded-pill px-4 shadow-sm" onclick="loadUserContent('add_order')">
            <i class="fas fa-plus-circle me-2 text-warning"></i>New Request
        </button>
    </div>

    <?php if ($result->num_rows > 0): ?>
        <div class="row g-4">
            <?php while($row = $result->fetch_assoc()): 
                // Status Logic
                $status = strtolower($row['status']);
                $badge_class = "bg-warning text-dark"; // Pending
                if($status == 'processing') $badge_class = "bg-info text-white";
                if($status == 'completed') $badge_class = "bg-success text-white";
                if($status == 'cancelled') $badge_class = "bg-danger text-white";
            ?>
                <div class="col-12" id="order_row_<?php echo $row['id']; ?>">
                    <div class="card gold-card shadow-sm">
                        <div class="card-body p-4">
                            <div class="row align-items-center">
                                <div class="col-md-2 col-sm-4 text-center mb-3 mb-md-0">
                                    <div class="order-id-box">
                                        <small class="d-block fw-bold opacity-75">ID</small>
                                        <span class="fs-4 fw-bold">#<?php echo $row['id']; ?></span>
                                    </div>
                                </div>

                                <div class="col-md-5 col-sm-8 mb-3 mb-md-0">
                                    <h6 class="fw-bold mb-1 text-dark">Laundry Items</h6>
                                    <p class="text-muted small text-truncate mb-2" title="<?php echo $row['item_summary']; ?>">
                                        <?php echo $row['item_summary']; ?>
                                    </p>
                                    <div class="d-flex gap-3 mt-2">
                                        <span class="small text-muted"><i class="fas fa-calendar-day text-warning me-1"></i> <?php echo $row['pickup_date']; ?></span>
                                        <?php if($row['need_delivery']): ?>
                                            <span class="small text-success fw-bold"><i class="fas fa-truck me-1"></i> Delivery</span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="col-md-2 col-6 text-md-center">
                                    <span class="status-badge <?php echo $badge_class; ?>">
                                        <?php echo $status; ?>
                                    </span>
                                </div>

                                <div class="col-md-3 col-6 text-end">
                                    <button class="btn btn-view rounded-pill px-4 btn-sm" 
                                        onclick="window.showOrderDetails(
                                            '<?php echo $row['id']; ?>', 
                                            '<?php echo addslashes($row['item_details_html']); ?>', 
                                            '<?php echo $row['pickup_date']; ?>', 
                                            '<?php echo $row['delivery_date']; ?>', 
                                            '<?php echo addslashes($row['description']); ?>'
                                        )">
                                        Details
                                    </button>
                                    
                                    <?php if($status == 'pending'): ?>
                                        <button class="btn btn-outline-danger btn-sm rounded-circle ms-2" 
                                            onclick="window.confirmCancel('<?php echo $row['id']; ?>')" 
                                            title="Cancel Order">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="text-center py-5">
            <div class="mb-4">
                <i class="fas fa-box-open fa-4x text-light"></i>
            </div>
            <h4 class="text-muted">No orders found!</h4>
            <p class="text-muted mb-4 small">Ready to get your clothes cleaned? Place your first order now.</p>
            <button class="btn btn-warning rounded-pill px-4 fw-bold" onclick="loadUserContent('add_order')">Order Now</button>
        </div>
    <?php endif; ?>
</div>
