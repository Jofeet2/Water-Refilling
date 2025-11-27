<?php
session_start();
require_once __DIR__ . '/../config/dbconnect.php';
require_once __DIR__ . '/../functions/myAlerts.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

error_reporting(E_ALL);
ini_set('display_errors', '1');

if (!isset($con) || !($con instanceof PDO)) {
    throw new RuntimeException('Database connection not available.');
}

function redirect_with_message(string $path, string $type, string $message): void
{
    $_SESSION[$type] = $message;
    header("Location: {$path}");
    exit();
}

function handle_file_upload(string $fieldName, ?string $existing = null): array
{
    $uploadDir = __DIR__ . '/../uploads/';

    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        if ($existing !== null) {
            return [true, $existing];
        }
        return [false, null];
    }

    $file = $_FILES[$fieldName];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [false, null];
    }

    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) {
        return [false, null];
    }

    $filename = uniqid('af_', true) . '.' . $ext;
    $destination = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return [false, null];
    }

    if ($existing && file_exists($uploadDir . $existing)) {
        @unlink($uploadDir . $existing);
    }

    return [true, $filename];
}

function af_table_has_column(PDO $connection, string $table, string $column): bool
{
    static $cache = [];

    $lookupTable = strtolower($table);
    $lookupColumn = strtolower($column);
    $cacheKey = $lookupTable . '.' . $lookupColumn;

    if (array_key_exists($cacheKey, $cache)) {
        return $cache[$cacheKey];
    }

    try {
        $stmt = $connection->prepare(
            'SELECT 1 FROM information_schema.columns WHERE table_name = :table AND column_name = :column LIMIT 1'
        );
        $stmt->execute(['table' => $lookupTable, 'column' => $lookupColumn]);
        $cache[$cacheKey] = (bool) $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('[codes] Failed to detect column: ' . $e->getMessage());
        $cache[$cacheKey] = false;
    }

    return $cache[$cacheKey];
}

