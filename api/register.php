<!--------------- INCLUDES --------------->
<?php
    session_start();
    include('includes/header.php'); 
?>
<!--------------- CSS --------------->
<link rel="stylesheet" href="assets/css/register.css">
<style>
    .form-section {
        background: #f8fbff;
        border: 1px solid #e3f2fd;
        border-radius: 14px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
    }
    .form-section h5 {
        font-family: 'Poppins', sans-serif;
        letter-spacing: 0.5px;
        font-weight: 600;
        color: #013D67;
        margin-bottom: 1rem;
    }
</style>

<!--------------- RESTRICT USER ACCESSING THIS PAGE THROUGH URL  --------------->
<?php
    if(isset($_SESSION['auth'])){
        $_SESSION['error'] = "You are already logged in!";
        header('Location: register.php');
        exit();
    }
?> 
<!--------------- REGISTER FORM --------------->
<div class="register-container">
    <h1 class="heading text-center mb-4">Register Here!</h1>
    <form action="functions/authcode.php" method="POST">
        <div class="form-section">
            <h5>Personal Information</h5>
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="firstn" class="form-label">Full Name</label>
                        <input type="text" name="name" class="form-control" id="firstn" placeholder="Enter your full name" pattern="^[A-Za-z\s]+$" title="Name cannot contain numbers or symbols" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="em" class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" id="em" placeholder="Enter your email" pattern="^[^@\s]+@[^@\s]+\.[^@\s]+$" title="Please enter a valid email address" required>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h5>Contact Information</h5>
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="Con" class="form-label">Contact No.</label>
                        <input type="number" name="phone" class="form-control" id="Con" placeholder="e.g. 09123456789" minlength="11" maxlength="11" pattern="\d{11}" required>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h5>Address Information</h5>
            <div class="row">
                <div class="col-12">
                    <div class="mb-3">
                        <label for="add" class="form-label">Complete Address</label>
                        <textarea name="address" class="form-control" id="add" rows="2" placeholder="House No., Street, Barangay, City" required></textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h5>Account Security</h5>
            <div class="row mb-3">
                <div class="col-md-6">
                <div class="mb-3">
            <label for="pass" class="form-label">Password</label>
            <div class="input-group password-toggle-group">
                <input type="password" name="password" class="form-control" id="pass" placeholder="Enter your password" oninput="checkPasswordStrength()">
                <button type="button" class="btn btn-outline-secondary" data-toggle="password" data-target="pass" aria-label="Toggle password visibility">
                    <span class="visually-hidden">Toggle password visibility</span>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="icon-eye-open" viewBox="0 0 16 16">
                        <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8"/>
                        <path d="M8 5.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5"/>
                    </svg>
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="icon-eye-closed d-none" viewBox="0 0 16 16">
                        <path d="M13.359 11.238 15.5 13.379l-.708.707-2.07-2.07A8.829 8.829 0 0 1 8 13.5C3 13.5 0 8 0 8a15.453 15.453 0 0 1 2.458-2.947L.646 3.24l.708-.708 12 12-.708.707-2.073-2.073 2.786-2.786z"/>
                        <path d="M4.646 3.646A8.995 8.995 0 0 1 8 2.5c5 0 8 5.5 8 5.5a15.507 15.507 0 0 1-1.741 2.553l-2.14-2.14A3.5 3.5 0 0 0 8 4.5a3.5 3.5 0 0 0-3.354 4.643L3.44 7.94A6.595 6.595 0 0 1 1.68 8C2.79 6.41 4.658 4.727 7.014 4.012"/>
                    </svg>
                </button>
            </div>
            <div class="password-hints mt-2">
                <small class="text-muted d-block">Password must include:</small>
                <ul class="small ps-3 mb-2 password-requirements text-muted">
                    <li id="req-length" class="password-requirement">At least 8 characters</li>
                    <li id="req-upper" class="password-requirement">One uppercase letter</li>
                    <li id="req-lower" class="password-requirement">One lowercase letter</li>
                    <li id="req-number" class="password-requirement">One number</li>
                    <li id="req-special" class="password-requirement">One special symbol ($ @ # & ! _)</li>
                </ul>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="passwordCompliance" name="password_compliance" disabled required>
                    <label class="form-check-label" for="passwordCompliance">
                        I confirm my password meets all requirements.
                    </label>
                </div>
            </div>
            <div class="progress">
                <div id="barCheck" class="progress-bar" role="progressbar" style="width: 0%;"></div>
            </div>
            <p id="strength-message" class="mt-2"></p>
        </div>

            </div>
            <div class="col-md-6">
                    <div class="mb-3">
                        <label for="type" class="form-label">Re-Type Password</label>
                        <div class="input-group password-toggle-group">
                            <input type="password" name="confirm_password" class="form-control" id="type" placeholder="Confirm password" oninput="checkPasswordStrength()">
                            <button type="button" class="btn btn-outline-secondary" data-toggle="password" data-target="type" aria-label="Toggle password visibility">
                                <span class="visually-hidden">Toggle password visibility</span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="icon-eye-open" viewBox="0 0 16 16">
                                    <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8"/>
                                    <path d="M8 5.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5"/>
                                </svg>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="icon-eye-closed d-none" viewBox="0 0 16 16">
                                    <path d="M13.359 11.238 15.5 13.379l-.708.707-2.07-2.07A8.829 8.829 0 0 1 8 13.5C3 13.5 0 8 0 8a15.453 15.453 0 0 1 2.458-2.947L.646 3.24l.708-.708 12 12-.708.707-2.073-2.073 2.786-2.786z"/>
                                    <path d="M4.646 3.646A8.995 8.995 0 0 1 8 2.5c5 0 8 5.5 8 5.5a15.507 15.507 0 0 1-1.741 2.553l-2.14-2.14A3.5 3.5 0 0 0 8 4.5a3.5 3.5 0 0 0-3.354 4.643L3.44 7.94A6.595 6.595 0 0 1 1.68 8C2.79 6.41 4.658 4.727 7.014 4.012"/>
                                </svg>
                            </button>
                        </div>
                        <p id="match-message" class="mt-2"></p>
                    </div>
            </div>
        </div>
        <!--------------- SUBMIT BUTTON --------------->
        <div class="d-grid" style="margin-top:-10px">
            <button type="submit" name="reg_button" class="btn BlueBtn">Submit</button>
        </div>
        <!--------------- TO LOGIN PAGE --------------->
        <div class="text-center mt-3">
            <div class="register-link">
                <p><a href="index.php" id="link">Log in to your Account</a></p>
            </div>
        </div>
    </form>
</div>
<!--------------- ALERTIFY JS --------------->
<script>
    var passwordRequirementsMet = false;

    function setRequirementState(elementId, isMet) {
        var element = document.getElementById(elementId);
        if (!element) {
            return;
        }
        element.classList.toggle('text-success', isMet);
        element.classList.toggle('text-muted', !isMet);
    }

    document.querySelectorAll('[data-toggle="password"]').forEach(function(button){
        button.addEventListener('click', function(){
            var targetId = this.getAttribute('data-target');
            var input = document.getElementById(targetId);
            if(!input){
                return;
            }
            var isPassword = input.getAttribute('type') === 'password';
            input.setAttribute('type', isPassword ? 'text' : 'password');

            var eyeOpen = this.querySelector('.icon-eye-open');
            var eyeClosed = this.querySelector('.icon-eye-closed');
            if(eyeOpen && eyeClosed){
                if(isPassword){
                    eyeOpen.classList.add('d-none');
                    eyeClosed.classList.remove('d-none');
                }else{
                    eyeOpen.classList.remove('d-none');
                    eyeClosed.classList.add('d-none');
                }
            }
        });
    });

    function checkPasswordStrength() {
        var barCheck = document.getElementById('barCheck');
        var strengthMessage = document.getElementById('strength-message');
        var password = document.getElementById('pass').value;
        var confirm_password = document.getElementById('type').value;
        var matchMessage = document.getElementById('match-message');

        var hasLength = password.length >= 8;
        var hasLower = /[a-z]/.test(password);
        var hasUpper = /[A-Z]/.test(password);
        var hasNumber = /[0-9]/.test(password);
        var hasSpecial = /[$@#&!_]/.test(password);

        var checks = [hasLength, hasLower, hasUpper, hasNumber, hasSpecial];
        var strength = checks.filter(function(value){ return value; }).length;

        setRequirementState('req-length', hasLength);
        setRequirementState('req-lower', hasLower);
        setRequirementState('req-upper', hasUpper);
        setRequirementState('req-number', hasNumber);
        setRequirementState('req-special', hasSpecial);

        passwordRequirementsMet = checks.every(function(value){ return value; });

        var complianceCheckbox = document.getElementById('passwordCompliance');
        if(complianceCheckbox){
            complianceCheckbox.disabled = !passwordRequirementsMet;
            if(!passwordRequirementsMet){
                complianceCheckbox.checked = false;
            }
        }

        switch (strength) {
            case 0:
            case 1:
                barCheck.style.width = '25%';
                barCheck.style.backgroundColor = '#ff4d4d';
                strengthMessage.textContent = 'Weak';
                strengthMessage.style.color = '#ff4d4d';
                break;
            case 2:
                barCheck.style.width = '50%';
                barCheck.style.backgroundColor = '#ffa500';
                strengthMessage.textContent = 'Fair';
                strengthMessage.style.color = '#ffa500';
                break;
            case 3:
                barCheck.style.width = '70%';
                barCheck.style.backgroundColor = '#ffff00';
                strengthMessage.textContent = 'Good';
                strengthMessage.style.color = '#b5a200';
                break;
            case 4:
                barCheck.style.width = '85%';
                barCheck.style.backgroundColor = '#9acd32';
                strengthMessage.textContent = 'Strong';
                strengthMessage.style.color = '#6c9c00';
                break;
            case 5:
                barCheck.style.width = '100%';
                barCheck.style.backgroundColor = '#2e8b57';
                strengthMessage.textContent = 'Very Strong';
                strengthMessage.style.color = '#2e8b57';
                break;
        }

        if (password === confirm_password && password !== '') {
            document.getElementById('type').style.borderColor = 'green';
            matchMessage.textContent = 'Passwords match.';
            matchMessage.style.color = 'green';
        } else if (password === '' && confirm_password === '') {
            document.getElementById('type').style.borderColor = '';
            matchMessage.textContent = '';
        } else {
            document.getElementById('type').style.borderColor = 'red';
            matchMessage.textContent = 'Passwords do not match.';
            matchMessage.style.color = 'red';
        }
    }

    var registerForm = document.querySelector('.register-container form');
    if(registerForm){
        registerForm.addEventListener('submit', function(event){
            checkPasswordStrength();
            var complianceCheckbox = document.getElementById('passwordCompliance');
            if(!passwordRequirementsMet){
                event.preventDefault();
                alert('Please create a password that meets all requirements before submitting.');
                return;
            }
            if(complianceCheckbox && !complianceCheckbox.checked){
                event.preventDefault();
                alert('Please confirm that your password meets all requirements.');
            }
        });
    }

    checkPasswordStrength();
</script>
<script src="//cdn.jsdelivr.net/npm/alertifyjs@1.13.1/build/alertify.min.js"></script>
<script>
    alertify.set('notifier', 'position', 'top-right'); // Set notifier position to top-right

    <?php if(isset($_SESSION['success']) && !empty($_SESSION['success'])): ?>
        alertify.success('<?= $_SESSION['success']?>'); // Display success message
        <?php unset($_SESSION['success']); // Unset the session success message after displaying ?>
    <?php endif; ?>

    <?php if(isset($_SESSION['error']) && !empty($_SESSION['error'])): ?>
        alertify.error('<?= $_SESSION['error']?>'); // Display error message
        <?php unset($_SESSION['error']); // Unset the session error message after displaying ?>
    <?php endif; ?>
</script>
<script>
document.getElementById('firstn').addEventListener('input', function(e) {
    this.value = this.value.replace(/[^A-Za-z\s]/g, '');
});
</script>
<script>
document.getElementById('Con').addEventListener('input', function(e) {
    // Remove non-digits and limit to 11 characters
    this.value = this.value.replace(/\D/g, '').slice(0, 11);
});
</script>


<!--------------- FOOTER --------------->
<?php include('includes/footer.php');?>
