<?php
// DailyFlowUsers.php
require_once 'config.php';

class DailyFlowUsers {
    private $pdo;
    
    public function __construct() {
        $this->pdo = DatabaseConfig::getConnection();
    }
    
    // Create a new user account
    public function createAccount($email) {
        try {
            // Check if email already exists
            $stmt = $this->pdo->prepare("SELECT UserID FROM users WHERE Username = ?");
            $stmt->execute([$email]);
            
            if ($stmt->rowCount() > 0) {
                return ['success' => false, 'message' => 'Email already exists'];
            }
            
            // Generate verification code
            $verCode = bin2hex(random_bytes(32));
            
            // Insert new user
            $stmt = $this->pdo->prepare("INSERT INTO users (Username, ver_code, verified) VALUES (?, ?, 0)");
            $stmt->execute([$email, $verCode]);
            
            $userId = $this->pdo->lastInsertId();
            
            // Create default list for user
            $this->createDefaultList($userId);
            
            // Send verification email (simulate for demo)
            $this->sendVerificationEmail($email, $verCode);
            
            return ['success' => true, 'message' => 'Account created. Check email for verification.', 'ver_code' => $verCode];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    // Verify account with code
    public function verifyAccount($verCode, $password) {
        try {
            $stmt = $this->pdo->prepare("SELECT UserID FROM users WHERE ver_code = ? AND verified = 0");
            $stmt->execute([$verCode]);
            
            if ($stmt->rowCount() === 0) {
                return ['success' => false, 'message' => 'Invalid verification code'];
            }
            
            $user = $stmt->fetch();
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            // Update user as verified and set password
            $stmt = $this->pdo->prepare("UPDATE users SET Password = ?, verified = 1 WHERE UserID = ?");
            $stmt->execute([$hashedPassword, $user['UserID']]);
            
            return ['success' => true, 'message' => 'Account verified successfully'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    // Login user
    public function login($email, $password) {
        try {
            $stmt = $this->pdo->prepare("SELECT UserID, Password, verified FROM users WHERE Username = ?");
            $stmt->execute([$email]);
            
            if ($stmt->rowCount() === 0) {
                return ['success' => false, 'message' => 'Invalid email or password'];
            }
            
            $user = $stmt->fetch();
            
            if ($user['verified'] == 0) {
                return ['success' => false, 'message' => 'Please verify your email first'];
            }
            
            if (!password_verify($password, $user['Password'])) {
                return ['success' => false, 'message' => 'Invalid email or password'];
            }
            
            $_SESSION['user_id'] = $user['UserID'];
            $_SESSION['user_email'] = $email;
            
            return ['success' => true, 'message' => 'Login successful', 'user_id' => $user['UserID']];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    // Update email
    public function updateEmail($userId, $newEmail) {
        try {
            // Check if new email already exists
            $stmt = $this->pdo->prepare("SELECT UserID FROM users WHERE Username = ? AND UserID != ?");
            $stmt->execute([$newEmail, $userId]);
            
            if ($stmt->rowCount() > 0) {
                return ['success' => false, 'message' => 'Email already in use'];
            }
            
            $stmt = $this->pdo->prepare("UPDATE users SET Username = ? WHERE UserID = ?");
            $stmt->execute([$newEmail, $userId]);
            
            $_SESSION['user_email'] = $newEmail;
            
            return ['success' => true, 'message' => 'Email updated successfully'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    // Update password
    public function updatePassword($userId, $newPassword) {
        try {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            
            $stmt = $this->pdo->prepare("UPDATE users SET Password = ? WHERE UserID = ?");
            $stmt->execute([$hashedPassword, $userId]);
            
            return ['success' => true, 'message' => 'Password updated successfully'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    // Delete account
    public function deleteAccount($userId) {
        try {
            $this->pdo->beginTransaction();
            
            // Delete list items
            $stmt = $this->pdo->prepare("DELETE li FROM list_items li INNER JOIN lists l ON li.ListID = l.ListID WHERE l.UserID = ?");
            $stmt->execute([$userId]);
            
            // Delete lists
            $stmt = $this->pdo->prepare("DELETE FROM lists WHERE UserID = ?");
            $stmt->execute([$userId]);
            
            // Delete user
            $stmt = $this->pdo->prepare("DELETE FROM users WHERE UserID = ?");
            $stmt->execute([$userId]);
            
            $this->pdo->commit();
            
            session_destroy();
            
            return ['success' => true, 'message' => 'Account deleted successfully'];
            
        } catch (PDOException $e) {
            $this->pdo->rollback();
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    // Logout
    public function logout() {
        session_destroy();
        return ['success' => true, 'message' => 'Logged out successfully'];
    }
    
    // Check if user is logged in
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    // Get current user info
    public function getCurrentUser() {
        if ($this->isLoggedIn()) {
            return [
                'user_id' => $_SESSION['user_id'],
                'email' => $_SESSION['user_email']
            ];
        }
        return null;
    }
    
    // Create default list for new user
    private function createDefaultList($userId) {
        $listUrl = bin2hex(random_bytes(16));
        $stmt = $this->pdo->prepare("INSERT INTO lists (UserID, ListURL) VALUES (?, ?)");
        $stmt->execute([$userId, $listUrl]);
        return $this->pdo->lastInsertId();
    }
    
    // Simulate sending verification email
    private function sendVerificationEmail($email, $verCode) {
        // In production, you would use PHPMailer or similar
        // For now, we'll just log it
        error_log("Verification email sent to $email with code: $verCode");
        // The verification URL would be: http://yoursite.com/verify.php?code=$verCode
    }
    
    // Password reset request
    public function requestPasswordReset($email) {
        try {
            $stmt = $this->pdo->prepare("SELECT UserID FROM users WHERE Username = ?");
            $stmt->execute([$email]);
            
            if ($stmt->rowCount() === 0) {
                return ['success' => false, 'message' => 'Email not found'];
            }
            
            $resetCode = bin2hex(random_bytes(32));
            
            // In production, store reset code with expiration
            // For demo, just return success
            return ['success' => true, 'message' => 'Password reset email sent'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
}
?>