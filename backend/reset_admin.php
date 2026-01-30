<?php
// Script to reset admin password
// Upload this to your server and visit /reset_admin.php
require_once 'src/Config/Database.php';

use Config\Database;

$db = (new Database())->getConnection();

$username = 'admin';
$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);

$query = "UPDATE admins SET password_hash = :hash WHERE username = :username";
$stmt = $db->prepare($query);
$stmt->bindParam(':hash', $hash);
$stmt->bindParam(':username', $username);

if ($stmt->execute()) {
    echo "Password for '$username' has been reset to '$password'. Hash: $hash";
} else {
    echo "Failed to reset password.";
}
?>
