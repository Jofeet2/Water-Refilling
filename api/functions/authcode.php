<?php
    // INCLUDES
    include('../config/dbconnect.php');
    include('myAlerts.php');
    // START SESSION
    session_start();
    // IMPORT PHPMAILER CLASSES
    use PHPMailer\PHPMailer\PHPMailer;
    use PHPMailer\PHPMailer\SMTP;
    use PHPMailer\PHPMailer\Exception;
    // REQUIRE AUTOMATIC LOADER FOR PHPMAILER AND SET ERROR REPORTING
    require '../vendor/autoload.php';
    require_once __DIR__ . '/mailerHelper.php';
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    // DATABASE CONNECTION IS PROVIDED VIA dbconnect.php (PDO)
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
    
    function getPdoConnection(): PDO {
        global $conn, $con;

        if ($conn instanceof PDO) {
            return $conn;
        }

        if ($con instanceof PDO) {
            return $con;
        }

        throw new RuntimeException('Database connection is not available.');
    }

    function sanitizePhone($phone) {
        return preg_replace('/\D+/', '', $phone ?? '');
    }

    function buildAppPath(string $relativePath = ''): string {
        $scriptPath = $_SERVER['PHP_SELF'] ?? '';
        $baseDir = rtrim(dirname(dirname($scriptPath)), '/\\');

        if ($baseDir === '.' || $baseDir === '\\' || $baseDir === '/') {
            $baseDir = '';
        }

        $relativePath = ltrim($relativePath, '/');
        $fullPath = ($baseDir ? $baseDir : '') . '/' . $relativePath;

        return preg_replace('#/+#', '/', $fullPath);
    }

    function redirectApp(string $relativePath): void {
        header('Location: ' . buildAppPath($relativePath));
        exit();
    }

    $pdo = getPdoConnection();
    if (isset($_POST["reg_button"])) {
        $name = trim($_POST["name"] ?? '');
        $email = trim($_POST["email"] ?? '');
        $phone = sanitizePhone($_POST["phone"] ?? '');
        $address = trim($_POST["address"] ?? '');
        $password = $_POST["password"] ?? '';
        $confirm_password = $_POST["confirm_password"] ?? '';

        $passwordStrength = checkPasswordStrength($password);

        if ($passwordStrength === 'Weak') {
            $_SESSION['error'] = 'Password is too weak. Please choose a stronger password!';
            header("Location: ../register.php");
            exit();
        }

        if (empty($name) || empty($email) || empty($phone) || empty($address) || empty($password) || empty($confirm_password)) {
            $_SESSION['error'] = "Please fill in all fields!";
            header("Location: ../register.php");
            exit();
        }

        if ($password !== $confirm_password) {
            $_SESSION['error'] = "Password does not match!";
            header("Location: ../register.php");
            exit();
        }

        $_SESSION['registration_data'] = [
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'address' => $address,
            'password' => $password,
            'confirm_password' => $confirm_password,
        ];

        try {
            $emailCheckStmt = $pdo->prepare("SELECT 1 FROM users WHERE email = ? LIMIT 1");
            $emailCheckStmt->execute([$email]);

            if ($emailCheckStmt->fetchColumn()) {
                $_SESSION['error'] = "Email already exists!";
                header("Location: ../register.php");
                exit();
            }

            $mail = new PHPMailer(true);
            configureDefaultMailer($mail);
            $identity = getDefaultMailerIdentity();
            $mail->setFrom($identity['email'], $identity['name']);
            $mail->addAddress($email, $name);
            $mail->isHTML(true);

            $verification_code = substr(number_format(time() * rand(), 0, '', ''), 0, 6);

            $mail->Subject = 'Email verification';
            $mail->Body = '<p>Your verification code is: <b style="font-size: 30px;">' . $verification_code . '</b></p>';
            $mail->send();

            $insertCodeStmt = $pdo->prepare("INSERT INTO verification_codes (user_id, email, verification_code) VALUES (?, ?, ?)");
            $insertCodeStmt->execute([0, $email, $verification_code]);

            $_SESSION['registration_verification_id'] = $pdo->lastInsertId();

            header("Location: ../verification.php?email=" . urlencode($email));
            exit();
        } catch (Exception $e) {
            $_SESSION['error'] = "Message could not be sent. Error: " . $e->getMessage();
            header("Location: ../register.php");
            exit();
        }
    } else if (isset($_POST['verifyBtn'])) {
        if (!isset($_SESSION['registration_data'])) {
            $_SESSION['error'] = "No registration data found. Please register again.";
            header("Location: ../register.php");
            exit();
        }

        $verificationId = $_SESSION['registration_verification_id'] ?? null;

        if (!$verificationId) {
            $_SESSION['error'] = "Your verification session has expired. Please register again.";
            header("Location: ../register.php");
            exit();
        }
        $registration_data = $_SESSION['registration_data'];
        $name = $registration_data["name"];
        $email = $registration_data["email"];
        $phone = sanitizePhone($registration_data["phone"] ?? '');
        $address = $registration_data["address"];
        $password = $registration_data["password"];

        $code = trim($_POST['verifyCode'] ?? '');

        if (empty($code)) {
            $_SESSION['error'] = "Please fill in all fields!";
            header("Location: ../verification.php?email=" . urlencode($email));
            exit();
        }

    $stmt = $pdo->prepare("SELECT verification_code FROM verification_codes WHERE email = ? AND id = ? LIMIT 1");
    $stmt->execute([$email, $verificationId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row && hash_equals($row['verification_code'], $code)) {
            $encrypted_password = password_hash($password, PASSWORD_DEFAULT);
            $defaultRole = 0; // regular user

            $insertStmt = $pdo->prepare("INSERT INTO users(name, email, phone, address, password, role) VALUES (?, ?, ?, ?, ?, ?)");
            $insertStmt->execute([$name, $email, $phone, $address, $encrypted_password, $defaultRole]);

            $deleteStmt = $pdo->prepare("DELETE FROM verification_codes WHERE email = ? AND id = ?");
            $deleteStmt->execute([$email, $verificationId]);

            unset($_SESSION['registration_data']);
            unset($_SESSION['registration_verification_id']);

            $_SESSION['success'] = "Account verified! You can now log in.";
            header("Location: ../index.php");
            exit();
        }

        $_SESSION['error'] = $row ? "Incorrect Verification Code! Please try again." : "No verification code found for the provided email: $email!";
        header("Location: ../verification.php?email=" . urlencode($email));
        exit();
    } else if (isset($_POST['logButton'])) {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $_SESSION['error'] = "Please fill in all fields!";
            header("Location: ../index.php");
            exit();
        }

        $loginStmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $loginStmt->execute([$email]);
        $userdata = $loginStmt->fetch(PDO::FETCH_ASSOC);

        if ($userdata && password_verify($password, $userdata['password'])) {
            $_SESSION['auth'] = true;
            $_SESSION['user_id'] = $userdata['user_id'];
            $_SESSION['auth_user'] = [
                'name' => $userdata['name'],
                'email' => $userdata['email']
            ];

            $role = (int) $userdata['role'];
            $_SESSION['role'] = $role;

            if ($role === 1) {
                $_SESSION['success'] = "Welcome to Admin Dashboard!";
                header('Location: ../admin/index.php');
            } else {
                $_SESSION['success'] = "Logged in Successfully!";
                header('Location: ../homepage.php');
            }
        } else {
            $_SESSION['error'] = $userdata ? "Incorrect Password!" : "Email not Registered!";
            header('Location: ../index.php');
        }
        exit();
    } else if (isset($_POST['forgotPass'])) {
        $email = trim($_POST['email'] ?? '');
        $_SESSION['forgotPass_data'] = ['email' => $email];

        $emailCheckStmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
        $emailCheckStmt->execute([$email]);
        $userRow = $emailCheckStmt->fetch(PDO::FETCH_ASSOC);

        if (!$userRow) {
            $_SESSION['error'] = "Email not registered. Register first!";
            header('Location: ../register.php');
            exit();
        }

        $existingUserId = (int) $userRow['user_id'];

        $mail = new PHPMailer(true);
        
        try {
            configureDefaultMailer($mail);
            $identity = getDefaultMailerIdentity();
            $mail->setFrom($identity['email'], $identity['name']);
            $mail->addAddress($email, 'Aquaflow');
            $mail->isHTML(true);

            $verification_code = substr(number_format(time() * rand(), 0, '', ''), 0, 6);

            $mail->Subject = 'Email verification';
            $mail->Body = '<p>Your verification code is: <b style="font-size: 30px;">' . $verification_code . '</b></p>';
            $mail->send();

            $insertCodeStmt = $pdo->prepare("INSERT INTO verification_codes (user_id, email, verification_code) VALUES (?, ?, ?)");
            $insertCodeStmt->execute([$existingUserId, $email, $verification_code]);

            $_SESSION['forgot_pass_verification_id'] = $pdo->lastInsertId();

            $_SESSION['success'] = "Verification code sent to email";
            redirectApp('forgot-passVerify.php?email=' . urlencode($email));
        } catch (Exception $e) {
            $_SESSION['error'] = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}!";
            header('Location: ../index.php');
            exit();
        }
    } else if (isset($_POST['forgotVerifyBtn'])) {
    $email = $_SESSION['forgotPass_data']['email'] ?? null;
    $verificationId = $_SESSION['forgot_pass_verification_id'] ?? null;
        $code = trim($_POST['forgotVerifyCode'] ?? '');

        if (empty($code) || empty($email) || empty($verificationId)) {
            $_SESSION['error'] = "Please fill in all fields!";
            redirectApp('forgot-passVerify.php?email=' . urlencode($email ?? ''));
        }

        $stmt = $pdo->prepare("SELECT verification_code FROM verification_codes WHERE email = ? AND id = ? LIMIT 1");
        $stmt->execute([$email, $verificationId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row && hash_equals($row['verification_code'], $code)) {
            $deleteStmt = $pdo->prepare("DELETE FROM verification_codes WHERE email = ? AND id = ?");
            $deleteStmt->execute([$email, $verificationId]);

            unset($_SESSION['forgot_pass_verification_id']);
            $_SESSION['success'] = "Verification code correct!";
            redirectApp('changePassword.php?email=' . urlencode($email));
        }

        $_SESSION['error'] = $row ? "Incorrect verification code! Please try again!" : "No verification code found for the provided email!";
        redirectApp('forgot-passVerify.php?email=' . urlencode($email));
    } else if (isset($_POST['newPassBtn'])) {
        $email = $_SESSION['forgotPass_data']['email'] ?? null;
        $newPassword = $_POST['newPassword'] ?? '';
        $confirmPassword = $_POST['confirmPassword'] ?? '';

        $passwordStrength = checkPasswordStrength($newPassword);
        
        if ($passwordStrength === 'Weak') {
            $_SESSION['error'] = 'Password is too weak. Please choose a stronger password!';
            redirectApp('changePassword.php?email=' . urlencode($email ?? ''));
        }

        if ($newPassword === $confirmPassword && $email) {
            $hashed_password = password_hash($newPassword, PASSWORD_DEFAULT);

            $updateStmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
            if ($updateStmt->execute([$hashed_password, $email])) {
                $_SESSION['success'] = "Password updated successfully!";
                redirectApp('index.php');
            }

            $_SESSION['error'] = "Failed to update password. Please try again!";
            redirectApp('forgot-passVerify.php?email=' . urlencode($email));
        }

        $_SESSION['error'] = "Passwords do not match!";
        redirectApp('forgot-passVerify.php?email=' . urlencode($email ?? ''));
    } else if (isset($_POST['contactBtn'])) {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        $mail = new PHPMailer(true);
        
        try {
            configureDefaultMailer($mail);
            $identity = getDefaultMailerIdentity();
            $mail->setFrom($identity['email'], $identity['name']);
            if (!empty($email)) {
                $mail->addReplyTo($email, $name ?: $email);
            }
            $mail->addAddress($identity['email'], $identity['name']);
            $mail->isHTML(true);

            $mail->Subject = $subject;
            $mail->Body = '<p>' . $message . '</p>';
            $mail->send();

            $stmt = $pdo->prepare("INSERT INTO usermessage (name, email, subject, message) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $subject, $message]);

            if ($stmt->rowCount() > 0) {
                $_SESSION['success'] = "Message sent successfully!";
                header("Location: ../homepage.php");
                exit();
            }

            $_SESSION['error'] = "Sending message failed!";
            header('Location: ../homepage.php');
            exit();
        } catch (Exception $e) {
            $_SESSION['error'] = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}!";
            header('Location: ../homepage.php');
            exit();
        }
    }
