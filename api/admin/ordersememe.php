<?php 
include('includes/header.php');
include('../middleware/adminMid.php');
include('../config/dbconnect.php');

function getOrdersByStatus($statuses) {
    global $con;
    
    if (!is_array($statuses)) {
        $statuses = [$statuses];
    }
    
    $placeholders = implode(',', array_fill(0, count($statuses), '?'));
    $types = str_repeat('s', count($statuses));
    
    $query = "SELECT * FROM orders WHERE status IN ($placeholders) ORDER BY order_at DESC";
    $stmt = mysqli_prepare($con, $query);
    
    if (!$stmt) {
        die("Prepare failed: " . mysqli_error($con));
    }
    
    // Create references for the parameters
    $bindParams = array();
    $bindParams[] = $types;
    foreach ($statuses as $key => $value) {
        $bindParams[] = &$statuses[$key];
    }
    
    // Bind parameters using call_user_func_array with references
    array_unshift($bindParams, $stmt);
    call_user_func_array('mysqli_stmt_bind_param', $bindParams);
    
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_get_result($stmt);
}

// Handle status updates if form was submitted
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['editOrderStatus'])) {
    $order_id = mysqli_real_escape_string($con, $_POST['order_id']);
    $status = mysqli_real_escape_string($con, $_POST['status']);
    $user_id = mysqli_real_escape_string($con, $_POST['user_id']);
    $email = mysqli_real_escape_string($con, $_POST['email']);
    
    // Initialize variables
    $reason = '';
    $driver_id = null;
    $error = false;
    
    // Handle different status cases
    if($status == 'Cancelled') {
        $reason = mysqli_real_escape_string($con, $_POST['reason']);
        $query = "UPDATE orders SET status=?, cancel_reason=?, updated_at=NOW() WHERE id=?";
        $stmt = mysqli_prepare($con, $query);
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ssi", $status, $reason, $order_id);
        } else {
            $error = "Failed to prepare statement: " . mysqli_error($con);
        }
    } 
    elseif($status == 'Out for Delivery') {
        $driver_id = mysqli_real_escape_string($con, $_POST['driver_id']);
        $query = "UPDATE orders SET status=?, driver_id=?, updated_at=NOW() WHERE id=?";
        $stmt = mysqli_prepare($con, $query);
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "sii", $status, $driver_id, $order_id);
        } else {
            $error = "Failed to prepare statement: " . mysqli_error($con);
        }
    }
    else {
        $query = "UPDATE orders SET status=?, updated_at=NOW() WHERE id=?";
        $stmt = mysqli_prepare($con, $query);
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "si", $status, $order_id);
        } else {
            $error = "Failed to prepare statement: " . mysqli_error($con);
        }
    }
    
    if (!$error && $stmt && mysqli_stmt_execute($stmt)) {
        $_SESSION['message'] = "Order status updated successfully";
        // Refresh the page to show updated status
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    } else {
        $_SESSION['error'] = $error ? $error : "Update failed: " . mysqli_error($con);
    }
}

// Fetch only ongoing/preparing orders
$orders = getOrdersByStatus(['Ongoing', 'Preparing']);
?>

