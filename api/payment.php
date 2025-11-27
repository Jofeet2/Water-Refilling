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
include('functions/statusHelper.php');

// GET USER ID FROM SESSION
$userId = $_SESSION['user_id'];

// Reconnect to the database if necessary
if (mysqli_connect_errno()) {
    include('config/dbconnect.php'); // Assuming dbconnect.php contains the connection code
}

$userDetails = getUserDetails($userId);

if ($userDetails) {
    // Fetch order details from session
    if (isset($_GET['id'])) {
        $order_id = $_GET['id'];

        // Call getOrderDetails to fetch order details
        $orderDetails = getOrderDetails($con, $order_id);
        $orderStatus = $orderDetails['orderStatus'];
        $order_at = $orderDetails['order_at'];
        $subtotal = $orderDetails['orderSubTotal'];
        $additional_fee = $orderDetails['orderAddFee'];
        $grandtotal = $orderDetails['orderGrandTotal'];
        $orderUpdatedAt = $orderDetails['orderUpdatedAt'];

        $normalizedStatus = normalize_order_status($orderStatus);
        $progressMeta = get_tracking_progress_meta($normalizedStatus);
        $trackingSteps = $progressMeta['steps'];
        $currentStepIndex = $progressMeta['step_index'];
        $progressWidth = $progressMeta['percent'];
        $progressClass = $progressMeta['class'];

    $orderPlacedIso = (!empty($order_at) && $order_at !== 'Not available') ? date(DATE_ATOM, strtotime($order_at)) : null;
    $orderUpdatedIso = (!empty($orderUpdatedAt) && $orderUpdatedAt !== 'Not available') ? date(DATE_ATOM, strtotime($orderUpdatedAt)) : $orderPlacedIso;
    $orderUpdatedDisplay = (!empty($orderUpdatedAt) && $orderUpdatedAt !== 'Not available') ? date('F j, Y g:i A', strtotime($orderUpdatedAt)) : null;
?>

<!-- HTML Section for Payment Details -->
<style>
.order-tracking-card .tracking-progress .progress {
    height: 18px;
    background-color: #e9ecef;
}

.order-tracking-card .progress-steps {
    display: flex;
    gap: 0.75rem;
    justify-content: space-between;
    flex-wrap: wrap;
}

.order-tracking-card .progress-step {
    flex: 1 1 110px;
    min-width: 100px;
    text-align: center;
}

.order-tracking-card .progress-step .step-icon {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    border: 2px solid #d9d9d9;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    margin-bottom: 0.35rem;
    color: #6c757d;
    background: #fff;
}

.order-tracking-card .progress-step .step-label {
    display: block;
    font-size: 0.95rem;
    font-weight: 600;
    color: #013D67;
}

.order-tracking-card .progress-step.active .step-icon {
    border-color: #3192D3;
    background: #3192D3;
    color: #fff;
}

.order-tracking-card .progress-step.completed .step-icon {
    border-color: #2EB872;
    background: #2EB872;
    color: #fff;
}

.order-tracking-card .tracking-map {
    width: 100%;
    min-height: 260px;
    border-radius: 12px;
    border: 1px solid #e3f2fd;
}

.order-tracking-card .tracking-estimate h5 {
    font-weight: 600;
    color: #013D67;
}

.delivery-truck-icon {
    background: transparent;
    border: none;
}

.delivery-truck-icon .truck-marker {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: #fff;
    border: 3px solid #0d6efd;
    color: #0d6efd;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    box-shadow: 0 6px 15px rgba(13, 110, 253, 0.2);
}

@media (max-width: 576px) {
    .order-tracking-card .progress-step {
        flex: 1 1 45%;
    }

    .order-tracking-card .progress-step .step-icon {
        width: 40px;
        height: 40px;
        font-size: 1rem;
    }
}
</style>
<section class="p-5 p-md-5 mt-4 text-sm-start" style="font-family: 'Poppins'">
    <div class="container">
        <div class="row">
            <div class="col-md-10">
                <h1 style="font-family: 'Suez One', sans-serif; color: #013D67;"><i class="fas fa-coins"></i> Payment Details</h1>
            </div>
        </div>
        <div class="row">
            <div class="col-md-3 text-center">
                <!-- Delivery Details Card -->
                <div class="card shadow-sm rounded-3 p-2 mt-4">
                    <h4>Order ID #<?= $order_id ?></h4>
                    <h6><?= formatDate($order_at) ?></h6>
                </div>
                <div class="card shadow-sm rounded-3 p-3 mt-2">
                    <h4>Order Status</h4>
                    <div class="p-1">
                        <h6 class="mb-0" data-role="tracking-status-label"><?= $normalizedStatus ?></h6>
                        <?php if ($normalizedStatus !== $orderStatus): ?>
                            <small class="text-muted d-block">System status: <?= $orderStatus ?></small>
                        <?php endif; ?>
                        <?php if ($orderUpdatedDisplay): ?>
                            <small class="text-muted d-block" data-role="tracking-updated">Updated <?= $orderUpdatedDisplay ?></small>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card shadow-sm rounded-3 p-3 mt-2">
                    <h5>Order Summary</h5>
                    <div class="row align-items-center justify-content-between">
                        <div class="col-6 text-start">
                            <h6>Subtotal:</h6>
                        </div>
                        <div class="col-6 text-end">
                            <h6><span style="font-family: 'Poppins', sans-serif;">₱<?= $subtotal ?>.00</span></h6>
                        </div>
                    </div>
                    <div class="row align-items-center justify-content-between">
                        <div class="col-6 text-start">
                            <h6>Additional Fee:</h6>
                        </div>
                        <div class="col-6 text-end">
                            <h6><span style="font-family: 'Poppins', sans-serif;">₱<?= $additional_fee ?>.00</span></h6>
                        </div>
                    </div>
                    <div class="row align-items-center justify-content-between">
                        <div class="col-6 text-start">
                            <h6>Grand Total:</h6>
                        </div>
                        <div class="col-6 text-end">
                            <h6><span style="font-family: 'Poppins', sans-serif;">₱<?= $grandtotal ?>.00</span></h6>
                        </div>
                    </div>
                </div>
                <div class="card shadow-sm rounded-3 p-3 mt-2">
                    <h5>Delivery Details</h5>
                    <div class="p-1">
                        <h6>Customer Name: <br><?= $userDetails['name'] ?></h6>
                    </div>
                    <div class="p-1">
                        <h6>Contact Number: <br><?= $userDetails['phone'] ?></h6>
                    </div>
                    <div class="p-1">
                        <h6>Address: <br><?= $userDetails['address'] ?></h6>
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

                <!-- Cart Items -->
                <?php
                $cartItems = getProductsByOrderId('order_items', $order_id);
                foreach ($cartItems as $cartItem) {
                    // Check if product exists
                    if (!isset($cartItem['product_id'])) {
                        ?>
                        <div class="card shadow-sm rounded-3 p-3 mt-2 text-center" style="font-family: 'Poppins'">
                            <span>Product not found</span>
                        </div>
                        <?php
                        continue; // Skip this iteration and proceed to the next item
                    }

                    $itemTotal = $cartItem['quantity'] * $cartItem['price'];
                ?>
                <div class="card shadow-sm rounded-3 p-3 mt-2 text-center">
                    <div class="row align-items-center">
                        <div class="col-6 col-md-2">
                            <h5><?= $cartItem['quantity'] ?></h5>
                        </div>
                        <div class="col-6 col-md-2">
                            <img src="uploads/<?= $cartItem['product_image'] ?>" width="80px" alt="<?= $cartItem['product_name'] ?>" class="rounded-3">
                        </div>
                        <div class="col-md-2 d-none d-md-block">
                            <h5><?= $cartItem['product_name'] ?></h5>
                        </div>
                        <div class="col-md-3 d-none d-md-block">
                            <h5><?= $cartItem['price'] ?></h5>
                        </div>
                        <div class="col-md-3 d-none d-md-block">
                            <h5><span style="font-family: 'Poppins', sans-serif;">₱<?= $itemTotal ?>.00</span></h5>
                        </div>
                    </div>
                </div>
            <?php } ?>

                <div class="card shadow-sm rounded-3 p-3 mt-3 order-tracking-card"
                     id="orderTrackingCard"
                     data-order-id="<?= $order_id ?>"
                     data-order-date="<?= htmlspecialchars($orderPlacedIso ?? '', ENT_QUOTES) ?>"
                     data-initial-status="<?= htmlspecialchars($orderStatus, ENT_QUOTES) ?>"
                     data-initial-normalized="<?= htmlspecialchars($normalizedStatus, ENT_QUOTES) ?>"
                     data-initial-updated="<?= htmlspecialchars($orderUpdatedIso ?? '', ENT_QUOTES) ?>">
                    <h4>Order Tracking</h4>
                    
                    <div class="tracking-progress mt-2">
                        <div class="progress">
                            <div class="progress-bar progress-bar-striped progress-bar-animated <?= $progressClass ?>"
                                 data-role="tracking-progress-bar"
                                 role="progressbar" style="width: <?= $progressWidth ?>%;"
                                 aria-valuenow="<?= $progressWidth ?>" aria-valuemin="0" aria-valuemax="100">
                                <?= $normalizedStatus ?>
                            </div>
                        </div>
                        <div class="progress-steps mt-3" id="trackingSteps">
                            <?php
                                $stepIcons = [
                                    'Preparing' => 'fas fa-box-open',
                                    'On the Way' => 'fas fa-truck',
                                    'Delivered' => 'fas fa-check-circle'
                                ];
                            ?>
                            <?php foreach ($trackingSteps as $index => $step): 
                                $stateClass = '';
                                if ($currentStepIndex >= 0) {
                                    if ($index < $currentStepIndex) {
                                        $stateClass = 'completed';
                                    } elseif ($index === $currentStepIndex) {
                                        $stateClass = 'active';
                                    }
                                }
                                $iconClass = $stepIcons[$step] ?? 'fas fa-circle';
                            ?>
                                <div class="progress-step <?= $stateClass ?>" data-role="tracking-step" data-step="<?= $step ?>">
                                    <span class="step-icon"><i class="<?= $iconClass ?>"></i></span>
                                    <span class="step-label"><?= $step ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <?php if ($normalizedStatus === 'Cancelled'): ?>
                        <div class="alert alert-danger mt-3 mb-0">
                            This order has been cancelled. Reach out to support if this is unexpected.
                        </div>
                    <?php endif; ?>

                    <div class="tracking-estimate mt-3">
                        <h5>Estimated Delivery:</h5>
                        <?php
                        $deliveryEstimate = 'We will update you soon.';
                        if ($normalizedStatus === 'Preparing') {
                            $deliveryEstimate = 'Within 24 hours';
                        } elseif ($normalizedStatus === 'On the Way') {
                            $deliveryEstimate = 'Within 2 hours';
                        } elseif ($normalizedStatus === 'Delivered' && !empty($order_at) && $order_at !== 'Not available') {
                            $deliveryEstimate = 'Delivered on ' . date('F j, Y', strtotime($order_at));
                        } elseif ($normalizedStatus === 'Cancelled') {
                            $deliveryEstimate = 'Order was cancelled';
                        }
                        ?>
                        <p class="mb-0" data-role="tracking-estimate"><?= $deliveryEstimate ?></p>
                    </div>

                    <div id="orderTrackingMap" class="tracking-map mt-3"></div>
                </div>
            </div>
        </div>
    </div>
    <script>
        window.orderTrackingConfig = {
            orderId: <?= (int) $order_id ?>,
            endpoint: 'order_status.php',
            pollInterval: 15000,
            steps: <?= json_encode($trackingSteps) ?>,
            orderDate: <?= $orderPlacedIso ? json_encode($orderPlacedIso) : 'null' ?>,
            initialStatus: <?= json_encode($orderStatus) ?>,
            normalizedStatus: <?= json_encode($normalizedStatus) ?>,
            updatedAt: <?= $orderUpdatedIso ? json_encode($orderUpdatedIso) : 'null' ?>
        };
    </script>
    <script>
document.addEventListener('DOMContentLoaded', function() {
    const trackingConfig = window.orderTrackingConfig;
    if (!trackingConfig) {
        return;
    }

    const progressBar = document.querySelector('[data-role="tracking-progress-bar"]');
    const stepNodes = document.querySelectorAll('[data-role="tracking-step"]');
    const statusLabel = document.querySelector('[data-role="tracking-status-label"]');
    const estimateLabel = document.querySelector('[data-role="tracking-estimate"]');
    const updatedLabel = document.querySelector('[data-role="tracking-updated"]');

    if (!progressBar) {
        return;
    }

    const statusMap = {
        'ongoing': 'Preparing',
        'preparing': 'Preparing',
        'processing': 'Preparing',
        'order received': 'Preparing',
        'out for delivery': 'On the Way',
        'on the way': 'On the Way',
        'on-the-way': 'On the Way',
        'in transit': 'On the Way',
        'completed': 'Delivered',
        'delivered': 'Delivered',
        'fulfilled': 'Delivered',
        'cancelled': 'Cancelled',
        'canceled': 'Cancelled'
    };

    const progressMap = {
        'Preparing': { percent: 33, className: 'bg-warning' },
        'On the Way': { percent: 66, className: 'bg-info' },
        'Delivered': { percent: 100, className: 'bg-success' },
        'Cancelled': { percent: 0, className: 'bg-danger' },
        'Unknown': { percent: 5, className: 'bg-secondary' }
    };

    const steps = trackingConfig.steps || ['Preparing', 'On the Way', 'Delivered'];

    function normalizeStatusJS(status) {
        if (!status) {
            return 'Unknown';
        }
        const key = String(status).toLowerCase().trim();
        return statusMap[key] || statusMap[key.replace(/_/g, ' ')] || statusMap[key.replace(/-/g, ' ')] || (status.length ? status : 'Unknown');
    }

    function getProgressMeta(status) {
        const meta = progressMap[status] || progressMap['Unknown'];
        const stepIndex = status === 'Cancelled' ? -1 : steps.indexOf(status);
        return {
            percent: meta.percent,
            className: meta.className,
            stepIndex
        };
    }

    function estimateForStatus(status) {
        switch (status) {
            case 'Preparing':
                return 'Within 24 hours';
            case 'On the Way':
                return 'Within 2 hours';
            case 'Delivered':
                if (trackingConfig.orderDate) {
                    const deliveredDate = new Date(trackingConfig.orderDate);
                    if (!Number.isNaN(deliveredDate.getTime())) {
                        return 'Delivered on ' + deliveredDate.toLocaleDateString(undefined, { month: 'long', day: 'numeric', year: 'numeric' });
                    }
                }
                return 'Delivered';
            case 'Cancelled':
                return 'Order was cancelled';
            default:
                return 'We will update you soon.';
        }
    }

    function formatUpdated(value) {
        if (!value) {
            return '';
        }
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) {
            return '';
        }
        return 'Updated ' + date.toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' });
    }

    function applyStatus(payload) {
        if (payload.order_at) {
            trackingConfig.orderDate = payload.order_at;
        }
        if (payload.updated_at) {
            trackingConfig.updatedAt = payload.updated_at;
        }

        const normalized = normalizeStatusJS(payload.normalized_status || payload.status);
        const meta = getProgressMeta(normalized);

        progressBar.style.width = meta.percent + '%';
        progressBar.className = 'progress-bar progress-bar-striped progress-bar-animated ' + meta.className;
        progressBar.textContent = normalized;

        stepNodes.forEach(function(stepNode, index) {
            stepNode.classList.remove('completed', 'active');
            if (meta.stepIndex >= 0) {
                if (index < meta.stepIndex) {
                    stepNode.classList.add('completed');
                } else if (index === meta.stepIndex) {
                    stepNode.classList.add('active');
                }
            }
        });

        if (statusLabel) {
            statusLabel.textContent = normalized;
        }

        if (estimateLabel) {
            estimateLabel.textContent = estimateForStatus(normalized);
        }

        if (updatedLabel) {
            const formatted = formatUpdated(payload.updated_at || trackingConfig.updatedAt);
            if (formatted) {
                updatedLabel.textContent = formatted;
            }
        }
    }

    async function pollStatus() {
        try {
            const response = await fetch(`${trackingConfig.endpoint}?order_id=${trackingConfig.orderId}`, {
                credentials: 'same-origin'
            });
            if (!response.ok) {
                throw new Error('Failed to fetch order status');
            }
            const payload = await response.json();
            if (!payload.success || !payload.data) {
                throw new Error(payload.error || 'Missing order data');
            }
            trackingConfig.updatedAt = payload.data.updated_at || trackingConfig.updatedAt;
            applyStatus(payload.data);
        } catch (error) {
            console.error('[Order Tracking]', error);
        }
    }

    applyStatus({
        status: trackingConfig.initialStatus,
        normalized_status: trackingConfig.normalizedStatus,
        updated_at: trackingConfig.updatedAt
    });

    setInterval(pollStatus, trackingConfig.pollInterval);
});
    </script>
    <script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize the map
    const map = L.map('orderTrackingMap').setView([14.5995, 120.9842], 13); // Default to Manila coordinates
    
    // Add tile layer
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);
    
    // Example coordinates - replace with your actual data
    // In a real application, you would get these from your database
    const storeLocation = [14.830012, 120.279104]; // Example store location (Makati)
    const userLocation = [14.832758, 120.282560

]; // Example user location (Manila)
    
    // Add markers
    const storeMarker = L.marker(storeLocation).addTo(map)
        .bindPopup("Eauclaire Store")
        .openPopup();
        
    const userMarker = L.marker(userLocation).addTo(map)
        .bindPopup("Delivery Location");
    
    // Add routing control if order is on the way
    <?php if ($normalizedStatus == 'On the Way' || $normalizedStatus == 'Delivered') { ?>
        L.Routing.control({
            waypoints: [
                L.latLng(storeLocation[0], storeLocation[1]),
                L.latLng(userLocation[0], userLocation[1])
            ],
            routeWhileDragging: false,
            show: false, // Hide the instructions panel
            addWaypoints: false,
            draggableWaypoints: false,
            fitSelectedRoutes: true,
            lineOptions: {
                styles: [{color: '#007bff', opacity: 0.7, weight: 5}]
            },
            createMarker: function() { return null; } // Don't create additional markers
        }).addTo(map);
        
        // Add delivery vehicle marker if order is on the way
        <?php if ($normalizedStatus == 'On the Way') { ?>
            // Start delivery marker at the store; update dynamically when live tracking is available
            const deliveryLocation = [
                storeLocation[0],
                storeLocation[1]
            ];
            
            const deliveryIcon = L.divIcon({
                html: '<div class="truck-marker"><i class="fas fa-truck-moving"></i></div>',
                className: 'delivery-truck-icon',
                iconSize: [44, 44],
                iconAnchor: [22, 22],
                popupAnchor: [0, -24]
            });

            L.marker(deliveryLocation, {icon: deliveryIcon}).addTo(map)
                .bindPopup("Delivery in progress");
        <?php } ?>
    <?php } ?>
    
    // Fit map to show both locations
    const bounds = L.latLngBounds([userLocation, storeLocation]);
    map.fitBounds(bounds, {padding: [50, 50]});
});
</script>
</section>

<?php
    } else {
        ?>
        <div class="card rounded-3 p-3 mt-3 text-center" style="font-family: 'Poppins'; border:none;">
            <span>No order details found.</span>
        </div>
        <?php
    }
} else {
    ?>
    <div class="card rounded-3 p-3 mt-3 text-center" style="font-family: 'Poppins'; border:none;">
        <span>No user details found.</span>
    </div>
    <?php
}


// INCLUDE FOOTER
include('includes/footer.php');
?>
