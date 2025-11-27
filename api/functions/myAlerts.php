<?php
require_once __DIR__ . '/../config/dbconnect.php';

/**
 * Basic whitelist for identifiers (table/column names).
 */
if (!function_exists('af_validate_identifier')) {
    function af_validate_identifier(string $identifier): string
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $identifier)) {
            throw new InvalidArgumentException('Invalid identifier supplied.');
        }

        return $identifier;
    }
}

function getData(string $table): array
{
    global $con;

    af_validate_identifier($table);

    try {
        $stmt = $con->query("SELECT * FROM {$table}");
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (PDOException $e) {
        error_log('[getData] ' . $e->getMessage());
        return [];
    }
}

if (!function_exists('getByID')) {
    function getByID(string $table, $id)
    {
        global $con;

        af_validate_identifier($table);

        try {
            $stmt = $con->prepare("SELECT * FROM {$table} WHERE id = :id LIMIT 1");
            $stmt->execute(['id' => $id]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            error_log('[getByID] ' . $e->getMessage());
            return null;
        }
    }
}

if (!function_exists('getCartItemsByUserId')) {
    function getCartItemsByUserId($userId): array
    {
        global $con;

        try {
            $stmt = $con->prepare('SELECT * FROM cart_items WHERE user_id = :user_id');
            $stmt->execute(['user_id' => $userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('[getCartItemsByUserId] ' . $e->getMessage());
            return [];
        }
    }
}

if (!function_exists('getUserDetails')) {
    function getUserDetails($userId)
    {
        global $con;

        try {
            $stmt = $con->prepare('SELECT * FROM users WHERE user_id = :user_id LIMIT 1');
            $stmt->execute(['user_id' => $userId]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            error_log('[getUserDetails] ' . $e->getMessage());
            return null;
        }
    }
}

if (!function_exists('getProductsByOrderId')) {
    function getProductsByOrderId(string $table, $order_id): array
    {
        global $con;

        af_validate_identifier($table);

        try {
            $stmt = $con->prepare("SELECT * FROM {$table} WHERE order_id = :order_id");
            $stmt->execute(['order_id' => $order_id]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('[getProductsByOrderId] ' . $e->getMessage());
            return [];
        }

        $products = [];

        foreach ($rows as $row) {
            try {
                $productStmt = $con->prepare('SELECT * FROM product WHERE id = :product_id LIMIT 1');
                $productStmt->execute(['product_id' => $row['product_id']]);
                $product = $productStmt->fetch(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                error_log('[getProductsByOrderId] fetch product ' . $e->getMessage());
                $product = false;
            }

            if (!$product) {
                $products[] = [
                    'product_id' => null,
                    'product_name' => 'Product not available',
                    'product_image' => 'placeholder.jpg',
                    'quantity' => $row['quantity'],
                    'price' => $row['price'],
                ];
                continue;
            }

            $products[] = [
                'product_id' => $product['id'],
                'product_name' => $product['name'],
                'product_image' => $product['image'],
                'quantity' => $row['quantity'],
                'price' => $row['price'],
            ];
        }

        return $products;
    }
}

if (!function_exists('getFirstProductByOrderId')) {
    function getFirstProductByOrderId($orderId)
    {
        global $con;

        try {
            $stmt = $con->prepare('SELECT * FROM order_items WHERE order_id = :order_id LIMIT 1');
            $stmt->execute(['order_id' => $orderId]);
            $item = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('[getFirstProductByOrderId] ' . $e->getMessage());
            return null;
        }

        if (!$item || empty($item['product_id'])) {
            return null;
        }

        try {
            $productStmt = $con->prepare('SELECT name FROM product WHERE id = :product_id LIMIT 1');
            $productStmt->execute(['product_id' => $item['product_id']]);
            $product = $productStmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('[getFirstProductByOrderId] fetch product ' . $e->getMessage());
            return null;
        }

        return $product ? ['product_name' => $product['name']] : null;
    }
}

function getOrderData(string $table, string $timestamp_column = 'order_at'): array
{
    global $con;

    af_validate_identifier($table);
    af_validate_identifier($timestamp_column);

    try {
        $stmt = $con->query("SELECT * FROM {$table} ORDER BY {$timestamp_column} DESC");
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (PDOException $e) {
        error_log('[getOrderData] ' . $e->getMessage());
        return [];
    }
}

if (!function_exists('formatDate')) {
    function formatDate($date)
    {
        $timestamp = strtotime($date);
        if ($timestamp === false) {
            return $date;
        }

        $formattedDate = date('F j, Y', $timestamp);
        $formattedTime = date('g:i a', $timestamp);

        return $formattedDate . '<br> ' . $formattedTime;
    }
}

if (!function_exists('af_format_local_datetime')) {
    function af_format_local_datetime(?string $timestamp, string $targetTz = 'Asia/Manila', string $sourceTz = 'UTC', string $format = 'M d, Y h:i A'): string
    {
        if (!$timestamp) {
            return '—';
        }

        try {
            $source = new DateTimeZone($sourceTz);
            $dt = new DateTimeImmutable($timestamp, $source);
            $dest = new DateTimeZone($targetTz);
            $dt = $dt->setTimezone($dest);
            return $dt->format($format);
        } catch (Exception $e) {
            error_log('[af_format_local_datetime] ' . $e->getMessage());
            return '—';
        }
    }
}

function getOrderTime(string $table, ?string $status = null, string $timestamp_column = 'order_at'): array
{
    global $con;

    af_validate_identifier($table);
    af_validate_identifier($timestamp_column);

    $recentSql = "SELECT * FROM {$table} WHERE DATE({$timestamp_column}) = CURRENT_DATE";
    $pastSql = "SELECT * FROM {$table} WHERE DATE({$timestamp_column}) < CURRENT_DATE";

    $recentParams = [];
    $pastParams = [];

    if ($status !== null) {
        $recentSql .= ' AND status = :status';
        $pastSql .= ' AND status = :status';
        $recentParams['status'] = $status;
        $pastParams['status'] = $status;
    }

    $recentSql .= " ORDER BY {$timestamp_column} DESC";
    $pastSql .= " ORDER BY {$timestamp_column} DESC";

    $recentOrders = [];
    $pastOrders = [];

    try {
        $recentStmt = $con->prepare($recentSql);
        $recentStmt->execute($recentParams);
        $recentOrders = $recentStmt->fetchAll(PDO::FETCH_ASSOC);

        $pastStmt = $con->prepare($pastSql);
        $pastStmt->execute($pastParams);
        $pastOrders = $pastStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('[getOrderTime] ' . $e->getMessage());
    }

    return [
        'recentOrders' => $recentOrders,
        'pastOrders' => $pastOrders,
    ];
}

?>