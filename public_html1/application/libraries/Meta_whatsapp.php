<?php
if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Meta_whatsapp
{
    private $CI;
    private $phone_number_id;
    private $waba_id;
    private $access_token;
    private $sender_number;
    private $api_version = 'v17.0';
    private $api_url = 'https://graph.facebook.com/';

    public function __construct()
    {
        $this->CI = &get_instance();
        
        // Ensure dependencies are loaded
        if (!isset($this->CI->school_model)) {
            $this->CI->load->model('school_model');
        }
        
        // Check if migration has run
        if (!$this->CI->db->field_exists('sms_api_id', 'whatsapp_credential')) {
            return; // Migration not run, cannot load Meta config
        }

        // Load Meta credentials (sms_api_id = 2)
        $this->CI->db->where('branch_id', $this->CI->school_model->getBranchID());
        $this->CI->db->where('sms_api_id', 2);
        $config = $this->CI->db->get('whatsapp_credential')->row();

        if (!empty($config)) {
            $this->phone_number_id = $config->field_one;
            $this->waba_id = $config->field_two;
            $this->access_token = $config->field_three;
            $this->sender_number = $config->field_four;
        }
    }

    public function send_message($to, $message)
    {
        if (empty($this->access_token) || empty($this->phone_number_id)) {
            return false;
        }

        // Clean phone number (Meta usually expects country code, no +)
        // $to = preg_replace('/[^0-9]/', '', $to); 
        // Actually, let's keep it allowing + for now or just standardizing.
        // Twilio wrapper prepended whatsapp:. Meta wants plain number.
        
        $url = $this->api_url . $this->api_version . '/' . $this->phone_number_id . '/messages';

        $data = array(
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'text',
            'text' => array(
                'preview_url' => false,
                'body' => $message
            )
        );

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Authorization: Bearer ' . $this->access_token,
            'Content-Type: application/json'
        ));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        if (curl_errno($ch)) {
            log_message('error', 'Meta WhatsApp API Curl Error: ' . curl_error($ch));
        } else {
            if ($http_code != 200) {
                 log_message('error', 'Meta WhatsApp API Error: ' . $response);
            }
        }
        
        curl_close($ch);
        
        return $response;
    }
}
