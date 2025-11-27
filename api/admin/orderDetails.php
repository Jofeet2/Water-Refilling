<?php 
include('includes/header.php');
include('../middleware/adminMid.php');

?>
<style>
    .printable-order {
        max-width: 900px;
        margin: 0 auto 1.5rem auto;
    }
    .printable-order .card {
        border-radius: 18px;
        padding: 1.5rem;
    }
    .printable-order .card-body {
        padding: 1.5rem;
    }
    .order-items-table img {
        width: 60px;
        height: 60px;
        object-fit: cover;
        border-radius: 10px;
        border: 1px solid #e3e6ef;
    }
    .order-items-table thead th {
        background: #f4f6fb;
        color: #013D67;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.85rem;
    }
    .order-summary-card {
        background: #fdfefe;
        border: 1px solid #eef2f7;
    }
    .order-summary-card h5 {
        font-weight: 600;
    }
    .order-summary-card .summary-note {
        color: #6c7a8e;
        font-size: 0.9rem;
    }
    .print-action {
        box-shadow: 0 10px 20px rgba(1, 61, 103, 0.15);
    }
    .print-branding {
        text-align: center;
        margin-bottom: 1.5rem;
    }
    @media (max-width: 767.98px) {
        .order-items-table {
            font-size: 0.9rem;
        }
        .order-items-table th,
        .order-items-table td {
            padding: 0.65rem;
        }
    }
    @page {
        size: A4;
        margin: 8mm;
    }
    @media print {
        body {
            background: #fff;
            display: block;
            font-size: 11pt;
        }
        .navbar,
        .print-action,
        .sidebar,
        .navBarColor,
        footer,
        header {
            display: none !important;
        }
        .printable-order {
            width: 100%;
            margin: 0 auto;
            padding: 0 6mm;
        }
        .printable-order .card,
        .printable-order .order-summary-card,
        .printable-order .card-header {
            box-shadow: none !important;
            border: 1px solid #b5c3d2;
            background: #fff;
            padding: 12px 16px;
        }
        .order-summary-card .summary-note,
        .order-summary-card .text-muted,
        .order-summary-card .text-muted.small {
            display: none !important;
        }
        .order-items-table-wrapper {
            margin-top: 0 !important;
        }
        .order-items-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12pt;
        }
        .order-items-table th,
        .order-items-table td {
            border: 1px solid #6c7a89 !important;
            padding: 8px !important;
        }
        .order-items-table img {
            width: 70px;
            height: 70px;
            border: 1px solid #c9d1dd;
        }
    }
