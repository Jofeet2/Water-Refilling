<?php
// Show all errors
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "Attempting to connect to Supabase...<br>";

try {
    // 1. Include your new connection file
    require 'dbconnect.php';

    // 2. If $conn exists, we are good!
    if (isset($conn)) {
        echo "<b>Success!</b> You are connected to the database.<br>";

        // 3. Let's run a simple test query
        $stmt = $conn->query("SELECT name, role FROM users LIMIT 1");
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            echo "Successfully fetched a user: " . htmlspecialchars($user['name']);
        } else {
            echo "Connected, but could not fetch a user (is the 'users' table empty?)";
        }
    } else {
        echo "<b style='color:red;'>Failed!</b> 'dbconnect.php' was included, but the \$conn variable was not created.";
    }

} catch (PDOException $e) {
    // This catches errors from the new PDO connection
    echo "<h3 style='color:red;'>Connection Failed (PDOException):</h3>";
    echo "<pre>" . $e->getMessage() . "</pre>";
    if (strpos($e->getMessage(), 'driver not found') !== false) {
        echo "<p><b>FIX:</b> Did you forget to enable `extension=pdo_pgsql` in your `php.ini` file?</p>";
    }

} catch (Exception $e) {
    // This catches any other errors
    echo "<h3 style='color:red;'>An Error Occurred:</h3>";
    echo "<pre>" . $e->getMessage() . "</pre>";
}
?>