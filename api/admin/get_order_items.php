<?php
header('Content-Type: application/json', true, 410);
echo json_encode([
    'success' => false,
    'message' => 'QR-based order item lookup has been retired.'
]);
exit();