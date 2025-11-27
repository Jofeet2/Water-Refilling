<?php
ob_start(); // Start output buffering
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/dbconnect.php';
require_once __DIR__ . '/myAlerts.php';

// Load Composer's autoloader
require '../vendor/autoload.php';
require_once __DIR__ . '/mailerHelper.php';

// Import PHPMailer classes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

function getItemsCart($userId) {
    global $con; 

    $query = "SELECT * FROM cart_items WHERE user_id = :user_id";
    $stmt = $con->prepare($query);
    $stmt->execute(['user_id' => $userId]);

    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return !empty($items) ? $items : false;
}

if(isset($_POST['cartBtn'])) {
    if(!isset($_SESSION['user_id'])) {
        $_SESSION['error'] = "Please log in to add items to your cart!";
        header('Location: ../homepage.php');
        exit;
    }

    $userId = (int)$_SESSION['user_id'];
    $productId = isset($_POST['selectedProduct']) ? (int)$_POST['selectedProduct'] : null;
    $categoryId = null;

    if (!empty($_POST['selectedCategory'])) {
        $categoryId = (int)$_POST['selectedCategory'];
    } elseif ($productId) {
        // Fallback for older forms that still submit per-product category radios
        $categoryKey = 'selectedCategory_' . $productId;
        if (!empty($_POST[$categoryKey])) {
            $categoryId = (int)$_POST[$categoryKey];
        }
    }

    $quantity = isset($_POST['selectedQuantity']) ? max(1, (int)$_POST['selectedQuantity']) : 1;

    if(empty($productId) || empty($categoryId)) {
        $_SESSION['error'] = "Please select both a product and category option!";
        header('Location: ../order.php');
        exit;
    }

    try {
        $stockStmt = $con->prepare("SELECT quantity FROM product WHERE id = :product_id LIMIT 1");
        $stockStmt->execute(['product_id' => $productId]);
        $stockRow = $stockStmt->fetch(PDO::FETCH_ASSOC);

        if(!$stockRow) {
            $_SESSION['error'] = "Product not found!";
            header('Location: ../order.php');
            exit;
        }

        if($quantity > (int)$stockRow['quantity']) {
            $_SESSION['error'] = "Requested quantity exceeds available stock!";
            header('Location: ../order.php');
            exit;
        }

        $checkStmt = $con->prepare("SELECT id FROM cart_items WHERE user_id = :user_id AND product_id = :product_id AND category_id = :category_id");
        $checkStmt->execute([
            'user_id' => $userId,
            'product_id' => $productId,
            'category_id' => $categoryId
        ]);

        if($checkStmt->fetchColumn()) {
            $_SESSION['error'] = "This item is already in your cart!";
            header('Location: ../order.php');
            exit;
        }

        $productStmt = $con->prepare("SELECT name, image, selling_price FROM product WHERE id = :product_id LIMIT 1");
        $productStmt->execute(['product_id' => $productId]);
        $product = $productStmt->fetch(PDO::FETCH_ASSOC);

        $categoryStmt = $con->prepare("SELECT name, additional_price FROM categories WHERE id = :category_id LIMIT 1");
        $categoryStmt->execute(['category_id' => $categoryId]);
        $category = $categoryStmt->fetch(PDO::FETCH_ASSOC);

        if(!$product || !$category) {
            $_SESSION['error'] = "Invalid product or category selection!";
            header('Location: ../order.php');
            exit;
        }

        $insertStmt = $con->prepare("INSERT INTO cart_items 
            (user_id, product_id, product_name, product_image, selling_price, 
             category_id, category_name, additional_price, quantity) 
            VALUES (:user_id, :product_id, :product_name, :product_image, :selling_price, :category_id, :category_name, :additional_price, :quantity)");

        $insertStmt->execute([
            'user_id' => $userId,
            'product_id' => $productId,
            'product_name' => $product['name'],
            'product_image' => $product['image'],
            'selling_price' => $product['selling_price'],
            'category_id' => $categoryId,
            'category_name' => $category['name'],
            'additional_price' => $category['additional_price'],
            'quantity' => $quantity
        ]);

        $updateStmt = $con->prepare("UPDATE product SET quantity = quantity - :quantity WHERE id = :product_id");
        $updateStmt->execute([
            'quantity' => $quantity,
            'product_id' => $productId
        ]);

        $_SESSION['success'] = "Item added to cart successfully!";
        header('Location: ../cart.php');
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error adding item to cart: " . $e->getMessage();
        header('Location: ../order.php');
        exit;
    }
} else if(isset($_POST['deleteOrderBtn'])){
    $cartIds = [];
    foreach($_POST as $key => $value) {
        if (strpos($key, 'cart_id') === 0) {
            $cartId = filter_var($value, FILTER_VALIDATE_INT);
            if ($cartId) {
                $cartIds[] = $cartId;
            }
        }
    }

    if (empty($cartIds)) {
        $_SESSION['message'] = "No cart items selected.";
        header('Location: ../cart.php');
        exit;
    }

    try {
        $con->beginTransaction();

        $updateProductQuantities = "UPDATE product AS p
            SET quantity = p.quantity + ci.quantity
            FROM cart_items AS ci
            WHERE p.id = ci.product_id AND ci.id = :cart_id";
        $updateStmt = $con->prepare($updateProductQuantities);

        $deleteStmt = $con->prepare("DELETE FROM cart_items WHERE id = :cart_id");

        foreach ($cartIds as $cartId) {
            $updateStmt->execute(['cart_id' => $cartId]);

            if ($updateStmt->rowCount() === 0) {
                throw new RuntimeException('Cart item not found');
            }

            $deleteStmt->execute(['cart_id' => $cartId]);
        }

        $con->commit();
        $_SESSION['success'] = "✔ Cart Item Deleted Successfully";
    } catch (Throwable $e) {
        if ($con->inTransaction()) {
            $con->rollBack();
        }
        $_SESSION['message'] = "Something went wrong while deleting the cart item.";
    }

    header('Location: ../cart.php');
    exit;
} else if(isset($_POST['placeOrderBtn'])) {
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['error'] = "Please log in to place an order!";
        header('Location: ../homepage.php');
        exit;
    }

    $userId = (int)$_SESSION['user_id'];
    $subtotal = isset($_POST['subtotal']) ? (float)$_POST['subtotal'] : 0;
    $additionalFee = isset($_POST['additional_fee']) ? (float)$_POST['additional_fee'] : 0;
    $grandTotal = isset($_POST['grandtotal']) ? (float)$_POST['grandtotal'] : 0;
    $status = 'Ongoing';

    try {
        $con->beginTransaction();

        $insertOrderQuery = "INSERT INTO orders (user_id, status, subtotal, additional_fee, grand_total) VALUES (:user_id, :status, :subtotal, :additional_fee, :grand_total) RETURNING id";
        $orderStmt = $con->prepare($insertOrderQuery);
        $orderStmt->execute([
            'user_id' => $userId,
            'status' => $status,
            'subtotal' => $subtotal,
            'additional_fee' => $additionalFee,
            'grand_total' => $grandTotal
        ]);

        $orderId = $orderStmt->fetchColumn();

        if (!$orderId) {
            throw new RuntimeException('Unable to create order');
        }

        $_SESSION['order_id'] = $orderId;
        $_SESSION['subtotal'] = $subtotal;
        $_SESSION['additional_fee'] = $additionalFee;
        $_SESSION['grandtotal'] = $grandTotal;

        $cartItems = getItemsCart($userId);
        if (empty($cartItems)) {
            throw new RuntimeException('Your cart is empty.');
        }

        $orderItemStmt = $con->prepare("INSERT INTO order_items (order_id, product_id, quantity, price, total) VALUES (:order_id, :product_id, :quantity, :price, :total)");

        foreach ($cartItems as $cart) {
            $price = (float)$cart['selling_price'];
            $quantity = (int)$cart['quantity'];
            $total = $price * $quantity;

            $orderItemStmt->execute([
                'order_id' => $orderId,
                'product_id' => $cart['product_id'],
                'quantity' => $quantity,
                'price' => $price,
                'total' => $total
            ]);
        }

        $deleteCartStmt = $con->prepare("DELETE FROM cart_items WHERE user_id = :user_id");
        $deleteCartStmt->execute(['user_id' => $userId]);

        $con->commit();

        $userStmt = $con->prepare("SELECT email, name FROM users WHERE user_id = :user_id");
        $userStmt->execute(['user_id' => $userId]);
        $userData = $userStmt->fetch(PDO::FETCH_ASSOC);

        if (!$userData) {
            throw new RuntimeException('Unable to find user email for notification.');
        }

        $orderDetailsStmt = $con->prepare("SELECT o.id AS order_id, u.name AS user_name, u.phone, u.address, 
            o.order_at, o.status, o.subtotal, o.additional_fee, o.grand_total
            FROM orders o
            JOIN users u ON o.user_id = u.user_id
            WHERE o.id = :order_id");
        $orderDetailsStmt->execute(['order_id' => $orderId]);
        $order_data = $orderDetailsStmt->fetch(PDO::FETCH_ASSOC);

        $productsStmt = $con->prepare("SELECT p.name AS product_name, oi.quantity, oi.price, oi.total
            FROM order_items oi
            JOIN product p ON oi.product_id = p.id
            WHERE oi.order_id = :order_id");
        $productsStmt->execute(['order_id' => $orderId]);
        $products = $productsStmt->fetchAll(PDO::FETCH_ASSOC);

        $mail = new PHPMailer(true);

        try {
            configureDefaultMailer($mail);
            $identity = getDefaultMailerIdentity();
            $mail->setFrom($identity['email'], $identity['name']);
            $mail->addAddress($userData['email'], $userData['name']);
            $mail->isHTML(true);
            $mail->Subject = 'Order Confirmation #' . $orderId;
            $mail->Body = buildOrderEmail($order_data, $products, $userData['name'], $userData['email']);
            $mail->send();

            $_SESSION['success'] = "Order placed successfully! Confirmation sent to your email.";
        } catch (Exception $e) {
            $_SESSION['error'] = "Order placed but email failed: " . $e->getMessage();
        }

        header('Location: ../payment.php?id=' . $orderId);
        exit;
    } catch (Throwable $e) {
        if ($con->inTransaction()) {
            $con->rollBack();
        }

        $_SESSION['error'] = "Failed to place order: " . $e->getMessage();
        header('Location: ../cart.php');
        exit;
    }
} else if(isset($_POST['cancelOrderBtn'])){
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['error'] = "Please log in to cancel an order.";
        header('Location: ../homepage.php');
        exit;
    }

    $order_id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
    $userId = (int)$_SESSION['user_id'];
    $reason = trim($_POST['reason'] ?? '');

    try {
        $con->beginTransaction();

        $updateStmt = $con->prepare("UPDATE orders SET status = 'Cancelled' WHERE id = :order_id");
        $updateStmt->execute(['order_id' => $order_id]);

        if ($updateStmt->rowCount() === 0) {
            throw new RuntimeException('Order not found.');
        }

        $insertQuery = "INSERT INTO order_transac (order_id, user_id, user_name, phone, address, product_id, product_name, quantity, price, total, status, subtotal, additional_fee, grand_total, reason, order_at)
            SELECT
                o.id,
                u.user_id,
                u.name,
                u.phone,
                u.address,
                oi.product_id,
                p.name,
                oi.quantity,
                p.selling_price,
                (oi.quantity * p.selling_price),
                o.status,
                o.subtotal,
                o.additional_fee,
                o.grand_total,
                :reason,
                o.order_at
            FROM orders o
            JOIN order_items oi ON o.id = oi.order_id
            JOIN users u ON o.user_id = u.user_id
            JOIN product p ON oi.product_id = p.id
            WHERE o.id = :order_id";

        $insertStmt = $con->prepare($insertQuery);
        $insertStmt->execute([
            'order_id' => $order_id,
            'reason' => $reason
        ]);

        $updateProductStmt = $con->prepare("UPDATE product AS p
            SET quantity = p.quantity + oi.quantity
            FROM order_items AS oi
            WHERE p.id = oi.product_id AND oi.order_id = :order_id");
        $updateProductStmt->execute(['order_id' => $order_id]);

        $con->commit();
    } catch (Throwable $e) {
        if ($con->inTransaction()) {
            $con->rollBack();
        }

        $_SESSION['error'] = "Error cancelling order: " . $e->getMessage();
        header('Location: ../purchases.php');
        exit;
    }

    try {
        $emailStmt = $con->prepare("SELECT email FROM users WHERE user_id = :user_id");
        $emailStmt->execute(['user_id' => $userId]);
        $email = $emailStmt->fetchColumn();

        if (!$email) {
            throw new RuntimeException('Error retrieving email.');
        }

        $orderTransacStmt = $con->prepare("SELECT * FROM order_transac WHERE order_id = :order_id LIMIT 1");
        $orderTransacStmt->execute(['order_id' => $order_id]);
        $order_data = $orderTransacStmt->fetch(PDO::FETCH_ASSOC);

        if (!$order_data) {
            throw new RuntimeException("No order found with ID: $order_id");
        }

        $productsStmt = $con->prepare("SELECT product_name, quantity, price, total FROM order_transac WHERE order_id = :order_id");
        $productsStmt->execute(['order_id' => $order_id]);
        $products = $productsStmt->fetchAll(PDO::FETCH_ASSOC);

        $mail = new PHPMailer(true);
        try {
            configureDefaultMailer($mail);
            $identity = getDefaultMailerIdentity();
            $mail->setFrom($identity['email'], $identity['name']);
            $mail->addAddress($email, $order_data['user_name']);
            $mail->isHTML(true);
            $mail->Subject = 'Order Cancelled';
            $mail->Body = buildCancelEmail($order_data, $products, $order_data['user_name'], $email, $reason);
            
            $mail->send();

            $deleteOrderStmt = $con->prepare("DELETE FROM orders WHERE id = :order_id");
            $deleteOrderStmt->execute(['order_id' => $order_id]);

            $deleteItemsStmt = $con->prepare("DELETE FROM order_items WHERE order_id = :order_id");
            $deleteItemsStmt->execute(['order_id' => $order_id]);

            $_SESSION['success'] = "✔ Order cancelled successfully!";
        } catch (Exception $e) {
            $_SESSION['error'] = "Message could not be sent. Mailer Error: " . $e->getMessage();
            header('Location: ../purchases.php');
            exit;
        }

        header('Location: ../purchases.php');
        exit;
    } catch (Throwable $e) {
        $_SESSION['error'] = $e->getMessage();
        header('Location: ../purchases.php');
        exit;
    }
}

function buildOrderEmail($order, $products, $user_name, $email) {
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background-color: #3192D3; color: white; padding: 20px; text-align: center; }
            table { width: 100%; border-collapse: collapse; margin: 20px 0; }
            th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
            th { background-color: #f2f2f2; }
            .total-row { font-weight: bold; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>Order Confirmation</h1>
                <p>Order #' . $order['order_id'] . '</p>
            </div>
            
            <p>Hello ' . htmlspecialchars($user_name) . ',</p>
            <p>Thank you for your order! Here are your order details:</p>
            
            <h3>Order Summary</h3>
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Price</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>';
    
    foreach ($products as $product) {
        $html .= '
                    <tr>
                        <td>' . htmlspecialchars($product['product_name']) . '</td>
                        <td>' . $product['quantity'] . '</td>
                        <td>₱' . number_format($product['price'], 2) . '</td>
                        <td>₱' . number_format($product['total'], 2) . '</td>
                    </tr>';
    }
    
    $html .= '
                    <tr class="total-row">
                        <td colspan="3">Subtotal</td>
                        <td>₱' . number_format($order['subtotal'], 2) . '</td>
                    </tr>
                    <tr class="total-row">
                        <td colspan="3">Additional Fee</td>
                        <td>₱' . number_format($order['additional_fee'], 2) . '</td>
                    </tr>
                    <tr class="total-row">
                        <td colspan="3">Grand Total</td>
                        <td>₱' . number_format($order['grand_total'], 2) . '</td>
                    </tr>
                </tbody>
            </table>
            
            <h3>Delivery Information</h3>
            <p><strong>Name:</strong> ' . htmlspecialchars($order['user_name']) . '</p>
            <p><strong>Address:</strong> ' . htmlspecialchars($order['address']) . '</p>
            <p><strong>Phone:</strong> ' . htmlspecialchars($order['phone']) . '</p>
            <p><strong>Email:</strong> ' . htmlspecialchars($email) . '</p>
            
            <p>We will notify you when your order ships. If you have any questions, please contact us.</p>
            
            <p>Thank you for shopping with us!</p>
            <p><strong>Aquaflow Team</strong></p>
        </div>
    </body>
    </html>';
    
    return $html;
}

function buildCancelEmail($order, $products, $user_name, $email, $reason) {
    $html = '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Order Receipt</title>
        <style>
            body {
                font-family: Arial, sans-serif;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 20px;
            }
            table, th, td {
                border: 1px solid black;
            }
            th, td {
                padding: 10px;
                text-align: left;
            }
            th {
                background-color: #f2f2f2;
            }
            .receipt-container {
                max-width: 600px;
                margin: auto;
                padding: 20px;
                border: 1px solid #ccc;
            }
            .header {
                background-color: #D33131;
                color: white;
                text-align: center;
                padding: 10px;
                margin-bottom: 20px;
            }
            .billing-address {
                margin: 0;
                padding: 0;
                list-style-type: none;
            }
        </style>
    </head>
    <body>
        <div class="receipt-container">
            <div class="header">
                <h2>Order Cancelled: #' . $order['order_id'] . '</h2>
            </div>
            
            <p>Notification to let you know - you have<span style="font-weight:bold;"> CANCELLED </span>Order #' . $order['order_id'] . '.</p>
            <p>Please retain this cancellation information for your records.</p>

            <h3>[Order ID: #' . $order['order_id'] . '] (' . date('F j, Y \a\t g:i A', strtotime($order['order_at'])) . ')</h3>
            <h3>Reason of Cancellation: ' . htmlspecialchars($reason) . '</h3>
            <table>
                <thead>
                    <tr>
                        <th>Product Name</th>
                        <th>Quantity</th>
                        <th>Unit Price</th>
                        <th>Total Price</th>
                    </tr>
                </thead>
                <tbody>';

    foreach ($products as $product) {
        $html .= '
                <tr>
                    <td>' . htmlspecialchars($product['product_name']) . '</td>
                    <td>' . $product['quantity'] . '</td>
                    <td>₱' . number_format($product['price'], 2) . '</td>
                    <td>₱' . number_format($product['total'], 2) . '</td>
                </tr>';
    }

    $html .= '
                </tbody>
            </table>

            <h3>Order Summary:</h3>
            <table>
                <tr>
                    <th>Subtotal</th>
                    <td>₱' . number_format($order['subtotal'], 2) . '</td>
                </tr>
                <tr>
                    <th>Additional Fee</th>
                    <td>₱' . number_format($order['additional_fee'], 2) . '</td>
                </tr>
                <tr>
                    <th>Grand Total</th>
                    <td><strong>₱' . number_format($order['grand_total'], 2) . '</strong></td>
                </tr>
            </table>

            <h3>Billing Address:</h3>
            <ul class="billing-address"> 
                <li>' . htmlspecialchars($order['user_name']) . '</li>
                <li>' . htmlspecialchars($order['address']) . '</li>
                <li>' . htmlspecialchars($order['phone']) . '</li>
                <li>' . htmlspecialchars($email) . '</li>
            </ul>

            <p>Your order has been cancelled, if you think this is a mistake, please contact us immediately.</p>
        </div>
    </body>
    </html>';
    
    return $html;
}

?>