function af_fetch_order_snapshot(PDO $connection, int $orderId): ?array
{
    $sql = 'SELECT o.*, u.name AS user_name, u.email AS user_email, u.phone, u.address
            FROM orders o
            JOIN users u ON o.user_id = u.user_id
            WHERE o.id = :id FOR UPDATE';

    try {
        $stmt = $connection->prepare($sql);
        $stmt->execute(['id' => $orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        return $order ?: null;
    } catch (PDOException $e) {
        error_log('[codes] Failed to fetch order snapshot: ' . $e->getMessage());
        return null;
    }
}

function af_fetch_order_items(PDO $connection, int $orderId): array
{
    $sql = "SELECT oi.product_id, oi.quantity, oi.price, oi.total,
                   COALESCE(p.name, 'Product') AS product_name,
                   COALESCE(p.image, '') AS product_image
            FROM order_items oi
            LEFT JOIN product p ON p.id = oi.product_id
            WHERE oi.order_id = :order_id";

    try {
        $stmt = $connection->prepare($sql);
        $stmt->execute(['order_id' => $orderId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('[codes] Failed to fetch order items: ' . $e->getMessage());
        return [];
    }
}

function af_archive_order(PDO $connection, array $orderRow, array $items, string $status, ?string $reason = ''): void
{
    $connection->prepare('DELETE FROM order_transac WHERE order_id = :order_id')
        ->execute(['order_id' => $orderRow['id']]);

    $insertSql = 'INSERT INTO order_transac (
            order_id, user_id, user_name, phone, address,
            product_id, product_name, product_image, quantity, price, total,
            status, subtotal, additional_fee, grand_total, reason, order_at
        ) VALUES (
            :order_id, :user_id, :user_name, :phone, :address,
            :product_id, :product_name, :product_image, :quantity, :price, :total,
            :status, :subtotal, :additional_fee, :grand_total, :reason, :order_at
        )';

    $stmt = $connection->prepare($insertSql);

    foreach ($items as $item) {
        $stmt->execute([
            'order_id' => $orderRow['id'],
            'user_id' => $orderRow['user_id'],
            'user_name' => $orderRow['user_name'],
            'phone' => $orderRow['phone'],
            'address' => $orderRow['address'],
            'product_id' => $item['product_id'] ?? 0,
            'product_name' => $item['product_name'] ?? 'Product',
            'product_image' => $item['product_image'] ?? '',
            'quantity' => (int)($item['quantity'] ?? 0),
            'price' => (float)($item['price'] ?? 0),
            'total' => (float)($item['total'] ?? 0),
            'status' => $status,
            'subtotal' => (float)$orderRow['subtotal'],
            'additional_fee' => (float)$orderRow['additional_fee'],
            'grand_total' => (float)$orderRow['grand_total'],
            'reason' => $reason ?? '',
            'order_at' => $orderRow['order_at'],
        ]);
    }
}

function af_restock_products(PDO $connection, array $items): void
{
    if (empty($items)) {
        return;
    }

    $stmt = $connection->prepare('UPDATE product SET quantity = quantity + :quantity WHERE id = :product_id');

    foreach ($items as $item) {
        if (empty($item['product_id'])) {
            continue;
        }

        $stmt->execute([
            'quantity' => (int)($item['quantity'] ?? 0),
            'product_id' => (int)$item['product_id'],
        ]);
    }
}

function af_status_redirect(string $status): string
{
    return match ($status) {
        'Out for Delivery' => 'deliverOrder.php',
        'Completed' => 'completedOrders.php',
        'Cancelled' => 'cancelledOrders.php',
        default => 'orders.php',
    };
}

try {
    if (isset($_POST['addCateg_button'])) {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $additionalPrice = (float)($_POST['additional_price'] ?? 0);
        $status = isset($_POST['status']) ? 1 : 0;

        [$uploaded, $imageName] = handle_file_upload('image');
        if (!$uploaded || !$imageName) {
            throw new RuntimeException('Image upload failed.');
        }

        $stmt = $con->prepare(
            'INSERT INTO categories (name, description, additional_price, status, image)
             VALUES (:name, :description, :price, :status, :image)'
        );
        $stmt->execute([
            'name' => $name,
            'description' => $description,
            'price' => $additionalPrice,
            'status' => $status,
            'image' => $imageName,
        ]);

        redirect_with_message('category.php', 'success', '✔ Category added successfully!');
    }

    if (isset($_POST['editCateg_button'])) {
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $additionalPrice = (float)($_POST['additional_price'] ?? 0);
        $status = isset($_POST['status']) ? 1 : 0;
        $currentImage = $_POST['old_image'] ?? null;

        [$uploaded, $imageName] = handle_file_upload('image', $currentImage);
        if (!$uploaded) {
            throw new RuntimeException('Updating category image failed.');
        }

        $stmt = $con->prepare(
            'UPDATE categories SET name = :name, description = :description, additional_price = :price, status = :status, image = :image
             WHERE id = :id'
        );
        $stmt->execute([
            'name' => $name,
            'description' => $description,
            'price' => $additionalPrice,
            'status' => $status,
            'image' => $imageName,
            'id' => $categoryId,
        ]);

        redirect_with_message('category.php', 'success', '✔ Category updated successfully!');
    }

    if (isset($_POST['deleteCategory_button'])) {
        $categoryId = (int)($_POST['category_id'] ?? 0);

        $stmt = $con->prepare('SELECT image FROM categories WHERE id = :id');
        $stmt->execute(['id' => $categoryId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $con->prepare('DELETE FROM categories WHERE id = :id')->execute(['id' => $categoryId]);

        if ($row && !empty($row['image'])) {
            $path = __DIR__ . '/../uploads/' . $row['image'];
            if (file_exists($path)) {
                @unlink($path);
            }
        }

        redirect_with_message('category.php', 'success', '✔ Category deleted successfully!');
    }

    if (isset($_POST['addProduct_button'])) {
        $name = trim($_POST['name'] ?? '');
        $size = trim($_POST['size'] ?? '');
        $price = (float)($_POST['selling_price'] ?? 0);
        $quantity = (int)($_POST['quantity'] ?? 0);
        $status = isset($_POST['status']) ? 1 : 0;

        [$uploaded, $imageName] = handle_file_upload('image');
        if (!$uploaded || !$imageName) {
            throw new RuntimeException('Product image upload failed.');
        }

        $hasUpdatedAt = af_table_has_column($con, 'product', 'updated_at');
        $columns = 'name, size, selling_price, quantity, status, image';
        $values = ':name, :size, :price, :qty, :status, :image';

        if ($hasUpdatedAt) {
            $columns .= ', updated_at';
            $values .= ', NOW()';
        }

        $stmt = $con->prepare(sprintf('INSERT INTO product (%s) VALUES (%s)', $columns, $values));
        $stmt->execute([
            'name' => $name,
            'size' => $size,
            'price' => $price,
            'qty' => $quantity,
            'status' => $status,
            'image' => $imageName,
        ]);

        redirect_with_message('product.php', 'success', '✔ Product added successfully!');
    }

    if (isset($_POST['editProduct_button'])) {
        $productId = (int)($_POST['product_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $size = trim($_POST['size'] ?? '');
        $price = (float)($_POST['selling_price'] ?? 0);
        $quantity = (int)($_POST['quantity'] ?? 0);
        $status = isset($_POST['status']) ? 1 : 0;
        $currentImage = $_POST['old_image'] ?? null;

        [$uploaded, $imageName] = handle_file_upload('image', $currentImage);
        if (!$uploaded) {
            throw new RuntimeException('Product image update failed.');
        }

        $hasUpdatedAt = af_table_has_column($con, 'product', 'updated_at');
        $sql = 'UPDATE product SET name = :name, size = :size, selling_price = :price, quantity = :qty, status = :status, image = :image';
        if ($hasUpdatedAt) {
            $sql .= ', updated_at = NOW()';
        }
        $sql .= ' WHERE id = :id';

        $stmt = $con->prepare($sql);
        $stmt->execute([
            'name' => $name,
            'size' => $size,
            'price' => $price,
            'qty' => $quantity,
            'status' => $status,
            'image' => $imageName,
            'id' => $productId,
        ]);

        redirect_with_message('product.php', 'success', '✔ Product updated successfully!');
    }

    if (isset($_POST['deleteProduct_button'])) {
        $productId = (int)($_POST['product_id'] ?? 0);

        $stmt = $con->prepare('SELECT image FROM product WHERE id = :id');
        $stmt->execute(['id' => $productId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $con->prepare('DELETE FROM product WHERE id = :id')->execute(['id' => $productId]);

        if ($row && !empty($row['image'])) {
            $path = __DIR__ . '/../uploads/' . $row['image'];
            if (file_exists($path)) {
                @unlink($path);
            }
        }

        redirect_with_message('product.php', 'success', '✔ Product deleted successfully!');
    }

    if (isset($_POST['deleteOrder_button'])) {
        $orderId = (int)($_POST['order_id'] ?? 0);

        $con->beginTransaction();
        try {
            $con->prepare('DELETE FROM order_items WHERE order_id = :id')->execute(['id' => $orderId]);
            $con->prepare('DELETE FROM orders WHERE id = :id')->execute(['id' => $orderId]);
            $con->commit();
        } catch (Throwable $e) {
            $con->rollBack();
            throw $e;
        }

        redirect_with_message('orders.php', 'success', '✔ Order deleted successfully!');
    }

    if (isset($_POST['editOrderStatus'])) {
        $orderId = (int)($_POST['order_id'] ?? 0);
        $newStatus = trim($_POST['status'] ?? '');
        $reason = trim($_POST['reason'] ?? '');

        $allowedStatuses = ['Out for Delivery', 'Completed', 'Cancelled'];
        if ($orderId <= 0 || !in_array($newStatus, $allowedStatuses, true)) {
            redirect_with_message('orders.php', 'error', 'Invalid order update request.');
        }

        if ($newStatus === 'Cancelled' && ($reason === '' || $reason === 'Unknown')) {
            redirect_with_message('orders.php', 'error', 'Please select a cancellation reason.');
        }

        $statusRedirect = af_status_redirect($newStatus);
        $transitionMap = [
            'Ongoing' => ['Out for Delivery', 'Completed', 'Cancelled'],
            'Out for Delivery' => ['Completed', 'Cancelled'],
        ];

        try {
            $con->beginTransaction();

            $orderRow = af_fetch_order_snapshot($con, $orderId);
            if (!$orderRow) {
                throw new RuntimeException('Order not found.');
            }

            $currentStatus = $orderRow['status'] ?? '';
            $permittedTargets = $transitionMap[$currentStatus] ?? [];
            if (!in_array($newStatus, $permittedTargets, true)) {
                throw new RuntimeException("Cannot transition from {$currentStatus} to {$newStatus}.");
            }

            $updateStmt = $con->prepare('UPDATE orders SET status = :status WHERE id = :id');
            $updateStmt->execute(['status' => $newStatus, 'id' => $orderId]);

            if (in_array($newStatus, ['Completed', 'Cancelled'], true)) {
                $items = af_fetch_order_items($con, $orderId);
                if (empty($items)) {
                    throw new RuntimeException('Order has no items to archive.');
                }

                $archiveReason = $newStatus === 'Cancelled' ? $reason : '';
                af_archive_order($con, $orderRow, $items, $newStatus, $archiveReason);

                if ($newStatus === 'Cancelled') {
                    af_restock_products($con, $items);
                }
            }

            $con->commit();
            $message = "✔ Order status updated to {$newStatus}.";
            redirect_with_message($statusRedirect, 'success', $message);
        } catch (Throwable $e) {
            if ($con->inTransaction()) {
                $con->rollBack();
            }
            error_log('[codes] Failed to update order status: ' . $e->getMessage());
            redirect_with_message('orders.php', 'error', 'Failed to update order: ' . $e->getMessage());
        }
    }

    if (isset($_POST['deleteCompleteTransacOrder_button']) || isset($_POST['deleteCancelledTransacOrder_button'])) {
        $orderTransacId = (int)($_POST['order_transac_id'] ?? 0);
        $con->prepare('DELETE FROM order_transac WHERE order_transac_id = :id')->execute(['id' => $orderTransacId]);

        $path = isset($_POST['deleteCompleteTransacOrder_button']) ? 'completedOrders.php' : 'cancelledOrders.php';
        redirect_with_message($path, 'success', '✔ Order transaction deleted successfully!');
    }

    if (isset($_POST['updateRole'])) {
        $userId = (int)($_POST['user_id'] ?? 0);
        $role = (int)($_POST['user_role'] ?? 0);
        $con->prepare('UPDATE users SET role = :role WHERE user_id = :id')->execute(['role' => $role, 'id' => $userId]);
        redirect_with_message('users.php', 'success', '✔ User role updated successfully!');
    }

    if (isset($_POST['deleteUser_button'])) {
        $userId = (int)($_POST['user_id'] ?? 0);
        $con->prepare('DELETE FROM users WHERE user_id = :id')->execute(['id' => $userId]);
        redirect_with_message('users.php', 'success', '✔ User deleted successfully!');
    }

    if (isset($_POST['addInventory_button'])) {
        $name = trim($_POST['name'] ?? '');
        $size = trim($_POST['size'] ?? '');
        $price = (float)($_POST['selling_price'] ?? 0);
        $quantity = (int)($_POST['quantity'] ?? 0);
        $status = isset($_POST['status']) ? 1 : 0;

        [$uploaded, $imageName] = handle_file_upload('image');
        if (!$uploaded || !$imageName) {
            throw new RuntimeException('Inventory image upload failed.');
        }

        $stmt = $con->prepare('INSERT INTO product (name, size, selling_price, image, quantity, status) VALUES (:name, :size, :price, :image, :qty, :status)');
        $stmt->execute([
            'name' => $name,
            'size' => $size,
            'price' => $price,
            'image' => $imageName,
            'qty' => $quantity,
            'status' => $status,
        ]);

        redirect_with_message('inventory.php', 'success', '✔ Product added successfully');
    }

    redirect_with_message('dashboard.php', 'error', 'Unhandled action.');
} catch (Throwable $e) {
    error_log('[codes.php] ' . $e->getMessage());
    redirect_with_message('dashboard.php', 'error', 'Request failed: ' . $e->getMessage());
}

?>


