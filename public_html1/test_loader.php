<?php
define('BASEPATH', 'test');
require_once 'application/libraries/App_lib.php';

if (class_exists('App_lib')) {
    echo "Class App_lib exists and is loaded successfully.";
} else {
    echo "Class App_lib NOT found.";
}
