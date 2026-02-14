<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Test_tools extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->load->library('app_lib');
    }

    public function debug()
    {
        $username = 'superadmin@gmail.com'; 
        // $username = 'DPP1469';

        echo "<h1>Auth Debugger (Controller Mode)</h1>";

        // 1. Fetch User
        $this->db->where('username', $username);
        $user = $this->db->get('login_credential')->row();

        if (!$user) {
            echo "User '$username' not found.<br>";
            return;
        }

        echo "User Found: ID " . $user->id . "<br>";
        echo "Stored Hash: " . $user->password . "<br>";
        echo "Hash Length: " . strlen($user->password) . "<br>";

        // 1b. Check Table Structure
        echo "<h3>Table Structure: login_credential</h3>";
        $fields = $this->db->list_fields('login_credential');
        echo "Columns: " . implode(', ', $fields) . "<br>";

        // 2. Check Hash Format
        if (strlen($user->password) == 32) {
            echo "<b>WARNING: Hash looks like MD5. CodeIgniter uses password_verify (Bcrypt).</b><br>";
        } elseif (strpos($user->password, '$2y$') === 0 || strpos($user->password, '$2a$') === 0) {
            echo "Hash looks like valid Bcrypt.<br>";
        } else {
            echo "Hash format unknown.<br>";
        }

        // 3. Test generic passwords
        $test_passwords = [
            'Admin@123', 'admin@123', 'ADMIN@123', 
            'password', '123456', '12345678', 
            'admin', 'superadmin', 
            'Rishu@1590', 'test',
            'Admin123', 'admin123'
        ]; 

        echo "<h3>Testing common passwords:</h3>";
        foreach ($test_passwords as $p) {
            echo "Testing password: <b>$p</b><br>";
            
            // Test 1: Bcrypt (Current Standard)
            if (password_verify($p, $user->password)) {
                echo "&nbsp;&nbsp;[MATCH] Bcrypt match found!<br>";
            } else {
                echo "&nbsp;&nbsp;[FAIL] Bcrypt failed.<br>";
            }

            // Test 2: MD5 (Legacy Candidate 1)
            if (md5($p) === $user->password) {
                 echo "&nbsp;&nbsp;[MATCH] <b>MD5 match found!</b> (Legacy Schema Identified)<br>";
            } else {
                echo "&nbsp;&nbsp;[FAIL] MD5 (Hash: " . md5($p) . ") does not match stored hash.<br>";
            }

             // Test 3: SHA1 (Legacy Candidate 2)
            if (sha1($p) === $user->password) {
                 echo "&nbsp;&nbsp;[MATCH] <b>SHA1 match found!</b> (Legacy Schema Identified)<br>";
            } else {
                echo "&nbsp;&nbsp;[FAIL] SHA1 (Hash: " . sha1($p) . ") does not match stored hash.<br>";
            }
            echo "<hr>";
        }
    }

    public function reset_password()
    {
        $username = 'superadmin@gmail.com';
        $password = 'Admin@123';

        echo "<h1>Password Reset Tool (Controller Mode)</h1>";

        // 1. Get User
        $this->db->where('username', $username);
        $user = $this->db->get('login_credential')->row();

        if (!$user) {
            echo "User '$username' not found.<br>";
            return;
        }

        echo "Found User ID: " . $user->id . "<br>";

        // 2. Hash New Password
        $new_hash = password_hash($password, PASSWORD_DEFAULT);

        // 3. Update DB
        $this->db->where('id', $user->id);
        $this->db->update('login_credential', ['password' => $new_hash]);

        echo "<h3>Password Reset Successfully!</h3>";
        echo "Username: <b>$username</b><br>";
        echo "New Password: <b>$password</b><br>";
        echo "New Hash: $new_hash<br>";
        echo "<br><a href='" . base_url('authentication') . "'>Go to Login</a>";
    }
}
