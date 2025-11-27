<?php
require_once __DIR__ . '/../config/dbconnect.php';

if (!function_exists('dashboard_fetch_scalar')) {
    function dashboard_fetch_scalar(PDO $connection, string $sql, array $params = [], $default = 0)
    {
        try {
            $stmt = $connection->prepare($sql);
            $stmt->execute($params);
            $value = $stmt->fetchColumn();
            return $value !== false ? $value : $default;
        } catch (PDOException $e) {
            error_log('[dashboard.php] Query failed: ' . $e->getMessage());
            return $default;
        }
    }
}

$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$datetimeFiveHoursAgo = date('Y-m-d H:i:s', strtotime('-5 hours'));

$totalUsers = (int) dashboard_fetch_scalar($con, 'SELECT COUNT(*) FROM users');

$newUsersCount = (int) dashboard_fetch_scalar(
    $con,
    "SELECT COUNT(*) FROM users WHERE created_at >= NOW() - INTERVAL '1 hour'"
);

$yesterdayRevenue = (float) dashboard_fetch_scalar(
    $con,
    "SELECT COALESCE(SUM(grand_total), 0) FROM order_transac WHERE DATE(order_at) = ? AND status = 'Completed'",
    [$yesterday]
);

$todayRevenue = (float) dashboard_fetch_scalar(
    $con,
    "SELECT COALESCE(SUM(grand_total), 0) FROM order_transac WHERE DATE(order_at) = CURRENT_DATE AND status = 'Completed'"
);

$totalDeliverYesterday = (int) dashboard_fetch_scalar(
    $con,
    "SELECT COUNT(*) FROM order_transac WHERE status = 'Completed' AND DATE(order_at) = ?",
    [$yesterday]
);

$totalDeliverToday = (int) dashboard_fetch_scalar(
    $con,
    "SELECT COUNT(*) FROM order_transac WHERE status = 'Completed' AND DATE(order_at) = CURRENT_DATE"
);

if ($totalDeliverYesterday !== 0) {
    $deliveriesChange = (($totalDeliverToday - $totalDeliverYesterday) / $totalDeliverYesterday) * 100;
    $changeText = sprintf('%s%.2f%% from yesterday', ($deliveriesChange >= 0 ? '+' : ''), $deliveriesChange);
    $changeClass = $deliveriesChange >= 0 ? 'text-success' : 'text-danger';
} else {
    $changeText = 'No data yesterday';
    $changeClass = 'text-muted';
}

$totalOngoingOrders = (int) dashboard_fetch_scalar(
    $con,
    "SELECT COUNT(*) FROM orders WHERE status = 'Ongoing'"
);

$totalOngoingOrdersPastFiveHours = (int) dashboard_fetch_scalar(
    $con,
    "SELECT COUNT(*) FROM orders WHERE status = 'Ongoing' AND order_at >= ?",
    [$datetimeFiveHoursAgo]
);

$percentageChange = 0;
if ($totalOngoingOrdersPastFiveHours > 0) {
    $percentageChange = (($totalOngoingOrders - $totalOngoingOrdersPastFiveHours) / $totalOngoingOrdersPastFiveHours) * 100;
}

$changeTxt = ($percentageChange >= 0)
    ? '+' . number_format($percentageChange, 1) . '%'
    : number_format($percentageChange, 1) . '%';
?>
