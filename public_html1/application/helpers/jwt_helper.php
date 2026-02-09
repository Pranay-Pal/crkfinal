<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'third_party/omnipay/vendor/firebase/php-jwt/src/JWT.php';

use \Firebase\JWT\JWT;

if (!function_exists('generate_jwt_token')) {
    function generate_jwt_token($data)
    {
        $CI =& get_instance();
        $key = $CI->config->item('encryption_key');
        $time = time();
        $payload = array(
            'iat' => $time,
            'exp' => $time + (60 * 60 * 24 * 30), // 30 days
            'data' => $data
        );
        return JWT::encode($payload, $key);
    }
}

if (!function_exists('validate_jwt_token')) {
    function validate_jwt_token($token)
    {
        $CI =& get_instance();
        $key = $CI->config->item('encryption_key');
        try {
            $decoded = JWT::decode($token, $key, array('HS256'));
            return (array) $decoded->data;
        } catch (Exception $e) {
            return false;
        }
    }
}
