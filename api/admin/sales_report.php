<?php
include('includes/header.php');
include('../middleware/adminMid.php');
require_once __DIR__ . '/../config/dbconnect.php';

function af_table_has_column(PDO $connection, string $table, string $column): bool
{
    static $cache = [];

    $lookupTable = strtolower($table);
    $lookupColumn = strtolower($column);
    $key = $lookupTable . '.' . $lookupColumn;

    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    try {
        $stmt = $connection->prepare(
            'SELECT 1 FROM information_schema.columns WHERE table_name = :table AND column_name = :column LIMIT 1'
        );
        $stmt->execute([
            'table' => $lookupTable,
            'column' => $lookupColumn,
        ]);
        $cache[$key] = (bool) $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('[sales_report] Failed to detect column ' . $table . '.' . $column . ': ' . $e->getMessage());
        $cache[$key] = false;
    }

    return $cache[$key];
}

function sanitize_report_date(?string $value, string $fallback): string
{
    if (!$value) {
        return $fallback;
    }

    $date = DateTime::createFromFormat('Y-m-d', $value);
    return $date ? $date->format('Y-m-d') : $fallback;
}

function format_currency(float $amount): string
{
    return '₱' . number_format($amount, 2);
}

$today = new DateTime('today');
$defaultEnd = $today->format('Y-m-d');
$defaultStart = (clone $today)->modify('-6 days')->format('Y-m-d');

$startDate = sanitize_report_date($_GET['start_date'] ?? $defaultStart, $defaultStart);
$endDate = sanitize_report_date($_GET['end_date'] ?? $defaultEnd, $defaultEnd);

if ($startDate > $endDate) {
    [$startDate, $endDate] = [$endDate, $startDate];
}

$availableStatuses = ['All', 'Ongoing', 'Out for Delivery', 'Completed', 'Cancelled'];
$status = $_GET['status'] ?? 'Completed';
if (!in_array($status, $availableStatuses, true)) {
    $status = 'Completed';
}

$orderHasPayment = af_table_has_column($con, 'orders', 'payment_method');
$transacHasPayment = af_table_has_column($con, 'order_transac', 'payment_method');
$paymentFilterEnabled = $orderHasPayment || $transacHasPayment;
$paymentMethod = $paymentFilterEnabled ? ($_GET['payment_method'] ?? 'All') : 'All';

$paymentSelectExpr = "'Cash on Delivery'";
$paymentFilterExpr = "'Cash on Delivery'";
if ($transacHasPayment) {
    $paymentSelectExpr = "COALESCE(MAX(ot.payment_method), 'Cash on Delivery')";
    $paymentFilterExpr = "COALESCE(ot.payment_method, 'Cash on Delivery')";
} elseif ($orderHasPayment) {
    $paymentSelectExpr = "COALESCE(MAX(o.payment_method), 'Cash on Delivery')";
    $paymentFilterExpr = "COALESCE(o.payment_method, 'Cash on Delivery')";
}

$params = [
    'startDate' => $startDate . ' 00:00:00',
    'endDate' => $endDate . ' 23:59:59',
];

$whereSql = 'WHERE ot.order_at BETWEEN :startDate AND :endDate';
if ($status !== 'All') {
    $whereSql .= ' AND ot.status = :status';
    $params['status'] = $status;
}

if ($paymentFilterEnabled && $paymentMethod !== 'All') {
    $whereSql .= " AND {$paymentFilterExpr} = :payment_method";
    $params['payment_method'] = $paymentMethod;
}

$selectFields = [
    'ot.order_id',
    'MAX(ot.user_name) AS customer_name',
    'MAX(ot.phone) AS phone',
    'MAX(ot.address) AS address',
    'MAX(ot.status) AS status',
    'MAX(ot.order_at) AS order_at',
    'SUM(ot.quantity) AS total_quantity',
    'SUM(ot.total) AS line_total',
    'MAX(ot.subtotal) AS subtotal',
    'MAX(ot.additional_fee) AS additional_fee',
    'MAX(ot.grand_total) AS grand_total',
    $paymentSelectExpr . ' AS payment_method'
];

$sql = 'SELECT ' . implode(",\n       ", $selectFields) . "
        FROM order_transac ot
        LEFT JOIN orders o ON o.id = ot.order_id
        {$whereSql}
        GROUP BY ot.order_id
        ORDER BY order_at DESC";

$reportRows = [];
$reportError = null;

try {
    $stmt = $con->prepare($sql);
    $stmt->execute($params);
    $reportRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $reportError = 'Unable to load sales data right now.';
    error_log('[sales_report] Fetch failed: ' . $e->getMessage());
}

