<?php 
    include('includes/header.php');
    include('includes/navbar.php');
    // We will update userFunctions.php later, but we need our connection
    include('config/dbconnect.php'); // <-- Make sure this is included

    // $conn now comes from dbconnect.php
    if(isset($_SESSION['user_id'])){
        $user_id = $_SESSION['user_id'];
        
        // 1. Use a prepared statement
        $query = "SELECT * FROM users WHERE user_id = ?";
        $stmt = $conn->prepare($query);
        
        // 2. Execute with the variable
        $stmt->execute([$user_id]);

        // 3. Fetch the data
        $data = $stmt->fetch(PDO::FETCH_ASSOC); // This replaces mysqli_query, num_rows, and fetch_assoc
    }
?>
<link rel="stylesheet" href="assets/css/profile.css">   
<section class="p-5 p-md-5 text-sm-start" id="Purchases">
    <div class="container">
        <div class="Register shadow-lg">
            <div class="heading">Profile Form</div>
            <div class="profile-card">
                <img src="assets/images/user.png" alt="Profile Picture">
                <h2><?= isset($data['name']) ? $data['name'] : 'Your Name' ?></h2>
                <form class="regform" action="functions/updateprofile.php" method="POST">
                    <ul class="text-dark">
                        <li>
                            <label for="username">Name:</label>
                            <div class="input-wrapper mt-2">
                                <input type="text" id="username" name="name" class="full-width" placeholder="Enter your name" value="<?= isset($data['name']) ? $data['name'] : '' ?>">
                            </div>
                        </li>
                        <li>
                            <label for="phone">Phone:</label>
                            <div class="input-wrapper">
                                <input type="text" id="phone" name="phone" class="full-width" placeholder="Enter your phone number" value="<?= isset($data['phone']) ? $data['phone'] : '' ?>">
                            </div>
                        </li>
                        <li>
                            <label for="address">Address:</label>
                            <div class="input-wrapper">
                                <input type="text" id="address" name="address" class="full-width" placeholder="Enter your address" value="<?= isset($data['address']) ? $data['address'] : '' ?>">
                            </div>
                        </li>
                        <li>
                            <input type="hidden" name="confirmUpdate" value="1">
                            <button type="submit" id="submitbtn" name="profileUpdateBtn" class="button-text">Submit</button>
                        </li>
                    </ul>
                </form>
            </div>
        </div>
    </div>
</section>
<?php include('includes/footer.php'); ?>
