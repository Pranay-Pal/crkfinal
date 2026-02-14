<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Db_update_meta extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    public function index()
    {
        ini_set('display_errors', 1);
        error_reporting(E_ALL);

        echo "<h1>Running Database Update for WhatsApp Integration...</h1>";
        
        // 0. Create Tables if they don't exist (For fresh Twilio/Meta installs)
        $check_table1 = $this->db->query("SHOW TABLES LIKE 'whatsapp_credential'");
        if ($check_table1->num_rows() == 0) {
            echo "Creating 'whatsapp_credential' table...<br>";
            $sql_create1 = "CREATE TABLE `whatsapp_credential` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `branch_id` int(11) NOT NULL,
              `sms_api_id` int(11) NOT NULL DEFAULT 1,
              `field_one` varchar(255) NOT NULL,
              `field_two` varchar(255) NOT NULL,
              `field_three` varchar(255) NOT NULL,
              `field_four` varchar(255) NOT NULL,
              `is_active` int(11) NOT NULL DEFAULT 0,
              `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
              `updated_at` timestamp NULL DEFAULT NULL,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8;";
            if ($this->db->query($sql_create1)) {
                echo "Success: Created 'whatsapp_credential' table.<br>";
            } else {
                echo "Error creating 'whatsapp_credential': " . $this->db->error()['message'] . "<br>";
            }
        }

        $check_table2 = $this->db->query("SHOW TABLES LIKE 'whatsapp_template_details'");
        if ($check_table2->num_rows() == 0) {
            echo "Creating 'whatsapp_template_details' table...<br>";
             $sql_create2 = "CREATE TABLE `whatsapp_template_details` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `branch_id` int(11) NOT NULL,
              `template_id` int(11) NOT NULL,
              `template_body` text NOT NULL,
              `notify_student` int(11) NOT NULL DEFAULT 0,
              `notify_parent` int(11) NOT NULL DEFAULT 0,
              `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8;";
            if ($this->db->query($sql_create2)) {
                echo "Success: Created 'whatsapp_template_details' table.<br>";
            } else {
                echo "Error creating 'whatsapp_template_details': " . $this->db->error()['message'] . "<br>";
            }
        }

        // 1. Check and Add field_four (For updates)
        $check1 = $this->db->query("SHOW COLUMNS FROM `whatsapp_credential` LIKE 'field_four'");
        if ($check1->num_rows() == 0) {
            echo "Attempting to add field_four...<br>";
            $sql1 = "ALTER TABLE `whatsapp_credential` ADD COLUMN `field_four` VARCHAR(255) DEFAULT '' AFTER `field_three`";
            if ($this->db->query($sql1)) {
                echo "Success: Added 'field_four'.<br>";
            } else {
                echo "Error adding 'field_four': " . $this->db->error()['message'] . "<br>";
            }
        } else {
            echo "Column 'field_four' already exists.<br>";
        }

        // 2. Check and Add sms_api_id (For updates)
        $check2 = $this->db->query("SHOW COLUMNS FROM `whatsapp_credential` LIKE 'sms_api_id'");
        if ($check2->num_rows() == 0) {
            echo "Attempting to add sms_api_id...<br>";
            $sql2 = "ALTER TABLE `whatsapp_credential` ADD COLUMN `sms_api_id` INT(11) DEFAULT 1 AFTER `branch_id`";
            if ($this->db->query($sql2)) {
                echo "Success: Added 'sms_api_id'.<br>";
            } else {
                echo "Error adding 'sms_api_id': " . $this->db->error()['message'] . "<br>";
            }
        } else {
            echo "Column 'sms_api_id' already exists.<br>";
        }

        echo "<h2>Update Completed Successfully!</h2>";
        echo "<p>You can now configure both Twilio and Meta WhatsApp in School Settings.</p>";
    }
}
