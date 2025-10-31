<?php
// Start session only if not already active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Prevent duplicate class declaration
if (!class_exists('Auth')) {
    class Auth {
        private $conn;
        private $table_name = "users";

        public function __construct($db) {
            $this->conn = $db;
        }

        public function register($full_name, $dob, $cnic, $contact, $address, $email, $username, $password) {
            // Check if username or email already exists
            $check_query = "SELECT id FROM " . $this->table_name . " WHERE username = :username OR email = :email";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->bindParam(":username", $username);
            $check_stmt->bindParam(":email", $email);
            $check_stmt->execute();

            if ($check_stmt->rowCount() > 0) {
                return false; // Username or email already exists
            }

            // Insert new user
            $query = "INSERT INTO " . $this->table_name . " 
                      SET full_name=:full_name, dob=:dob, cnic=:cnic, contact_number=:contact, 
                      address=:address, email=:email, username=:username, password=:password, user_type='client'";

            $stmt = $this->conn->prepare($query);

            $stmt->bindParam(":full_name", $full_name);
            $stmt->bindParam(":dob", $dob);
            $stmt->bindParam(":cnic", $cnic);
            $stmt->bindParam(":contact", $contact);
            $stmt->bindParam(":address", $address);
            $stmt->bindParam(":email", $email);
            $stmt->bindParam(":username", $username);

            $password_hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt->bindParam(":password", $password_hash);

            return $stmt->execute();
        }

        public function login($username, $password) {
            $query = "SELECT id, username, password, user_type, full_name 
                      FROM " . $this->table_name . " 
                      WHERE username = :username";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":username", $username);
            $stmt->execute();

            if ($stmt->rowCount() == 1) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if (password_verify($password, $row['password'])) {
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['username'] = $row['username'];
                    $_SESSION['user_type'] = $row['user_type'];
                    $_SESSION['full_name'] = $row['full_name'];
                    return true;
                }
            }
            return false;
        }

        public function isLoggedIn() {
            return isset($_SESSION['user_id']);
        }

        public function isAdmin() {
            return isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'admin';
        }

        public function logout() {
            session_unset();
            session_destroy();
            header("Location: ../login.php");
            exit;
        }

        public function getUserInfo() {
            if ($this->isLoggedIn()) {
                $query = "SELECT * FROM " . $this->table_name . " WHERE id = :user_id";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(":user_id", $_SESSION['user_id']);
                $stmt->execute();
                return $stmt->fetch(PDO::FETCH_ASSOC);
            }
            return null;
        }
    }
}
?>