if (isset($_GET['export']) && $_GET['export'] === 'csv' && empty($reportError)) {
    $filename = sprintf('sales-report-%s-to-%s.csv', $startDate, $endDate);
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename=' . $filename);

    $output = fopen('php://output', 'w');
    fputcsv($output, ['Order ID', 'Customer', 'Status', 'Payment Method', 'Order Date', 'Items', 'Subtotal', 'Additional Fee', 'Grand Total']);

    foreach ($reportRows as $row) {
        fputcsv($output, [
            $row['order_id'],
            $row['customer_name'],
            $row['status'],
            $row['payment_method'],
            date('Y-m-d H:i', strtotime($row['order_at'])),
            $row['total_quantity'],
            number_format((float)$row['subtotal'], 2, '.', ''),
            number_format((float)$row['additional_fee'], 2, '.', ''),
            number_format((float)$row['grand_total'], 2, '.', ''),
        ]);
    }

    fclose($output);
    exit;
}

$totalOrders = count($reportRows);
$totalRevenue = 0.0;
$totalItems = 0;
$subtotalSum = 0.0;
$additionalFeeSum = 0.0;
$paymentBreakdown = [];
$dailyBreakdown = [];

foreach ($reportRows as $row) {
    $grandTotal = (float) $row['grand_total'];
    $subtotalSum += (float) $row['subtotal'];
    $additionalFeeSum += (float) $row['additional_fee'];
    $totalRevenue += $grandTotal;
    $totalItems += (int) $row['total_quantity'];

    $method = $row['payment_method'] ?? 'Cash on Delivery';
    if (!isset($paymentBreakdown[$method])) {
        $paymentBreakdown[$method] = ['orders' => 0, 'revenue' => 0];
    }
    $paymentBreakdown[$method]['orders'] += 1;
    $paymentBreakdown[$method]['revenue'] += $grandTotal;

    $orderDay = date('Y-m-d', strtotime($row['order_at']));
    if (!isset($dailyBreakdown[$orderDay])) {
        $dailyBreakdown[$orderDay] = ['date' => $orderDay, 'orders' => 0, 'revenue' => 0, 'items' => 0];
    }
    $dailyBreakdown[$orderDay]['orders'] += 1;
    $dailyBreakdown[$orderDay]['revenue'] += $grandTotal;
    $dailyBreakdown[$orderDay]['items'] += (int) $row['total_quantity'];
}