</style>
<?php
if(isset($_GET['id'])) {
    $order_id = (int) $_GET['id'];

    try {
        $stmt = $con->prepare("SELECT user_id, status, subtotal, additional_fee, grand_total, order_at FROM orders WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $order_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('[orderDetails] Failed to fetch order: ' . $e->getMessage());
        $row = false;
    }

    if ($row) {
        $orderStatus = $row['status'];
        $user_id = (int) $row['user_id'];
        $subtotal = $row['subtotal'];
        $additional_fee = $row['additional_fee'];
        $grand_total = $row['grand_total'];
        $order_at = $row['order_at'];

        $userDetails = getUserDetails($user_id) ?: [];
        $customerName = $userDetails['name'] ?? 'N/A';
        $customerPhone = $userDetails['phone'] ?? 'N/A';
        $customerAddress = $userDetails['address'] ?? 'N/A';
        ?>
        <div class="container printable-order">
            <div class="print-branding d-none d-print-block">
                <h2 class="fw-bold mb-1" style="color:#013D67;">Eauclaire Order Receipt</h2>
                <p class="mb-0" style="font-size: 0.95rem; color:#6c7a8e;">Generated <?= date('F j, Y g:i A'); ?></p>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="card mt-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h4 style="font-family: 'Poppins', sans-serif; font-size: 35px;">Order Details</h4>
                            <div>
                                <button class="btn btn-primary print-action" onclick="window.print()">
                                    <i class="fa fa-print"></i> Print Order
                                </button>
                            </div>
                        </div>
                        <div class="card-body" style="font-family: 'Poppins'; margin-top:-40px;">
                            <div class="row">
                                <div class="col-md-3 text-center">
                                    <div class="card shadow-sm rounded-3 p-2 mt-4">
                                        <h4>Order ID #<?= $order_id ?></h4>
                                        <br>
                                        <h6 class="detailOd"><?= formatDate($order_at) ?></h6>
                                    </div>
                                    <div class="card shadow-sm rounded-3 p-3 mt-2">
                                        <h4>Order Status</h4>
                                        <br>
                                        <h6 class="detailOd"><?= $orderStatus ?></h6>
                                    </div>
                                    <div class="card shadow-sm rounded-3 p-3 mt-2">
                                        <h5>Delivery Details</h5>
                                        <div class="p-1">
                                            <h6 class="detailOd">Customer Name: <br><?= htmlspecialchars($customerName); ?></h6>
                                        </div>
                                        <div class="p-1">
                                            <h6 class="detailOd">Contact Number: <br><?= htmlspecialchars($customerPhone); ?></h6>
                                        </div>
                                        <div class="p-1">
                                            <h6 class="detailOd">Address: <br><?= htmlspecialchars($customerAddress); ?></h6>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-9">
                                    <div class="card order-summary-card shadow-sm rounded-3 p-3 mt-4">
                                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                                            <div>
                                                <h5 class="mb-1">Order Summary</h5>
                                                <p class="mb-0 summary-note">Review the full breakdown before printing.</p>
                                            </div>
                                            <div class="text-md-end">
                                                <div class="text-muted small">Order Date</div>
                                                <div class="fw-semibold"><?= formatDate($order_at) ?></div>
                                            </div>
                                        </div>
                                    </div>

                                    <?php $cartItems = getProductsByOrderId('order_items', $order_id); ?>
                                    <div class="table-responsive order-items-table-wrapper mt-3">
                                        <table class="table order-items-table align-middle text-center text-md-start">
                                            <thead>
                                                <tr>
                                                    <th>Order ID</th>
                                                    <th>Qty</th>
                                                    <th style="min-width: 220px;">Item</th>
                                                    <th>Price</th>
                                                    <th>Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (!empty($cartItems)): ?>
                                                    <?php foreach ($cartItems as $cartItem): ?>
                                                        <?php
                                                            if (!isset($cartItem['product_id'])) {
                                                                echo '<tr><td colspan="5" class="text-center py-4">Product not found.</td></tr>';
                                                                continue;
                                                            }

                                                            $quantity = (int) ($cartItem['quantity'] ?? 0);
                                                            $price = (float) ($cartItem['price'] ?? 0);
                                                            $itemTotal = $quantity * $price;
                                                            $productName = $cartItem['product_name'] ?? 'Item';
                                                            $categoryLabel = $cartItem['category_name'] ?? '';
                                                            $imageFile = $cartItem['product_image'] ?? '';
                                                            $uploadPath = __DIR__ . '/../uploads/' . ltrim((string) $imageFile, '/');
                                                            $imageSrc = '../uploads/' . ltrim((string) $imageFile, '/');
                                                            if (!$imageFile || !file_exists($uploadPath)) {
                                                                $imageSrc = '../assets/images/bottle.png';
                                                            }
                                                        ?>
                                                        <tr>
                                                            <td class="fw-semibold text-dark">#<?= $order_id ?></td>
                                                            <td><?= $quantity ?></td>
                                                            <td>
                                                                <div class="d-flex align-items-center gap-3 justify-content-center justify-content-md-start">
                                                                    <img src="<?= htmlspecialchars($imageSrc); ?>" alt="<?= htmlspecialchars($productName); ?>">
                                                                    <div>
                                                                        <div class="fw-semibold text-dark mb-0"><?= htmlspecialchars($productName); ?></div>
                                                                        <?php if (!empty($categoryLabel)): ?>
                                                                            <div class="text-muted small">Service: <?= htmlspecialchars($categoryLabel); ?></div>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                            <td>₱<?= number_format($price, 2); ?></td>
                                                            <td>₱<?= number_format($itemTotal, 2); ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <tr>
                                                        <td colspan="5" class="text-center py-4">No items found for this order.</td>
                                                    </tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>

                                    <div class="card order-summary-card shadow-sm rounded-3 p-3 mt-2">
                                        <div class="row align-items-center justify-content-between">
                                            <div class="col-6 col-md-6 text-start">
                                                <h5>Subtotal:</h5>
                                            </div>
                                            <div class="col-6 col-md-6 text-end">
                                                <h5 class="detailOd"><span style="font-family: 'Poppins', sans-serif;">₱<?= number_format((float)$subtotal, 2); ?></span></h5>
                                            </div>
                                        </div>
                                        <div class="row align-items-center justify-content-between">
                                            <div class="col-6 col-md-6 text-start">
                                                <h5>Additional Fee:</h5>
                                            </div>
                                            <div class="col-6 col-md-6 text-end">
                                                <h5 class="detailOd"><span style="font-family: 'Poppins', sans-serif;">₱<?= number_format((float)$additional_fee, 2); ?></span></h5>
                                            </div>
                                        </div>
                                        <div class="row align-items-center justify-content-between">
                                            <div class="col-6 col-md-6 text-start">
                                                <h5>Grand Total:</h5>
                                            </div>
                                            <div class="col-6 col-md-6 text-end">
                                                <h5 class="detailOd"><span style="font-family: 'Poppins', sans-serif;">₱<?= number_format((float)$grand_total, 2); ?></span></h5>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    } else {
        echo "No order found with the specified ID.";
    }
} else {
    echo "ID is missing from the URL.";
}
include('includes/footer.php');
?>