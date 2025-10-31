<?php
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

$full_name = "System Administrator";
$dob = "1990-01-01";
$cnic = "12345-1234567-1";
$contact = "+923001234567";
$address = "Admin Office";
$email = "admin@beautify.com";
$username = "admin";
$password = password_hash("password", PASSWORD_BCRYPT);
$user_type = "admin";

$query = "INSERT INTO users SET full_name=:full_name, dob=:dob, cnic=:cnic, contact_number=:contact, 
          address=:address, email=:email, username=:username, password=:password, user_type=:user_type";

$stmt = $db->prepare($query);
$stmt->bindParam(":full_name", $full_name);
$stmt->bindParam(":dob", $dob);
$stmt->bindParam(":cnic", $cnic);
$stmt->bindParam(":contact", $contact);
$stmt->bindParam(":address", $address);
$stmt->bindParam(":email", $email);
$stmt->bindParam(":username", $username);
$stmt->bindParam(":password", $password);
$stmt->bindParam(":user_type", $user_type);

if($stmt->execute()) {
    echo "Admin user created successfully!<br>";
    echo "Username: admin<br>";
    echo "Password: password<br>";
    echo "<a href='login.php'>Go to Login</a>";
} else {
    echo "Error creating admin user.";
}
?>