ksort($dailyBreakdown);
$averageOrderValue = $totalOrders ? $totalRevenue / $totalOrders : 0;
$paymentOptions = array_keys($paymentBreakdown);
if (!in_array('Cash on Delivery', $paymentOptions, true)) {
    $paymentOptions[] = 'Cash on Delivery';
}
if (!in_array('GCash', $paymentOptions, true)) {
    $paymentOptions[] = 'GCash';
}
sort($paymentOptions);
?>
<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm p-4 mb-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                    <div>
                        <h2 class="mb-1" style="font-family: 'Poppins', sans-serif; color:#013D67">Sales Report</h2>
                        <p class="text-muted mb-0">Track completed transactions, filter by date, and export summaries.</p>
                    </div>
                    <div class="text-md-end mt-3 mt-md-0">
                        <span class="badge bg-light text-dark">Range: <?= htmlspecialchars($startDate) ?> to <?= htmlspecialchars($endDate) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm p-4 mb-4">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label for="start_date" class="form-label">Start Date</label>
                <input type="date" class="form-control" id="start_date" name="start_date" value="<?= htmlspecialchars($startDate) ?>" required>
            </div>
            <div class="col-md-3">
                <label for="end_date" class="form-label">End Date</label>
                <input type="date" class="form-control" id="end_date" name="end_date" value="<?= htmlspecialchars($endDate) ?>" required>
            </div>
            <div class="col-md-2">
                <label for="status" class="form-label">Status</label>
                <select class="form-select" id="status" name="status">
                    <?php foreach ($availableStatuses as $option): ?>
                        <option value="<?= $option ?>" <?= $status === $option ? 'selected' : '' ?>><?= $option ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Quick Range</label>
                <div class="btn-group w-100" role="group">
                    <button type="button" class="btn btn-outline-secondary" data-range="today">Today</button>
                    <button type="button" class="btn btn-outline-secondary" data-range="7">7d</button>
                    <button type="button" class="btn btn-outline-secondary" data-range="30">30d</button>
                </div>
            </div>
            <?php if ($paymentFilterEnabled): ?>
            <div class="col-md-2">
                <label for="payment_method" class="form-label">Payment Method</label>
                <select class="form-select" id="payment_method" name="payment_method">
                    <option value="All" <?= $paymentMethod === 'All' ? 'selected' : '' ?>>All</option>
                    <?php foreach ($paymentOptions as $option): ?>
                        <option value="<?= $option ?>" <?= $paymentMethod === $option ? 'selected' : '' ?>><?= $option ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="col-md-12 d-flex flex-wrap gap-2">
                <button type="submit" class="btn BlueBtn text-uppercase">Apply Filters</button>
                <a href="sales_report.php" class="btn btn-outline-secondary">Reset</a>
                <button type="submit" name="export" value="csv" class="btn btn-success" formnovalidate>
                    <i class="fas fa-file-export me-1"></i> Download CSV
                </button>
            </div>
        </form>
        <?php if (!$paymentFilterEnabled): ?>
            <small class="text-muted d-block mt-2">Payment breakdown is limited because no payment method column exists yet.</small>
        <?php endif; ?>
    </div>

    <?php if ($reportError): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($reportError) ?></div>
    <?php else: ?>
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card shadow-sm p-3">
                    <p class="text-muted mb-1">Total Revenue</p>
                    <h3><?= format_currency($totalRevenue) ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm p-3">
                    <p class="text-muted mb-1">Orders</p>
                    <h3><?= $totalOrders ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm p-3">
                    <p class="text-muted mb-1">Avg. Order Value</p>
                    <h3><?= format_currency($averageOrderValue) ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm p-3">
                    <p class="text-muted mb-1">Items Sold</p>
                    <h3><?= $totalItems ?></h3>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">Payments Snapshot</h5>
            </div>
            <div class="card-body">
                <?php if (empty($paymentBreakdown)): ?>
                    <p class="text-muted mb-0">No transactions available for the selected range.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Payment Method</th>
                                    <th>Orders</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($paymentBreakdown as $method => $stats): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($method) ?></td>
                                        <td><?= $stats['orders'] ?></td>
                                        <td><?= format_currency($stats['revenue']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Daily Breakdown</h5>
                <small class="text-muted">How sales trend throughout the selected range</small>
            </div>
            <div class="card-body">
                <?php if (empty($dailyBreakdown)): ?>
                    <p class="text-muted mb-0">No activity within this range.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Orders</th>
                                    <th>Items</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($dailyBreakdown as $day => $stats): ?>
                                    <tr>
                                        <td><?= date('M d, Y', strtotime($day)) ?></td>
                                        <td><?= $stats['orders'] ?></td>
                                        <td><?= $stats['items'] ?></td>
                                        <td><?= format_currency($stats['revenue']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Order Details</h5>
                <small class="text-muted"><?= $totalOrders ?> orders listed</small>
            </div>
            <div class="card-body">
                <?php if (empty($reportRows)): ?>
                    <p class="text-muted mb-0">No orders found for the selected filters.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Status</th>
                                    <th>Payment</th>
                                    <th>Order Date</th>
                                    <th>Items</th>
                                    <th>Grand Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reportRows as $row): ?>
                                    <tr>
                                        <td>#<?= htmlspecialchars($row['order_id']) ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($row['customer_name']) ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($row['address']) ?></small>
                                        </td>
                                        <td><span class="badge bg-light text-dark"><?= htmlspecialchars($row['status']) ?></span></td>
                                        <td><?= htmlspecialchars($row['payment_method']) ?></td>
                                        <td><?= date('M d, Y h:i A', strtotime($row['order_at'])) ?></td>
                                        <td><?= (int) $row['total_quantity'] ?></td>
                                        <td><?= format_currency((float) $row['grand_total']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
(function(){
    const rangeButtons = document.querySelectorAll('[data-range]');
    const startInput = document.getElementById('start_date');
    const endInput = document.getElementById('end_date');

    function formatDate(date){
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${date.getFullYear()}-${month}-${day}`;
    }

    rangeButtons.forEach(btn => {
        btn.addEventListener('click', function(){
            const range = this.getAttribute('data-range');
            const today = new Date();
            const end = new Date(today.getFullYear(), today.getMonth(), today.getDate());
            let start = new Date(end);

            if(range === 'today'){
                // start stays today
            } else {
                const days = parseInt(range, 10);
                start.setDate(start.getDate() - (days - 1));
            }

            startInput.value = formatDate(start);
            endInput.value = formatDate(end);
        });
    });
})();
</script>
<?php include('includes/footer.php'); ?>
