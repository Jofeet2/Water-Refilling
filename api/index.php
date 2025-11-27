<!--------------- INCLUDES --------------->
<?php 
    session_start();
    $bodyClass = '';
    include('includes/header.php');
?>
<!--------------- CSS --------------->
<link rel="stylesheet" href="assets/css/login.css">

<div class="container-fluid min-vh-100">
    <div class="row min-vh-100 g-0">
        <div class="col-lg-6 d-none d-lg-block position-relative">
            <div class="bg-holder" style="background-image: url('assets/images/loginPic.png');"></div>
        </div>
        <div class="col-lg-6 d-flex align-items-center justify-content-center py-5 px-4">
            <div class="login-card w-100">
                <div class="text-center mb-4">
                    <img src="assets/images/Eauclaire.jpg" alt="Eauclaire logo" class="mb-3" style="max-width: 120px; height: auto;">
                    <h1 class="title mb-0">Eauclaire</h1>
                    <p class="mt-2 mb-0">Welcome back! Please login to continue.</p>
                </div>
                <form action="functions/authcode.php" method="POST">
                    <div class="input-box mb-3">
                        <input type="email" class="form-control" placeholder="Email" name="email" required>
                        <i class='bx bxs-user'></i>
                    </div>
                    <div class="input-box mb-2">
                        <input type="password" class="form-control" placeholder="Password" name="password" required>
                        <i class='bx bxs-lock-alt'></i>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="1" id="rememberMe">
                            <label class="form-check-label" for="rememberMe">Keep me signed in</label>
                        </div>
                        <a class="text-decoration-none" href="forgot-password.php">Forgot password?</a>
                    </div>
                    <button type="submit" name="logButton" class="btn btn-primary w-100 mb-3">Login</button>
                    <div class="register-link text-center">
                        <p class="text mb-0">New to Eauclaire? <a href="register.php">Create account</a></p>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<!--------------- FOOTER --------------->
<?php include('includes/footer.php');?>
