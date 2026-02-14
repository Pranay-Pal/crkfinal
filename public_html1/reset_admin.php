<?php
define('BASEPATH', 'test');
require_once 'index.php'; 

$ci = &get_instance();
$username = 'superadmin@gmail.com';
$password = 'Admin@123';

echo "<h1>Password Reset Tool</h1>";

// 1. Get User
$ci->db->where('username', $username);
$user = $ci->db->get('login_credential')->row();

if (!$user) {
    echo "User '$username' not found.<br>";
    exit;
}

echo "Found User ID: " . $user->id . "<br>";

// 2. Hash New Password
$new_hash = password_hash($password, PASSWORD_DEFAULT);

// 3. Update DB
$ci->db->where('id', $user->id);
$ci->db->update('login_credential', ['password' => $new_hash]);

echo "<h3>Password Reset Successfully!</h3>";
echo "Username: <b>$username</b><br>";
echo "New Password: <b>$password</b><br>";
echo "New Hash: $new_hash<br>";
echo "<br><a href='authentication'>Go to Login</a>";
