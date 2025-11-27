<?php
include('includes/header.php');
include('../middleware/adminMid.php');

// Delivery scanner feature deprecated
$_SESSION['message'] = "QR delivery scanner has been retired.";
header('Location: previousOrders.php');
exit();