<!--------------- PRODUCT PAGE --------------->
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <?php
            if(isset($_SESSION['message'])) {
                ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <strong>Success!</strong> <?= $_SESSION['message']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php
                unset($_SESSION['message']);
            }

            if(isset($_SESSION['error'])) {
                ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Error!</strong> <?= $_SESSION['error']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php
                unset($_SESSION['error']);
            }
            ?>
            <div class="card mt-4">
                <div class="card-header">
                    <h4 style="font-family: 'Poppins', sans-serif; font-size: 35px;">Orders</h4>
                </div>
                <div class="card-body">
                    <div class="col-md-12" style="border:none; overflow:hidden; margin-top:-40px">
                        <div class="card rounded-3 p-3 mt-2 text-center" style="border:none; overflow:hidden;">
                            <div class="row align-items-center options">
                                <div class="links col-md-3 mt-2">
                                    <a class="main-link active" href="#">Pending Orders</a>
                                </div>
                                <div class="links col-md-3 mt-2">
                                    <a class="main-link" href="deliverOrder.php">Orders for Delivery</a>
                                </div>
                                <div class="links col-md-3 mt-2">
                                    <a class="main-link" href="completedOrders.php">Completed Orders</a>
                                </div>
                                <div class="links col-md-3 mt-2">
                                    <a class="main-link" href="cancelledOrders.php">Cancelled Orders</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <table class="table text-center">
                        <thead>
                            <tr>
                                <th class="d-none d-lg-table-cell">Order ID</th>
                                <th class="d-none d-lg-table-cell">Customer Name</th>
                                <th class="d-table-cell d-lg-table-cell">Order Status</th>
                                <th class="d-table-cell d-lg-table-cell">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php            
                            $ongoingOrdersFound = false;

                            if(mysqli_num_rows($orders) > 0) {
                                foreach($orders as $order) {
                                    $ongoingOrdersFound = true;
                                    $userDetails = getUserDetails($order['user_id']);
                                    $product = getFirstProductByOrderId($order['id']);
                                    if($userDetails) {
                                        if($product !== null) {
                        ?>
                                            <tr style="text-align: center; vertical-align: middle;">
                                                <td class="d-none d-lg-table-cell"><?= $order['id']; ?></td>
                                                <td class="d-none d-lg-table-cell"><?= $userDetails['name']; ?></td>
                                                <td>
                                                    <form id="statusForm<?= $order['id']; ?>" method="POST" class="status-form">
                                                        <input type="hidden" name="order_id" value="<?= $order['id']; ?>">
                                                        <input type="hidden" name="user_id" value="<?= $userDetails['user_id']; ?>">
                                                        <input type="hidden" name="email" value="<?= $userDetails['email']; ?>">
                                                        
                                                        <select class="statusSelect form-select" name="status" required style="width: 100%; max-width: 200px; display: inline-block;">
                                                            <option value="">Select Status</option>
                                                            <option value="Preparing" <?= $order['status'] == 'Preparing' ? 'selected' : '' ?>>Preparing</option>
                                                            <option value="Out for Delivery" <?= $order['status'] == 'Out for Delivery' ? 'selected' : '' ?>>Out for Delivery</option>
                                                            <option value="Completed" <?= $order['status'] == 'Completed' ? 'selected' : '' ?>>Completed</option>
                                                            <option value="Cancelled" <?= $order['status'] == 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                                        </select>
                                                        
                                                        <div id="dynamicFields<?= $order['id']; ?>" style="margin-top: 5px; display: none;"></div>
                                                        
                                                        <button type="submit" class="updateButton btn BlueBtn mt-2" name="editOrderStatus">
                                                            Update Status
                                                        </button>
                                                    </form>
                                                </td>
                                                <td>
                                                    <div class="d-flex flex-column flex-md-row justify-content-center gap-2">
                                                        <a href="orderDetails.php?id=<?= $order['id']; ?>" class="btn BlueBtn">View Details</a>
                                                        <?php if(!empty($userDetails['latitude']) && !empty($userDetails['longitude'])): ?>
                                                        <button class="btn btn-info track-order-btn" data-order-id="<?= $order['id']; ?>" 
                                                            data-user-lat="<?= $userDetails['latitude'] ?>" 
                                                            data-user-lng="<?= $userDetails['longitude'] ?>">
                                                            <i class="fas fa-map-marker-alt"></i> Track
                                                        </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                        <?php
                                        }
                                    }
                                }
                            }

                            if (!$ongoingOrdersFound) {
                        ?>
                                <tr>
                                    <td colspan="7"><br>No ongoing orders found</td>
                                </tr>
                        <?php
                            }
                        ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tracking Modal -->
