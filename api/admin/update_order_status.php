<?php
declare(strict_types=1);

// Initialize error handling
ini_set('display_errors', 0);
error_reporting(0);
header('Content-Type: application/json');

try {
    // Validate request method first
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new RuntimeException('Invalid request method', 400);
    }

    // Validate content type
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') === false) {
        throw new RuntimeException('Invalid content type', 400);
    }

    // Get and validate input
    $jsonInput = file_get_contents('php://input');
    if ($jsonInput === false) {
        throw new RuntimeException('Failed to read input', 400);
    }

    $input = json_decode($jsonInput, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new RuntimeException('Invalid JSON: ' . json_last_error_msg(), 400);
    }

    // Validate required fields
    $required = ['order_id', 'status'];
    foreach ($required as $field) {
        if (!isset($input[$field]) || $input[$field] === '') {
            throw new RuntimeException("Missing required field: $field", 400);
        }
    }

    // Sanitize input
    $order_id = filter_var($input['order_id'], FILTER_VALIDATE_INT);
    $status = htmlspecialchars($input['status'], ENT_QUOTES, 'UTF-8');
    $action = htmlspecialchars($input['action'] ?? '', ENT_QUOTES, 'UTF-8');

    if (!$order_id || $order_id < 1) {
        throw new RuntimeException('Invalid order ID', 400);
    }

    // Database connection
    require '../config/dbconnect.php';
    
    // Start transaction
    mysqli_begin_transaction($con);

    // 1. Verify Order Exists
    $stmt = $con->prepare("SELECT status FROM orders WHERE id = ? FOR UPDATE");
    $stmt->bind_param('i', $order_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new RuntimeException("Order #$order_id not found", 404);
    }

    $currentStatus = $result->fetch_assoc()['status'];

    // 2. Validate Status Transition
    $validTransitions = [
        'Out for Delivery' => ['Completed', 'Cancelled'],
        // Add other status transitions as needed
    ];

    if (!isset($validTransitions[$currentStatus])) {
        throw new RuntimeException("Invalid current status: $currentStatus", 400);
    }

    if (!in_array($status, $validTransitions[$currentStatus])) {
        throw new RuntimeException("Cannot transition from $currentStatus to $status", 400);
    }

    // 3. Update Order Status
    $updateStmt = $con->prepare("UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?");
    $updateStmt->bind_param('si', $status, $order_id);
    if (!$updateStmt->execute()) {
        throw new RuntimeException("Failed to update order status: " . $con->error, 500);
    }

    // 4. Handle Delivery Completion
    if ($status === 'Completed' && $action === 'deliver') {
        // Archive order (example implementation)
        $con->query("START TRANSACTION");
        
        try {
            // Archive order
            $con->query("INSERT INTO order_archive SELECT * FROM orders WHERE id = $order_id");
            
            // Archive items
            $con->query("INSERT INTO order_items_archive SELECT * FROM order_items WHERE order_id = $order_id");
            
            // Delete originals
            $con->query("DELETE FROM order_items WHERE order_id = $order_id");
            $con->query("DELETE FROM orders WHERE id = $order_id");
            
            $con->query("COMMIT");
        } catch (Exception $e) {
            $con->query("ROLLBACK");
            throw new RuntimeException("Archive failed: " . $e->getMessage(), 500);
        }
    }

    // Commit main transaction
    mysqli_commit($con);

    // Successful response
    echo json_encode([
        'success' => true,
        'message' => "Order #$order_id updated successfully",
        'data' => [
            'new_status' => $status,
            'order_id' => $order_id
        ]
    ]);

} catch (Throwable $e) {
    // Handle all exceptions and errors
    http_response_code($e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'code' => $e->getCode()
    ]);
    exit;
}
?>