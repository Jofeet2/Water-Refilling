<?php
    include('config/dbconnect.php');

    // FUNCTION TO GET ALL ACTIVE RECORDS FROM A SPECIFIED TABLE
    function getAllActive($table){ 
        global $con; 
        $stmt = $con->prepare("SELECT * FROM $table WHERE status = '1'");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // FUNCTION TO GET CART ITEMS BY USER ID
    function getCartItemsByUserId($userId) {
        global $con; 
    
        // QUERY TO SELECT CART ITEMS FOR A SPECIFIC USER
        $query = "SELECT * FROM cart_items WHERE user_id = :user_id";
        $stmt = $con->prepare($query);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    

    // FUNCTION TO GET RECORD BY ID FROM A SPECIFIED TABLE
    function getByID($table, $id){ 
        global $con; 
        $query = "SELECT * FROM $table WHERE id = :id"; 
        $stmt = $con->prepare($query);
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result) {
            return $result;
        }

        echo "No records found for ID: $id";
        return false;
    }

    // FUNCTION TO GET ORDER ITEMS BY USER I

    function getActiveCartItemsByUserId($userId, $con) {
        $query = "SELECT ci.*, p.id AS product_id, p.name AS product_name, c.id AS category_id, c.name AS category_name 
                  FROM cart_items ci
                  LEFT JOIN product p ON ci.id = p.id
                  LEFT JOIN categories c ON p.id = c.id
                  WHERE ci.user_id = ?";
        $statement = $con->prepare($query);
        $statement->execute([$userId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
    
    function isProductActive($productId, $categoryId, $con) {
    $product_query = "SELECT COUNT(*) FROM product WHERE id = :product_id LIMIT 1";
    $category_query = "SELECT COUNT(*) FROM categories WHERE id = :category_id LIMIT 1";

    $stmt_product = $con->prepare($product_query);
    $stmt_product->execute(['product_id' => $productId]);
    $productIsActive = $stmt_product->fetchColumn() > 0;

    $stmt_category = $con->prepare($category_query);
    $stmt_category->execute(['category_id' => $categoryId]);
    $categoryIsActive = $stmt_category->fetchColumn() > 0;

    return $productIsActive && $categoryIsActive;
    }

function getAllActiveProducts($con) { 
    $query = "SELECT * FROM product WHERE status='1'"; 
    $stmt = $con->query($query);
    return $stmt->fetchAll(PDO::FETCH_ASSOC); 
}

// Function to update product status to unavailable
function updateProductStatus($productId, $con) {

    global $con;
    $query = "UPDATE product SET status = '0' WHERE id = ?";
    $stmt = $con->prepare($query);
    $stmt->execute([$productId]);
}
function getOrderDetails($con, $order_id) {
    // Prepare the SQL query
    $query = "SELECT * FROM orders WHERE id = ?";
    $stmt = $con->prepare($query);

    // Bind parameters and execute the statement
    $stmt->execute([$order_id]);

    // Get result
    $orderResult = $stmt->fetch(PDO::FETCH_ASSOC);

    // Check if the query executed successfully
    if ($orderResult) {
        // Fetch the order details
        $orderDetails = $orderResult;

        // Extract the required fields
        $orderId = $orderDetails['id'];
        $orderStatus = $orderDetails['status'];
        $orderSubTotal = $orderDetails['subtotal'];
        $orderAddFee = $orderDetails['additional_fee'];
        $orderGrandTotal = $orderDetails['grand_total'];
        $order_at = $orderDetails['order_at'];
        $orderUpdatedAt = $orderDetails['updated_at'] ?? $order_at;
    } else {
        // If no results found, set default values
        $orderId = "Not available";
        $orderStatus = "Not available";
        $orderSubTotal = "Not available";
        $orderAddFee = "Not available";
        $orderGrandTotal = "Not available";
        $order_at = "Not available";
        $orderUpdatedAt = "Not available";
    }

    // Return all variables as an associative array
    return array(
        'orderId' => $orderId,
        'orderStatus' => $orderStatus,
        'orderSubTotal' => $orderSubTotal,
        'orderAddFee' => $orderAddFee,
        'orderGrandTotal' => $orderGrandTotal,
        'order_at' => $order_at,
        'orderUpdatedAt' => $orderUpdatedAt
    );
}

// Function to fetch products based on order ID from the database
function getProductsByOrderId($table, $order_id) {
    global $con;

    $products = [];

    $statement = $con->prepare("SELECT * FROM $table WHERE order_id = ?");
    $statement->execute([$order_id]);
    $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $row) {
        $product_statement = $con->prepare("SELECT * FROM product WHERE id = ? LIMIT 1");
        $product_statement->execute([$row['product_id']]);
        $product = $product_statement->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            $products[] = [
                'product_id' => null,
                'product_name' => 'Product not available',
                'product_image' => 'placeholder.jpg',
                'quantity' => $row['quantity'],
                'price' => $row['price']
            ];
            continue;
        }

        $products[] = [
            'product_id' => $product['id'],
            'product_name' => $product['name'],
            'product_image' => $product['image'],
            'quantity' => $row['quantity'],
            'price' => $row['price']
        ];
    }

    return $products;
}

function getFirstProductByOrderId($orderId) {
    global $con;

    $statement = $con->prepare("SELECT * FROM order_items WHERE order_id = ? LIMIT 1");
    $statement->execute([$orderId]);
    $row = $statement->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        return null;
    }

    $product_statement = $con->prepare("SELECT name FROM product WHERE id = ? LIMIT 1");
    $product_statement->execute([$row['product_id']]);
    $product = $product_statement->fetch(PDO::FETCH_ASSOC);

    return $product ? ['product_name' => $product['name']] : null;
}

function getUserDetails($userId) {
    global $con;

    $stmt = $con->prepare("SELECT * FROM users WHERE user_id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $userDetails = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($userDetails) {
        return $userDetails;
    }

    echo "No user details found for user ID: $userId";
    return false;
}

function formatDate($date) {
    // Convert date string to a Unix timestamp
    $timestamp = strtotime($date);
    
    // Format the timestamp into desired date format
    $formattedDate = date('F j, Y', $timestamp);
    $formattedTime = date('g:i a', $timestamp);
    
    // Return formatted date and time with a line break in between
    return $formattedDate . "<br> " . $formattedTime;
}