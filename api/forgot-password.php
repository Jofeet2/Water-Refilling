<!--------------- INCLUDES --------------->
<?php
    session_start();
    include('includes/header.php');
?>
<!--------------- RESTRICT USER ACCESSING THIS PAGE THROUGH URL  --------------->
<?php 
    if(isset($_SESSION['auth'])){
        $_SESSION['message'] = "You are already logged in";
        header('Location: homepage.php');
        exit();
    }
?>
<!--------------- CSS --------------->
<link rel="stylesheet" href="assets/css/register.css">
<link rel="stylesheet" href="assets/css/forgot-password.css">

<!--------------- FORGOT PASSWORD FORM --------------->
<div class="register-container forgot-page">
    <h1 class="heading text-center mb-2">Forgot Password</h1>
    <p class="text-center forgot-subtitle mb-4">Enter your account email and we’ll send password reset instructions.</p>
    <form action="functions/authcode.php" method="POST">
        <div class="mb-3">
            <label for="forgotEmail" class="form-label">Email address</label>
            <input type="email" class="form-control" id="forgotEmail" name="email" placeholder="you@example.com" required>
        </div>
        <div class="d-grid">
            <button type="submit" name="forgotPass" class="btn BlueBtn">Send reset link</button>
        </div>
        <div class="text-center mt-3">
            <div class="register-link">
                <p><a href="index.php" id="link">Back to Login</a></p>
            </div>
        </div>
    </form>
</div>

<!--------------- FOOTER --------------->
<?php include('includes/footer.php');?>
