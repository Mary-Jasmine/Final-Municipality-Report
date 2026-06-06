<?php
date_default_timezone_set('Asia/Manila');
require_once 'config.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// FIX 1b — Generic message shown on ALL outcomes so attackers can't
//           tell whether an email is registered (prevents enumeration).
$genericMessage = "If that email address is registered, you'll receive a reset link shortly. Check your inbox and spam folder.";

$feedback = null;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = sanitizeInput($_POST['email'] ?? '');

    // Silently ignore obviously invalid email formats but still show
    // the generic message — never reveal why we did nothing.
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $feedback = 'success';
    } else {
        $database = new Database();
        $db = $database->getConnection();

        try {
            // FIX 3 — Delete any existing pending reset tokens for this user
            //          BEFORE inserting a new one, preventing table bloat.
            //          Subquery form works on all MySQL/MariaDB versions without
            //          the multi-table DELETE alias quirks.
            $db->prepare(
                "DELETE FROM password_resets
                 WHERE user_id = (SELECT user_id FROM users WHERE email = :email LIMIT 1)"
            )->execute([':email' => $email]);

            $stmt = $db->prepare("SELECT user_id FROM users WHERE email = :email");
            $stmt->bindParam(":email", $email);
            $stmt->execute();

            if ($stmt->rowCount() == 1) {
                $user   = $stmt->fetch(PDO::FETCH_ASSOC);
                $userId = $user["user_id"];

                // FIX 1a — Generate a random raw token but store only its SHA-256
                //           hash in the DB. Even if the DB is dumped, the hash alone
                //           cannot be used to reset an account.
                $rawToken    = bin2hex(random_bytes(32));
                $hashedToken = hash('sha256', $rawToken);

                $expiry = date("Y-m-d H:i:s", strtotime("+1 hour"));

                $query = "INSERT INTO password_resets (user_id, token, expires_at) 
                          VALUES (:user_id, :token, :expires_at)";
                $reset = $db->prepare($query);
                $reset->bindParam(":user_id",    $userId);
                $reset->bindParam(":token",      $hashedToken); // hashed, not raw
                $reset->bindParam(":expires_at", $expiry);
                $reset->execute();

                $mail = new PHPMailer(true);

                try {
                    $protocol    = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] != 'off') || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
                    $host        = $_SERVER['HTTP_HOST'];
                    $currentPath = dirname($_SERVER['PHP_SELF']);

                    // Send the RAW (unhashed) token in the link — the recipient
                    // hashes it on arrival and compares to the stored hash.
                    $resetLink = $protocol . $host . $currentPath . "/reset_password.php?token=" . urlencode($rawToken);

                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = 'johncedrickderama@gmail.com';
                    $mail->Password   = trim('ugym nusr mjaq tgqd'); // trim removes accidental whitespace
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = 587;
                    // TEMPORARY DEBUG — set to 0 to disable once working
                    $mail->SMTPDebug  = 2;
                    ob_start(); // capture SMTP transcript instead of printing it

                    $mail->setFrom('johncedrickderama@gmail.com', 'Municipality Incident Reporting');
                    $mail->addAddress($email);

                    $mail->Subject = "Password Reset Request";
                    $mail->isHTML(true);

                    // FIX 2 — Fully responsive email using table-based layout with
                    //          100% inline styles. <style> blocks are stripped by Gmail
                    //          on mobile; Outlook ignores CSS Grid / flexbox entirely.
                    //          Every rule is in a style="" attribute.
                    $emailBody = "
<!DOCTYPE html>
<html lang='en'>
<head>
  <meta charset='UTF-8'>
  <meta name='viewport' content='width=device-width,initial-scale=1.0'>
  <title>Password Reset</title>
</head>
<body style='margin:0;padding:0;background-color:#f4f4f7;font-family:Arial,Helvetica,sans-serif;'>

  <table role='presentation' width='100%' cellpadding='0' cellspacing='0' border='0'
         style='background-color:#f4f4f7;'>
    <tr>
      <td align='center' style='padding:40px 16px;'>

        <!-- Card -->
        <table role='presentation' width='100%' cellpadding='0' cellspacing='0' border='0'
               style='max-width:600px;background-color:#ffffff;border-radius:8px;
                      box-shadow:0 2px 8px rgba(0,0,0,0.08);overflow:hidden;'>

          <!-- Header -->
          <tr>
            <td align='center' style='background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);padding:32px 24px;'>
              <h1 style='margin:0;color:#ffffff;font-size:22px;font-weight:700;letter-spacing:0.5px;'>
                Password Reset Request
              </h1>
            </td>
          </tr>

          <!-- Body -->
          <tr>
            <td style='padding:32px 32px 24px;color:#333333;font-size:15px;line-height:1.7;'>
              <p style='margin:0 0 16px;'>Hello,</p>
              <p style='margin:0 0 24px;'>
                We received a request to reset your password for your
                <strong>City Incident Reporting</strong> account.
                Click the button below to proceed:
              </p>

              <!-- CTA button -->
              <table role='presentation' width='100%' cellpadding='0' cellspacing='0' border='0'>
                <tr>
                  <td align='center' style='padding:8px 0 24px;'>
                    <a href='$resetLink'
                       style='display:inline-block;background-color:#667eea;color:#ffffff;
                              text-decoration:none;font-size:15px;font-weight:700;
                              padding:14px 36px;border-radius:6px;'>
                      Reset Your Password
                    </a>
                  </td>
                </tr>
              </table>

              <p style='margin:0 0 8px;font-size:13px;color:#666666;'>
                Or copy and paste this link into your browser:
              </p>
              <p style='margin:0 0 24px;word-break:break-all;background:#f9f9f9;
                        padding:10px;border:1px solid #ddd;border-radius:3px;
                        font-size:13px;color:#444444;'>
                $resetLink
              </p>

              <!-- Warning box -->
              <table role='presentation' width='100%' cellpadding='0' cellspacing='0' border='0'>
                <tr>
                  <td style='background-color:#fff3cd;border-left:4px solid #ffc107;
                             padding:14px 16px;border-radius:0 4px 4px 0;'>
                    <p style='margin:0;font-size:13px;color:#856404;'>
                      ⚠️ <strong>Important:</strong> This link expires in <strong>1 hour</strong>.
                      If you don't use it, you'll need to request a new password reset.
                    </p>
                  </td>
                </tr>
              </table>

              <p style='margin:24px 0 0;font-size:14px;'>
                <strong>Didn't request a password reset?</strong><br>
                If you didn't make this request, please ignore this email.
                Your account is secure and no changes have been made.
              </p>
            </td>
          </tr>

          <!-- Footer -->
          <tr>
            <td style='background-color:#f9f9f9;padding:20px 32px;border-top:1px solid #dddddd;'>
              <p style='margin:0;font-size:12px;color:#999999;text-align:center;'>
                This is an automated message. Please do not reply to this email.<br>
                © Municipality Incident Reporting System
              </p>
            </td>
          </tr>

        </table>
        <!-- /Card -->

      </td>
    </tr>
  </table>

</body>
</html>";

                    $mail->Body    = $emailBody;
                    $mail->AltBody = "Hello,\n\nClick the link below to reset your password:\n$resetLink\n\nThis link expires in 1 hour.\n\nIf you didn't request this, please ignore this email.";

                    $mail->send();
                    $smtpLog = ob_get_clean();

                } catch (Exception $e) {
                    error_log("Password reset email error: " . $mail->ErrorInfo);
                    // TEMPORARY DEBUG — remove before going live
                    $mailerError = $mail->ErrorInfo;
                }
            }
            // If rowCount() == 0 (email not found) we do nothing and fall through.
            // The user sees the same generic message either way — by design.

        } catch (PDOException $e) {
            // TEMPORARY DEBUG — remove this line once the error is identified
            error_log("Password reset DB error: " . $e->getMessage());
            $debugMessage = $e->getMessage(); // shown in UI below during debugging
            $feedback = 'db_error';
        }

        $feedback = $feedback ?? 'success';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <style>
        :root {
            color-scheme: light;
            font-family: Inter, Arial, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
        }
        * {
            box-sizing: border-box;
        }
        html, body {
            margin: 0;
            min-height: 100%;
        }
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: radial-gradient(circle at top left, rgba(37, 99, 235, 0.12), transparent 30%),
                        linear-gradient(180deg, #e2e8f0 0%, #f8fafc 100%);
        }
        .forgot-card {
            width: min(500px, 100%);
            background: #ffffff;
            border-radius: 28px;
            border: 1px solid rgba(148, 163, 184, 0.2);
            box-shadow: 0 32px 80px rgba(15, 23, 42, 0.12);
            padding: 34px;
            overflow: hidden;
        }
        .forgot-card::before {
            content: "";
            position: absolute;
            inset: 0;
            pointer-events: none;
            background: radial-gradient(circle at top right, rgba(59, 130, 246, 0.16), transparent 24%),
                        radial-gradient(circle at bottom left, rgba(37, 99, 235, 0.08), transparent 18%);
            opacity: 0.85;
            mix-blend-mode: screen;
        }
        .forgot-content {
            position: relative;
            z-index: 1;
        }
        h2 {
            margin: 0 0 8px;
            font-size: 2rem;
            letter-spacing: -0.03em;
        }
        .page-copy {
            margin: 0 0 28px;
            color: #475569;
            line-height: 1.75;
        }
        .alert {
            margin: 0 0 22px;
            padding: 18px 20px;
            border-radius: 18px;
            line-height: 1.65;
            border: 1px solid transparent;
        }
        .alert.success {
            background: #ecfdf5;
            color: #164e2e;
            border-color: #d1fae5;
        }
        .alert.error {
            background: #fef2f2;
            color: #7f1d1d;
            border-color: #fecaca;
        }
        .debug {
            margin-top: 10px;
            padding: 16px 18px;
            border-radius: 16px;
            background: #fff1f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            font-size: 0.95rem;
            word-break: break-word;
        }
        form {
            display: grid;
            gap: 18px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #334155;
            font-weight: 700;
        }
        input[type="email"] {
            width: 100%;
            padding: 16px 18px;
            border-radius: 16px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #0f172a;
            font-size: 1rem;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        input[type="email"]::placeholder {
            color: #94a3b8;
        }
        input[type="email"]:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 6px rgba(59, 130, 246, 0.12);
            background: #ffffff;
        }
        button {
            width: 100%;
            padding: 16px 18px;
            border: none;
            border-radius: 16px;
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            color: #ffffff;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.15s ease, background-color 0.15s ease;
        }
        button:hover {
            background: linear-gradient(135deg, #1d4ed8 0%, #1e40af 100%);
            transform: translateY(-1px);
        }
        button:active {
            transform: translateY(0);
        }
    </style>
</head>
<body>
    <div class="forgot-card">
        <div class="forgot-content">
            <h2>Forgot Password</h2>
            <p class="page-copy">Enter the email address associated with your account and we’ll send you a secure reset link.</p>

            <?php if ($feedback === 'success'): ?>
                <div class="alert success"><?= htmlspecialchars($genericMessage) ?></div>
            <?php elseif ($feedback === 'db_error'): ?>
                <div class="alert error">Something went wrong on our end. Please try again later.</div>
                <?php if (isset($debugMessage)): ?>
                    <div class="debug"><strong>Debug:</strong> <?= htmlspecialchars($debugMessage) ?></div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($feedback !== 'success'): ?>
            <form method="POST">
                <div>
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" placeholder="you@example.com" required>
                </div>
                <button type="submit">Send Reset Link</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>