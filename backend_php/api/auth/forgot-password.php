<?php
// api/auth/forgot-password.php
require_once '../../db_connect.php';

header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents("php://input"), true);
    $phoneNumber = $data['phone_number'] ?? '';

    if (!$phoneNumber) {
        http_response_code(400);
        echo json_encode(['error' => 'Phone number is required']);
        exit;
    }

    // Check if user exists
    $stmt = $pdo->prepare("SELECT id, email FROM users WHERE phone_number = ?");
    $stmt->execute([$phoneNumber]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        http_response_code(404);
        echo json_encode(['error' => 'User not found']);
        exit;
    }

    // Generate 6-digit OTP
    $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

    // Set expiry to 10 minutes from now
    $expiryTime = date('Y-m-d H:i:s', strtotime('+10 minutes'));

    // Save OTP to database
    $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE id = ?");
    $stmt->execute([$otp, $expiryTime, $user['id']]);

    // Send OTP via email using PHPMailer
    require_once '../../email_helper.php';

    $emailSent = sendOTPEmail($user['email'], $otp);

    // Mask email for privacy (show first 3 chars + ***)
    $maskedEmail = substr($user['email'], 0, 3) . '***@' . substr(strrchr($user['email'], '@'), 1);

    // Return response with OTP for testing (REMOVE IN PRODUCTION!)
    echo json_encode([
        'message' => 'OTP sent to your email',
        'email' => $maskedEmail,
        'otp' => $otp, // 🔴 FOR TESTING ONLY - Remove in production!
        'email_sent' => $emailSent,
        'email_status' => $emailSent ? 'Email sent successfully' : 'Email sending failed (check SMTP config)'
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>