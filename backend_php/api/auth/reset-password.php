<?php
// api/auth/reset-password.php
require_once '../../db_connect.php';

header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents("php://input"), true);

    $phoneNumber = $data['phone_number'] ?? '';
    $otp = $data['otp'] ?? '';
    $newPassword = $data['new_password'] ?? '';

    if (!$phoneNumber || !$otp || !$newPassword) {
        http_response_code(400);
        echo json_encode(['error' => 'Phone number, OTP, and new password are required']);
        exit;
    }

    // Verify OTP
    $stmt = $pdo->prepare("SELECT id, reset_token, reset_token_expires FROM users WHERE phone_number = ?");
    $stmt->execute([$phoneNumber]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        http_response_code(404);
        echo json_encode(['error' => 'User not found']);
        exit;
    }

    // Check if OTP matches
    if ($user['reset_token'] !== $otp) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid OTP']);
        exit;
    }

    // Check if OTP is expired
    if (strtotime($user['reset_token_expires']) < time()) {
        http_response_code(401);
        echo json_encode(['error' => 'OTP has expired']);
        exit;
    }

    // Update password and clear OTP
    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, reset_token = NULL, reset_token_expires = NULL, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$newHash, $user['id']]);

    echo json_encode(['message' => 'Password reset successfully']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>