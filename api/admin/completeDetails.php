<?php 
    include('includes/header.php');
    include('../middleware/adminMid.php');

    $orderDetails = null;
    $orderItems = [];
    $orderError = null;

    if(isset($_GET['id'])){
        $order_transac_id = (int) $_GET['id'];

        if ($order_transac_id > 0) {
            try {
                $stmt = $con->prepare('SELECT * FROM order_transac WHERE order_transac_id = :id LIMIT 1');
                $stmt->execute(['id' => $order_transac_id]);
                $orderDetails = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

                if ($orderDetails) {
                    $itemsStmt = $con->prepare('SELECT * FROM order_transac WHERE order_id = :order_id ORDER BY order_transac_id ASC');
                    $itemsStmt->execute(['order_id' => $orderDetails['order_id']]);
                    $orderItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
                } else {
                    $orderError = 'No order found with the specified ID.';
                }
            } catch (PDOException $e) {
                error_log('[completeDetails] ' . $e->getMessage());
                $orderError = 'Unable to load order details. Please try again later.';
            }
        } else {
            $orderError = 'Invalid order ID supplied.';
        }
    } else {
        $orderError = 'ID is missing from the URL.';
    }

    if ($orderDetails):
?>
    <style>
        .invoice-card {
            font-family: 'Poppins', sans-serif;
            border: 1px solid #cfd8dc;
        }
        .invoice-header h2 {
            font-size: 32px;
            color: #013D67;
            margin-bottom: 0.25rem;
        }
        .invoice-meta small {
            color: #6a6a66;
        }
        .invoice-table th {
            background: #f1f5f9;
            color: #013D67;
            font-weight: 600;
        }
        .invoice-table td {
            vertical-align: middle;
        }
        .totals-table td {
            font-size: 1rem;
        }
        .totals-table td:last-child {
            text-align: right;
        }
        .invoice-stamp {
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.75px;
        }
        @media print {
            .print-btn {
                display: none !important;
            }
            .invoice-card {
                box-shadow: none !important;
                border: 0;
            }
        }
    </style>
    <div class="container py-4">
        <div class="invoice-card card shadow-sm p-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center invoice-header gap-3">
                <div>
                    <h2>Delivery Receipt</h2>
                    <p class="mb-0">Eauclaire Water Station</p>
                    <small>4th St. West Tapinac, Olongapo City</small>
                </div>
                <div class="text-md-end">
                    <p class="mb-1"><strong>Transaction ID:</strong> #<?= $orderDetails['order_transac_id'] ?></p>
                    <p class="mb-1"><strong>Order ID:</strong> #<?= $orderDetails['order_id'] ?></p>
                    <small>Issued on <?= formatDate($orderDetails['order_at']) ?></small>
                </div>
            </div>
            <hr>
            <div class="row invoice-meta mb-4">
                <div class="col-md-6">
                    <h6 class="text-uppercase text-muted">Bill To</h6>
                    <p class="mb-1 fw-semibold"><?= htmlspecialchars($orderDetails['user_name']); ?></p>
                    <p class="mb-1">Phone: <?= htmlspecialchars($orderDetails['phone']); ?></p>
                    <p class="mb-0">Address: <?= htmlspecialchars($orderDetails['address']); ?></p>
                </div>
                <div class="col-md-6 text-md-end mt-3 mt-md-0">
                    <h6 class="text-uppercase text-muted">Order Status</h6>
                    <p class="mb-1 invoice-stamp <?= strtolower($orderDetails['status']) === 'completed' ? 'text-success' : 'text-warning'; ?>"><?= htmlspecialchars($orderDetails['status']); ?></p>
                    <small class="text-muted">Deliveries between 8:00 AM - 5:00 PM</small>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-striped invoice-table">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Unit Price</th>
                            <th class="text-end">Line Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($orderItems)): ?>
                            <?php foreach ($orderItems as $item):
                                $itemTotal = ($item['quantity'] ?? 0) * ($item['price'] ?? 0);
                            ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <?php if (!empty($item['product_image'])): ?>
                                                <img src="uploads/<?= htmlspecialchars($item['product_image']); ?>" alt="<?= htmlspecialchars($item['product_name']); ?>" width="55" height="55" class="rounded-3 object-fit-cover">
                                            <?php endif; ?>
                                            <div>
                                                <strong><?= htmlspecialchars($item['product_name']); ?></strong><br>
                                                <small class="text-muted">Product ID: <?= (int) $item['product_id']; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center"><?= (int) $item['quantity']; ?></td>
                                    <td class="text-end">₱<?= number_format((float) $item['price'], 2); ?></td>
                                    <td class="text-end">₱<?= number_format($itemTotal, 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center">No items found for this order.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="row justify-content-end mt-4">
                <div class="col-md-6">
                    <table class="table totals-table">
                        <tr>
                            <td>Subtotal</td>
                            <td>₱<?= number_format((float) $orderDetails['subtotal'], 2); ?></td>
                        </tr>
                        <tr>
                            <td>Delivery Fee</td>
                            <td>₱<?= number_format((float) $orderDetails['additional_fee'], 2); ?></td>
                        </tr>
                        <tr class="fw-bold">
                            <td>Grand Total</td>
                            <td>₱<?= number_format((float) $orderDetails['grand_total'], 2); ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="row mt-3">
                <div class="col-md-8">
                    <h6 class="text-uppercase text-muted">Notes</h6>
                    <p class="mb-2">Thank you for trusting Eauclaire for your daily hydration needs. Keep this receipt for your records.</p>
                    <small class="text-muted">For support or questions, reach us at eauclairepurified@gmail.com or (0476) 12541.</small>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-md-0 print-btn">
                    <button class="btn BlueBtn" onclick="window.print()">
                        <i class="fas fa-print me-2"></i>Print Receipt
                    </button>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <div class="card mt-4">
                        <div class="card-body text-center">
                            <span><?= htmlspecialchars($orderError); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>



<!--------------- FOOTER --------------->
<?php include('includes/footer.php');?>
