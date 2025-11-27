<?php
session_start();

// Check authentication
if (!isset($_SESSION['auth'])) {
    $_SESSION['message'] = "Please login first";
    header('Location: index.php');
    exit();
}

// INCLUDE NECESSARY FILES
include('includes/header.php');
include('includes/orderbar.php');
include('functions/userFunctions.php');

// GET USER ID FROM SESSION
$userId = $_SESSION['user_id'];

// FUNCTION TO GET ORDER DETAILS INCLUDING PRODUCT DETAILS
function getOrderDetaild(PDO $con, $order_id) {
    $query = "SELECT * FROM order_transac WHERE order_id = :order_id";

    try {
        $stmt = $con->prepare($query);
        $stmt->execute([':order_id' => $order_id]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!$rows) {
            return false;
        }

        $firstRow = $rows[0];
        $orderDetails = array(
            'order_transac_id' => $firstRow['order_transac_id'],
            'order_id' => $firstRow['order_id'],
            'subtotal' => $firstRow['subtotal'],
            'status' => $firstRow['status'],
            'additional_fee' => $firstRow['additional_fee'],
            'grand_total' => $firstRow['grand_total'],
            'user_name' => $firstRow['user_name'],
            'phone' => $firstRow['phone'],
            'address' => $firstRow['address'],
            'order_at' => $firstRow['order_at'],
        );

        $products = array_map(function ($row) {
            return array(
                'product_id' => $row['product_id'],
                'product_name' => $row['product_name'],
                'product_image' => $row['product_image'],
                'quantity' => $row['quantity'],
                'price' => $row['price'],
            );
        }, $rows);

        return array(
            'orderDetails' => $orderDetails,
            'products' => $products
        );
    } catch (PDOException $e) {
        error_log('Failed to fetch order details: ' . $e->getMessage());
        return false;
    }
}

// Initialize defaults for template
$orderDetails = null;
$products = array();
$orderError = '';

// Fetch order details from URL parameter
if (isset($_GET['id'])) {
    $order_id = (int) $_GET['id'];

    // Call getOrderDetaild to fetch order details including products
    $orderData = getOrderDetaild($con, $order_id);

    if ($orderData) {
        $orderDetails = $orderData['orderDetails'];
        $products = $orderData['products'];
    } else {
        $orderError = 'Order details not found.';
    }
} else {
    $orderError = 'Order ID not provided.';
}
?>

<!-- HTML Section for Payment Details -->
<section class="p-5 p-md-5 mt-4 text-sm-start" style="font-family: 'Poppins'">
    <div class="container">
        <div class="row">
            <div class="col-md-10">
                <h1 style="font-family: 'Suez One', sans-serif; color: #013D67;"><i class="fas fa-coins"></i> Payment Details</h1>
            </div>
        </div>

        <?php if ($orderDetails): ?>
            <div class="row">
                <div class="col-md-3 text-center">
                    <!-- Delivery Details Card -->
                    <div class="card shadow-sm rounded-3 p-2 mt-4">
                        <h4>Order ID #<?= $orderDetails['order_transac_id'] ?></h4>
                        <h6><?= formatDate($orderDetails['order_at']); ?></h6>
                    </div>
                    <div class="card shadow-sm rounded-3 p-3 mt-2">
                        <h4>Order Status</h4>
                        <div class="p-1">
                            <h6><?= $orderDetails['status'] ?></h6>
                        </div>
                    </div>
                    <div class="card shadow-sm rounded-3 p-3 mt-2">
                        <h5>Delivery Details</h5>
                        <div class="p-1">
                            <h6>Customer Name: <br><?= $orderDetails['user_name'] ?></h6>
                        </div>
                        <div class="p-1">
                            <h6>Contact Number: <br><?= $orderDetails['phone'] ?></h6>
                        </div>
                        <div class="p-1">
                            <h6>Address: <br><?= $orderDetails['address'] ?></h6>
                        </div>
                    </div>
                </div>
                <div class="col-md-9">
                    <!-- Order Summary Card -->
                    <div class="card shadow-sm rounded-3 p-3 mt-4 text-center">
                        <div class="row align-items-center">
                            <div class="col-6 col-md-2">
                                <h5>Quantity</h5>
                            </div>
                            <div class="col-6 col-md-4">
                                <h5>Items</h5>
                            </div>
                            <div class="col-md-3 d-none d-md-block">
                                <h5>Price</h5>
                            </div>
                            <div class="col-md-3 d-none d-md-block">
                                <h5>Total</h5>
                            </div>
                        </div>
                    </div>

                    <!-- Displaying Product Details -->
                    <?php foreach ($products as $product) { 
                        $itemTotal = $product['quantity'] * $product['price'];
                    ?>
                        <div class="card shadow-sm rounded-3 p-3 mt-2 text-center">
                            <div class="row align-items-center">
                                <div class="col-6 col-md-2">
                                    <h5><?= $product['quantity'] ?></h5>
                                </div>
                                <div class="col-6 col-md-2">
                                    <img src="uploads/<?= $product['product_image'] ?>" width="80px" alt="<?= $product['product_name'] ?>" class="rounded-3">
                                </div>
                                <div class="col-md-2 d-none d-md-block">
                                    <h5><?= $product['product_name'] ?></h5>
                                </div>
                                <div class="col-md-3 d-none d-md-block">
                                    <h5><?= $product['price'] ?></h5>
                                </div>
                                <div class="col-md-3 d-none d-md-block">
                                    <h5><span style="font-family: 'Poppins', sans-serif;">₱<?= $itemTotal ?>.00</span></h5>
                                </div>
                            </div>
                        </div>
                    <?php } ?>

                    <!-- Order Summary Card -->
                    <div class="card shadow-sm rounded-3 p-3 mt-2">
                        <h5>Order Summary</h5>
                        <!-- Display subtotal, additional fee, and grand total -->
                        <div class="row align-items-center justify-content-between">
                            <div class="col-6 col-md-6 text-start">
                                <h5>Subtotal:</h5>
                            </div>
                            <div class="col-6 col-md-6 text-end">
                                <h5><span style="font-family: 'Poppins', sans-serif;">₱<?= $orderDetails['subtotal'] ?>.00</span></h5>
                            </div>
                        </div>
                        <div class="row align-items-center justify-content-between">
                            <div class="col-6 col-md-6 text-start">
                                <h5>Additional Fee:</h5>
                            </div>
                            <div class="col-6 col-md-6 text-end">
                                <h5><span style="font-family: 'Poppins', sans-serif;">₱<?= $orderDetails['additional_fee'] ?>.00</span></h5>
                            </div>
                        </div>
                        <div class="row align-items-center justify-content-between">
                            <div class="col-6 col-md-6 text-start">
                                <h5>Grand Total:</h5>
                            </div>
                            <div class="col-6 col-md-6 text-end">
                                <h5><span style="font-family: 'Poppins', sans-serif;">₱<?= $orderDetails['grand_total'] ?>.00</span></h5>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="row">
                <div class="col-12">
                    <div class="alert alert-danger mt-4" role="alert">
                        <?= htmlspecialchars($orderError ?: 'Unable to load order details.', ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- FOOTER -->
<?php include('includes/footer.php'); ?>