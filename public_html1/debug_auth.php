<?php
define('BASEPATH', 'test');
require_once 'index.php'; 

$ci = &get_instance();
$username = 'superadmin@gmail.com'; // Or 'DPP1469'

echo "<h1>Auth Debugger</h1>";

// 1. Fetch User
$ci->db->where('username', $username);
$user = $ci->db->get('login_credential')->row();

if (!$user) {
    echo "User '$username' not found.<br>";
    exit;
}

echo "User Found: ID " . $user->id . "<br>";
echo "Stored Hash: " . $user->password . "<br>";
echo "Hash Length: " . strlen($user->password) . "<br>";

// 2. Check Hash Format
if (strlen($user->password) == 32) {
    echo "<b>WARNING: Hash looks like MD5. CodeIgniter uses password_verify (Bcrypt).</b><br>";
} elseif (strpos($user->password, '$2y$') === 0 || strpos($user->password, '$2a$') === 0) {
    echo "Hash looks like valid Bcrypt.<br>";
} else {
    echo "Hash format unknown.<br>";
}

// 3. Test generic passwords
$test_passwords = ['Admin@123']; // Add commonly used ones

echo "<h3>Testing common passwords:</h3>";
foreach ($test_passwords as $p) {
    if (password_verify($p, $user->password)) {
        echo "MATCH FOUND! Password is: <b>$p</b><br>";
    } else {
        echo "Failed for '$p'<br>";
    }
}
