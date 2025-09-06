<?php
session_start();
require_once 'config/database.php';

class Auth {
    private $conn;
    private $table_name = "users";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // User registration
    public function register($username, $email, $password, $full_name, $phone = null) {
        try {
            // Check if user already exists
            $query = "SELECT id FROM " . $this->table_name . " WHERE email = :email OR username = :username";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':username', $username);
            $stmt->execute();

            if($stmt->rowCount() > 0) {
                return ['success' => false, 'message' => 'User already exists with this email or username'];
            }

            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $verification_token = bin2hex(random_bytes(32));

            // Insert user
            $query = "INSERT INTO " . $this->table_name . " 
                     (username, email, password, full_name, phone, verification_token) 
                     VALUES (:username, :email, :password, :full_name, :phone, :verification_token)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':password', $hashed_password);
            $stmt->bindParam(':full_name', $full_name);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':verification_token', $verification_token);

            if($stmt->execute()) {
                return ['success' => true, 'message' => 'Registration successful', 'verification_token' => $verification_token];
            } else {
                return ['success' => false, 'message' => 'Registration failed'];
            }
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }

    // User login
    public function login($email, $password) {
        try {
            $query = "SELECT id, username, email, password, full_name, is_verified, status FROM " . $this->table_name . " WHERE email = :email";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();

            if($stmt->rowCount() == 1) {
                $user = $stmt->fetch();
                
                if($user['status'] !== 'active') {
                    return ['success' => false, 'message' => 'Account is suspended or banned'];
                }

                if(password_verify($password, $user['password'])) {
                    // Update last login
                    $update_query = "UPDATE " . $this->table_name . " SET last_login = NOW() WHERE id = :id";
                    $update_stmt = $this->conn->prepare($update_query);
                    $update_stmt->bindParam(':id', $user['id']);
                    $update_stmt->execute();

                    // Set session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['is_verified'] = $user['is_verified'];

                    return ['success' => true, 'message' => 'Login successful', 'user' => $user];
                } else {
                    return ['success' => false, 'message' => 'Invalid password'];
                }
            } else {
                return ['success' => false, 'message' => 'User not found'];
            }
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }

    // Check if user is logged in
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    // Get current user data
    public function getCurrentUser() {
        if($this->isLoggedIn()) {
            try {
                $query = "SELECT id, username, email, full_name, phone, profile_image, address, city, state, pincode, is_verified, created_at FROM " . $this->table_name . " WHERE id = :id";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':id', $_SESSION['user_id']);
                $stmt->execute();
                return $stmt->fetch();
            } catch(PDOException $e) {
                return false;
            }
        }
        return false;
    }

    // Logout
    public function logout() {
        session_destroy();
        return ['success' => true, 'message' => 'Logged out successfully'];
    }

    // Update user profile
    public function updateProfile($user_id, $data) {
        try {
            $fields = [];
            $params = [':id' => $user_id];

            foreach($data as $key => $value) {
                if($key !== 'id' && $value !== null) {
                    $fields[] = "$key = :$key";
                    $params[":$key"] = $value;
                }
            }

            if(empty($fields)) {
                return ['success' => false, 'message' => 'No fields to update'];
            }

            $query = "UPDATE " . $this->table_name . " SET " . implode(', ', $fields) . ", updated_at = NOW() WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            
            if($stmt->execute($params)) {
                return ['success' => true, 'message' => 'Profile updated successfully'];
            } else {
                return ['success' => false, 'message' => 'Profile update failed'];
            }
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }

    // Change password
    public function changePassword($user_id, $current_password, $new_password) {
        try {
            // Verify current password
            $query = "SELECT password FROM " . $this->table_name . " WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $user_id);
            $stmt->execute();
            $user = $stmt->fetch();

            if(!password_verify($current_password, $user['password'])) {
                return ['success' => false, 'message' => 'Current password is incorrect'];
            }

            // Update password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_query = "UPDATE " . $this->table_name . " SET password = :password, updated_at = NOW() WHERE id = :id";
            $update_stmt = $this->conn->prepare($update_query);
            $update_stmt->bindParam(':password', $hashed_password);
            $update_stmt->bindParam(':id', $user_id);

            if($update_stmt->execute()) {
                return ['success' => true, 'message' => 'Password changed successfully'];
            } else {
                return ['success' => false, 'message' => 'Password change failed'];
            }
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }

    // Email verification
    public function verifyEmail($token) {
        try {
            $query = "UPDATE " . $this->table_name . " SET is_verified = TRUE, verification_token = NULL WHERE verification_token = :token";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':token', $token);
            $stmt->execute();

            if($stmt->rowCount() > 0) {
                return ['success' => true, 'message' => 'Email verified successfully'];
            } else {
                return ['success' => false, 'message' => 'Invalid verification token'];
            }
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }

    // Password reset request
    public function requestPasswordReset($email) {
        try {
            $query = "SELECT id FROM " . $this->table_name . " WHERE email = :email";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();

            if($stmt->rowCount() > 0) {
                $reset_token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

                $update_query = "UPDATE " . $this->table_name . " SET reset_token = :token, reset_token_expires = :expires WHERE email = :email";
                $update_stmt = $this->conn->prepare($update_query);
                $update_stmt->bindParam(':token', $reset_token);
                $update_stmt->bindParam(':expires', $expires);
                $update_stmt->bindParam(':email', $email);
                $update_stmt->execute();

                return ['success' => true, 'message' => 'Password reset email sent', 'reset_token' => $reset_token];
            } else {
                return ['success' => false, 'message' => 'Email not found'];
            }
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }

    // Reset password
    public function resetPassword($token, $new_password) {
        try {
            $query = "SELECT id FROM " . $this->table_name . " WHERE reset_token = :token AND reset_token_expires > NOW()";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':token', $token);
            $stmt->execute();

            if($stmt->rowCount() > 0) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_query = "UPDATE " . $this->table_name . " SET password = :password, reset_token = NULL, reset_token_expires = NULL WHERE reset_token = :token";
                $update_stmt = $this->conn->prepare($update_query);
                $update_stmt->bindParam(':password', $hashed_password);
                $update_stmt->bindParam(':token', $token);

                if($update_stmt->execute()) {
                    return ['success' => true, 'message' => 'Password reset successfully'];
                } else {
                    return ['success' => false, 'message' => 'Password reset failed'];
                }
            } else {
                return ['success' => false, 'message' => 'Invalid or expired reset token'];
            }
        } catch(PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
}
?>
