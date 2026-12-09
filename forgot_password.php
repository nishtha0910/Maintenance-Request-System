<?php
require_once __DIR__ . '/includes/security_headers.php';
require_once __DIR__ . '/includes/session_security.php';
startApplicationSession();

$error = "";
$message = "";

//protect the reset reuest form.

if (empty($_SESSION["reset_request_token"])) {
    $_SESSION["reset_request_token"] = bin2hex(random_bytes(32));
}

if($_SERVER["REQUEST_METHOD"] === "POST"){
    $formToken = $_POST["token"] ?? "";
    $email = $_POST["email"] ?? "";
    
    if(
        !is_string($formToken) ||
        !hash_equals($_SESSION["reset_request_token"], $formToken)

    )
    {
        http_response_code(403);
       $error = "Invalid security token. Please refresh the page and try again.";
    }else if(!is_string($email)){
        $error = "Invalid email address.";
    } else{
        $email = trim($email);
        if ( $email === ""||
        mb_strlen($email) > 150 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
        ){
            $error = "Please enter a valid email address.";
        } else{
            $message = "If an account with that email exists, a password reset link has been sent.";
            $transactionStarted = false;

            try{
                mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
                require_once __DIR__ . "/config/database.php";
                require_once __DIR__ . "/includes/mailer.php";

                $conn->set_charset("utf8mb4");
                $conn->begin_transaction();
                $transactionStarted = true;


                $check = $conn->prepare(
                    "SELECT user_id, email FROM users WHERE email = ? FOR UPDATE"
                );
                $check->bind_param("s", $email);
                $check->execute();

                $user = $check->get_result()->fetch_assoc();
                $check->close();

                $sendLink = false;

                if($user){
                    $user_id = $user["user_id"];

                   $recent = $conn->prepare(
                   "SELECT reset_id FROM password_reset_tokens
                    WHERE user_id = ?
                    AND expires_at > DATE_ADD(UTC_TIMESTAMP(), INTERVAL 14 MINUTE)"
                   );
                    $recent->bind_param("i", $user_id);
                    $recent->execute();
                    $recent-> store_result();

                   $requestedRecently  = $recent->num_rows >0;
                    $recent->close();

                    
                         if (!$requestedRecently)  {
                        $resetToken = bin2hex(random_bytes(32));
                        $tokenHash = hash("sha256", $resetToken);

                        // Replace any previous reset link for this account.
                        $delete = $conn->prepare(
                            "DELETE FROM password_reset_tokens
                             WHERE user_id = ?"
                        );
                        $delete->bind_param("i", $user_id);
                        $delete->execute();
                        $delete->close();

                        $insert = $conn->prepare(
                            "INSERT INTO password_reset_tokens
                             (user_id, token_hash, expires_at)
                             VALUES (
                                 ?, ?,
                                 DATE_ADD(UTC_TIMESTAMP(), INTERVAL 15 MINUTE)
                             )"
                        );
                        $insert->bind_param("is", $user_id, $tokenHash);
                        $insert->execute();
                        $insert->close();

                        $sendLink = true;
                    }
                }

                $conn->commit();
                $transactionStarted = false;

                               if ($sendLink) {
                    $baseUrl = getenv('APP_URL');
                    if (!$baseUrl && (getenv('VERCEL') || getenv('APP_ENV') === 'production')) {
                        throw new RuntimeException('APP_URL is required for password reset links.');
                    }
                    $baseUrl = $baseUrl ?: 'http://localhost/maintenance-request-system';
                    $resetLink = rtrim($baseUrl, '/') . '/reset_password.php?token=' . urlencode($resetToken);

                    $safeLink = htmlspecialchars(
                        $resetLink,
                        ENT_QUOTES,
                        "UTF-8"
                    );

                    $emailBody = '
                        <h2>Reset your password</h2>
                        <p>Click the button below to choose a new password.</p>

                        <p>
                            <a href="' . $safeLink . '"
                               style="display: inline-block;
                                      padding: 14px 24px;
                                      background-color: #1d4ed8;
                                      color: #ffffff;
                                      text-decoration: none;
                                      border-radius: 6px;
                                      font-family: Arial, sans-serif;">
                                Reset Password
                            </a>
                        </p>

                        <p>This link expires in 15 minutes.</p>
                        <p>If you did not request this, you can ignore this email.</p>
                    ';

                    sendEmail(
                        $user["email"],
                        "Reset Your Maintenance System Password",
                        $emailBody
);
                }
            } catch (Throwable $exception) {
                if ($transactionStarted) {
                    $conn->rollback();
                }

                // Avoid logging passwords or reset links.
                error_log(
                    "Password reset request failed: "
                    . get_class($exception)
                    . " code " . $exception->getCode()
                );
            }
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title> Forgot Password </title>

        
    <link rel="stylesheet" href="assets/css/app.css?v=1">
</head>

    <body class="auth-page">
<?php require __DIR__ . "/includes/site_header.php"; ?>
        <main id="main-content" class="reset-box">
            <h1>Forgot Password</h1>
            <p>Enter your email address below and we'll send you a link to reset your password.</p>

            <?php if ($error !== ""): ?>
                <p role="alert">
              <?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?>
                </p>
<?php endif; ?>

            <?php if ($message !== ""): ?>
                <p role="status">
              <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
               </p>
<?php endif; ?>

            <form novalidate action="forgot_password.php" method="POST">
                <input type="hidden" name="token"
                 value="<?php echo htmlspecialchars($_SESSION["reset_request_token"], ENT_QUOTES, 'UTF-8'); ?>">
                <label for="email">Email Address</label>
                <input type="email" name="email" id="email" 
                placeholder="Enter your email" 
                autocomplete="email" 
                maxlength="150"
                required>
                
                <button type="submit">Send Reset Link</button>
            </form>

            <p><a href="login.php">Back to Login</a></p>
        </main>
    <?php require __DIR__ . "/includes/site_footer.php"; ?>
</body>
</html>