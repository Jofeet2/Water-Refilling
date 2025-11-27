<?php
session_start();
include('../config/dbconnect.php');
include('../functions/myAlerts.php');
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;
// REQUIRE AUTOMATIC LOADER FOR PHPMAILER AND SET ERROR REPORTING
require '../vendor/autoload.php';
require_once __DIR__ . '/mailerHelper.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

$user_id = $_SESSION['user_id'];

if (!isset($con) || !($con instanceof PDO)) {
    throw new RuntimeException('Database connection not available.');
}

$pdo = $con;

function checkPasswordStrength($password) {
    $strength = 0;

    // Criteria for strength
    if (strlen($password) >= 8) {
        $strength += 1;
    }
    if (preg_match('/[A-Z]/', $password)) {
        $strength += 1;
    }
    if (preg_match('/[a-z]/', $password)) {
        $strength += 1;
    }
    if (preg_match('/[0-9]/', $password)) {
        $strength += 1;
    }
    if (preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
        $strength += 1;
    }

    // Determine the strength level
    switch ($strength) {
        case 0:
        case 1:
        case 2:
            return 'Weak';
        case 3:
        case 4:
            return 'Good';
        case 5:
            return 'Strong';
        default:
            return 'Weak';
    }
}

if(isset($_POST['profileUpdateBtn'])){
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    try {
        $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ?, address = ? WHERE user_id = ?");
        $success = $stmt->execute([$name, $phone, $address, $user_id]);

        if ($success) {
            $_SESSION['auth_user']['name'] = $name;
            $_SESSION['success'] = "✔ Profile updated successfully!";
            header("Location: ../profile.php");
            exit();
        }
    } catch (PDOException $e) {
        // log if needed
    }

    $_SESSION['error'] = "Updating profile failed!";
    header("Location: ../profile.php");
    exit();
} else if(isset($_POST['emailUpdateBtn'])){
    // Handle verification code submission
    $email = trim($_POST['email'] ?? '');

    $email_check_sql = "SELECT 1 FROM users WHERE email = ? LIMIT 1";
    $stmt = $pdo->prepare($email_check_sql);
    $stmt->execute([$email]);

    if ($stmt->fetchColumn()) {
        $_SESSION['error'] = "Email already regisstered!";
        header('Location: ../emailpage.php');
        exit();
    }

    // INITIALIZE PHPMailer
    $mail = new PHPMailer(true);
    
    try {
        configureDefaultMailer($mail);
        $identity = getDefaultMailerIdentity();
        // SET EMAIL SENDER AND RECIPIENT
        $mail->setFrom($identity['email'], $identity['name']);
        $mail->addAddress($email, 'Aquaflow'); // ADD RECIPIENT EMAIL
        $mail->isHTML(true); // SET EMAIL FORMAT TO HTML

        // GENERATE A VERIFICATION CODE
        $verification_code = substr(number_format(time() * rand(), 0, '', ''), 0, 6);

        // SET EMAIL SUBJECT AND BODY CONTENT
        $mail->Subject = 'Email verification';
        $mail->Body = '<p>Your verification code is: <b style="font-size: 30px;">' . $verification_code . '</b></p>';
        $mail->send(); // SEND THE EMAIL

        // INSERT VERIFICATION CODE INTO DATABASE
    $sql = "INSERT INTO verification_codes (email, verification_code, user_id) VALUES (?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$email, $verification_code, $user_id]);

    $id = (int)$pdo->lastInsertId();

        // Store user_id in session for future use
        $_SESSION['id'] = $id;
        $_SESSION['email'] = $email;
        // CHECK IF STATEMENT EXECUTED SUCCESSFULLY
        if ($stmt->rowCount() > 0) {
            // REDIRECT TO VERIFICATION PAGE WITH SUCCESS MESSAGE
            $_SESSION['success'] = "Verification code sent to email!";
            header("Location: ../verify_email.php?email=" . urlencode($email) );
            exit();
        } else {
            // REDIRECT TO INDEX PAGE WITH ERROR MESSAGE
            $_SESSION['error'] = "Failed to send verification code!";
            header('Location: ../emailpage.php');
            exit();
        }
    } catch (Exception $e) {
        // HANDLE MAIL SENDING ERROR
        $_SESSION['error'] = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}!";
        header('Location: ../emailpage.php');
        exit();
    }
} else if(isset($_POST['codeBtn'])){
    $code = $_POST['code'];
    $id = $_SESSION['id'];
    $email = $_SESSION['email'];
     // Retrieve verification code from database
    $code_query = "SELECT verification_code FROM verification_codes WHERE email = ? AND user_id = ? AND id = ? LIMIT 1";
    $code_stmt = $pdo->prepare($code_query);
    $code_stmt->execute([$email, $user_id, $id]);
    $row = $code_stmt->fetch(PDO::FETCH_ASSOC);

    if($row){
        $stored_code = $row['verification_code'];

        if(hash_equals($stored_code, $code)){
            $update_email_sql = "UPDATE users SET email = ? WHERE user_id = ?";
            $updateStmt = $pdo->prepare($update_email_sql);

            if($updateStmt->execute([$email, $user_id])){
                $deleteStmt = $pdo->prepare("DELETE FROM verification_codes WHERE user_id = ? AND email = ? AND id = ?");
                if($deleteStmt->execute([$user_id, $email, $id])){
                    unset($_SESSION['id']);
                    unset($_SESSION['email']);
                    $_SESSION['success'] = "✔ Email updated successfully";
                    header("Location: ../manageAccount.php");
                    exit();
                }
            }

            $_SESSION['error'] = "Failed to update email!";
            header("Location: ../manageAccount.php");
            exit();
        }

        $_SESSION['error'] = "Verification code does not match!";
        header("Location: ../verify_email.php?email=" . urlencode($email) . "&user_id=" . $user_id);
        exit();
    }

    $_SESSION['error'] = "Error retrieving verification code!";
    header("Location: ../emailpage.php");
    exit();
} else if(isset($_POST['passVerify'])) {
    $email_query = "SELECT email FROM users WHERE user_id = ? LIMIT 1";
    $email_stmt = $pdo->prepare($email_query);
    $email_stmt->execute([$user_id]);
    $email = $email_stmt->fetchColumn();

    if ($email) {

        $mail = new PHPMailer(true);
        
        try {
            configureDefaultMailer($mail);
            $identity = getDefaultMailerIdentity();
            // SET EMAIL SENDER AND RECIPIENT
            $mail->setFrom($identity['email'], $identity['name']);
            $mail->addAddress($email, 'Aquaflow'); // ADD RECIPIENT EMAIL
            $mail->isHTML(true); // SET EMAIL FORMAT TO HTML

            // GENERATE A VERIFICATION CODE
            $verification_code = substr(number_format(time() * rand(), 0, '', ''), 0, 6);

            // SET EMAIL SUBJECT AND BODY CONTENT
            $mail->Subject = 'Password verification';
            $mail->Body = '<p>Your verification code is: <b style="font-size: 30px;">' . $verification_code . '</b></p>';
            $mail->send(); // SEND THE EMAIL

            // INSERT VERIFICATION CODE INTO DATABASE
            $sql = "INSERT INTO verification_codes (email, verification_code, user_id) VALUES (?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$email, $verification_code, $user_id]);

            $id = (int)$pdo->lastInsertId();

            // Store user_id in session for future use
            $_SESSION['id'] = $id;
            $_SESSION['email'] = $email;
            // CHECK IF STATEMENT EXECUTED SUCCESSFULLY
            if ($stmt->rowCount() > 0) {
                // REDIRECT TO VERIFICATION PAGE WITH SUCCESS MESSAGE
                $_SESSION['success'] = "Verification code sent to email!";
                header("Location: ../verify_pass.php?email=" . urlencode($email) );
                exit();
            } else {
                // REDIRECT TO INDEX PAGE WITH ERROR MESSAGE
                $_SESSION['error'] = "Failed to send verification code!";
                header('Location: ../manageAccount.php');
                exit();
            }
        } catch (Exception $e) {
            // HANDLE MAIL SENDING ERROR
            $_SESSION['error'] = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}!";
            header('Location: ../manageAccount.php');
            exit();
        }
    } else {
        $_SESSION['error'] = "Cannot find email";
        header("Location: ../manageAccount.php?email=" . urlencode($email));
        exit();
    }
} else if(isset($_POST['passcodeBtn'])){
    $code = $_POST['code'];
    $email = $_SESSION['email'];
    $id = $_SESSION['id'];

    if (empty($code)) {
        // SET ERROR MESSAGE AND REDIRECT TO forgot-passVerify.php WITH EMAIL PARAMETER
        $_SESSION['error'] = "Please fill in all fields!";
        header("Location: ../forgot-passVerify.php?email=" . urlencode($email));
        exit();
    }

    // PREPARE SQL STATEMENT TO SELECT VERIFICATION CODE BASED ON EMAIL AND USER ID
    $query = "SELECT verification_code FROM verification_codes WHERE email = ? AND user_id = ? AND id = ? LIMIT 1";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$email, $user_id, $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $stored_verification_code = $row['verification_code'];

        if ($code === $stored_verification_code) {
            $deleteStmt = $pdo->prepare("DELETE FROM verification_codes WHERE email = ? AND user_id = ? AND id = ?");
            if($deleteStmt->execute([$email, $user_id, $id])){
                unset($_SESSION['id']);
                $_SESSION['success'] = "✔ Verification code correct!";
                header("Location: ../passwordpage.php?email=" . urlencode($email));
                exit();
            }
        } else {
            $_SESSION['error'] = "Incorrect Verification Code! Please try again.";
            header("Location: ../verify_pass.php?email=" . urlencode($email));
            exit();
        }
    } else {
        $_SESSION['error'] = "No verification code found for the provided email!";
        header("Location: ../manageAccount.php");
        exit();
    }
} else if(isset($_POST['passwordUpdateBtn'])){
    $email = $_SESSION['email'];
    $newPassword = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];

    $passwordStrength = checkPasswordStrength($newPassword);
        
    if ($passwordStrength === 'Weak') {
        $_SESSION['error'] = 'Password is too weak. Please choose a stronger password!';
        header("Location: ../passwordpage.php?email=" . urlencode($email));
        exit();
    } 
    
    if ($newPassword === $confirmPassword && $email) {
        // HASH THE NEW PASSWORD
        $hashed_password = password_hash($newPassword, PASSWORD_DEFAULT);

        // PREPARE SQL STATEMENT TO UPDATE PASSWORD
        $update_query = "UPDATE users SET password = ? WHERE email = ?";
        $stmt = $pdo->prepare($update_query);

        if ($stmt->execute([$hashed_password, $email])) {
            // SET SUCCESS MESSAGE AND REDIRECT TO INDEX.PHP
            $_SESSION['success'] = "✔ Password Updated Successfully";
            header("Location: ../manageAccount.php");
            exit();
        } else {
            // SET ERROR MESSAGE AND REDIRECT TO forgot-passVerify.php WITH EMAIL PARAMETER
            $_SESSION['error'] = "Failed to update password. Please try again!";
            header("Location: ../passwordpage.php?email=" . urlencode($email));
            exit();
        }
    } else {
        // SET ERROR MESSAGE AND REDIRECT TO forgot-passVerify.php WITH EMAIL PARAMETER
        $_SESSION['error'] = "Passwords do not match!";
        header("Location: ../passwordpage.php?email=" . urlencode($email));
        exit();
    }
}

?>