<div class="modal fade" id="trackingModal" tabindex="-1" aria-labelledby="trackingModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="trackingModalLabel">Order Tracking</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="mapContainer" style="height: 400px; width: 100%;"></div>
                <div class="tracking-progress mt-3">
                    <div class="progress">
                        <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 25%;" aria-valuenow="25" aria-valuemin="0" aria-valuemax="100">Preparing</div>
                    </div>
                    <div class="progress-steps d-flex justify-content-between mt-2">
                        <div class="progress-step completed"><i class="fas fa-check-circle"></i> Order Received</div>
                        <div class="progress-step active"><i class="fas fa-circle"></i> Preparing</div>
                        <div class="progress-step"><i class="far fa-circle"></i> On the Way</div>
                        <div class="progress-step"><i class="far fa-circle"></i> Delivered</div>
                    </div>
                </div>
                <div class="delivery-estimate mt-3">
                    <h5>Estimated Delivery:</h5>
                    <p id="deliveryEstimate">Within 1-2 days</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Include Leaflet CSS and JS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Function to show/hide additional fields based on status
    function toggleDynamicFields(selectElement) {
        const form = selectElement.closest('form');
        const orderId = form.querySelector('input[name="order_id"]').value;
        const dynamicFields = document.getElementById(`dynamicFields${orderId}`);
        
        dynamicFields.innerHTML = '';
        dynamicFields.style.display = 'none';
        
        if (selectElement.value === 'Cancelled') {
            dynamicFields.innerHTML = `
                <div class="mb-3">
                    <label class="form-label">Cancellation Reason</label>
                    <select class="form-select" name="reason" required>
                        <option value="">Select Reason</option>
                        <option value="Item out of stock">Item out of stock</option>
                        <option value="Customer cancellation">Customer cancellation</option>
                        <option value="Out of delivery area">Out of delivery area</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
            `;
            dynamicFields.style.display = 'block';
        } else if (selectElement.value === 'Out for Delivery') {
            dynamicFields.innerHTML = `
                <div class="mb-3">
                    <label class="form-label">Select Driver</label>
                    <select class="form-select" name="driver_id" required>
                        <option value="">Select Driver</option>
                        <?php
                        $drivers_query = "SELECT * FROM drivers WHERE status = 'Available'";
                        $drivers_result = mysqli_query($con, $drivers_query);
                        while($driver = mysqli_fetch_assoc($drivers_result)) {
                            echo '<option value="'.$driver['id'].'">'.$driver['name'].'</option>';
                        }
                        ?>
                    </select>
                </div>
            `;
            dynamicFields.style.display = 'block';
        }
    }

    // Initialize all status selects
    document.querySelectorAll('.statusSelect').forEach(function(select) {
        // Set up change event
        select.addEventListener('change', function() {
            toggleDynamicFields(this);
        });
        
        // Initialize current state
        toggleDynamicFields(select);
    });

    // Form submission handling
    document.querySelectorAll('.status-form').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const statusSelect = form.querySelector('.statusSelect');
            const status = statusSelect.value;
            const updateButton = form.querySelector('.updateButton');
            
            // Simple validation
            if (!status) {
                alert('Please select a status');
                return false;
            }
            
            if (status === 'Cancelled' && !form.querySelector('[name="reason"]')?.value) {
                alert('Please provide a cancellation reason');
                return false;
            }
            
            if (status === 'Out for Delivery' && !form.querySelector('[name="driver_id"]')?.value) {
                alert('Please select a driver');
                return false;
            }
            
            // Show loading state
            updateButton.disabled = true;
            updateButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Updating...';
            
            // Submit the form
            form.submit();
        });
    });


    // Tracking functionality
    let map;
    let routingControl;
    const trackingModal = new bootstrap.Modal(document.getElementById('trackingModal'));
    
    document.querySelectorAll('.track-order-btn').forEach(button => {
        button.addEventListener('click', function() {
            const orderId = this.getAttribute('data-order-id');
            const userLat = parseFloat(this.getAttribute('data-user-lat'));
            const userLng = parseFloat(this.getAttribute('data-user-lng'));
            
            document.getElementById('trackingModalLabel').textContent = `Order #${orderId} Tracking`;
            initTrackingMap(userLat, userLng);
            trackingModal.show();
        });
    });

    function initTrackingMap(userLat, userLng) {
        // Store location (hardcoded for example)
        const storeLocation = [14.5529, 121.0220];
        
        // Initialize or recreate map
        if (map) {
            map.remove();
        }
        
        map = L.map('mapContainer').setView(storeLocation, 13);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);
        
        // Add markers
        const storeMarker = L.marker(storeLocation).addTo(map)
            .bindPopup("Eauclaire Store")
            .openPopup();
            
        const userMarker = L.marker([userLat, userLng]).addTo(map)
            .bindPopup("Delivery Location");
        
        // Add routing control
        routingControl = L.Routing.control({
            waypoints: [
                L.latLng(storeLocation[0], storeLocation[1]),
                L.latLng(userLat, userLng)
            ],
            routeWhileDragging: false,
            show: false,
            addWaypoints: false,
            draggableWaypoints: false,
            fitSelectedRoutes: true,
            lineOptions: {
                styles: [{color: '#007bff', opacity: 0.7, weight: 5}]
            },
            createMarker: function() { return null; }
        }).addTo(map);
        
        // Fit map to show both locations
        const bounds = L.latLngBounds([storeLocation, [userLat, userLng]]);
        map.fitBounds(bounds, {padding: [50, 50]});
    }
});
</script>

<!--------------- FOOTER --------------->
<?php include('includes/footer.php'); ?>